<?php
/**
 * ============================================================
 * TRANG TIẾP NHẬN BỆNH NHÂN VÀO GIƯỜNG
 * Hệ thống Quản lý Giường bệnh — Bệnh viện Đa khoa Tâm Trí Cao Lãnh
 * ------------------------------------------------------------
 * 🔧 CẬP NHẬT: 
 *   - Chỉ hiển thị & tiếp nhận theo khoa của tài khoản đăng nhập
 *   - Dropdown "Bác sĩ tiếp nhận" trong modal CHỈ hiện bác sĩ thuộc khoa
 * ============================================================
 */
require_once __DIR__ . '/../config/auth.php';
yeuCauVaiTro(['ADMIN', 'BAC_SI', 'DIEU_DUONG']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
if (!$ketNoiThanhCong) {
    http_response_code(500);
    echo 'Không kết nối được cơ sở dữ liệu. Vui lòng kiểm tra lại cấu hình kết nối.';
    error_log('[tiepnhan] ' . $loiKetNoi);
    exit;
}
try {
    date_default_timezone_set(coreCauHinh($pdo, 'mui_gio', 'Asia/Ho_Chi_Minh') ?: 'Asia/Ho_Chi_Minh');
} catch (Throwable $e) {
    date_default_timezone_set('Asia/Ho_Chi_Minh');
}

if (!coreCoQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'xem')) {
    http_response_code(403);
    echo 'Bạn không có quyền sử dụng chức năng này.';
    exit;
}

$coQuyenThem = coreCoQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'them');
$coQuyenSua  = coreCoQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'sua');

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = nhanVaiTro();

// ==================== 🔧 XÁC ĐỊNH KHOA CỦA USER ĐANG ĐĂNG NHẬP ====================
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

$user_ma_khoa = null;
$user_ten_khoa = '';

if (!$is_admin) {
    $user_ma_khoa = isset($_SESSION['ma_khoa']) ? (int)$_SESSION['ma_khoa'] : null;

    if (empty($user_ma_khoa) && !empty($_SESSION['user_id'])) {
        try {
            $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
            $st->execute([$_SESSION['user_id']]);
            $kq = $st->fetchColumn();
            if ($kq !== false && $kq !== null && $kq !== '') {
                $user_ma_khoa = (int)$kq;
                $_SESSION['ma_khoa'] = $user_ma_khoa;
            }
        } catch (PDOException $e) {
            error_log('[tiepnhan] Không lấy được MaKhoa: ' . $e->getMessage());
        }
    }

    if ($user_ma_khoa) {
        try {
            $st = $pdo->prepare("SELECT TenKhoa FROM khoa WHERE MaKhoa = ?");
            $st->execute([$user_ma_khoa]);
            $user_ten_khoa = (string)$st->fetchColumn();
        } catch (PDOException $e) { /* ignore */ }
    }
}

// ==================== HẰNG SỐ HIỂN THỊ ====================
const TN_UU_TIEN = ['BINH_THUONG' => 'Bình thường', 'UU_TIEN_CAO' => 'Ưu tiên cao', 'CAP_CUU' => 'Cấp cứu'];
const TN_TRANG_THAI = [
    'CHO_PHAN_GIUONG' => 'Chờ phân giường', 'DA_PHAN_GIUONG' => 'Đã phân giường', 'DANG_DIEU_TRI' => 'Đang điều trị',
    'CHO_XUAT_VIEN' => 'Chờ xuất viện', 'DA_XUAT_VIEN' => 'Đã xuất viện', 'HUY' => 'Đã hủy',
];
const TN_GIOI_TINH = ['NAM' => 'Nam', 'NU' => 'Nữ', 'KHAC' => 'Khác'];

function tinhTuoi($ngay_sinh)
{
    if (empty($ngay_sinh) || $ngay_sinh === '0000-00-00') return 'N/A';
    return (new DateTime($ngay_sinh))->diff(new DateTime('today'))->y;
}

function tnThoiGianCho(string $tuLuc): string
{
    $phut = max(0, (int)floor((time() - strtotime($tuLuc)) / 60));
    if ($phut >= 1440) {
        return intdiv($phut, 1440) . ' ngày ' . intdiv($phut % 1440, 60) . 'h';
    }
    return ($phut >= 60 ? intdiv($phut, 60) . 'h' : '') . ($phut % 60) . 'p';
}

function tnGioiHan(string $giaTri, int $toiDa, string $ten): string
{
    $giaTri = trim($giaTri);
    if (mb_strlen($giaTri) > $toiDa) {
        coreLoi("$ten không được dài quá $toiDa ký tự.");
    }
    return $giaTri;
}

function tnFlash(string $loai, string $nd): void
{
    $_SESSION['flash_tiepnhan'] = ['loai' => $loai, 'nd' => $nd];
}

// ==================== AJAX: TÌM HỒ SƠ BỆNH NHÂN ====================
if (isset($_GET['tim_bn'])) {
    header('Content-Type: application/json; charset=UTF-8');
    $q = trim((string)$_GET['tim_bn']);
    if (mb_strlen($q) < 2) { echo '[]'; exit; }
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $in = "'" . implode("','", CORE_LUOT_DANG_MO) . "'";
    $st = $pdo->prepare(
        "SELECT bn.MaBenhNhan, bn.MaHoSo, bn.HoTen, bn.NgaySinh, bn.GioiTinh, bn.CCCD, bn.SoDienThoai,
                EXISTS (SELECT 1 FROM TIEP_NHAN_NOI_TRU t WHERE t.MaBenhNhan = bn.MaBenhNhan AND t.TrangThai IN ($in)) AS coLuotMo
           FROM BENH_NHAN bn
          WHERE bn.HoTen LIKE ? OR bn.MaHoSo LIKE ? OR bn.CCCD LIKE ? OR bn.SoDienThoai LIKE ?
          ORDER BY bn.HoTen LIMIT 8"
    );
    $st->execute([$like, $like, $like, $like]);
    echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

// ==================== IN PHIẾU TIẾP NHẬN ====================
if (isset($_GET['in'])) {
    $st = $pdo->prepare(
        "SELECT tn.*, bn.MaHoSo, bn.HoTen, bn.NgaySinh, bn.GioiTinh, bn.CCCD, bn.SoDienThoai, bn.SoBHYT, bn.DiaChi,
                bn.NguoiLienHe, bn.SDTNguoiLienHe, k.TenKhoa, p.SoPhong, g.SoGiuong
           FROM TIEP_NHAN_NOI_TRU tn
           JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan
           JOIN KHOA k ON k.MaKhoa = tn.MaKhoa
           LEFT JOIN GIUONG g ON g.MaGiuong = tn.BenhNhanDangNoiTru
           LEFT JOIN PHONG p ON p.MaPhong = g.MaPhong
          WHERE tn.MaTiepNhan = ?"
    );
    $st->execute([(int)$_GET['in']]);
    $p = $st->fetch();
    if (!$p) { http_response_code(404); echo 'Không tìm thấy lượt tiếp nhận.'; exit; }
    $tenBV = coreCauHinh($pdo, 'ten_benh_vien', 'Bệnh viện') ?: 'Bệnh viện';
    $diaChiBV = coreCauHinh($pdo, 'dia_chi', '') ?: '';
    $giuong = $p['SoPhong'] !== null ? $p['SoPhong'] . '-' . str_pad((string)$p['SoGiuong'], 2, '0', STR_PAD_LEFT) : 'Chưa phân giường';
    $dong = function (string $nhan, $giaTri) {
        return '<tr><th>' . h($nhan) . '</th><td>' . ($giaTri !== null && $giaTri !== '' ? h($giaTri) : '—') . '</td></tr>';
    };
    ghiNhatKy($pdo, 'THEM', 'Phiếu tiếp nhận #' . $p['MaTiepNhan'], 'THANH_CONG', 'In phiếu tiếp nhận ' . $p['MaHoSo']);
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Phiếu tiếp nhận nội trú TN-<?php echo str_pad((string)$p['MaTiepNhan'], 6, '0', STR_PAD_LEFT); ?></title>
<style>
  body { font-family: 'Times New Roman', serif; font-size: 14px; color: #000; margin: 30px 50px; }
  .head { text-align: center; line-height: 1.5; }
  .head .bv { font-weight: bold; font-size: 16px; text-transform: uppercase; }
  h1 { text-align: center; font-size: 20px; margin: 18px 0 4px; }
  .ma { text-align: center; margin-bottom: 14px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  th, td { border: 1px solid #444; padding: 6px 10px; text-align: left; vertical-align: top; }
  th { width: 32%; background: #f2f2f2; font-weight: bold; }
  .ky { display: flex; justify-content: space-between; margin-top: 30px; text-align: center; }
  .ky div { width: 32%; }
  .ky .nho { font-style: italic; font-size: 12px; margin-top: 70px; }
  .in-btn { text-align: center; margin: 20px 0; }
  @media print { .in-btn { display: none; } body { margin: 0; } }
</style>
</head>
<body>
  <div class="head">
    <div class="bv"><?php echo h($tenBV); ?></div>
    <?php if ($diaChiBV !== ''): ?><div><?php echo h($diaChiBV); ?></div><?php endif; ?>
  </div>
  <h1>PHIẾU TIẾP NHẬN NỘI TRÚ</h1>
  <div class="ma">Số phiếu: <strong>TN-<?php echo str_pad((string)$p['MaTiepNhan'], 6, '0', STR_PAD_LEFT); ?></strong> · In lúc <?php echo date('d/m/Y H:i'); ?></div>
  <table>
    <?php
      echo $dong('Mã hồ sơ', $p['MaHoSo']);
      echo $dong('Họ và tên', $p['HoTen']);
      echo $dong('Ngày sinh / Giới tính', date('d/m/Y', strtotime($p['NgaySinh'])) . ' · ' . (TN_GIOI_TINH[$p['GioiTinh']] ?? $p['GioiTinh']) . ' · ' . tinhTuoi($p['NgaySinh']) . ' tuổi');
      echo $dong('CCCD', $p['CCCD']);
      echo $dong('Số điện thoại', $p['SoDienThoai']);
      echo $dong('Số thẻ BHYT', $p['SoBHYT']);
      echo $dong('Địa chỉ', $p['DiaChi']);
      echo $dong('Người liên hệ', trim(($p['NguoiLienHe'] ?? '') . ' ' . ($p['SDTNguoiLienHe'] ? '(' . $p['SDTNguoiLienHe'] . ')' : '')));
    ?>
  </table>
  <table>
    <?php
      echo $dong('Ngày giờ tiếp nhận', date('d/m/Y H:i', strtotime($p['NgayGioTiepNhan'])));
      echo $dong('Khoa', $p['TenKhoa']);
      echo $dong('Giường', $giuong);
      echo $dong('Mức độ ưu tiên', TN_UU_TIEN[$p['MucDoUuTien']] ?? $p['MucDoUuTien']);
      echo $dong('Lý do nhập viện', $p['LyDoNhapVien']);
      echo $dong('Chẩn đoán sơ bộ', $p['ChanDoanSoBo']);
      echo $dong('Bác sĩ tiếp nhận', $p['BacSiTiepNhan']);
      echo $dong('Trạng thái', TN_TRANG_THAI[$p['TrangThai']] ?? $p['TrangThai']);
      echo $dong('Ghi chú', $p['GhiChu']);
    ?>
  </table>
  <div class="ky">
    <div>Người bệnh / Người nhà<div class="nho">(Ký, ghi rõ họ tên)</div></div>
    <div>Bác sĩ tiếp nhận<div class="nho">(Ký, ghi rõ họ tên)</div></div>
    <div>Nhân viên lập phiếu<br><strong><?php echo h($ho_ten_nv); ?></strong></div>
  </div>
  <div class="in-btn"><button onclick="window.print()">In phiếu</button></div>
  <script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>
    <?php
    exit;
}

// ==================== XỬ LÝ THAO TÁC (POST) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = (string)($_POST['action'] ?? '');
    $chonLai = 0;
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        tnFlash('error', 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang rồi thử lại.');
    } else {
        try {
            switch ($hanhDong) {

                case 'phan_giuong':
                    coreYeuCauQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'them');
                    $maTN = (int)($_POST['ma_tiep_nhan'] ?? 0);
                    $chonLai = $maTN;
                    $maGiuong = (int)($_POST['bed'] ?? 0);
                    $maKhoaChon = (int)($_POST['khoa'] ?? 0);
                    $uuTien = (string)($_POST['muc_do_uu_tien'] ?? 'BINH_THUONG');
                    $bacSi = tnGioiHan((string)($_POST['bac_si'] ?? ''), 100, 'Tên bác sĩ');
                    $chanDoan = tnGioiHan((string)($_POST['chan_doan'] ?? ''), 255, 'Chẩn đoán');
                    $ghiChu = tnGioiHan((string)($_POST['ghi_chu'] ?? ''), 255, 'Ghi chú');

                    if (!$is_admin && $user_ma_khoa) {
                        $maKhoaChon = (int)$user_ma_khoa;
                    }

                    if ($maTN <= 0) coreLoi('Vui lòng chọn bệnh nhân cần phân giường.');
                    if ($maGiuong <= 0) coreLoi('Vui lòng chọn một giường trống.');
                    if ($chanDoan === '') coreLoi('Vui lòng nhập chẩn đoán ban đầu.');
                    if (!isset(TN_UU_TIEN[$uuTien])) coreLoi('Mức độ ưu tiên không hợp lệ.');

                    $ngayVao = trim((string)($_POST['ngay_vao_vien'] ?? ''));
                    $ngayVaoSql = null;
                    if ($ngayVao !== '') {
                        $ts = strtotime(str_replace('T', ' ', $ngayVao));
                        if ($ts === false) coreLoi('Ngày giờ vào viện không hợp lệ.');
                        if ($ts > time() + 300) coreLoi('Ngày giờ vào viện không được ở tương lai.');
                        $ngayVaoSql = date('Y-m-d H:i:s', $ts);
                    }

                    $ketQua = coreTrongGiaoDich($pdo, function () use ($pdo, $maTN, $maGiuong, $maKhoaChon, $uuTien, $bacSi, $chanDoan, $ghiChu, $ngayVaoSql, $is_admin, $user_ma_khoa) {
                        $g = coreLayGiuong($pdo, $maGiuong);

                        if (!$is_admin && $user_ma_khoa && (int)$g['MaKhoa'] !== (int)$user_ma_khoa) {
                            coreLoi('Giường đã chọn không thuộc khoa của bạn.');
                        }
                        if ($maKhoaChon > 0 && (int)$g['MaKhoa'] !== $maKhoaChon) {
                            coreLoi('Giường đã chọn không thuộc khoa đã chọn.');
                        }

                        $pdo->prepare('UPDATE TIEP_NHAN_NOI_TRU SET MucDoUuTien = ?, NgayGioTiepNhan = COALESCE(?, NgayGioTiepNhan) WHERE MaTiepNhan = ?')
                            ->execute([$uuTien, $ngayVaoSql, $maTN]);
                        corePhanGiuong($pdo, $maTN, $maGiuong, null, null, ['BacSiTiepNhan' => $bacSi, 'ChanDoanSoBo' => $chanDoan, 'GhiChu' => $ghiChu]);
                        $ten = $pdo->prepare('SELECT bn.HoTen FROM TIEP_NHAN_NOI_TRU tn JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan WHERE tn.MaTiepNhan = ?');
                        $ten->execute([$maTN]);
                        return ['ten' => (string)$ten->fetchColumn(), 'giuong' => coreMaGiuongHienThi($g), 'khoa' => $g['TenKhoa']];
                    });
                    tnFlash('success', 'Đã tiếp nhận ' . $ketQua['ten'] . ' vào giường ' . $ketQua['giuong'] . ' (' . $ketQua['khoa'] . ').');
                    $chonLai = 0;
                    break;

                case 'tiep_nhan_moi':
                    coreYeuCauQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'them');
                    $maBN = (int)($_POST['ma_benh_nhan'] ?? 0);
                    $maKhoa = (int)($_POST['ma_khoa'] ?? 0);
                    $uuTien = (string)($_POST['muc_do_uu_tien'] ?? 'BINH_THUONG');
                    $lyDo = tnGioiHan((string)($_POST['ly_do'] ?? ''), 255, 'Lý do nhập viện');
                    $chanDoan = tnGioiHan((string)($_POST['chan_doan'] ?? ''), 255, 'Chẩn đoán');
                    $bacSi = tnGioiHan((string)($_POST['bac_si'] ?? ''), 100, 'Tên bác sĩ');
                    $ghiChu = tnGioiHan((string)($_POST['ghi_chu'] ?? ''), 255, 'Ghi chú');

                    if (!$is_admin && $user_ma_khoa) {
                        $maKhoa = (int)$user_ma_khoa;
                    }

                    if ($maKhoa <= 0) coreLoi('Vui lòng chọn khoa tiếp nhận.');
                    if ($chanDoan === '') coreLoi('Vui lòng nhập chẩn đoán sơ bộ.');

                    $bn = [];
                    if ($maBN <= 0) {
                        $bn = [
                            'HoTen' => tnGioiHan((string)($_POST['ho_ten'] ?? ''), 100, 'Họ tên'),
                            'NgaySinh' => (string)($_POST['ngay_sinh'] ?? ''),
                            'GioiTinh' => (string)($_POST['gioi_tinh'] ?? ''),
                            'CCCD' => tnGioiHan((string)($_POST['cccd'] ?? ''), 20, 'CCCD'),
                            'SoDienThoai' => tnGioiHan((string)($_POST['sdt'] ?? ''), 15, 'Số điện thoại'),
                            'SoBHYT' => tnGioiHan((string)($_POST['bhyt'] ?? ''), 25, 'Số thẻ BHYT'),
                            'DiaChi' => tnGioiHan((string)($_POST['dia_chi'] ?? ''), 255, 'Địa chỉ'),
                            'NguoiLienHe' => tnGioiHan((string)($_POST['nguoi_lien_he'] ?? ''), 100, 'Người liên hệ'),
                            'SDTNguoiLienHe' => tnGioiHan((string)($_POST['sdt_lien_he'] ?? ''), 15, 'Số điện thoại người liên hệ'),
                        ];
                        if ($bn['CCCD'] !== '' && !preg_match('/^[0-9]{9,12}$/', $bn['CCCD'])) {
                            coreLoi('CCCD gồm 9 đến 12 chữ số.');
                        }
                        foreach (['SoDienThoai', 'SDTNguoiLienHe'] as $cot) {
                            if ($bn[$cot] !== '' && !preg_match('/^[0-9+\s.\-()]{6,15}$/', $bn[$cot])) {
                                coreLoi('Số điện thoại không hợp lệ.');
                            }
                        }
                    }
                    $ketQua = coreTrongGiaoDich($pdo, function () use ($pdo, $maBN, $bn, $maKhoa, $uuTien, $lyDo, $chanDoan, $bacSi, $ghiChu) {
                        if ($maBN > 0) {
                            $st = $pdo->prepare('SELECT MaHoSo, HoTen FROM BENH_NHAN WHERE MaBenhNhan = ?');
                            $st->execute([$maBN]);
                            if (!$st->fetch()) coreLoi('Hồ sơ bệnh nhân đã chọn không tồn tại.');
                        } else {
                            $maBN = coreTaoBenhNhan($pdo, $bn);
                        }
                        $maTN = coreTiepNhan($pdo, $maBN, $maKhoa, [
                            'LyDoNhapVien' => $lyDo, 'ChanDoanSoBo' => $chanDoan, 'BacSiTiepNhan' => $bacSi,
                            'MucDoUuTien' => $uuTien, 'GhiChu' => $ghiChu,
                        ]);
                        $st = $pdo->prepare('SELECT MaHoSo, HoTen FROM BENH_NHAN WHERE MaBenhNhan = ?');
                        $st->execute([$maBN]);
                        return ['maTN' => $maTN] + $st->fetch();
                    });
                    $chonLai = (int)$ketQua['maTN'];
                    tnFlash('success', 'Đã tiếp nhận ' . $ketQua['HoTen'] . ' (hồ sơ ' . $ketQua['MaHoSo'] . '). Hãy chọn giường để hoàn tất.');
                    break;

                case 'huy_tiep_nhan':
                    coreYeuCauQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'sua');
                    $maTN = (int)($_POST['ma_tiep_nhan'] ?? 0);
                    coreHuyTiepNhan($pdo, $maTN, tnGioiHan((string)($_POST['ly_do'] ?? ''), 200, 'Lý do hủy'));
                    tnFlash('success', 'Đã hủy lượt tiếp nhận #' . $maTN . '.');
                    break;

                default:
                    coreLoi('Thao tác không hợp lệ.');
            }
        } catch (NghiepVuException $e) {
            tnFlash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('[tiepnhan] ' . $e->getMessage());
            tnFlash('error', 'Lỗi cơ sở dữ liệu, vui lòng thử lại.');
        }
    }
    header('Location: tiepnhanbenhnhan.php' . ($chonLai > 0 ? '?chon=' . $chonLai : ''));
    exit;
}

// ==================== LẤY DỮ LIỆU HIỂN THỊ ====================
$thongBao = $_SESSION['flash_tiepnhan'] ?? null;
unset($_SESSION['flash_tiepnhan']);

try {
    $whereKhoa = '';
    $paramsKhoa = [];
    if (!$is_admin && $user_ma_khoa) {
        $whereKhoa = " AND k.MaKhoa = ? ";
        $paramsKhoa = [$user_ma_khoa];
    }

    if ($is_admin) {
        $ds_khoa = $pdo->query(
            "SELECT k.MaKhoa, k.TenKhoa,
                    COUNT(g.MaGiuong) AS tong,
                    COALESCE(SUM(g.TrangThai = 'TRONG'), 0) AS trong
               FROM KHOA k
               JOIN TANG t ON t.MaTang = k.MaTang AND t.TrangThai = 'HOAT_DONG'
               LEFT JOIN PHONG p ON p.MaKhoa = k.MaKhoa AND p.TrangThai = 'HOAT_DONG'
               LEFT JOIN GIUONG g ON g.MaPhong = p.MaPhong
              WHERE k.TrangThai = 'HOAT_DONG'
              GROUP BY k.MaKhoa, k.TenKhoa ORDER BY k.TenKhoa"
        )->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT k.MaKhoa, k.TenKhoa,
                    COUNT(g.MaGiuong) AS tong,
                    COALESCE(SUM(g.TrangThai = 'TRONG'), 0) AS trong
               FROM KHOA k
               JOIN TANG t ON t.MaTang = k.MaTang AND t.TrangThai = 'HOAT_DONG'
               LEFT JOIN PHONG p ON p.MaKhoa = k.MaKhoa AND p.TrangThai = 'HOAT_DONG'
               LEFT JOIN GIUONG g ON g.MaPhong = p.MaPhong
              WHERE k.TrangThai = 'HOAT_DONG' AND k.MaKhoa = ?
              GROUP BY k.MaKhoa, k.TenKhoa"
        );
        $stmt->execute([$user_ma_khoa ?: 0]);
        $ds_khoa = $stmt->fetchAll();
    }

    if ($is_admin) {
        $ds_phong = $pdo->query(
            "SELECT p.MaPhong, p.MaKhoa, p.SoPhong, p.TenPhong,
                    COUNT(g.MaGiuong) AS tong, COALESCE(SUM(g.TrangThai = 'TRONG'), 0) AS trong
               FROM PHONG p
               JOIN KHOA k ON k.MaKhoa = p.MaKhoa AND k.TrangThai = 'HOAT_DONG'
               JOIN TANG t ON t.MaTang = p.MaTang AND t.TrangThai = 'HOAT_DONG'
               LEFT JOIN GIUONG g ON g.MaPhong = p.MaPhong
              WHERE p.TrangThai = 'HOAT_DONG'
              GROUP BY p.MaPhong, p.MaKhoa, p.SoPhong, p.TenPhong ORDER BY p.SoPhong"
        )->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT p.MaPhong, p.MaKhoa, p.SoPhong, p.TenPhong,
                    COUNT(g.MaGiuong) AS tong, COALESCE(SUM(g.TrangThai = 'TRONG'), 0) AS trong
               FROM PHONG p
               JOIN KHOA k ON k.MaKhoa = p.MaKhoa AND k.TrangThai = 'HOAT_DONG'
               JOIN TANG t ON t.MaTang = p.MaTang AND t.TrangThai = 'HOAT_DONG'
               LEFT JOIN GIUONG g ON g.MaPhong = p.MaPhong
              WHERE p.TrangThai = 'HOAT_DONG' AND p.MaKhoa = ?
              GROUP BY p.MaPhong, p.MaKhoa, p.SoPhong, p.TenPhong ORDER BY p.SoPhong"
        );
        $stmt->execute([$user_ma_khoa ?: 0]);
        $ds_phong = $stmt->fetchAll();
    }

    if ($is_admin) {
        $ds_giuong = $pdo->query(
            "SELECT g.MaGiuong, g.MaPhong, g.SoGiuong, g.TrangThai
               FROM GIUONG g
               JOIN PHONG p ON p.MaPhong = g.MaPhong AND p.TrangThai = 'HOAT_DONG'
               JOIN KHOA k ON k.MaKhoa = p.MaKhoa AND k.TrangThai = 'HOAT_DONG'
               JOIN TANG t ON t.MaTang = p.MaTang AND t.TrangThai = 'HOAT_DONG'
              ORDER BY p.SoPhong, g.SoGiuong"
        )->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT g.MaGiuong, g.MaPhong, g.SoGiuong, g.TrangThai
               FROM GIUONG g
               JOIN PHONG p ON p.MaPhong = g.MaPhong AND p.TrangThai = 'HOAT_DONG'
               JOIN KHOA k ON k.MaKhoa = p.MaKhoa AND k.TrangThai = 'HOAT_DONG'
               JOIN TANG t ON t.MaTang = p.MaTang AND t.TrangThai = 'HOAT_DONG'
              WHERE p.MaKhoa = ?
              ORDER BY p.SoPhong, g.SoGiuong"
        );
        $stmt->execute([$user_ma_khoa ?: 0]);
        $ds_giuong = $stmt->fetchAll();
    }

    // ==================== 🔧 SỬA LOGIC LẤY DANH SÁCH BÁC SĨ ====================
    if ($is_admin) {
        // Admin lấy tất cả bác sĩ đang hoạt động
        $ds_bacsi = $pdo->query("SELECT HoTen, MaKhoa FROM tai_khoan WHERE VaiTro = 'BAC_SI' AND TrangThai = 'HOAT_DONG' ORDER BY HoTen")->fetchAll();
    } else {
        // User thường: CHỈ lấy bác sĩ thuộc đúng khoa của mình
        if ($user_ma_khoa > 0) {
            $stmt = $pdo->prepare("SELECT HoTen, MaKhoa FROM tai_khoan WHERE VaiTro = 'BAC_SI' AND TrangThai = 'HOAT_DONG' AND MaKhoa = ? ORDER BY HoTen");
            $stmt->execute([$user_ma_khoa]);
        } else {
            // Nếu tài khoản chưa được phân khoa (NULL), chỉ lấy những bác sĩ cũng chưa phân khoa
            $stmt = $pdo->prepare("SELECT HoTen, MaKhoa FROM tai_khoan WHERE VaiTro = 'BAC_SI' AND TrangThai = 'HOAT_DONG' AND MaKhoa IS NULL ORDER BY HoTen");
            $stmt->execute();
        }
        $ds_bacsi = $stmt->fetchAll();
    }
    // ==================== KẾT THÚC SỬA ====================

    if ($is_admin) {
        $cho_vao_giuong = (int)$pdo->query("SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU WHERE TrangThai = 'CHO_PHAN_GIUONG'")->fetchColumn();
        $tiep_nhan_hom_nay = (int)$pdo->query("SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU WHERE DATE(NgayGioTiepNhan) = CURDATE() AND TrangThai <> 'HUY'")->fetchColumn();
    } else {
        $st = $pdo->prepare("SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU WHERE TrangThai = 'CHO_PHAN_GIUONG' AND MaKhoa = ?");
        $st->execute([$user_ma_khoa ?: 0]);
        $cho_vao_giuong = (int)$st->fetchColumn();

        $st = $pdo->prepare("SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU WHERE DATE(NgayGioTiepNhan) = CURDATE() AND TrangThai <> 'HUY' AND MaKhoa = ?");
        $st->execute([$user_ma_khoa ?: 0]);
        $tiep_nhan_hom_nay = (int)$st->fetchColumn();
    }

    if ($is_admin) {
        $giuong_trong = count(coreDanhSachGiuongTrong($pdo));
        $tk = coreThongKeGiuong($pdo);
    } else {
        $st = $pdo->prepare("
            SELECT COUNT(*) FROM giuong g
            JOIN phong p ON g.MaPhong = p.MaPhong
            WHERE g.TrangThai = 'TRONG' AND p.MaKhoa = ?
        ");
        $st->execute([$user_ma_khoa ?: 0]);
        $giuong_trong = (int)$st->fetchColumn();

        $st = $pdo->prepare("
            SELECT 
              COUNT(*) AS tong,
              SUM(CASE WHEN g.TrangThai = 'DANG_DIEU_TRI' THEN 1 ELSE 0 END) AS dang_dieu_tri,
              ROUND(100.0 * SUM(CASE WHEN g.TrangThai = 'DANG_DIEU_TRI' THEN 1 ELSE 0 END) / NULLIF(COUNT(*),0), 1) AS cong_suat
            FROM giuong g
            JOIN phong p ON g.MaPhong = p.MaPhong
            WHERE p.MaKhoa = ?
        ");
        $st->execute([$user_ma_khoa ?: 0]);
        $tk = $st->fetch(PDO::FETCH_ASSOC);
    }

    $dang_su_dung = $tk['dang_dieu_tri'] ?? 0;
    $ty_le_su_dung = $tk['cong_suat'] ?? 0;

    if ($is_admin) {
        $ds_cho = $pdo->query(
            "SELECT tn.MaTiepNhan, tn.MaKhoa, tn.MucDoUuTien, tn.BacSiTiepNhan, tn.ChanDoanSoBo, tn.LyDoNhapVien, tn.GhiChu, tn.NgayGioTiepNhan,
                    bn.MaBenhNhan, bn.MaHoSo, bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.CCCD, bn.SoDienThoai, k.TenKhoa
               FROM TIEP_NHAN_NOI_TRU tn
               JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan
               JOIN KHOA k ON k.MaKhoa = tn.MaKhoa
              WHERE tn.TrangThai = 'CHO_PHAN_GIUONG'
              ORDER BY FIELD(tn.MucDoUuTien, 'CAP_CUU', 'UU_TIEN_CAO', 'BINH_THUONG'), tn.NgayGioTiepNhan"
        )->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT tn.MaTiepNhan, tn.MaKhoa, tn.MucDoUuTien, tn.BacSiTiepNhan, tn.ChanDoanSoBo, tn.LyDoNhapVien, tn.GhiChu, tn.NgayGioTiepNhan,
                    bn.MaBenhNhan, bn.MaHoSo, bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.CCCD, bn.SoDienThoai, k.TenKhoa
               FROM TIEP_NHAN_NOI_TRU tn
               JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan
               JOIN KHOA k ON k.MaKhoa = tn.MaKhoa
              WHERE tn.TrangThai = 'CHO_PHAN_GIUONG' AND tn.MaKhoa = ?
              ORDER BY FIELD(tn.MucDoUuTien, 'CAP_CUU', 'UU_TIEN_CAO', 'BINH_THUONG'), tn.NgayGioTiepNhan"
        );
        $stmt->execute([$user_ma_khoa ?: 0]);
        $ds_cho = $stmt->fetchAll();
    }

    if ($is_admin) {
        $ds_lich_su = $pdo->query(
            "SELECT tn.MaTiepNhan, tn.NgayGioTiepNhan, tn.NgayRa, tn.TrangThai, tn.MucDoUuTien, bn.MaHoSo, bn.HoTen, k.TenKhoa,
                    CONCAT(p.SoPhong, '-', LPAD(g.SoGiuong, 2, '0')) AS giuong
               FROM TIEP_NHAN_NOI_TRU tn
               JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan
               JOIN KHOA k ON k.MaKhoa = tn.MaKhoa
               LEFT JOIN GIUONG g ON g.MaGiuong = tn.BenhNhanDangNoiTru
               LEFT JOIN PHONG p ON p.MaPhong = g.MaPhong
              ORDER BY tn.NgayGioTiepNhan DESC, tn.MaTiepNhan DESC LIMIT 30"
        )->fetchAll();
    } else {
        $stmt = $pdo->prepare(
            "SELECT tn.MaTiepNhan, tn.NgayGioTiepNhan, tn.NgayRa, tn.TrangThai, tn.MucDoUuTien, bn.MaHoSo, bn.HoTen, k.TenKhoa,
                    CONCAT(p.SoPhong, '-', LPAD(g.SoGiuong, 2, '0')) AS giuong
               FROM TIEP_NHAN_NOI_TRU tn
               JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan
               JOIN KHOA k ON k.MaKhoa = tn.MaKhoa
               LEFT JOIN GIUONG g ON g.MaGiuong = tn.BenhNhanDangNoiTru
               LEFT JOIN PHONG p ON p.MaPhong = g.MaPhong
              WHERE tn.MaKhoa = ?
              ORDER BY tn.NgayGioTiepNhan DESC, tn.MaTiepNhan DESC LIMIT 30"
        );
        $stmt->execute([$user_ma_khoa ?: 0]);
        $ds_lich_su = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    error_log('[tiepnhan] ' . $e->getMessage());
    http_response_code(500);
    echo 'Lỗi truy vấn cơ sở dữ liệu. Vui lòng thử lại sau.';
    exit;
}

$maChon = (int)($_GET['chon'] ?? 0);
$idxChon = 0;
foreach ($ds_cho as $i => $bn) {
    if ((int)$bn['MaTiepNhan'] === $maChon) { $idxChon = $i; break; }
}
$benh_nhan_mac_dinh = $ds_cho[$idxChon] ?? null;

$khoaCoCho = [];
foreach ($ds_cho as $bn) { $khoaCoCho[(int)$bn['MaKhoa']] = $bn['TenKhoa']; }

$duLieuJs = [
    'khoa' => array_map(function($k) { return ['id' => (int)$k['MaKhoa'], 'ten' => $k['TenKhoa']]; }, $ds_khoa),
    'phong' => array_map(function($p) { return ['id' => (int)$p['MaPhong'], 'khoa' => (int)$p['MaKhoa'], 'so' => $p['SoPhong'], 'ten' => $p['TenPhong'], 'trong' => (int)$p['trong'], 'tong' => (int)$p['tong']]; }, $ds_phong),
    'giuong' => array_map(function($g) { return ['id' => (int)$g['MaGiuong'], 'phong' => (int)$g['MaPhong'], 'so' => (int)$g['SoGiuong'], 'tt' => $g['TrangThai']]; }, $ds_giuong),
    'bacsi' => array_map(function($b) { return ['ten' => $b['HoTen'], 'khoa' => $b['MaKhoa'] !== null ? (int)$b['MaKhoa'] : 0]; }, $ds_bacsi),
    'is_admin' => $is_admin,
    'user_ma_khoa' => $user_ma_khoa ? (int)$user_ma_khoa : 0,
];
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$tongGiuong = $tk['tong'] ?? 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tiếp nhận bệnh nhân vào giường — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/tiepnhanbenhnhan.css">
<script src="../js/menu-loader.js" defer></script>

</head>
<body>

<div class="window">

  <header class="titlebar">
    <div class="tb-left">
      <div class="app-icon">H</div>
      <span class="app-title">Hệ thống Quản lý Giường bệnh</span>
      <span class="app-sub">— Bệnh viện Đa khoa Tâm Trí Cao Lãnh</span>
    </div>
    <div class="tb-right">
      <button class="wc" type="button" title="Thu nhỏ"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc" type="button" title="Phóng to"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close" type="button" title="Đóng"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <div id="menu-placeholder"></div>

  <div class="toolbar">
    <?php if ($coQuyenThem || $coQuyenSua): ?>
    <button type="submit" form="form-tiepnhan" class="tbtn tbtn-primary" id="btn-luu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
      Xác nhận tiếp nhận
    </button>
    <button type="button" class="tbtn" id="btn-huy">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      Hủy
    </button>
    <div class="tsep"></div>
    <?php endif; ?>

    <?php if ($coQuyenThem): ?>
    <button type="button" class="tbtn" id="btn-moi">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
      Tiếp nhận mới
    </button>
    <?php endif; ?>

    <button type="button" class="tbtn" id="btn-lichsu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      Lịch sử
    </button>
    <button type="button" class="tbtn" id="btn-in">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      In phiếu tiếp nhận
    </button>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree" id="tree-khoa">
          <?php foreach ($ds_khoa as $khoa): ?>
            <li data-khoa="<?php echo (int)$khoa['MaKhoa']; ?>" title="Giường trống / tổng số giường">
              <span><?php echo h($khoa['TenKhoa']); ?></span>
              <span class="count"><?php echo (int)$khoa['trong']; ?>/<?php echo (int)$khoa['tong']; ?></span>
            </li>
          <?php endforeach; ?>
          <?php if (empty($ds_khoa)): ?>
            <li style="color:#a8231a;font-style:italic;">Chưa được gán khoa</li>
          <?php endif; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Buồng bệnh</div>
        <ul class="tree" id="tree-phong">
          <?php foreach ($ds_phong as $phong): ?>
            <li data-phong="<?php echo (int)$phong['MaPhong']; ?>" data-khoa="<?php echo (int)$phong['MaKhoa']; ?>">
              <span><?php echo h($phong['TenPhong']); ?></span>
              <span class="count"><?php echo (int)$phong['trong']; ?>/<?php echo (int)$phong['tong']; ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích trạng thái</div>
        <div class="legend-item"><span class="swatch sw-empty"></span><span>Giường trống</span></div>
        <div class="legend-item"><span class="swatch sw-occupied"></span><span>Đang có bệnh nhân</span></div>
        <div class="legend-item"><span class="swatch sw-cleaning"></span><span>Đang vệ sinh</span></div>
        <div class="legend-item"><span class="swatch sw-maintenance"></span><span>Bảo trì / Hỏng</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Tiếp nhận bệnh nhân vào giường</div>
          <div class="page-subtitle" id="page-sub">
            <?php if ($is_admin): ?>
              <?php echo date('d/m/Y'); ?>
            <?php elseif ($user_ten_khoa): ?>
              Khoa <?php echo h($user_ten_khoa); ?> · <?php echo date('d/m/Y'); ?>
            <?php else: ?>
              Chưa được gán khoa · <?php echo date('d/m/Y'); ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="head-tools">
          <button type="button" class="icon-action" id="btn-huongdan" title="Xem hướng dẫn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </button>
          <?php if ($is_admin): ?>
          <a class="icon-action" href="hethong.php" title="Cài đặt hệ thống">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          </a>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($thongBao): ?>
        <div class="tn-alert <?php echo $thongBao['loai'] === 'success' ? 'success' : 'error'; ?>"><?php echo h($thongBao['nd']); ?></div>
      <?php endif; ?>

      <?php if (!$is_admin && !$user_ma_khoa): ?>
        <div class="tn-alert error">⚠️ Tài khoản của bạn chưa được gán khoa. Vui lòng liên hệ Admin để cập nhật.</div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat waiting">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Chờ vào giường</div>
            <div class="val"><?php echo $cho_vao_giuong; ?></div>
            <div class="sub"><?php echo $is_admin ? 'Toàn viện' : 'Khoa ' . h($user_ten_khoa); ?></div>
          </div>
        </div>
        <div class="stat available">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Giường trống khả dụng</div>
            <div class="val"><?php echo $giuong_trong; ?></div>
            <div class="sub">Sẵn sàng tiếp nhận</div>
          </div>
        </div>
        <div class="stat inuse">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7v11"/><path d="M21 18V9a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v9"/><line x1="3" y1="18" x2="21" y2="18"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Đang sử dụng</div>
            <div class="val"><?php echo $dang_su_dung; ?></div>
            <div class="sub">Công suất <?php echo h($ty_le_su_dung); ?>% · tổng <?php echo $tongGiuong; ?> giường</div>
          </div>
        </div>
        <div class="stat today">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tiếp nhận hôm nay</div>
            <div class="val"><?php echo $tiep_nhan_hom_nay; ?></div>
            <div class="sub"><?php echo $is_admin ? 'Toàn viện' : 'Khoa ' . h($user_ten_khoa); ?></div>
          </div>
        </div>
      </div>

      <div class="split-layout">

        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3>Bệnh nhân chờ vào giường</h3>
              <span class="badge-count" id="badge-so-cho"><?php echo count($ds_cho); ?></span>
            </div>
            <div class="search-box-mini">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              <input type="text" id="tim-cho" placeholder="Tìm tên, mã hồ sơ, CCCD, SĐT...">
            </div>
          </div>

          <div class="filter-chips" id="chips">
            <button type="button" class="filter-chip active" data-loc="all">Tất cả</button>
            <button type="button" class="filter-chip" data-loc="high">Ưu tiên cao</button>
            <?php if ($is_admin): ?>
              <?php foreach ($khoaCoCho as $maK => $tenK): ?>
                <button type="button" class="filter-chip" data-loc="khoa:<?php echo (int)$maK; ?>"><?php echo h($tenK); ?></button>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div class="patient-waiting-list" id="ds-cho">
            <?php if (empty($ds_cho)): ?>
              <p style="padding: 20px; text-align: center; color: #666;">Không có bệnh nhân nào đang chờ. Bấm "Tiếp nhận mới" để thêm bệnh nhân.</p>
            <?php else: ?>
              <?php foreach ($ds_cho as $i => $bn):
                $tuoi = tinhTuoi($bn['NgaySinh']);
                $tu = explode(' ', trim($bn['HoTen']));
                $initials = mb_substr($tu[0], 0, 1, 'UTF-8') . mb_substr(end($tu), 0, 1, 'UTF-8');
                $cao = $bn['MucDoUuTien'] !== 'BINH_THUONG';
                $timKiem = mb_strtolower($bn['HoTen'] . ' ' . $bn['MaHoSo'] . ' ' . $bn['CCCD'] . ' ' . $bn['SoDienThoai'] . ' ' . $bn['ChanDoanSoBo'], 'UTF-8');
              ?>
              <div class="waiting-item <?php echo $i === $idxChon ? 'selected' : ''; ?>"
                   data-ma-tiep-nhan="<?php echo (int)$bn['MaTiepNhan']; ?>"
                   data-ho-ten="<?php echo h($bn['HoTen']); ?>"
                   data-ma-ho-so="<?php echo h($bn['MaHoSo']); ?>"
                   data-ngay-sinh="<?php echo h($bn['NgaySinh']); ?>"
                   data-gioi-tinh="<?php echo h($bn['GioiTinh']); ?>"
                   data-ma-khoa="<?php echo (int)$bn['MaKhoa']; ?>"
                   data-uu-tien="<?php echo h($bn['MucDoUuTien']); ?>"
                   data-bac-si="<?php echo h($bn['BacSiTiepNhan']); ?>"
                   data-chan-doan="<?php echo h($bn['ChanDoanSoBo']); ?>"
                   data-ghi-chu="<?php echo h($bn['GhiChu']); ?>"
                   data-cao="<?php echo $cao ? 1 : 0; ?>"
                   data-search="<?php echo h($timKiem); ?>">
                <div class="waiting-avatar"><?php echo h($initials); ?></div>
                <div class="waiting-info">
                  <div class="waiting-name"><?php echo h($bn['HoTen']); ?></div>
                  <div class="waiting-meta"><?php echo h(TN_GIOI_TINH[$bn['GioiTinh']] ?? $bn['GioiTinh']); ?> · <?php echo h($tuoi); ?> tuổi · HS <?php echo h($bn['MaHoSo']); ?></div>
                  <div class="waiting-tags">
                    <span class="tag-priority <?php echo $cao ? 'high' : 'normal'; ?>"><?php echo h(TN_UU_TIEN[$bn['MucDoUuTien']] ?? ''); ?></span>
                    <span class="tag-dept"><?php echo h($bn['TenKhoa']); ?></span>
                  </div>
                </div>
                <div class="waiting-time" title="Tiếp nhận lúc <?php echo h(date('d/m/Y H:i', strtotime($bn['NgayGioTiepNhan']))); ?>"><?php echo h(tnThoiGianCho($bn['NgayGioTiepNhan'])); ?></div>
              </div>
              <?php endforeach; ?>
              <p id="khong-ket-qua" style="padding: 20px; text-align: center; color: #666;" hidden>Không có bệnh nhân phù hợp với bộ lọc.</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel" id="form-tiepnhan-panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3>Thông tin tiếp nhận</h3>
            </div>
            <span class="panel-badge" id="badge-ma-bn"><?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['MaHoSo']) : 'Chưa chọn'; ?></span>
          </div>

          <form class="panel-body" id="form-tiepnhan" method="POST" action="tiepnhanbenhnhan.php">
            <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
            <input type="hidden" name="action" value="phan_giuong">
            <input type="hidden" name="ma_tiep_nhan" id="input-ma-tiep-nhan" value="<?php echo $benh_nhan_mac_dinh ? (int)$benh_nhan_mac_dinh['MaTiepNhan'] : ''; ?>">
            <?php if (!$is_admin && $user_ma_khoa): ?>
              <input type="hidden" name="khoa" value="<?php echo (int)$user_ma_khoa; ?>">
            <?php endif; ?>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              Thông tin bệnh nhân
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Mã bệnh nhân</label>
                <input type="text" id="input-ma-bn" value="<?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['MaHoSo']) : ''; ?>" disabled>
              </div>
              <div class="form-group">
                <label>Họ và tên</label>
                <input type="text" id="input-ho-ten" value="<?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['HoTen']) : ''; ?>" disabled>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Ngày sinh</label>
                <input type="date" id="input-ngay-sinh" value="<?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['NgaySinh']) : ''; ?>" disabled>
              </div>
              <div class="form-group">
                <label>Giới tính</label>
                <select id="input-gioi-tinh" disabled>
                  <?php foreach (TN_GIOI_TINH as $ma => $nhan): ?>
                    <option value="<?php echo h($ma); ?>" <?php echo ($benh_nhan_mac_dinh && $benh_nhan_mac_dinh['GioiTinh'] === $ma) ? 'selected' : ''; ?>><?php echo h($nhan); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7v11"/><path d="M21 18V9a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v9"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
              Chỉ định giường
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Khoa <span class="req">*</span></label>
                <?php if ($is_admin): ?>
                  <select name="khoa" id="sel-khoa" <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>></select>
                <?php else: ?>
                  <input type="text" value="<?php echo h($user_ten_khoa); ?>" disabled>
                  <div class="locked-khoa-note">🔒 Bạn chỉ được tiếp nhận bệnh nhân thuộc khoa của mình</div>
                <?php endif; ?>
              </div>
              <div class="form-group">
                <label>Buồng <span class="req">*</span></label>
                <select name="buong" id="sel-phong" <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>></select>
              </div>
            </div>

            <div class="form-group">
              <label>Chọn giường trống <span class="req">*</span></label>
              <div class="bed-picker" id="bed-picker"></div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Loại giường</label>
                <input type="text" value="Giường thường · 1 người" disabled>
              </div>
              <div class="form-group">
                <label>Ngày vào viện <span class="req">*</span></label>
                <input type="datetime-local" name="ngay_vao_vien" id="input-ngay-vao" value="<?php echo $benh_nhan_mac_dinh ? date('Y-m-d\TH:i', strtotime($benh_nhan_mac_dinh['NgayGioTiepNhan'])) : date('Y-m-d\TH:i'); ?>" max="<?php echo date('Y-m-d\TH:i'); ?>" <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>>
              </div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
              Thông tin y tế
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Bác sĩ điều trị</label>
                <select name="bac_si" id="sel-bacsi" <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>></select>
              </div>
              <div class="form-group">
                <label>Mức độ ưu tiên</label>
                <select name="muc_do_uu_tien" id="sel-uutien" <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>>
                  <?php foreach (TN_UU_TIEN as $ma => $nhan): ?>
                    <option value="<?php echo h($ma); ?>"><?php echo h($nhan); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label>Chẩn đoán ban đầu <span class="req">*</span></label>
              <textarea rows="3" name="chan_doan" id="txt-chan-doan" maxlength="255" required placeholder="Nhập chẩn đoán ban đầu..." <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>><?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['ChanDoanSoBo']) : ''; ?></textarea>
            </div>

            <div class="form-group">
              <label>Ghi chú</label>
              <textarea rows="2" name="ghi_chu" id="txt-ghi-chu" maxlength="255" placeholder="Nhập ghi chú thêm (nếu có)..." <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>><?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['GhiChu']) : ''; ?></textarea>
            </div>

            <div class="info-warning">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
              <div>
                Khi xác nhận, hệ thống sẽ:
                <ul>
                  <li>Gán bệnh nhân <strong id="warn-ten-bn"><?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['HoTen']) : '—'; ?></strong> vào giường <strong id="warn-ma-giuong">—</strong></li>
                  <li>Đổi trạng thái giường sang "Đang điều trị"</li>
                  <li>Ghi nhận vào lịch sử sử dụng giường</li>
                </ul>
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-secondary" id="btn-huy-form" <?php echo $coQuyenThem || $coQuyenSua ? '' : 'disabled'; ?>>Hủy</button>
              <?php if ($coQuyenThem || $coQuyenSua): ?>
              <button type="submit" class="btn btn-primary" id="btn-luu-form">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg>
                Xác nhận tiếp nhận
              </button>
              <?php endif; ?>
            </div>

          </form>
        </div>

      </div>

    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">
      Đang chọn: <strong id="status-ten-bn"><?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['HoTen']) : 'Chưa chọn'; ?></strong>
      · <span id="status-ma-hs"><?php echo $benh_nhan_mac_dinh ? h($benh_nhan_mac_dinh['MaHoSo']) : '—'; ?></span>
      <?php if (!$is_admin && $user_ten_khoa): ?>
        · Khoa: <strong><?php echo h($user_ten_khoa); ?></strong>
      <?php endif; ?>
    </div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo h($ho_ten_nv); ?> — <?php echo h($vai_tro_nv); ?></div>
    <div class="sb-item"><?php echo date('d/m/Y H:i'); ?></div>
  </footer>

</div>

<?php if ($coQuyenThem): ?>
<dialog id="dlg-moi" class="tn-dlg">
  <form method="POST" action="tiepnhanbenhnhan.php" class="dlg-body" id="form-moi" autocomplete="off">
    <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
    <input type="hidden" name="action" value="tiep_nhan_moi">
    <input type="hidden" name="ma_benh_nhan" id="moi-ma-bn" value="">
    <h4>Tiếp nhận bệnh nhân mới</h4>

    <div class="form-section-title">Hồ sơ bệnh nhân</div>
    <div class="form-group">
      <label>Tìm hồ sơ đã có (tên, mã hồ sơ, CCCD, số điện thoại)</label>
      <input type="text" id="moi-tim" placeholder="Gõ ít nhất 2 ký tự để tìm...">
      <div class="bn-results" id="moi-ket-qua" hidden></div>
      <div class="bn-chip" id="moi-da-chon" hidden>
        <span id="moi-da-chon-ten"></span>
        <button type="button" class="lnk red" id="moi-bo-chon">Bỏ chọn</button>
      </div>
    </div>

    <div id="moi-nhom-moi">
      <div style="color:#605e5c;font-size:12.5px;margin-bottom:8px">Nếu chưa có hồ sơ, nhập thông tin bệnh nhân mới:</div>
      <div class="form-row">
        <div class="form-group"><label>Họ và tên <span class="req">*</span></label><input type="text" name="ho_ten" id="moi-ho-ten" maxlength="100" required></div>
        <div class="form-group"><label>Ngày sinh <span class="req">*</span></label><input type="date" name="ngay_sinh" id="moi-ngay-sinh" max="<?php echo date('Y-m-d'); ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Giới tính <span class="req">*</span></label>
          <select name="gioi_tinh" id="moi-gioi-tinh" required>
            <?php foreach (TN_GIOI_TINH as $ma => $nhan): ?><option value="<?php echo h($ma); ?>"><?php echo h($nhan); ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>CCCD</label><input type="text" name="cccd" maxlength="20" inputmode="numeric" placeholder="9 hoặc 12 chữ số"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Số điện thoại</label><input type="text" name="sdt" maxlength="15"></div>
        <div class="form-group"><label>Số thẻ BHYT</label><input type="text" name="bhyt" maxlength="25"></div>
      </div>
      <div class="form-group"><label>Địa chỉ</label><input type="text" name="dia_chi" maxlength="255"></div>
      <div class="form-row">
        <div class="form-group"><label>Người liên hệ</label><input type="text" name="nguoi_lien_he" maxlength="100"></div>
        <div class="form-group"><label>SĐT người liên hệ</label><input type="text" name="sdt_lien_he" maxlength="15"></div>
      </div>
    </div>

    <div class="form-section-title">Thông tin tiếp nhận</div>
    <div class="form-row">
      <div class="form-group"><label>Khoa <span class="req">*</span></label>
        <?php if ($is_admin): ?>
          <select name="ma_khoa" id="moi-khoa" required>
            <option value="">— Chọn khoa —</option>
            <?php foreach ($ds_khoa as $k): ?><option value="<?php echo (int)$k['MaKhoa']; ?>"><?php echo h($k['TenKhoa']); ?></option><?php endforeach; ?>
          </select>
        <?php else: ?>
          <input type="text" value="<?php echo h($user_ten_khoa); ?>" disabled>
          <input type="hidden" name="ma_khoa" value="<?php echo (int)$user_ma_khoa; ?>">
          <div class="locked-khoa-note">🔒 Khoa đã bị khóa theo tài khoản của bạn</div>
        <?php endif; ?>
      </div>
      <div class="form-group"><label>Mức độ ưu tiên</label>
        <select name="muc_do_uu_tien">
          <?php foreach (TN_UU_TIEN as $ma => $nhan): ?><option value="<?php echo h($ma); ?>"><?php echo h($nhan); ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group"><label>Bác sĩ tiếp nhận</label>
      <select name="bac_si" id="moi-bacsi"><option value="">— Chưa chỉ định —</option></select>
    </div>
    <div class="form-group"><label>Lý do nhập viện</label><input type="text" name="ly_do" maxlength="255"></div>
    <div class="form-group"><label>Chẩn đoán sơ bộ <span class="req">*</span></label><textarea name="chan_doan" rows="2" maxlength="255" required></textarea></div>
    <div class="form-group"><label>Ghi chú</label><textarea name="ghi_chu" rows="2" maxlength="255"></textarea></div>

    <div class="acts">
      <button type="button" class="btn btn-secondary" data-dong="dlg-moi">Hủy</button>
      <button type="submit" class="btn btn-primary">Tiếp nhận</button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<dialog id="dlg-lichsu" class="tn-dlg" style="width:860px">
  <div class="dlg-body">
    <h4>Lịch sử tiếp nhận gần đây (30 lượt mới nhất)</h4>
    <table>
      <thead><tr><th>Số phiếu</th><th>Bệnh nhân</th><th>Khoa</th><th>Giường</th><th>Vào viện</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php if (!$ds_lich_su): ?><tr><td colspan="7" style="text-align:center;color:#605e5c">Chưa có lượt tiếp nhận nào.</td></tr><?php endif; ?>
        <?php foreach ($ds_lich_su as $ls): ?>
        <tr>
          <td>TN-<?php echo str_pad((string)$ls['MaTiepNhan'], 6, '0', STR_PAD_LEFT); ?></td>
          <td><strong><?php echo h($ls['HoTen']); ?></strong><br><span style="color:#605e5c"><?php echo h($ls['MaHoSo']); ?></span></td>
          <td><?php echo h($ls['TenKhoa']); ?></td>
          <td><?php echo h($ls['giuong'] ?? '—'); ?></td>
          <td><?php echo h(date('d/m/Y H:i', strtotime($ls['NgayGioTiepNhan']))); ?></td>
          <td><?php echo h(TN_TRANG_THAI[$ls['TrangThai']] ?? $ls['TrangThai']); ?><?php echo $ls['MucDoUuTien'] === 'CAP_CUU' ? ' · <strong style="color:#a8231a">Cấp cứu</strong>' : ''; ?></td>
          <td>
            <a href="tiepnhanbenhnhan.php?in=<?php echo (int)$ls['MaTiepNhan']; ?>" target="_blank" rel="noopener">In phiếu</a>
            <?php if ($ls['TrangThai'] === 'CHO_PHAN_GIUONG' && $coQuyenSua): ?>
              <button type="button" class="lnk red" data-huy-tn="<?php echo (int)$ls['MaTiepNhan']; ?>">Hủy tiếp nhận</button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="acts"><button type="button" class="btn btn-secondary" data-dong="dlg-lichsu">Đóng</button></div>
  </div>
</dialog>

<dialog id="dlg-huongdan" class="tn-dlg" style="width:520px">
  <div class="dlg-body">
    <h4>Hướng dẫn tiếp nhận</h4>
    <ol>
      <li>Bệnh nhân mới: bấm <strong>Tiếp nhận mới</strong>, chọn hồ sơ có sẵn hoặc nhập hồ sơ mới, chọn khoa và chẩn đoán.</li>
      <li>Chọn bệnh nhân trong danh sách chờ (có thể tìm hoặc lọc theo ưu tiên, khoa).</li>
      <li>Chọn khoa, buồng và một giường trống ở khung bên phải.</li>
      <li>Kiểm tra chẩn đoán, bác sĩ, mức độ ưu tiên rồi bấm <strong>Xác nhận tiếp nhận</strong>.</li>
      <li>Bấm <strong>In phiếu tiếp nhận</strong> để in phiếu cho bệnh nhân đang chọn, hoặc <strong>Lịch sử</strong> để xem và in lại phiếu cũ.</li>
      <?php if (!$is_admin): ?>
      <li>🔒 <strong>Lưu ý:</strong> Tài khoản của bạn chỉ được tiếp nhận bệnh nhân thuộc <strong>Khoa <?php echo h($user_ten_khoa); ?></strong>.</li>
      <?php endif; ?>
    </ol>
    <div class="acts"><button type="button" class="btn btn-primary" data-dong="dlg-huongdan">Đã hiểu</button></div>
  </div>
</dialog>

<?php if ($coQuyenSua): ?>
<form id="form-huy-tn" method="POST" action="tiepnhanbenhnhan.php" style="display:none">
  <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
  <input type="hidden" name="action" value="huy_tiep_nhan">
  <input type="hidden" name="ma_tiep_nhan" id="huy-ma-tn" value="">
  <input type="hidden" name="ly_do" id="huy-ly-do" value="">
</form>
<?php endif; ?>

<script>
(function () {
  var D = <?php echo json_encode($duLieuJs, $jsonFlags); ?>;
  var CO_THONG_BAO_THANH_CONG = <?php echo json_encode($thongBao && $thongBao['loai'] === 'success' ? $thongBao['nd'] : '', $jsonFlags); ?>;
  var CO_QUYEN_THEM = <?php echo $coQuyenThem ? 'true' : 'false'; ?>;
  var CO_QUYEN_SUA  = <?php echo $coQuyenSua ? 'true' : 'false'; ?>;
  var IS_ADMIN = <?php echo $is_admin ? 'true' : 'false'; ?>;
  var USER_MA_KHOA = <?php echo $user_ma_khoa ? (int)$user_ma_khoa : 0; ?>;
  var $ = function (id) { return document.getElementById(id); };
  var NHAN_GIUONG = { TRONG: 'Trống', DANG_DIEU_TRI: 'Có BN', 'VỆ SINH': 'Vệ sinh', CHO_VE_SINH: 'Vệ sinh', BAO_TRI: 'Bảo trì', HONG: 'Hỏng' };

  function pad2(n) { return (n < 10 ? '0' : '') + n; }
  function boDau(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }
  function showToast(message) {
    var old = document.querySelector('.toast-notification');
    if (old) old.remove();
    var t = document.createElement('div');
    t.className = 'toast-notification';
    t.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>';
    var sp = document.createElement('span');
    sp.textContent = message;
    t.appendChild(sp);
    document.body.appendChild(t);
    setTimeout(function () { t.classList.add('show'); }, 10);
    setTimeout(function () { t.classList.remove('show'); setTimeout(function () { t.remove(); }, 300); }, 2600);
  }
  function tenKhoa(id) { var k = D.khoa.filter(function (x) { return x.id === id; })[0]; return k ? k.ten : ''; }

  var selKhoa = $('sel-khoa'), selPhong = $('sel-phong'), picker = $('bed-picker');

  if (selKhoa) {
    D.khoa.forEach(function (k) {
      var o = document.createElement('option'); o.value = k.id; o.textContent = k.ten; selKhoa.appendChild(o);
    });
  }

  function phongCuaKhoa(maKhoa) { return D.phong.filter(function (p) { return p.khoa === maKhoa; }); }
  function getCurrentKhoa() {
    if (selKhoa) return parseInt(selKhoa.value, 10);
    return USER_MA_KHOA;
  }

  function capNhatCay() {
    var maKhoa = getCurrentKhoa(), maPhong = parseInt(selPhong.value, 10);
    document.querySelectorAll('#tree-khoa li').forEach(function (li) {
      li.classList.toggle('active', parseInt(li.getAttribute('data-khoa'), 10) === maKhoa);
    });
    document.querySelectorAll('#tree-phong li').forEach(function (li) {
      var thuoc = parseInt(li.getAttribute('data-khoa'), 10) === maKhoa;
      li.style.display = thuoc ? '' : 'none';
      li.classList.toggle('active', parseInt(li.getAttribute('data-phong'), 10) === maPhong);
    });
    var p = D.phong.filter(function (x) { return x.id === maPhong; })[0];
    $('page-sub').textContent = (tenKhoa(maKhoa) || 'Chưa chọn khoa') + (p ? ' · ' + p.ten : '') + ' · ' + new Date().toLocaleDateString('vi-VN');
  }

  function capNhatNut() {
    if (!CO_QUYEN_THEM && !CO_QUYEN_SUA) return;
    var coBN = $('input-ma-tiep-nhan').value !== '';
    var coGiuong = !!document.querySelector('#bed-picker input[name="bed"]:checked');
    ['btn-luu', 'btn-luu-form'].forEach(function (id) { 
        var el = $(id); if(el) el.disabled = !(coBN && coGiuong); 
    });
    var ck = document.querySelector('#bed-picker input[name="bed"]:checked');
    $('warn-ma-giuong').textContent = ck ? ck.getAttribute('data-ma') : '—';
  }

  function veGiuong(maPhong) {
    picker.innerHTML = '';
    var p = D.phong.filter(function (x) { return x.id === maPhong; })[0];
    var ds = D.giuong.filter(function (g) { return g.phong === maPhong; });
    if (!p || !ds.length) {
      var n = document.createElement('div'); n.className = 'bed-note';
      n.textContent = p ? 'Buồng này chưa có giường nào.' : 'Chưa có buồng nào trong khoa này.';
      picker.appendChild(n); capNhatNut(); return;
    }
    var daChon = false;
    ds.forEach(function (g) {
      var rong = g.tt === 'TRONG';
      var cls = rong ? 'available' : (g.tt === 'DANG_DIEU_TRI' ? 'occupied' : (g.tt === 'BAO_TRI' || g.tt === 'HONG' ? 'maintenance' : 'cleaning'));
      var lb = document.createElement('label'); lb.className = 'bed-option ' + cls;
      var ip = document.createElement('input'); ip.type = 'radio'; ip.name = 'bed'; ip.value = g.id; ip.disabled = !rong || (!CO_QUYEN_THEM && !CO_QUYEN_SUA);
      ip.setAttribute('data-ma', p.so + '-' + pad2(g.so));
      var c = document.createElement('span'); c.className = 'bed-code'; c.textContent = p.so + '-' + pad2(g.so);
      var s = document.createElement('span'); s.className = 'bed-status'; s.textContent = NHAN_GIUONG[g.tt] || g.tt;
      lb.appendChild(ip); lb.appendChild(c); lb.appendChild(s);
      if (rong && !daChon) { ip.checked = true; lb.classList.add('selected'); daChon = true; }
      if (rong && (CO_QUYEN_THEM || CO_QUYEN_SUA)) {
        lb.addEventListener('click', function () {
          picker.querySelectorAll('.bed-option').forEach(function (o) { o.classList.remove('selected'); });
          lb.classList.add('selected'); ip.checked = true; capNhatNut();
        });
      }
      picker.appendChild(lb);
    });
    capNhatNut();
  }

  function veBuong(maKhoa, uuTienPhong) {
    selPhong.innerHTML = '';
    var ds = phongCuaKhoa(maKhoa);
    ds.forEach(function (p) {
      var o = document.createElement('option'); o.value = p.id;
      o.textContent = p.ten + ' (' + p.trong + '/' + p.tong + ' trống)'; selPhong.appendChild(o);
    });
    var chon = ds.filter(function (p) { return p.id === uuTienPhong; })[0] || ds.filter(function (p) { return p.trong > 0; })[0] || ds[0];
    if (chon) selPhong.value = chon.id;
    veGiuong(chon ? chon.id : 0);
    capNhatCay();
  }

  function veBacSi(maKhoa, tenDangChon) {
    var sel = $('sel-bacsi'); if(!sel) return; 
    sel.innerHTML = '';
    var o0 = document.createElement('option'); o0.value = ''; o0.textContent = '— Chưa chỉ định —'; sel.appendChild(o0);
    var ds = D.bacsi.filter(function (b) { return b.khoa === maKhoa || b.khoa === 0; });
    if (!ds.length) ds = D.bacsi;
    if (tenDangChon && !ds.some(function (b) { return b.ten === tenDangChon; })) ds = ds.concat([{ ten: tenDangChon, khoa: 0 }]);
    ds.forEach(function (b) { var o = document.createElement('option'); o.value = b.ten; o.textContent = b.ten; sel.appendChild(o); });
    sel.value = tenDangChon || '';
  }

  // ============================================================
  // 🔧 HÀM MỚI: Vẽ dropdown bác sĩ trong modal — CHỈ LẤY BÁC SĨ THUỘC KHOA
  // ============================================================
  function veBacSiTrongModal(maKhoa, tenDangChon) {
    var sel = $('moi-bacsi'); if (!sel) return;
    sel.innerHTML = '<option value="">— Chưa chỉ định —</option>';

    // 🔧 SỬA: Bỏ điều kiện b.khoa > 0 để bao gồm cả những bác sĩ chưa được phân khoa (NULL)
    // So khớp chính xác mã khoa (đã được chuyển thành số trong PHP)
    var ds = D.bacsi.filter(function (b) {
      return Number(b.khoa) === Number(maKhoa);
    });

    if (ds.length === 0) {
      var o = document.createElement('option');
      o.value = ''; o.textContent = '— Khoa này chưa có bác sĩ —';
      o.disabled = true;
      sel.appendChild(o);
      return;
    }

    ds.forEach(function (b) {
      var o = document.createElement('option');
      o.value = b.ten;
      o.textContent = b.ten;
      sel.appendChild(o);
    });

    if (tenDangChon && ds.some(function (b) { return b.ten === tenDangChon; })) {
      sel.value = tenDangChon;
    }
  }

  if (selKhoa) {
    selKhoa.addEventListener('change', function () { veBuong(parseInt(selKhoa.value, 10), 0); veBacSi(parseInt(selKhoa.value, 10), ''); });
  }
  if (selPhong) {
    selPhong.addEventListener('change', function () { veGiuong(parseInt(selPhong.value, 10)); capNhatCay(); });
  }

  document.querySelectorAll('#tree-khoa li').forEach(function (li) {
    li.addEventListener('click', function () {
      if (selKhoa) {
        selKhoa.value = li.getAttribute('data-khoa');
        selKhoa.dispatchEvent(new Event('change'));
      }
    });
  });
  document.querySelectorAll('#tree-phong li').forEach(function (li) {
    li.addEventListener('click', function () { selPhong.value = li.getAttribute('data-phong'); selPhong.dispatchEvent(new Event('change')); });
  });

  var items = Array.prototype.slice.call(document.querySelectorAll('.waiting-item'));

  function chonBenhNhan(el, thongBao) {
    items.forEach(function (i) { i.classList.remove('selected'); });
    el.classList.add('selected');
    var g = function (k) { return el.getAttribute('data-' + k) || ''; };
    $('input-ma-tiep-nhan').value = g('ma-tiep-nhan');
    $('input-ma-bn').value = g('ma-ho-so');
    $('input-ho-ten').value = g('ho-ten');
    $('input-ngay-sinh').value = g('ngay-sinh');
    $('input-gioi-tinh').value = g('gioi-tinh');
    $('txt-chan-doan').value = g('chan-doan');
    $('txt-ghi-chu').value = g('ghi-chu');
    $('sel-uutien').value = g('uu-tien') || 'BINH_THUONG';
    $('badge-ma-bn').textContent = g('ma-ho-so');
    $('warn-ten-bn').textContent = g('ho-ten');
    $('status-ten-bn').textContent = g('ho-ten');
    $('status-ma-hs').textContent = g('ma-ho-so');
    var maKhoa = parseInt(g('ma-khoa'), 10) || (D.khoa[0] ? D.khoa[0].id : 0);
    if (selKhoa) selKhoa.value = maKhoa;
    veBuong(maKhoa, 0);
    veBacSi(maKhoa, g('bac-si'));
    if (thongBao) showToast('Đã chọn: ' + g('ho-ten'));
  }

  items.forEach(function (el) { el.addEventListener('click', function () { chonBenhNhan(el, true); }); });

  var locHienTai = 'all';
  function apDungLoc() {
    var q = boDau($('tim-cho').value.trim()), dem = 0;
    items.forEach(function (el) {
      var ok = boDau(el.getAttribute('data-search')).indexOf(q) !== -1;
      if (ok && locHienTai === 'high') ok = el.getAttribute('data-cao') === '1';
      if (ok && locHienTai.indexOf('khoa:') === 0) ok = el.getAttribute('data-ma-khoa') === locHienTai.slice(5);
      el.hidden = !ok; if (ok) dem++;
    });
    var kq = $('khong-ket-qua'); if (kq) kq.hidden = dem > 0 || items.length === 0;
    $('badge-so-cho').textContent = dem === items.length ? items.length : dem + '/' + items.length;
  }
  $('tim-cho').addEventListener('input', apDungLoc);
  document.querySelectorAll('#chips .filter-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      document.querySelectorAll('#chips .filter-chip').forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active'); locHienTai = chip.getAttribute('data-loc'); apDungLoc();
    });
  });

  function huyThaoTac() { if (confirm('Hủy thao tác tiếp nhận?')) window.location.href = 'tiepnhanbenhnhan.php'; }
  if($('btn-huy')) $('btn-huy').addEventListener('click', huyThaoTac);
  if($('btn-huy-form')) $('btn-huy-form').addEventListener('click', huyThaoTac);

  if($('form-tiepnhan')) {
      $('form-tiepnhan').addEventListener('submit', function (e) {
        var ck = document.querySelector('#bed-picker input[name="bed"]:checked');
        if (!$('input-ma-tiep-nhan').value) { e.preventDefault(); showToast('Hãy chọn bệnh nhân cần tiếp nhận'); return; }
        if (!ck) { e.preventDefault(); showToast('Hãy chọn một giường trống'); return; }
        if (!confirm('Xác nhận phân giường ' + ck.getAttribute('data-ma') + ' cho ' + $('input-ho-ten').value + '?')) e.preventDefault();
      });
  }

  $('btn-in').addEventListener('click', function () {
    var ma = $('input-ma-tiep-nhan').value;
    if (!ma) { showToast('Hãy chọn một bệnh nhân để in phiếu'); return; }
    window.open('tiepnhanbenhnhan.php?in=' + encodeURIComponent(ma), '_blank');
  });
  $('btn-lichsu').addEventListener('click', function () { $('dlg-lichsu').showModal(); });
  $('btn-huongdan').addEventListener('click', function () { $('dlg-huongdan').showModal(); });
  document.querySelectorAll('[data-dong]').forEach(function (b) { b.addEventListener('click', function () { $(b.getAttribute('data-dong')).close(); }); });
  document.querySelectorAll('dialog').forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); });

  document.querySelectorAll('[data-huy-tn]').forEach(function (b) {
    b.addEventListener('click', function () {
      var ly = prompt('Nhập lý do hủy tiếp nhận:');
      if (ly === null) return;
      if (!ly.trim()) { alert('Phải nhập lý do hủy tiếp nhận.'); return; }
      $('huy-ma-tn').value = b.getAttribute('data-huy-tn'); $('huy-ly-do').value = ly.trim(); $('form-huy-tn').submit();
    });
  });

  var timer = null;
  function datCheDoBenhNhanCo(co) {
    $('moi-nhom-moi').style.display = co ? 'none' : '';
    ['moi-ho-ten', 'moi-ngay-sinh', 'moi-gioi-tinh'].forEach(function (id) { $(id).required = !co; });
  }
  function boChonBN() {
    $('moi-ma-bn').value = ''; $('moi-da-chon').hidden = true; $('moi-tim').hidden = false; datCheDoBenhNhanCo(false);
  }

  // ============================================================
  // 🔧 ĐÃ SỬA: Nút "Tiếp nhận mới" dùng veBacSiTrongModal()
  // ============================================================
  if($('btn-moi')) {
      $('btn-moi').addEventListener('click', function () {
        $('form-moi').reset(); boChonBN(); $('moi-ket-qua').hidden = true;

        // Xác định khoa hiện tại:
        //  - Admin: lấy giá trị dropdown "moi-khoa"
        //  - User thường: lấy USER_MA_KHOA (khoa bị khóa)
        var maKhoa = 0;
        var tenMacDinh = '';
        if (IS_ADMIN) {
            maKhoa = $('moi-khoa') ? (parseInt($('moi-khoa').value, 10) || 0) : 0;
        } else {
            maKhoa = USER_MA_KHOA;
            // Tự động chọn tên bác sĩ đang đăng nhập làm mặc định
            tenMacDinh = '<?php echo addslashes($ho_ten_nv); ?>';
        }

        veBacSiTrongModal(maKhoa, tenMacDinh);
        $('dlg-moi').showModal();
      });
  }
  if($('moi-bo-chon')) $('moi-bo-chon').addEventListener('click', boChonBN);
  if($('moi-tim')) {
      $('moi-tim').addEventListener('input', function () {
        var q = this.value.trim(), box = $('moi-ket-qua');
        clearTimeout(timer);
        if (q.length < 2) { box.hidden = true; return; }
        timer = setTimeout(function () {
          fetch('tiepnhanbenhnhan.php?tim_bn=' + encodeURIComponent(q), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (ds) {
              box.innerHTML = ''; box.hidden = false;
              if (!ds.length) { var n = document.createElement('div'); n.className = 'off'; n.textContent = 'Không tìm thấy hồ sơ. Hãy nhập thông tin bệnh nhân mới bên dưới.'; box.appendChild(n); return; }
              ds.forEach(function (b) {
                var d = document.createElement('div');
                var ngay = b.NgaySinh ? b.NgaySinh.split('-').reverse().join('/') : '';
                d.textContent = b.HoTen + ' · ' + b.MaHoSo + ' · ' + ngay + (b.CCCD ? ' · CCCD ' + b.CCCD : '') + (parseInt(b.coLuotMo, 10) ? ' (đang có lượt nội trú chưa kết thúc)' : '');
                if (parseInt(b.coLuotMo, 10)) { d.className = 'off'; }
                else d.addEventListener('click', function () {
                  $('moi-ma-bn').value = b.MaBenhNhan; $('moi-da-chon-ten').textContent = b.HoTen + ' · ' + b.MaHoSo + ' · ' + ngay;
                  $('moi-da-chon').hidden = false; $('moi-tim').hidden = true; box.hidden = true; datCheDoBenhNhanCo(true);
                });
                box.appendChild(d);
              });
            })
            .catch(function () { box.hidden = false; box.innerHTML = ''; var n = document.createElement('div'); n.className = 'off'; n.textContent = 'Không tìm được hồ sơ, vui lòng thử lại.'; box.appendChild(n); });
        }, 300);
      });
  }

  // ============================================================
  // 🔧 ĐÃ SỬA: Dropdown "Khoa" trong modal dùng veBacSiTrongModal()
  // ============================================================
  if($('moi-khoa')) {
      $('moi-khoa').addEventListener('change', function () {
        var maKhoa = parseInt(this.value, 10) || 0;
        var cu = $('moi-bacsi') ? $('moi-bacsi').value : '';
        veBacSiTrongModal(maKhoa, cu);
      });
  }

  var dau = document.querySelector('.waiting-item.selected');
  if (dau) { chonBenhNhan(dau, false); }
  else {
    var k0 = selKhoa ? (D.khoa[0] ? D.khoa[0].id : 0) : USER_MA_KHOA;
    if (selKhoa) selKhoa.value = k0;
    veBuong(k0, 0);
    veBacSi(k0, '');
  }
  capNhatNut();
  if (CO_THONG_BAO_THANH_CONG) showToast(CO_THONG_BAO_THANH_CONG);
})();
</script>

</body>
</html>