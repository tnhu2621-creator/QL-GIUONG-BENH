<?php

session_start();
require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../module1/check_quyen.php';
requireQuyenXem();

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv  = $_SESSION['ho_ten']  ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';
$ma_tai_khoan = (int)($_SESSION['user_id'] ?? 0);

if (file_exists(__DIR__ . '/../module1/check_quyen_khoa.php')) {
    require_once __DIR__ . '/../module1/check_quyen_khoa.php';
}
$co_quyen_sua = coQuyen('Tiếp nhận & chuyển giường', 'sua');

// 🔧 XÁC ĐỊNH KHOA CỦA USER ĐANG ĐĂNG NHẬP
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

$khoa_tai_khoan = 0;
$user_ten_khoa = '';

if (!$is_admin) {
    $khoa_tai_khoan = isset($_SESSION['ma_khoa']) ? (int)$_SESSION['ma_khoa'] : 0;

    if (empty($khoa_tai_khoan) && !empty($_SESSION['user_id'])) {
        try {
            $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
            $st->execute([$_SESSION['user_id']]);
            $kq = $st->fetchColumn();
            if ($kq !== false && $kq !== null && $kq !== '') {
                $khoa_tai_khoan = (int)$kq;
                $_SESSION['ma_khoa'] = $khoa_tai_khoan;
            }
        } catch (PDOException $e) {
            error_log('[chuyengiuong] Không lấy được MaKhoa: ' . $e->getMessage());
        }
    }

    if ($khoa_tai_khoan) {
        try {
            $st = $pdo->prepare("SELECT TenKhoa FROM khoa WHERE MaKhoa = ?");
            $st->execute([$khoa_tai_khoan]);
            $user_ten_khoa = (string)$st->fetchColumn();
        } catch (PDOException $e) { /* ignore */ }
    }
}

$error_message = '';
$filter_khoa  = isset($_GET['MaKhoa'])  ? intval($_GET['MaKhoa'])  : 0;
$filter_phong = isset($_GET['MaPhong']) ? intval($_GET['MaPhong']) : 0;

// 🔧 SỬA: Ép buộc filter_khoa theo khoa của tài khoản nếu không phải admin
if (!$is_admin && $khoa_tai_khoan > 0) {
    $filter_khoa = $khoa_tai_khoan; 
}

// ==================== XỬ LÝ CHUYỂN GIƯỜNG / CHUYỂN KHOA (POST) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_submit'])) {

    if (!$co_quyen_sua) {
        $error_message = "Bạn không có quyền chuyển giường.";
    } else {
        $ma_tiep_nhan     = intval($_POST['ma_tiep_nhan'] ?? 0);
        $ma_benh_nhan     = intval($_POST['ma_benh_nhan'] ?? 0);
        $ma_giuong_cu     = intval($_POST['ma_giuong_cu'] ?? 0);
        $ma_giuong_moi    = intval($_POST['ma_giuong_moi'] ?? 0);
        $ma_khoa_moi      = intval($_POST['ma_khoa_moi'] ?? 0);
        $loai_chuyen      = trim($_POST['loai_chuyen'] ?? 'internal');
        $ly_do            = trim($_POST['ly_do'] ?? '');
        $ghi_chu          = trim($_POST['ghi_chu'] ?? '');

        // Chuẩn hóa thời gian
        $thoi_gian_chuyen = $_POST['thoi_gian_chuyen'] ?? '';
        if (empty($thoi_gian_chuyen)) {
            $thoi_gian_chuyen = date('Y-m-d H:i:s');
        } else {
            $thoi_gian_chuyen = str_replace('T', ' ', $thoi_gian_chuyen);
            if (strlen($thoi_gian_chuyen) === 16) $thoi_gian_chuyen .= ':00';
            $ts = strtotime($thoi_gian_chuyen);
            if ($ts === false) {
                $thoi_gian_chuyen = date('Y-m-d H:i:s');
            } else {
                $thoi_gian_chuyen = date('Y-m-d H:i:s', $ts);
            }
        }

        if ($loai_chuyen === 'external') {
            if ($ma_tiep_nhan <= 0 || $ma_benh_nhan <= 0 || $ma_khoa_moi <= 0) {
                $error_message = "Thiếu thông tin: cần có mã tiếp nhận, mã bệnh nhân và khoa đích.";
            } else {
                try {
                    $pdo->beginTransaction();

                    $stmt_cur = $pdo->prepare("SELECT MaKhoa, BenhNhanDangNoiTru FROM tiep_nhan_noi_tru WHERE MaTiepNhan = ? FOR UPDATE");
                    $stmt_cur->execute([$ma_tiep_nhan]);
                    $cur_tn = $stmt_cur->fetch(PDO::FETCH_ASSOC);
                    $ma_khoa_cu = (int)($cur_tn['MaKhoa'] ?? 0);
                    if ($ma_giuong_cu <= 0 && !empty($cur_tn['BenhNhanDangNoiTru'])) {
                        $ma_giuong_cu = (int)$cur_tn['BenhNhanDangNoiTru'];
                    }

                    if ($ma_khoa_cu > 0 && $ma_khoa_cu == $ma_khoa_moi) {
                        throw new Exception("Khoa đích phải khác khoa hiện tại của bệnh nhân.");
                    }

                    if ($ma_giuong_cu > 0) {
                        $stmt_time = $pdo->prepare("
                            SELECT ThoiGianNhanGiuong 
                            FROM phan_giuong 
                            WHERE MaGiuong = ? AND TrangThai = 'DANG_SU_DUNG' 
                            ORDER BY MaPhanGiuong DESC LIMIT 1
                        ");
                        $stmt_time->execute([$ma_giuong_cu]);
                        $thoi_gian_nhan_cu = $stmt_time->fetchColumn();

                        if ($thoi_gian_nhan_cu && strtotime($thoi_gian_chuyen) <= strtotime($thoi_gian_nhan_cu)) {
                            $thoi_gian_chuyen = date('Y-m-d H:i:s', strtotime($thoi_gian_nhan_cu) + 1);
                        }

                        $pdo->prepare("UPDATE giuong SET TrangThai = 'VỆ SINH' WHERE MaGiuong = ?")
                            ->execute([$ma_giuong_cu]);

                        $pdo->prepare("
                            UPDATE phan_giuong 
                            SET TrangThai = 'DA_TRA', 
                                ThoiGianTraGiuong = ?,
                                NguoiTraGiuong = ?,
                                UpdatedAt = NOW()
                            WHERE MaGiuong = ? AND TrangThai = 'DANG_SU_DUNG'
                        ")->execute([$thoi_gian_chuyen, $ma_tai_khoan, $ma_giuong_cu]);
                    }

                    $ghi_chu_ck = "Chuyển khoa từ K$ma_khoa_cu → K$ma_khoa_moi (chờ gán giường). Lý do: $ly_do";
                    if (!empty($ghi_chu)) $ghi_chu_ck .= ". Ghi chú: $ghi_chu";

                    $pdo->prepare("
                        UPDATE tiep_nhan_noi_tru 
                        SET MaKhoa = ?, 
                            BenhNhanDangNoiTru = NULL,
                            TrangThai = 'CHO_PHAN_GIUONG',
                            GhiChu = CONCAT(IFNULL(GhiChu, ''), '\n', ?)
                        WHERE MaTiepNhan = ?
                    ")->execute([$ma_khoa_moi, $ghi_chu_ck, $ma_tiep_nhan]);

                    try {
                        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                        $pdo->prepare("
                            INSERT INTO nhat_ky_truy_cap (ThoiGian, NguoiDung, HanhDong, DoiTuong, IP, TrangThai)
                            VALUES (NOW(), ?, 'chuyen_khoa_cho_giuong', ?, ?, 'success')
                        ")->execute([$ho_ten_nv, "BN #$ma_benh_nhan: Khoa #$ma_khoa_cu → Khoa #$ma_khoa_moi", $ip]);
                    } catch (Exception $e) { }

                    $pdo->commit();
                    $_SESSION['flash_message'] = "Đã chuyển khoa thành công! Bệnh nhân đã được đưa vào danh sách chờ giường của khoa đích.";
                    header("Location: chuyengiuong.php");
                    exit;

                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error_message = "Lỗi khi chuyển khoa: " . $e->getMessage();
                }
            }
        } elseif ($ma_tiep_nhan <= 0 || $ma_giuong_moi <= 0 || $ma_benh_nhan <= 0) {
            $error_message = "Thiếu thông tin: cần có mã tiếp nhận, mã bệnh nhân và giường đích.";
        } else {
            try {
                $pdo->beginTransaction();

                if ($ma_giuong_cu > 0 && $ma_giuong_cu != $ma_giuong_moi) {
                    $stmt_time = $pdo->prepare("
                        SELECT ThoiGianNhanGiuong 
                        FROM phan_giuong 
                        WHERE MaGiuong = ? AND TrangThai = 'DANG_SU_DUNG' 
                        ORDER BY MaPhanGiuong DESC LIMIT 1
                    ");
                    $stmt_time->execute([$ma_giuong_cu]);
                    $thoi_gian_nhan_cu = $stmt_time->fetchColumn();

                    if ($thoi_gian_nhan_cu && strtotime($thoi_gian_chuyen) <= strtotime($thoi_gian_nhan_cu)) {
                        $thoi_gian_chuyen = date('Y-m-d H:i:s');
                        if (strtotime($thoi_gian_chuyen) <= strtotime($thoi_gian_nhan_cu)) {
                            $thoi_gian_chuyen = date('Y-m-d H:i:s', strtotime($thoi_gian_nhan_cu) + 1);
                        }
                    }

                    $pdo->prepare("UPDATE giuong SET TrangThai = 'VỆ SINH' WHERE MaGiuong = ?")
                        ->execute([$ma_giuong_cu]);

                    $pdo->prepare("
                        UPDATE phan_giuong 
                        SET TrangThai = 'DA_TRA', 
                            ThoiGianTraGiuong = ?,
                            NguoiTraGiuong = ?,
                            UpdatedAt = NOW()
                        WHERE MaGiuong = ? AND TrangThai = 'DANG_SU_DUNG'
                    ")->execute([$thoi_gian_chuyen, $ma_tai_khoan, $ma_giuong_cu]);
                }

                // Kiểm tra và điều chỉnh thời gian nếu giường mới có lịch sử trùng lặp
                $stmt_last_new = $pdo->prepare("
                    SELECT ThoiGianTraGiuong 
                    FROM phan_giuong 
                    WHERE MaGiuong = ? AND ThoiGianTraGiuong IS NOT NULL 
                    ORDER BY MaPhanGiuong DESC LIMIT 1
                ");
                $stmt_last_new->execute([$ma_giuong_moi]);
                $last_tra_new = $stmt_last_new->fetchColumn();
                
                if ($last_tra_new && strtotime($thoi_gian_chuyen) <= strtotime($last_tra_new)) {
                    $thoi_gian_chuyen = date('Y-m-d H:i:s', strtotime($last_tra_new) + 1);
                }

                // Đóng bất kỳ bản ghi nào đang mở trên giường mới
                $pdo->prepare("
                    UPDATE phan_giuong 
                    SET TrangThai = 'DA_TRA', 
                        ThoiGianTraGiuong = ?,
                        NguoiTraGiuong = ?,
                        UpdatedAt = NOW()
                    WHERE MaGiuong = ? AND TrangThai = 'DANG_SU_DUNG'
                ")->execute([$thoi_gian_chuyen, $ma_tai_khoan, $ma_giuong_moi]);

                $pdo->prepare("UPDATE giuong SET TrangThai = 'DANG_DIEU_TRI' WHERE MaGiuong = ?")
                    ->execute([$ma_giuong_moi]);

                $ghi_chu_pg = "Chuyển giường từ G$ma_giuong_cu → G$ma_giuong_moi. Lý do: $ly_do";
                if (!empty($ghi_chu)) $ghi_chu_pg .= ". Ghi chú: $ghi_chu";

                $pdo->prepare("
                    INSERT INTO phan_giuong 
                        (MaTiepNhan, MaBenhNhan, MaGiuong, ThoiGianNhanGiuong, TrangThai, NguoiThucHien, GhiChu)
                    VALUES (?, ?, ?, ?, 'DANG_SU_DUNG', ?, ?)
                ")->execute([$ma_tiep_nhan, $ma_benh_nhan, $ma_giuong_moi, $thoi_gian_chuyen, $ma_tai_khoan, $ghi_chu_pg]);

                // 🔧 SỬA: Cập nhật BenhNhanDangNoiTru để đồng bộ với sơ đồ giường bệnh
                if ($ma_khoa_moi > 0) {
                    $pdo->prepare("
                        UPDATE tiep_nhan_noi_tru 
                        SET MaKhoa = ?, 
                            BenhNhanDangNoiTru = ?,
                            GhiChu = CONCAT(IFNULL(GhiChu, ''), '\n', ?)
                        WHERE MaTiepNhan = ?
                    ")->execute([$ma_khoa_moi, $ma_giuong_moi, $ghi_chu_pg, $ma_tiep_nhan]);
                } else {
                    $pdo->prepare("
                        UPDATE tiep_nhan_noi_tru 
                        SET BenhNhanDangNoiTru = ?,
                            GhiChu = CONCAT(IFNULL(GhiChu, ''), '\n', ?)
                        WHERE MaTiepNhan = ?
                    ")->execute([$ma_giuong_moi, $ghi_chu_pg, $ma_tiep_nhan]);
                }

                try {
                    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                    $pdo->prepare("
                        INSERT INTO nhat_ky_truy_cap (ThoiGian, NguoiDung, HanhDong, DoiTuong, IP, TrangThai)
                        VALUES (NOW(), ?, 'chuyen_giuong', ?, ?, 'success')
                    ")->execute([$ho_ten_nv, "BN #$ma_benh_nhan: G$ma_giuong_cu → G$ma_giuong_moi", $ip]);
                } catch (Exception $e) { }

                $pdo->commit();
                $_SESSION['flash_message'] = "Đã chuyển giường thành công!";
                header("Location: chuyengiuong.php");
                exit;

            } catch (PDOException $e) {
                $pdo->rollBack();
                $error_message = "Lỗi khi chuyển giường: " . $e->getMessage();
            }
        }
    }
}

// ==================== LẤY DỮ LIỆU ====================
try {
    // Tạo điều kiện lọc khoa chung
    $where_khoa_list = '';
    $params_khoa = [];
    if ($filter_khoa > 0) {
        $where_khoa_list = " AND k.MaKhoa = ? ";
        $params_khoa[] = $filter_khoa;
    } elseif (!$is_admin && !empty($allowed_khoa)) {
        $list = implode(',', array_map('intval', $allowed_khoa));
        $where_khoa_list = " AND k.MaKhoa IN ($list) ";
    }

    // 1. Danh sách khoa (dùng cho sidebar)
    $sql_khoa = "SELECT k.MaKhoa, k.TenKhoa,
                        (SELECT COUNT(DISTINCT tn.MaBenhNhan)
                         FROM tiep_nhan_noi_tru tn
                         JOIN giuong g2 ON tn.BenhNhanDangNoiTru = g2.MaGiuong
                         JOIN phong p2 ON g2.MaPhong = p2.MaPhong
                         WHERE p2.MaKhoa = k.MaKhoa
                           AND tn.TrangThai = 'DANG_DIEU_TRI') AS SoBenhNhan
                 FROM khoa k 
                 WHERE k.TrangThai = 'HOAT_DONG' $where_khoa_list
                 ORDER BY k.TenKhoa";
    $stmt = $pdo->prepare($sql_khoa);
    $stmt->execute($params_khoa);
    $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Danh sách buồng (dùng cho sidebar)
    $sql_phong = "SELECT p.MaPhong, p.TenPhong, p.SoPhong, k.TenKhoa, k.MaKhoa,
                         (SELECT COUNT(*) FROM giuong g WHERE g.MaPhong = p.MaPhong AND g.TrangThai = 'TRONG') AS SoGiuongTrong
                  FROM phong p
                  LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa
                  WHERE p.TrangThai = 'HOAT_DONG' $where_khoa_list
                  ORDER BY p.TenPhong";
    $stmt = $pdo->prepare($sql_phong);
    $stmt->execute($params_khoa);
    $ds_phong = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy TẤT CẢ buồng cho dropdown
    $sql_phong_all = "SELECT p.MaPhong, p.TenPhong, p.SoPhong, k.TenKhoa, k.MaKhoa,
                             (SELECT COUNT(*) FROM giuong g WHERE g.MaPhong = p.MaPhong AND g.TrangThai = 'TRONG') AS SoGiuongTrong
                      FROM phong p
                      LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa
                      WHERE p.TrangThai = 'HOAT_DONG'
                      ORDER BY p.TenPhong";
    $ds_phong_all = $pdo->query($sql_phong_all)->fetchAll(PDO::FETCH_ASSOC);

    // Lấy TẤT CẢ khoa cho dropdown
    $ds_khoa_all = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY TenKhoa")->fetchAll(PDO::FETCH_ASSOC);

    $where_khoa_bn = '';
    if ($filter_khoa > 0) {
        $where_khoa_bn = " AND k.MaKhoa = " . intval($filter_khoa);
    } elseif (!$is_admin && !empty($allowed_khoa)) {
        $list = implode(',', array_map('intval', $allowed_khoa));
        $where_khoa_bn = " AND k.MaKhoa IN ($list) ";
    }

    // Đếm tổng bệnh nhân nội trú
    $sql_bn_count = "SELECT COUNT(DISTINCT tn.MaBenhNhan) FROM tiep_nhan_noi_tru tn
                     JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
                     JOIN phong p ON g.MaPhong = p.MaPhong
                     JOIN khoa k ON p.MaKhoa = k.MaKhoa
                     WHERE tn.TrangThai = 'DANG_DIEU_TRI' $where_khoa_bn";
    $tong_benh_nhan = (int)$pdo->query($sql_bn_count)->fetchColumn();

    $sql_g_count = "SELECT COUNT(*) FROM giuong g
                    JOIN phong p ON g.MaPhong = p.MaPhong
                    JOIN khoa k ON p.MaKhoa = k.MaKhoa
                    WHERE g.TrangThai = 'TRONG' $where_khoa_bn";
    $tong_giuong_trong = (int)$pdo->query($sql_g_count)->fetchColumn();

    $chuyen_hom_nay = 0;
    try {
        $stmt = $pdo->query("
            SELECT COUNT(*) FROM nhat_ky_truy_cap 
            WHERE HanhDong IN ('chuyen_giuong', 'chuyen_khoa_cho_giuong') AND DATE(ThoiGian) = CURDATE()
        ");
        $chuyen_hom_nay = (int)$stmt->fetchColumn();
    } catch (Exception $e) { $chuyen_hom_nay = 0; }
    $thoi_gian_tb = 0;

    // Lấy bệnh nhân qua bảng tiep_nhan_noi_tru
    $where_bn = [
        "tn.TrangThai = 'DANG_DIEU_TRI'"
    ];
    $params_bn = [];

    if ($filter_khoa > 0) {
        $where_bn[] = "k.MaKhoa = ?";
        $params_bn[] = $filter_khoa;
    } elseif (!$is_admin && !empty($allowed_khoa)) {
        $list = implode(',', array_map('intval', $allowed_khoa));
        $where_bn[] = "k.MaKhoa IN ($list)";
    }
    if ($filter_phong > 0) {
        $where_bn[] = "p.MaPhong = ?";
        $params_bn[] = $filter_phong;
    }
    $where_bn_sql = implode(' AND ', $where_bn);

    $sql_benh_nhan = "SELECT tn.MaTiepNhan, tn.MaBenhNhan, g.MaGiuong, 
                             COALESCE(
                                 (SELECT MAX(ThoiGianNhanGiuong) FROM phan_giuong pg WHERE pg.MaGiuong = g.MaGiuong AND pg.TrangThai = 'DANG_SU_DUNG'),
                                 tn.NgayGioTiepNhan
                             ) AS ThoiGianNhanGiuong,
                             tn.ChanDoanSoBo, tn.BacSiTiepNhan, tn.MaKhoa,
                             bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.MaHoSo,
                             g.MaGiuong, p.TenPhong, p.MaPhong, k.TenKhoa, k.MaKhoa
                      FROM tiep_nhan_noi_tru tn
                      JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
                      JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
                      JOIN phong p ON g.MaPhong = p.MaPhong
                      JOIN khoa k ON p.MaKhoa = k.MaKhoa
                      WHERE $where_bn_sql
                      ORDER BY ThoiGianNhanGiuong DESC";
    $stmt = $pdo->prepare($sql_benh_nhan);
    $stmt->execute($params_bn);
    $ds_benh_nhan = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Lấy TẤT CẢ giường trống
    $sql_giuong_trong = "SELECT g.MaGiuong, p.TenPhong, p.MaPhong, k.TenKhoa, k.MaKhoa
                         FROM giuong g
                         JOIN phong p ON g.MaPhong = p.MaPhong
                         JOIN khoa k ON p.MaKhoa = k.MaKhoa
                         WHERE g.TrangThai = 'TRONG'
                         ORDER BY k.TenKhoa, p.TenPhong, g.MaGiuong";
    $ds_giuong_trong = $pdo->query($sql_giuong_trong)->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// ==================== XỬ LÝ IN DANH SÁCH ====================
if (isset($_GET['action']) && $_GET['action'] == 'print_list') {
    $ten_bv = 'BỆNH VIỆN ĐA KHOA TRUNG ƯƠNG';
    $ten_khoa_in = 'Tất cả khoa';
    if ($filter_khoa > 0) {
        foreach ($ds_khoa_all as $k) {
            if ($k['MaKhoa'] == $filter_khoa) { $ten_khoa_in = $k['TenKhoa']; break; }
        }
    }
    $ten_phong_in = '';
    if ($filter_phong > 0) {
        foreach ($ds_phong_all as $p) {
            if ($p['MaPhong'] == $filter_phong) { $ten_phong_in = ' - ' . $p['TenPhong']; break; }
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <title>Danh sách bệnh nhân nội trú - Chuyển giường</title>
        <style>
            body { font-family: 'Times New Roman', serif; font-size: 14px; color: #000; margin: 20px; }
            .header { text-align: center; margin-bottom: 20px; }
            .header h2 { font-size: 18px; margin: 0; text-transform: uppercase; }
            .header h1 { font-size: 22px; margin: 5px 0; }
            .header p { margin: 3px 0; font-size: 14px; }
            table { width: 100%; border-collapse: collapse; margin-top: 15px; }
            th, td { border: 1px solid #000; padding: 6px 8px; text-align: left; vertical-align: middle; }
            th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
            .text-center { text-align: center; }
            .footer { margin-top: 30px; display: flex; justify-content: space-between; }
            .footer div { text-align: center; width: 30%; }
            .sign-space { height: 70px; }
            .print-btn { text-align: center; margin-bottom: 20px; }
            @media print {
                .print-btn { display: none; }
                body { margin: 0; }
                @page { size: landscape; }
            }
        </style>
    </head>
    <body>
        <div class="print-btn">
            <button onclick="window.print()">In danh sách</button>
        </div>
        <div class="header">
            <h2><?php echo $ten_bv; ?></h2>
            <h1>DANH SÁCH BỆNH NHÂN NỘI TRÚ - CHUYỂN GIƯỜNG</h1>
            <p>Khoa: <strong><?php echo htmlspecialchars($ten_khoa_in); ?></strong><?php echo htmlspecialchars($ten_phong_in); ?></p>
            <p>Ngày in: <?php echo date('d/m/Y H:i'); ?> - Người in: <?php echo htmlspecialchars($ho_ten_nv); ?></p>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Mã HS</th>
                    <th>Họ và tên</th>
                    <th>Ngày sinh</th>
                    <th>Giới tính</th>
                    <th>Khoa</th>
                    <th>Buồng</th>
                    <th>Giường</th>
                    <th>Bác sĩ ĐT</th>
                    <th>Ngày vào</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ds_benh_nhan)): ?>
                    <tr><td colspan="10" class="text-center">Không có dữ liệu bệnh nhân nội trú.</td></tr>
                <?php else: ?>
                    <?php foreach ($ds_benh_nhan as $index => $bn): ?>
                        <tr>
                            <td class="text-center"><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($bn['MaHoSo']); ?></td>
                            <td><?php echo htmlspecialchars($bn['HoTen']); ?></td>
                            <td class="text-center"><?php echo date('d/m/Y', strtotime($bn['NgaySinh'])); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($bn['GioiTinh']); ?></td>
                            <td><?php echo htmlspecialchars($bn['TenKhoa']); ?></td>
                            <td><?php echo htmlspecialchars($bn['TenPhong']); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($bn['MaGiuong']); ?></td>
                            <td><?php echo htmlspecialchars($bn['BacSiTiepNhan']); ?></td>
                            <td class="text-center"><?php echo date('d/m/Y', strtotime($bn['ThoiGianNhanGiuong'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer">
            <div>
                <p><strong>Người lập biểu</strong></p>
                <p class="sign-space"></p>
            </div>
            <div>
                <p><strong>Trưởng khoa</strong></p>
                <p class="sign-space"></p>
            </div>
            <div>
                <p><strong>Giám đốc</strong></p>
                <p class="sign-space"></p>
            </div>
        </div>
        <script>window.addEventListener('load', function() { window.print(); });</script>
    </body>
    </html>
    <?php
    exit;
}

// ==================== HÀM HỖ TRỢ ====================
function tinhTuoi($ns) {
    if (empty($ns) || $ns === '0000-00-00') return 'N/A';
    
    $birth = new DateTime($ns);
    $today = new DateTime('today');
    $diff  = $birth->diff($today);

    if ($diff->y >= 1) {
        return $diff->y . ' tuổi';
    }
    if ($diff->m >= 1) {
        return $diff->m . ' tháng';
    }
    return $diff->d . ' ngày';
}

function tinhSoNgay($ngay_vao) {
    if (empty($ngay_vao)) return 0;
    return (new DateTime($ngay_vao))->diff(new DateTime('today'))->days;
}

function getInitials($name) {
    $name = trim($name);
    if ($name === '') return 'NA';
    $words = explode(' ', $name);
    if (count($words) >= 2) {
        return mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr(end($words), 0, 1, 'UTF-8');
    }
    return mb_substr($name, 0, 2, 'UTF-8');
}

$ma_benh_nhan_chon = isset($_GET['MaBenhNhan']) ? intval($_GET['MaBenhNhan']) : 0;
$benh_nhan_chon = null;
if ($ma_benh_nhan_chon > 0) {
    foreach ($ds_benh_nhan as $bn) {
        if ($bn['MaBenhNhan'] == $ma_benh_nhan_chon) { $benh_nhan_chon = $bn; break; }
    }
}
if (!$benh_nhan_chon && !empty($ds_benh_nhan)) {
    $benh_nhan_chon = $ds_benh_nhan[0];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chuyển giường — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/chuyengiuong.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .sidebar .tree li.filter-item { cursor: pointer; transition: background 0.12s; }
  .sidebar .tree li.filter-item:hover { background: #f0f6fc; }
  .sidebar .tree li.filter-item.active { background: #e1effa; color: #0067c0; font-weight: 600; }
  .sidebar .tree li.filter-item .count-warn { background: #fef4e5; color: #a86b00; }
  .filter-status-banner {
    display: flex; align-items: center; gap: 8px;
    padding: 8px 14px; background: #e3f0fb; border: 1px solid #b3d4f0;
    border-radius: 6px; margin-bottom: 12px; font-size: 13px; color: #0067c0;
  }
  .filter-status-banner a { margin-left: auto; color: #c42b1c; text-decoration: none; font-size: 12px; }

  #select-dept:disabled {
    background: #f3f3f3;
    color: #444;
    cursor: not-allowed;
  }
  .sidebar .tree li.filter-item.static {
    cursor: default;
    pointer-events: none;
  }
</style>
</head>
<body>

<div class="window">

  <header class="titlebar">
    <div class="tb-left">
      <div class="app-icon">H</div>
      <span class="app-title">Hệ thống Quản lý Giường bệnh</span>
      <span class="app-sub">— Bệnh viện Đa khoa Trung ương</span>
    </div>
    <div class="tb-right">
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <div id="menu-placeholder"></div>

  <div class="toolbar">
    <button class="tbtn" onclick="window.open('chuyengiuong.php?action=print_list&MaKhoa=<?php echo $filter_khoa; ?>&MaPhong=<?php echo $filter_phong; ?>', '_blank');">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      In danh sách
    </button>
    <div class="tsep"></div>
    <button class="tbtn" onclick="window.location.href='chuyengiuong.php'">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Làm mới
    </button>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree">
          <?php if ($is_admin): ?>
            <li class="filter-item <?php echo ($filter_khoa == 0) ? 'active' : ''; ?>"
                onclick="window.location.href='chuyengiuong.php<?php echo $filter_phong ? '?MaPhong='.$filter_phong : ''; ?>'">
              <span>Tất cả khoa</span>
              <span class="count"><?php 
                $tong_bn_all = 0;
                foreach ($ds_khoa as $k) $tong_bn_all += (int)$k['SoBenhNhan'];
                echo $tong_bn_all;
              ?></span>
            </li>
          <?php endif; ?>
          
          <?php foreach ($ds_khoa as $khoa): ?>
            <li class="filter-item <?php echo ($filter_khoa == $khoa['MaKhoa']) ? 'active' : ''; ?> <?php echo !$is_admin ? 'static' : ''; ?>"
                <?php if ($is_admin): ?>onclick="window.location.href='chuyengiuong.php?MaKhoa=<?php echo $khoa['MaKhoa']; ?>'"<?php endif; ?>>
              <span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span>
              <span class="count <?php echo $khoa['SoBenhNhan'] > 0 ? 'count-warn' : ''; ?>">
                <?php echo $khoa['SoBenhNhan']; ?>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Buồng bệnh</div>
        <ul class="tree">
          <?php if ($is_admin): ?>
            <li class="filter-item <?php echo ($filter_phong == 0) ? 'active' : ''; ?>"
                onclick="window.location.href='chuyengiuong.php<?php echo $filter_khoa ? '?MaKhoa='.$filter_khoa : ''; ?>'">
              <span>Tất cả buồng</span>
            </li>
          <?php endif; ?>
          
          <?php foreach ($ds_phong as $phong): ?>
            <li class="filter-item <?php echo ($filter_phong == $phong['MaPhong']) ? 'active' : ''; ?>"
                onclick="window.location.href='chuyengiuong.php?<?php echo $filter_khoa ? 'MaKhoa='.$filter_khoa.'&' : ''; ?>MaPhong=<?php echo $phong['MaPhong']; ?>'">
              <span><?php echo htmlspecialchars($phong['TenPhong']); ?></span>
              <?php if ($phong['SoGiuongTrong'] > 0): ?>
                <span class="count" style="background:#e3f4e3;color:#0b6a0b;"><?php echo $phong['SoGiuongTrong']; ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích</div>
        <div class="legend-item"><span class="swatch sw-empty"></span><span>Giường trống</span></div>
        <div class="legend-item"><span class="swatch sw-occupied"></span><span>Đang có BN</span></div>
        <div class="legend-item"><span class="swatch sw-cleaning"></span><span>Vệ sinh</span></div>
        <div class="legend-item"><span class="swatch sw-maintenance"></span><span>Bảo trì</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Chuyển giường bệnh nhân</div>
          <div class="page-subtitle">
            <?php if ($is_admin): ?>
              Chuyển giường nội khoa hoặc chuyển khoa / chuyển buồng
            <?php else: ?>
              Khoa <?php echo htmlspecialchars($user_ten_khoa); ?> · Chuyển giường nội khoa hoặc chuyển khoa / chuyển buồng
            <?php endif; ?>
            · <span id="page-mode-label">Chế độ: Chuyển giường nội khoa</span>
          </div>
        </div>
        <div class="head-tools">
          <button class="icon-action" title="Xem hướng dẫn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </button>
        </div>
      </div>

      <?php if (!empty($_SESSION['flash_message'])): ?>
        <div style="margin-bottom:16px;padding:12px 16px;font-size:13px;border-radius:6px;color:#0b6a0b;background:#e3f4e3;border:1px solid #c8e6c8;">
          ✅ <?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($error_message)): ?>
        <div style="margin-bottom:16px;padding:12px 16px;font-size:13px;border-radius:6px;color:#a8231a;background:#fde7e5;border:1px solid #f5d5d2;">
          ⚠️ <?php echo htmlspecialchars($error_message); ?>
        </div>
      <?php endif; ?>

      <?php if (!$co_quyen_sua): ?>
        <div style="margin-bottom:16px;padding:12px 16px;font-size:13px;border-radius:6px;color:#a86b00;background:#fef4e5;border:1px solid #f5d9a5;">
          ℹ️ Bạn chỉ có quyền <strong>xem</strong> chức năng này. Không thể thực hiện chuyển giường.
        </div>
      <?php endif; ?>

      <?php if ($filter_khoa > 0 || $filter_phong > 0): ?>
        <div class="filter-status-banner">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
          </svg>
          <span>
            Đang lọc:
            <?php 
              if ($filter_khoa > 0) {
                foreach ($ds_khoa as $k) {
                  if ($k['MaKhoa'] == $filter_khoa) { echo '<strong>' . htmlspecialchars($k['TenKhoa']) . '</strong>'; break; }
                }
              } else echo 'Tất cả khoa';
              if ($filter_phong > 0) {
                foreach ($ds_phong as $p) {
                  if ($p['MaPhong'] == $filter_phong) { echo ' · <strong>' . htmlspecialchars($p['TenPhong']) . '</strong>'; break; }
                }
              }
            ?>
          </span>
          <?php if ($is_admin): ?>
            <a href="chuyengiuong.php">✕ Xóa lọc</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat patients">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Bệnh nhân nội trú</div>
            <div class="val"><?php echo $tong_benh_nhan; ?></div>
            <div class="sub"><?php echo $filter_khoa > 0 ? 'Trong khoa đã lọc' : 'Đang điều trị toàn viện'; ?></div>
          </div>
        </div>
        <div class="stat available">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Giường trống</div>
            <div class="val"><?php echo $tong_giuong_trong; ?></div>
            <div class="sub">Có thể chuyển đến</div>
          </div>
        </div>
        <div class="stat today">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Chuyển hôm nay</div>
            <div class="val"><?php echo $chuyen_hom_nay; ?></div>
            <div class="sub">Ghi nhận từ nhật ký</div>
          </div>
        </div>
        <div class="stat duration">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Thời gian TB</div>
            <div class="val"><?php echo $thoi_gian_tb; ?> <small>phút</small></div>
            <div class="sub">Chưa có dữ liệu log</div>
          </div>
        </div>
      </div>

      <div class="mode-selector">
        <div class="mode-label">Chọn loại chuyển:</div>
        <div class="mode-tabs">
          <button type="button" class="mode-tab active" data-mode="internal">
            <div class="mode-tab-icon internal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg></div>
            <div class="mode-tab-content">
              <div class="mode-tab-title">Chuyển giường nội khoa</div>
              <div class="mode-tab-desc">Trong cùng khoa · Không đổi bác sĩ · Nhanh</div>
            </div>
            <div class="mode-tab-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg></div>
          </button>
          <button type="button" class="mode-tab" data-mode="external">
            <div class="mode-tab-icon external"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>
            <div class="mode-tab-content">
              <div class="mode-tab-title">Chuyển khoa / Chuyển buồng</div>
              <div class="mode-tab-desc">Khác khoa · Đưa vào danh sách chờ giường</div>
            </div>
            <div class="mode-tab-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg></div>
          </button>
        </div>
      </div>

      <div class="split-layout">

        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3>Bệnh nhân nội trú</h3>
              <span class="badge-count"><?php echo count($ds_benh_nhan); ?></span>
            </div>
            <div class="search-box-mini">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              <input type="text" id="search-bn" placeholder="Tìm bệnh nhân...">
            </div>
          </div>

          <div class="patient-waiting-list">
            <?php if (empty($ds_benh_nhan)): ?>
                <p style="padding: 20px; text-align: center; color: #666;">
                  Không có bệnh nhân nội trú<?php echo $filter_khoa > 0 ? ' trong khoa đã lọc' : ''; ?>.
                </p>
            <?php else: ?>
                <?php foreach ($ds_benh_nhan as $bn): 
                    $tuoi = tinhTuoi($bn['NgaySinh']);
                    $so_ngay = tinhSoNgay($bn['ThoiGianNhanGiuong']);
                    $initials = getInitials($bn['HoTen']);
                    $is_selected = ($benh_nhan_chon && $benh_nhan_chon['MaBenhNhan'] == $bn['MaBenhNhan']);
                ?>
                <div class="waiting-item occupied-item <?php echo $is_selected ? 'selected' : ''; ?>"
                     data-ma-tiep-nhan="<?php echo $bn['MaTiepNhan']; ?>"
                     data-ma-benh-nhan="<?php echo $bn['MaBenhNhan']; ?>"
                     data-ho-ten="<?php echo htmlspecialchars($bn['HoTen']); ?>"
                     data-ma-ho-so="<?php echo htmlspecialchars($bn['MaHoSo']); ?>"
                     data-ma-giuong="<?php echo $bn['MaGiuong']; ?>"
                     data-ten-phong="<?php echo htmlspecialchars($bn['TenPhong']); ?>"
                     data-ten-khoa="<?php echo htmlspecialchars($bn['TenKhoa']); ?>"
                     data-ma-khoa="<?php echo $bn['MaKhoa']; ?>"
                     data-ngay-vao="<?php echo $bn['ThoiGianNhanGiuong']; ?>"
                     data-ngay-sinh="<?php echo $bn['NgaySinh']; ?>"
                     data-gioi-tinh="<?php echo htmlspecialchars($bn['GioiTinh']); ?>"
                     data-tuoi="<?php echo $tuoi; ?>"
                     data-so-ngay="<?php echo $so_ngay; ?>">
                  <div class="waiting-avatar occupied"><?php echo $initials; ?></div>
                  <div class="waiting-info">
                    <div class="waiting-name"><?php echo htmlspecialchars($bn['HoTen']); ?></div>
                    <div class="waiting-meta"><?php echo htmlspecialchars($bn['GioiTinh']); ?> · <?php echo $tuoi; ?> · HS <?php echo htmlspecialchars($bn['MaHoSo']); ?></div>
                    <div class="waiting-tags">
                      <span class="tag-bed">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="10" height="10"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/></svg>
                        <?php echo htmlspecialchars($bn['MaGiuong']); ?> · <?php echo htmlspecialchars($bn['TenPhong']); ?>
                      </span>
                      <span class="tag-dept-sm"><?php echo htmlspecialchars($bn['TenKhoa']); ?></span>
                    </div>
                  </div>
                  <div class="waiting-days"><?php echo $so_ngay; ?> ngày</div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel" id="form-chuyengiuong">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3 id="form-title">Thông tin chuyển giường nội khoa</h3>
            </div>
            <span class="panel-badge" id="badge-ma-bn"><?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['MaHoSo']) : 'Chưa chọn'; ?></span>
          </div>

          <form class="panel-body" method="POST" action="chuyengiuong.php">
            <input type="hidden" name="ma_tiep_nhan" id="input-ma-tiep-nhan" value="<?php echo $benh_nhan_chon ? $benh_nhan_chon['MaTiepNhan'] : ''; ?>">
            <input type="hidden" name="ma_benh_nhan" id="input-ma-benh-nhan" value="<?php echo $benh_nhan_chon ? $benh_nhan_chon['MaBenhNhan'] : ''; ?>">
            <input type="hidden" name="ma_giuong_cu" id="input-ma-giuong-cu" value="<?php echo $benh_nhan_chon ? $benh_nhan_chon['MaGiuong'] : ''; ?>">
            <input type="hidden" name="loai_chuyen" id="input-loai-chuyen" value="internal">
            <input type="hidden" name="ma_khoa_moi" id="input-ma-khoa-moi" value="">
            <input type="hidden" name="ma_khoa_bn" id="input-ma-khoa-bn" value="<?php echo $benh_nhan_chon ? $benh_nhan_chon['MaKhoa'] : $khoa_tai_khoan; ?>">

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              Thông tin bệnh nhân
            </div>

            <div class="form-row">
              <div class="form-group"><label>Mã bệnh nhân</label><input type="text" id="input-ma-bn" value="<?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['MaHoSo']) : ''; ?>" disabled></div>
              <div class="form-group"><label>Họ và tên</label><input type="text" id="input-ho-ten" value="<?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['HoTen']) : ''; ?>" disabled></div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Ngày sinh</label>
                <input type="text" id="input-ngay-sinh" 
                       value="<?php echo $benh_nhan_chon ? date('d/m/Y', strtotime($benh_nhan_chon['NgaySinh'])) . ' (' . tinhTuoi($benh_nhan_chon['NgaySinh']) . ')' : ''; ?>" 
                       disabled>
              </div>
              <div class="form-group">
                <label>Giới tính</label>
                <input type="text" id="input-gioi-tinh" value="<?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['GioiTinh']) : ''; ?>" disabled>
              </div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/></svg>
              Vị trí hiện tại
            </div>

            <div class="current-bed-card">
              <div class="current-bed-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/></svg></div>
              <div class="current-bed-info">
                <div class="current-bed-code" id="current-bed-code"><?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['MaGiuong']) : '---'; ?></div>
                <div class="current-bed-meta" id="current-bed-meta">
                  <strong><?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['TenPhong']) : '---'; ?></strong> · <?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['TenKhoa']) : '---'; ?>
                </div>
              </div>
              <div class="current-bed-days">
                <div class="days-label">Đã nằm</div>
                <div class="days-value" id="days-value"><?php echo $benh_nhan_chon ? tinhSoNgay($benh_nhan_chon['ThoiGianNhanGiuong']) : '0'; ?></div>
                <div class="days-unit">ngày</div>
              </div>
            </div>

            <div class="transfer-arrow">
              <div class="arrow-line"></div>
              <div class="arrow-icon" id="arrow-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg></div>
              <div class="arrow-line"></div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14"/><polyline points="19 12 12 19 5 12"/></svg>
              Vị trí đích
            </div>

            <div class="form-row" id="row-dept-dest">
              <div class="form-group">
                <label>Khoa đích <span class="req">*</span></label>
                <select id="select-dept" onchange="onKhoaChange(this.value)">
                  <?php foreach ($ds_khoa_all as $khoa): ?>
                    <option value="<?php echo $khoa['MaKhoa']; ?>"><?php echo htmlspecialchars($khoa['TenKhoa']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-row" id="row-room-dest">
              <div class="form-group">
                <label>Buồng đích <span class="req">*</span></label>
                <select id="select-room-internal" onchange="onPhongChange(this.value)">
                  <option value="0">-- Tất cả buồng --</option>
                </select>
              </div>
            </div>

            <div class="form-group" id="row-bed-picker">
              <label>Chọn giường trống <span class="req">*</span></label>
              <div class="bed-picker" id="bed-picker">
                <p style="padding: 10px; color: #666;">Đang tải danh sách giường...</p>
              </div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
              Thông tin chuyển
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Thời gian chuyển <span class="req">*</span></label>
                <input type="datetime-local" name="thoi_gian_chuyen" 
                       value="<?php echo date('Y-m-d\TH:i:s'); ?>" step="1">
              </div>
              <div class="form-group">
                <label>Người thực hiện</label>
                <input type="text" value="<?php echo htmlspecialchars($ho_ten_nv); ?>" disabled>
              </div>
            </div>

            <div class="form-group">
              <label>Lý do chuyển <span class="req">*</span></label>
              <select name="ly_do" id="select-reason">
                <option value="">-- Chọn lý do --</option>
                <optgroup label="Chuyển giường nội khoa">
                  <option data-mode="internal" selected>Sắp xếp lại theo mức độ bệnh lý</option>
                  <option data-mode="internal">Bệnh nhân yêu cầu đổi giường</option>
                  <option data-mode="internal">Giường cũ có sự cố kỹ thuật</option>
                </optgroup>
                <optgroup label="Chuyển khoa">
                  <option data-mode="external">Bệnh tình chuyển nặng</option>
                  <option data-mode="external">Cần chuyên khoa khác can thiệp</option>
                </optgroup>
                <optgroup label="Khác">
                  <option data-mode="both">Khác</option>
                </optgroup>
              </select>
            </div>

            <div class="form-group">
              <label>Ghi chú</label>
              <textarea rows="3" name="ghi_chu" placeholder="Nhập ghi chú thêm..."></textarea>
            </div>

            <div class="transfer-warning" id="warning-box">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <div id="warning-content"></div>
            </div>

            <?php if ($co_quyen_sua): ?>
            <div class="form-actions">
              <button type="button" class="btn btn-secondary" onclick="window.location.reload();">Hủy</button>
              <button type="submit" name="btn_submit" class="btn btn-primary" id="btn-submit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14">
                  <polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>
                </svg>
                <span id="btn-submit-text">Xác nhận chuyển giường</span>
              </button>
            </div>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">
      Chế độ: <strong id="status-mode">Chuyển giường nội khoa</strong> · Đang chọn: <strong id="status-ten-bn"><?php echo $benh_nhan_chon ? htmlspecialchars($benh_nhan_chon['HoTen']) : 'Chưa chọn'; ?></strong>
      <?php if (!$is_admin && $user_ten_khoa): ?>
        · Khoa: <strong><?php echo htmlspecialchars($user_ten_khoa); ?></strong>
      <?php endif; ?>
    </div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<script>
// ============================================================
// DỮ LIỆU TOÀN CỤC — NẠP TỪ PHP
// ============================================================
var ALL_BEDS = <?php
    $beds_json = [];
    foreach ($ds_giuong_trong as $g) {
        $beds_json[] = [
            'MaGiuong' => $g['MaGiuong'],
            'MaPhong'  => (int)$g['MaPhong'],
            'TenPhong' => $g['TenPhong'],
            'MaKhoa'   => (int)$g['MaKhoa'],
            'TenKhoa'  => $g['TenKhoa']
        ];
    }
    echo json_encode($beds_json, JSON_UNESCAPED_UNICODE);
?>;

var ALL_ROOMS = <?php
    $rooms_json = [];
    foreach ($ds_phong_all as $p) {
        $rooms_json[] = [
            'MaPhong'  => (int)$p['MaPhong'],
            'TenPhong' => $p['TenPhong'],
            'MaKhoa'   => (int)$p['MaKhoa'],
            'TenKhoa'  => $p['TenKhoa']
        ];
    }
    echo json_encode($rooms_json, JSON_UNESCAPED_UNICODE);
?>;

var ALL_DEPTS = <?php
    $depts_json = [];
    foreach ($ds_khoa_all as $k) {
        $depts_json[] = [
            'MaKhoa'  => (int)$k['MaKhoa'],
            'TenKhoa' => $k['TenKhoa']
        ];
    }
    echo json_encode($depts_json, JSON_UNESCAPED_UNICODE);
?>;

// ============================================================
// STATE
// ============================================================
var currentMode = 'internal';
var currentKhoaBn = document.getElementById('input-ma-khoa-bn').value;
var CO_QUYEN_SUA = <?php echo $co_quyen_sua ? 'true' : 'false'; ?>;

if (!currentKhoaBn && ALL_DEPTS.length > 0) {
    currentKhoaBn = ALL_DEPTS[0].MaKhoa;
}

// ============================================================
// LỌC DROPDOWN KHOA
// ============================================================
function restoreAllDeptOptions() {
  var selectDept = document.getElementById('select-dept');
  if (!selectDept) return;
  var currentVal = selectDept.value;
  selectDept.innerHTML = '';
  ALL_DEPTS.forEach(function (d) {
    var opt = document.createElement('option');
    opt.value = d.MaKhoa;
    opt.textContent = d.TenKhoa;
    selectDept.appendChild(opt);
  });
  if (currentVal) selectDept.value = currentVal;
}

function filterDeptOptions(maKhoa) {
  var selectDept = document.getElementById('select-dept');
  if (!selectDept) return;
  selectDept.innerHTML = '';
  var matched = false;
  ALL_DEPTS.forEach(function (d) {
    if (String(d.MaKhoa) === String(maKhoa)) {
      var opt = document.createElement('option');
      opt.value = d.MaKhoa;
      opt.textContent = d.TenKhoa;
      selectDept.appendChild(opt);
      matched = true;
    }
  });
  if (matched) selectDept.value = maKhoa;
}

// ============================================================
// LỌC DROPDOWN BUỒNG THEO KHOA
// ============================================================
function filterRoomsByKhoa(maKhoa, autoSelectFirst) {
  var selectRoom = document.getElementById('select-room-internal');
  if (!selectRoom) return;

  selectRoom.innerHTML = '';

  var optAll = document.createElement('option');
  optAll.value = '0';
  optAll.textContent = '-- Tất cả buồng --';
  selectRoom.appendChild(optAll);

  var roomsInKhoa = ALL_ROOMS.filter(function (r) {
    return maKhoa == 0 || String(r.MaKhoa) === String(maKhoa);
  });

  if (roomsInKhoa.length === 0) {
    var optEmpty = document.createElement('option');
    optEmpty.value = '0';
    optEmpty.textContent = '-- Không có buồng trong khoa này --';
    optEmpty.disabled = true;
    selectRoom.appendChild(optEmpty);
  } else {
    roomsInKhoa.forEach(function (r) {
      var opt = document.createElement('option');
      opt.value = r.MaPhong;
      opt.textContent = r.TenPhong + ' (' + r.TenKhoa + ')';
      opt.dataset.khoa = r.MaKhoa;
      selectRoom.appendChild(opt);
    });
  }

  if (autoSelectFirst && roomsInKhoa.length > 0) {
    selectRoom.value = roomsInKhoa[0].MaPhong;
  } else {
    selectRoom.value = '0';
  }
}

// ============================================================
// LỌC GIƯỜNG THEO KHOA + BUỒNG
// ============================================================
function renderBeds(maKhoa, maPhong) {
  var bedPicker = document.getElementById('bed-picker');
  if (!bedPicker) return;

  var beds = ALL_BEDS.filter(function (b) {
    var okKhoa = (maKhoa == 0 || String(b.MaKhoa) === String(maKhoa));
    var okPhong = (maPhong == 0 || String(b.MaPhong) === String(maPhong));
    return okKhoa && okPhong;
  });

  bedPicker.innerHTML = '';

  if (beds.length === 0) {
    bedPicker.innerHTML = '<p style="padding: 10px; color: #666;">Không có giường trống phù hợp.</p>';
    return;
  }

  beds.forEach(function (b, index) {
    var label = document.createElement('label');
    label.className = 'bed-option available' + (index === 0 ? ' selected' : '');
    label.dataset.maKhoa = b.MaKhoa;
    label.dataset.maPhong = b.MaPhong;

    var radio = document.createElement('input');
    radio.type = 'radio';
    radio.name = 'ma_giuong_moi';
    radio.value = b.MaGiuong;
    if (index === 0) radio.checked = true;
    label.appendChild(radio);

    var spanCode = document.createElement('span');
    spanCode.className = 'bed-code';
    spanCode.textContent = b.MaGiuong;
    label.appendChild(spanCode);

    var spanStatus = document.createElement('span');
    spanStatus.className = 'bed-status';
    spanStatus.textContent = b.TenPhong;
    label.appendChild(spanStatus);

    label.addEventListener('click', function (e) {
      document.querySelectorAll('.bed-option.available').forEach(function (o) { o.classList.remove('selected'); });
      label.classList.add('selected');
    });

    bedPicker.appendChild(label);
  });
}

// ============================================================
// HANDLERS
// ============================================================
function onKhoaChange(maKhoa) {
  document.getElementById('input-ma-khoa-moi').value = maKhoa;
  if (currentMode !== 'external') {
    filterRoomsByKhoa(maKhoa, false);
    renderBeds(maKhoa, 0);
  }
}

function onPhongChange(maPhong) {
  var maKhoa = document.getElementById('select-dept') ? document.getElementById('select-dept').value : 0;
  renderBeds(maKhoa, maPhong);
}

// ============================================================
// SWITCH MODE
// ============================================================
function switchMode(mode) {
  currentMode = mode;
  document.querySelectorAll('.mode-tab').forEach(function (t) {
    t.classList.toggle('active', t.dataset.mode === mode);
  });
  var isExternal = (mode === 'external');
  var inputLoai = document.getElementById('input-loai-chuyen');
  if (inputLoai) inputLoai.value = isExternal ? 'external' : 'internal';

  document.getElementById('form-title').textContent = isExternal ? 'Thông tin chuyển khoa / chuyển buồng' : 'Thông tin chuyển giường nội khoa';
  var bs = document.getElementById('btn-submit-text');
  if (bs) bs.textContent = isExternal ? 'Xác nhận chuyển khoa' : 'Xác nhận chuyển giường';
  document.getElementById('status-mode').textContent = isExternal ? 'Chuyển khoa / Chuyển buồng' : 'Chuyển giường nội khoa';
  document.getElementById('page-mode-label').textContent = isExternal ? 'Chế độ: Chuyển khoa / Chuyển buồng' : 'Chế độ: Chuyển giường nội khoa';

  document.getElementById('row-dept-dest').style.display = '';
  document.getElementById('row-room-dest').style.display = isExternal ? 'none' : '';
  var rowBedPicker = document.getElementById('row-bed-picker');
  if (rowBedPicker) rowBedPicker.style.display = isExternal ? 'none' : '';

  var selectDept = document.getElementById('select-dept');

  if (isExternal) {
    restoreAllDeptOptions();
    if (selectDept) {
      selectDept.disabled = false;
      var otherDept = ALL_DEPTS.find(function (d) { return String(d.MaKhoa) !== String(currentKhoaBn); });
      if (otherDept) selectDept.value = otherDept.MaKhoa;
      document.getElementById('input-ma-khoa-moi').value = selectDept.value;
    }
  } else {
    filterDeptOptions(currentKhoaBn);
    if (selectDept) {
      selectDept.disabled = true;
      document.getElementById('input-ma-khoa-moi').value = currentKhoaBn;
      filterRoomsByKhoa(currentKhoaBn, false);
      renderBeds(currentKhoaBn, 0);
    }
  }

  var form = document.getElementById('form-chuyengiuong');
  if (form) {
    form.classList.toggle('mode-external', isExternal);
    form.classList.toggle('mode-internal', !isExternal);
  }
  var arrow = document.getElementById('arrow-icon');
  if (arrow) arrow.style.background = isExternal ? 'linear-gradient(135deg, #ff6b6b, #c42b1c)' : 'linear-gradient(135deg, #4a9eff, #0078d4)';
  updateWarning(isExternal);
}

function updateWarning(isExternal) {
  var warning = document.getElementById('warning-box');
  var content = document.getElementById('warning-content');
  var ten_bn = document.getElementById('status-ten-bn').textContent;
  var ma_giuong_cu = document.getElementById('input-ma-giuong-cu').value;

  if (isExternal) {
    warning.classList.add('warning-strong');
    content.innerHTML = '<strong>Chú ý:</strong> Bạn đang <strong>chuyển bệnh nhân ' + ten_bn + ' sang khoa đích</strong> (không chọn giường tại bước này). Khi xác nhận:' +
      '<ul><li>Trả giường cũ (<strong>' + ma_giuong_cu + '</strong>) và chuyển sang trạng thái "Vệ sinh"</li>' +
      '<li>Chuyển hồ sơ sang <strong>khoa đích</strong> và đặt trạng thái <strong>Chờ phân giường</strong></li>' +
      '<li>Bệnh nhân sẽ nằm trong <strong>Danh sách chờ giường</strong> của khoa đích để gán giường</li></ul>';
  } else {
    warning.classList.remove('warning-strong');
    content.innerHTML = 'Khi xác nhận:' +
      '<ul><li>Đóng bản ghi phân giường cũ (giường <strong>' + ma_giuong_cu + '</strong>)</li>' +
      '<li>Tạo bản ghi phân giường mới cho giường đích</li>' +
      '<li>Đổi trạng thái giường cũ sang "Vệ sinh"</li>' +
      '<li>Đổi trạng thái giường mới sang "Đang điều trị"</li></ul>';
  }
}

// ============================================================
// CHỌN BỆNH NHÂN
// ============================================================
document.querySelectorAll('.occupied-item').forEach(function (item) {
  item.addEventListener('click', function () {
    document.querySelectorAll('.occupied-item').forEach(function (i) { i.classList.remove('selected'); });
    this.classList.add('selected');

    var maTiepNhan = this.getAttribute('data-ma-tiep-nhan');
    var maBenhNhan = this.getAttribute('data-ma-benh-nhan');
    var hoTen      = this.getAttribute('data-ho-ten');
    var maHoSo     = this.getAttribute('data-ma-ho-so');
    var maGiuong   = this.getAttribute('data-ma-giuong');
    var tenPhong   = this.getAttribute('data-ten-phong');
    var tenKhoa    = this.getAttribute('data-ten-khoa');
    var maKhoa     = this.getAttribute('data-ma-khoa');
    var ngaySinh   = this.getAttribute('data-ngay-sinh');
    var gioiTinh   = this.getAttribute('data-gioi-tinh');
    var tuoi       = this.getAttribute('data-tuoi');
    var soNgay     = this.getAttribute('data-so-ngay');

    document.getElementById('badge-ma-bn').textContent = maHoSo;
    document.getElementById('input-ma-tiep-nhan').value = maTiepNhan;
    document.getElementById('input-ma-benh-nhan').value = maBenhNhan;
    document.getElementById('input-ma-giuong-cu').value = maGiuong;
    document.getElementById('input-ma-bn').value = maHoSo;
    document.getElementById('input-ho-ten').value = hoTen;
    document.getElementById('input-ma-khoa-bn').value = maKhoa;
    currentKhoaBn = maKhoa;

    if (ngaySinh) {
      var parts = ngaySinh.split('-');
      var ngaySinhHienThi = parts[2] + '/' + parts[1] + '/' + parts[0] + ' (' + tuoi + ')';
      document.getElementById('input-ngay-sinh').value = ngaySinhHienThi;
    } else {
      document.getElementById('input-ngay-sinh').value = '';
    }
    document.getElementById('input-gioi-tinh').value = gioiTinh || '';

    document.getElementById('current-bed-code').textContent = maGiuong;
    document.getElementById('current-bed-meta').innerHTML = '<strong>' + tenPhong + '</strong> · ' + tenKhoa;
    document.getElementById('days-value').textContent = soNgay || '0';
    document.getElementById('status-ten-bn').textContent = hoTen;

    if (currentMode === 'internal') {
      filterDeptOptions(maKhoa);
      var selectDept = document.getElementById('select-dept');
      if (selectDept) selectDept.disabled = true;
      document.getElementById('input-ma-khoa-moi').value = maKhoa;
      filterRoomsByKhoa(maKhoa, false);
      renderBeds(maKhoa, 0);
    } else {
      restoreAllDeptOptions();
      var selectDept2 = document.getElementById('select-dept');
      if (selectDept2) {
        selectDept2.disabled = false;
        var otherDept = ALL_DEPTS.find(function (d) { return String(d.MaKhoa) !== String(maKhoa); });
        if (otherDept) selectDept2.value = otherDept.MaKhoa;
        document.getElementById('input-ma-khoa-moi').value = selectDept2.value;
      }
    }
    updateWarning(currentMode === 'external');
    showToast('Đã chọn: ' + hoTen);
  });
});

// Search bệnh nhân
var searchBn = document.getElementById('search-bn');
if (searchBn) {
  searchBn.addEventListener('input', function () {
    var kw = this.value.toLowerCase().trim();
    document.querySelectorAll('.occupied-item').forEach(function (item) {
      item.style.display = (kw === '' || item.textContent.toLowerCase().includes(kw)) ? '' : 'none';
    });
  });
}

function showToast(message) {
  var existing = document.querySelector('.toast-notification');
  if (existing) existing.remove();
  var toast = document.createElement('div');
  toast.className = 'toast-notification';
  toast.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg><span>' + message + '</span>';
  document.body.appendChild(toast);
  setTimeout(function () { toast.classList.add('show'); }, 10);
  setTimeout(function () { toast.classList.remove('show'); setTimeout(function () { toast.remove(); }, 300); }, 2200);
}

// Mode tabs
document.querySelectorAll('.mode-tab').forEach(function (tab) {
  tab.addEventListener('click', function () {
    switchMode(this.dataset.mode);
    var title = this.querySelector('.mode-tab-title');
    if (title) showToast('Đã chuyển sang chế độ: ' + title.textContent);
  });
});

// 🔧 ĐỒNG HỒ THỜI GIAN THỰC (#realtime-clock)
var clockEl = document.getElementById('realtime-clock');
if (clockEl) {
  function pad2(n) { return String(n).padStart(2, '0'); }
  function updateClock() {
    var now = new Date();
    clockEl.textContent =
      pad2(now.getDate()) + '/' +
      pad2(now.getMonth() + 1) + '/' +
      now.getFullYear() + ' ' +
      pad2(now.getHours()) + ':' +
      pad2(now.getMinutes()) + ':' +
      pad2(now.getSeconds());
  }
  updateClock();
  setInterval(updateClock, 1000);
}

// ============================================================
// KHỞI TẠO
// ============================================================
document.addEventListener('DOMContentLoaded', function () {
  switchMode('internal');
  updateWarning(false);
});
</script>

</body>
</html>
