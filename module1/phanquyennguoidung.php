<?php
/**
 * ============================================================
 * TRANG PHÂN QUYỀN NGƯỜI DÙNG + QUẢN LÝ TÀI KHOẢN + PHÂN QUYỀN KHOA
 * Hệ thống Quản lý Giường bệnh — Bệnh viện Đa khoa Trung ương
 *
 * 🔧 SỬA LẦN 5:
 *   - Thêm tùy chọn "Tất cả khoa" (value="-1") cho Thêm/Sửa người dùng
 *   - Xử lý MaKhoa = NULL khi chọn "Tất cả khoa" / "Chưa phân khoa" và gán toàn bộ khoa vào phan_quyen_khoa
 * ============================================================
 */

session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: dangnhap.php');
    exit;
}

$ho_ten_nv  = $_SESSION['ho_ten']  ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';

$save_success = '';
$save_error   = '';

// ==================== DANH SÁCH CHỨC NĂNG ====================
$DS_CHUC_NANG = [
    'Quản lý danh mục',
    'Sơ đồ giường bệnh',
    'Cập nhật trạng thái giường',
    'Tiếp nhận & chuyển giường',
    'Phân công lịch trực',
    'Báo cáo thống kê',
    'Cấu hình hệ thống'
];

// ==================== DANH SÁCH VAI TRÒ ====================
$DS_VAI_TRO = ['ADMIN', 'GIAM_DOC', 'BAC_SI', 'DIEU_DUONG', 'KY_THUAT_VIEN', 'THU_NGAN'];

// ==================== MẪU QUYỀN THEO VAI TRÒ ====================
$MAU_QUYEN = [
    'ADMIN' => [
        'Quản lý danh mục'           => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1],
        'Sơ đồ giường bệnh'          => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1],
        'Cập nhật trạng thái giường' => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1],
        'Tiếp nhận & chuyển giường'  => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1],
        'Phân công lịch trực'        => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1],
        'Báo cáo thống kê'           => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1],
        'Cấu hình hệ thống'          => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1],
    ],
    'GIAM_DOC' => [
        'Quản lý danh mục'           => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>1],
        'Sơ đồ giường bệnh'          => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>1],
        'Cập nhật trạng thái giường' => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Tiếp nhận & chuyển giường'  => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>1],
        'Phân công lịch trực'        => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>1],
        'Báo cáo thống kê'           => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>1],
        'Cấu hình hệ thống'          => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
    ],
    'BAC_SI' => [
        'Quản lý danh mục'           => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Sơ đồ giường bệnh'          => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Cập nhật trạng thái giường' => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Tiếp nhận & chuyển giường'  => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Phân công lịch trực'        => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Báo cáo thống kê'           => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>1],
        'Cấu hình hệ thống'          => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
    ],
    'DIEU_DUONG' => [
        'Quản lý danh mục'           => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Sơ đồ giường bệnh'          => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Cập nhật trạng thái giường' => ['xem'=>1, 'them'=>0, 'sua'=>1, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Tiếp nhận & chuyển giường'  => ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Phân công lịch trực'        => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Báo cáo thống kê'           => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Cấu hình hệ thống'          => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
    ],
    'KY_THUAT_VIEN' => [
        'Quản lý danh mục'           => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Sơ đồ giường bệnh'          => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Cập nhật trạng thái giường' => ['xem'=>1, 'them'=>0, 'sua'=>1, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Tiếp nhận & chuyển giường'  => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Phân công lịch trực'        => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Báo cáo thống kê'           => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Cấu hình hệ thống'          => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
    ],
    'THU_NGAN' => [
        'Quản lý danh mục'           => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Sơ đồ giường bệnh'          => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Cập nhật trạng thái giường' => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Tiếp nhận & chuyển giường'  => ['xem'=>1, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Phân công lịch trực'        => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Báo cáo thống kê'           => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
        'Cấu hình hệ thống'          => ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0],
    ],
];

// ==================== 🔧 MAP VAI TRÒ → CHỨC DANH NHÂN VIÊN ====================
function mapVaiTroSangChucDanh($vai_tro) {
    $map = [
        'ADMIN'          => 'LANH_DAO',
        'GIAM_DOC'       => 'LANH_DAO',
        'BAC_SI'         => 'BAC_SI',
        'DIEU_DUONG'     => 'DIEU_DUONG',
        'KY_THUAT_VIEN'  => 'KY_THUAT_VIEN',
        'THU_NGAN'       => 'THU_NGAN',
    ];
    return $map[$vai_tro] ?? 'DIEU_DUONG';
}

// ==================== LẤY DANH SÁCH KHOA ====================
try {
    $ds_khoa_all = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY MaKhoa")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $ds_khoa_all = [];
}

// ==================== XỬ LÝ POST ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {

            // ---------- LƯU PHÂN QUYỀN CHỨC NĂNG ----------
            case 'save_permissions':
                $user_id = (int)($_POST['user_id'] ?? 0);
                $perms   = isset($_POST['perm']) && is_array($_POST['perm']) ? $_POST['perm'] : [];

                if ($user_id <= 0) {
                    $save_error = 'Không xác định được người dùng.';
                    break;
                }

                $stmt_role = $pdo->prepare("SELECT VaiTro FROM tai_khoan WHERE MaTaiKhoan = ?");
                $stmt_role->execute([$user_id]);
                $target_role = $stmt_role->fetchColumn();
                if ($target_role === 'ADMIN') {
                    $save_error = 'Không thể thay đổi phân quyền của Quản trị viên.';
                    break;
                }

                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM phan_quyen WHERE MaTaiKhoan = ?")->execute([$user_id]);

                $stmt = $pdo->prepare("INSERT INTO phan_quyen (MaTaiKhoan, ChucNang, Xem, Them, Sua, Xoa, XuatBaoCao) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($DS_CHUC_NANG as $cn) {
                    $stmt->execute([
                        $user_id, $cn,
                        isset($perms[$cn]['xem']) ? 1 : 0,
                        isset($perms[$cn]['them']) ? 1 : 0,
                        isset($perms[$cn]['sua']) ? 1 : 0,
                        isset($perms[$cn]['xoa']) ? 1 : 0,
                        isset($perms[$cn]['xuat_bao_cao']) ? 1 : 0
                    ]);
                }
                $pdo->commit();
                $save_success = 'Đã lưu phân quyền chức năng thành công.';
                break;

            // ---------- LƯU PHÂN QUYỀN KHOA ----------
            case 'save_khoa_permissions':
                $user_id = (int)($_POST['user_id'] ?? 0);
                $ds_khoa_duoc_chon = isset($_POST['khoa']) && is_array($_POST['khoa']) ? $_POST['khoa'] : [];

                if ($user_id <= 0) {
                    $save_error = 'Không xác định được người dùng.';
                    break;
                }

                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM phan_quyen_khoa WHERE MaTaiKhoan = ?")->execute([$user_id]);

                $stmt = $pdo->prepare("SELECT MaNhanVien FROM tai_khoan WHERE MaTaiKhoan = ?");
                $stmt->execute([$user_id]);
                $ma_nv_lienket = $stmt->fetchColumn();

                if (!empty($ds_khoa_duoc_chon)) {
                    $stmt = $pdo->prepare("INSERT INTO phan_quyen_khoa (MaTaiKhoan, MaKhoa) VALUES (?, ?)");
                    foreach ($ds_khoa_duoc_chon as $ma_khoa) {
                        $stmt->execute([$user_id, (int)$ma_khoa]);
                    }
                    $ma_khoa_chinh = (int)$ds_khoa_duoc_chon[0];
                    $pdo->prepare("UPDATE tai_khoan SET MaKhoa = ? WHERE MaTaiKhoan = ?")->execute([$ma_khoa_chinh, $user_id]);

                    if ($ma_nv_lienket) {
                        $pdo->prepare("UPDATE nhan_vien SET MaKhoa = ? WHERE MaNhanVien = ?")
                            ->execute([$ma_khoa_chinh, $ma_nv_lienket]);
                    }
                } else {
                    $pdo->prepare("UPDATE tai_khoan SET MaKhoa = NULL WHERE MaTaiKhoan = ?")->execute([$user_id]);

                    if ($ma_nv_lienket) {
                        $pdo->prepare("UPDATE nhan_vien SET MaKhoa = NULL WHERE MaNhanVien = ?")
                            ->execute([$ma_nv_lienket]);
                    }
                }
                $pdo->commit();
                $save_success = 'Đã lưu phân quyền khoa thành công (' . count($ds_khoa_duoc_chon) . ' khoa).';
                break;

            // ---------- THÊM NGƯỜI DÙNG (TỰ ĐỘNG TẠO NHÂN VIÊN) ----------
            case 'add_user':
                $ten_dn     = trim($_POST['ten_dang_nhap'] ?? '');
                $mat_khau   = trim($_POST['mat_khau'] ?? '');
                $ho_ten     = trim($_POST['ho_ten'] ?? '');
                $vai_tro    = trim($_POST['vai_tro'] ?? 'DIEU_DUONG');
                $trang_thai = trim($_POST['trang_thai'] ?? 'HOAT_DONG');
                $ma_khoa    = (int)($_POST['ma_khoa'] ?? 0); // 0: chưa phân khoa, -1: tất cả khoa, >0: khoa cụ thể

                if ($ten_dn === '' || $mat_khau === '' || $ho_ten === '') {
                    $save_error = 'Vui lòng nhập đầy đủ Tên đăng nhập, Mật khẩu và Họ tên.';
                    break;
                }

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM tai_khoan WHERE TenDangNhap = ?");
                $stmt->execute([$ten_dn]);
                if ($stmt->fetchColumn() > 0) {
                    $save_error = 'Tên đăng nhập "' . htmlspecialchars($ten_dn) . '" đã tồn tại.';
                    break;
                }

                $pdo->beginTransaction();

                // 🔧 BƯỚC 1: TẠO NHÂN VIÊN TRƯỚC
                $chuc_danh = mapVaiTroSangChucDanh($vai_tro);
                $ma_khoa_nv = ($ma_khoa > 0) ? $ma_khoa : null;
                $trang_thai_nv = ($trang_thai === 'HOAT_DONG') ? 'HOAT_DONG' : 'NGUNG_HOAT_DONG';

                $stmt = $pdo->prepare("INSERT INTO nhan_vien (HoTen, ChucDanh, MaKhoa, TrangThai) VALUES (?, ?, ?, ?)");
                $stmt->execute([$ho_ten, $chuc_danh, $ma_khoa_nv, $trang_thai_nv]);
                $new_ma_nv = (int)$pdo->lastInsertId();

                // 🔧 BƯỚC 2: TẠO TÀI KHOẢN + GÁN MaNhanVien
                $hash = password_hash($mat_khau, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO tai_khoan (MaNhanVien, TenDangNhap, MatKhau, HoTen, VaiTro, TrangThai, MaKhoa) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$new_ma_nv, $ten_dn, $hash, $ho_ten, $vai_tro, $trang_thai, $ma_khoa_nv]);
                $new_user_id = (int)$pdo->lastInsertId();

                // 🔧 BƯỚC 2B: GÁN PHÂN QUYỀN KHOA (nếu chọn Tất cả khoa hoặc 1 khoa cụ thể)
                if ($ma_khoa === -1 && !empty($ds_khoa_all)) {
                    $stmt_pk = $pdo->prepare("INSERT INTO phan_quyen_khoa (MaTaiKhoan, MaKhoa) VALUES (?, ?)");
                    foreach ($ds_khoa_all as $k) {
                        $stmt_pk->execute([$new_user_id, (int)$k['MaKhoa']]);
                    }
                } elseif ($ma_khoa > 0) {
                    $stmt_pk = $pdo->prepare("INSERT INTO phan_quyen_khoa (MaTaiKhoan, MaKhoa) VALUES (?, ?)");
                    $stmt_pk->execute([$new_user_id, $ma_khoa]);
                }

                // 🔧 BƯỚC 3: ÁP DỤNG MẪU QUYỀN
                if (isset($MAU_QUYEN[$vai_tro])) {
                    $stmt = $pdo->prepare("INSERT INTO phan_quyen (MaTaiKhoan, ChucNang, Xem, Them, Sua, Xoa, XuatBaoCao) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    foreach ($DS_CHUC_NANG as $cn) {
                        $q = $MAU_QUYEN[$vai_tro][$cn] ?? ['xem'=>0, 'them'=>0, 'sua'=>0, 'xoa'=>0, 'xuat_bao_cao'=>0];
                        $stmt->execute([$new_user_id, $cn, $q['xem'], $q['them'], $q['sua'], $q['xoa'], $q['xuat_bao_cao']]);
                    }
                }

                $pdo->commit();
                $khoa_msg = ($ma_khoa === -1) ? ' (Tất cả khoa)' : '';
                $save_success = 'Đã thêm người dùng <strong>' . htmlspecialchars($ho_ten) . '</strong>' . $khoa_msg . ' thành công. '
                              . 'Nhân viên <strong>#' . $new_ma_nv . '</strong> đã được tạo tự động và liên kết với tài khoản.';
                break;

            // ---------- SỬA NGƯỜI DÙNG (ĐỒNG BỘ NHÂN VIÊN) ----------
            case 'edit_user':
                $ma_tk      = (int)($_POST['ma_tai_khoan'] ?? 0);
                $ho_ten     = trim($_POST['ho_ten'] ?? '');
                $vai_tro    = trim($_POST['vai_tro'] ?? '');
                $trang_thai = trim($_POST['trang_thai'] ?? 'HOAT_DONG');
                $ma_khoa    = (int)($_POST['ma_khoa'] ?? 0);

                if ($ma_tk <= 0 || $ho_ten === '') {
                    $save_error = 'Dữ liệu không hợp lệ.';
                    break;
                }

                $pdo->beginTransaction();

                $ma_khoa_val = ($ma_khoa > 0) ? $ma_khoa : null;
                $stmt = $pdo->prepare("UPDATE tai_khoan SET HoTen = ?, VaiTro = ?, TrangThai = ?, MaKhoa = ? WHERE MaTaiKhoan = ?");
                $stmt->execute([$ho_ten, $vai_tro, $trang_thai, $ma_khoa_val, $ma_tk]);

                if ($ma_khoa === -1 && !empty($ds_khoa_all)) {
                    $pdo->prepare("DELETE FROM phan_quyen_khoa WHERE MaTaiKhoan = ?")->execute([$ma_tk]);
                    $stmt_pk = $pdo->prepare("INSERT INTO phan_quyen_khoa (MaTaiKhoan, MaKhoa) VALUES (?, ?)");
                    foreach ($ds_khoa_all as $k) {
                        $stmt_pk->execute([$ma_tk, (int)$k['MaKhoa']]);
                    }
                }

                $stmt = $pdo->prepare("SELECT MaNhanVien FROM tai_khoan WHERE MaTaiKhoan = ?");
                $stmt->execute([$ma_tk]);
                $ma_nv_lienket = $stmt->fetchColumn();

                if ($ma_nv_lienket) {
                    $chuc_danh = mapVaiTroSangChucDanh($vai_tro);
                    $trang_thai_nv = ($trang_thai === 'HOAT_DONG') ? 'HOAT_DONG' : 'NGUNG_HOAT_DONG';

                    $stmt = $pdo->prepare("UPDATE nhan_vien SET HoTen = ?, ChucDanh = ?, MaKhoa = ?, TrangThai = ? WHERE MaNhanVien = ?");
                    $stmt->execute([$ho_ten, $chuc_danh, $ma_khoa_val, $trang_thai_nv, $ma_nv_lienket]);
                }

                $pdo->commit();
                $save_success = 'Đã cập nhật thông tin người dùng thành công (đồng bộ cả nhân viên).';
                break;

            // ---------- XÓA NGƯỜI DÙNG ----------
            case 'delete_user':
                $ma_tk = (int)($_POST['ma_tai_khoan'] ?? 0);

                if ($ma_tk <= 0) {
                    $save_error = 'Không xác định được người dùng cần xóa.';
                    break;
                }
                if ($ma_tk == $_SESSION['user_id']) {
                    $save_error = 'Không thể xóa chính tài khoản đang đăng nhập.';
                    break;
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("SELECT MaNhanVien FROM tai_khoan WHERE MaTaiKhoan = ?");
                $stmt->execute([$ma_tk]);
                $ma_nv_lienket = $stmt->fetchColumn();

                try {
                    $pdo->prepare("UPDATE phan_giuong SET NguoiThucHien = NULL WHERE NguoiThucHien = ?")
                        ->execute([$ma_tk]);
                } catch (Throwable $e) {
                }

                try {
                    $pdo->prepare("UPDATE phan_giuong SET NguoiTraGiuong = NULL WHERE NguoiTraGiuong = ?")
                        ->execute([$ma_tk]);
                } catch (Throwable $e) {
                }

                try {
                    $pdo->prepare("UPDATE nhat_ky_truy_cap SET MaTaiKhoan = NULL WHERE MaTaiKhoan = ?")
                        ->execute([$ma_tk]);
                } catch (Throwable $e) {
                }

                $pdo->prepare("DELETE FROM phan_quyen WHERE MaTaiKhoan = ?")->execute([$ma_tk]);
                $pdo->prepare("DELETE FROM phan_quyen_khoa WHERE MaTaiKhoan = ?")->execute([$ma_tk]);
                $pdo->prepare("DELETE FROM tai_khoan WHERE MaTaiKhoan = ?")->execute([$ma_tk]);

                if ($ma_nv_lienket) {
                    try {
                        $pdo->prepare("UPDATE nhan_vien SET TrangThai = 'NGUNG_HOAT_DONG' WHERE MaNhanVien = ?")
                            ->execute([$ma_nv_lienket]);
                    } catch (Throwable $e) {
                    }
                }

                $pdo->commit();
                $save_success = 'Đã xóa người dùng thành công. Nhân viên liên kết đã được vô hiệu hóa (giữ lịch sử).';
                break;

            // ---------- ĐẶT LẠI MẬT KHẨU ----------
            case 'reset_password':
                $ma_tk = (int)($_POST['ma_tai_khoan'] ?? 0);
                $mat_khau_moi = trim($_POST['mat_khau_moi'] ?? '');

                if ($ma_tk <= 0 || $mat_khau_moi === '') {
                    $save_error = 'Vui lòng nhập mật khẩu mới.';
                    break;
                }
                if (strlen($mat_khau_moi) < 6) {
                    $save_error = 'Mật khẩu phải có ít nhất 6 ký tự.';
                    break;
                }

                $hash = password_hash($mat_khau_moi, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE tai_khoan SET MatKhau = ? WHERE MaTaiKhoan = ?");
                $stmt->execute([$hash, $ma_tk]);
                $save_success = 'Đã đặt lại mật khẩu thành công.';
                break;
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $save_error = 'Lỗi CSDL: ' . $e->getMessage();
    }
}

// ==================== LẤY DỮ LIỆU ====================
try {
    $tong_nguoi_dung = (int)$pdo->query("SELECT COUNT(*) FROM tai_khoan")->fetchColumn();
    $tong_admin = (int)$pdo->query("SELECT COUNT(*) FROM tai_khoan WHERE VaiTro LIKE '%ADMIN%' OR VaiTro LIKE '%quản trị%'")->fetchColumn();
    $tong_bac_si = (int)$pdo->query("SELECT COUNT(*) FROM tai_khoan WHERE VaiTro LIKE '%BAC_SI%' OR VaiTro LIKE '%bác sĩ%'")->fetchColumn();
    $tong_dieu_duong = (int)$pdo->query("SELECT COUNT(*) FROM tai_khoan WHERE VaiTro LIKE '%DIEU_DUONG%' OR VaiTro LIKE '%điều dưỡng%'")->fetchColumn();

    $ds_users = $pdo->query("
        SELECT MaTaiKhoan, TenDangNhap, HoTen, VaiTro, TrangThai, CreatedAt, MaKhoa, MaNhanVien
        FROM tai_khoan
        ORDER BY MaTaiKhoan ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $selected_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    if ($selected_user_id <= 0 && !empty($ds_users)) {
        $selected_user_id = $ds_users[0]['MaTaiKhoan'];
    }

    $selected_user = null;
    foreach ($ds_users as $u) {
        if ($u['MaTaiKhoan'] == $selected_user_id) {
            $selected_user = $u;
            break;
        }
    }

    // Phân quyền chức năng
    $permissions = [];
    foreach ($DS_CHUC_NANG as $cn) {
        $permissions[$cn] = ['xem' => 0, 'them' => 0, 'sua' => 0, 'xoa' => 0, 'xuat_bao_cao' => 0];
    }
    if ($selected_user_id > 0) {
        $stmt = $pdo->prepare("SELECT ChucNang, Xem, Them, Sua, Xoa, XuatBaoCao FROM phan_quyen WHERE MaTaiKhoan = ?");
        $stmt->execute([$selected_user_id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $q) {
            if (in_array($q['ChucNang'], $DS_CHUC_NANG)) {
                $permissions[$q['ChucNang']] = [
                    'xem'          => intval($q['Xem']),
                    'them'         => intval($q['Them']),
                    'sua'          => intval($q['Sua']),
                    'xoa'          => intval($q['Xoa']),
                    'xuat_bao_cao' => intval($q['XuatBaoCao'])
                ];
            }
        }
    }

    // Phân quyền khoa
    $selected_khoa_ids = [];
    if ($selected_user_id > 0) {
        $stmt = $pdo->prepare("SELECT MaKhoa FROM phan_quyen_khoa WHERE MaTaiKhoan = ?");
        $stmt->execute([$selected_user_id]);
        $selected_khoa_ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// ==================== HÀM HỖ TRỢ ====================
function getRoleClass($vai_tro) {
    $vt = mb_strtolower($vai_tro, 'UTF-8');
    if (strpos($vt, 'admin') !== false || strpos($vt, 'quản trị') !== false) return 'badge-admin';
    if (strpos($vt, 'bác sĩ') !== false || strpos($vt, 'bac_si') !== false) return 'badge-doctor';
    if (strpos($vt, 'điều dưỡng') !== false || strpos($vt, 'dieu_duong') !== false) return 'badge-nurse';
    if (strpos($vt, 'thu ngân') !== false || strpos($vt, 'thu_ngan') !== false) return 'badge-cashier';
    if (strpos($vt, 'giám đốc') !== false || strpos($vt, 'giam_doc') !== false) return 'badge-admin';
    return 'badge-nurse';
}
function getRoleLabel($vai_tro) {
    $map = [
        'ADMIN'          => 'Quản trị viên',
        'GIAM_DOC'       => 'Giám đốc',
        'BAC_SI'         => 'Bác sĩ',
        'DIEU_DUONG'     => 'Điều dưỡng',
        'KY_THUAT_VIEN'  => 'Kỹ thuật viên',
        'THU_NGAN'       => 'Thu ngân'
    ];
    return $map[$vai_tro] ?? $vai_tro;
}

$isAdminSelected = ($selected_user && $selected_user['VaiTro'] === 'ADMIN');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Phân quyền người dùng — Hệ thống</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/phanquyennguoidung.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; }
  .modal-overlay.show { display: flex; }
  .modal { background: #fff; border-radius: 8px; width: 480px; max-width: 92vw; box-shadow: 0 8px 30px rgba(0,0,0,0.25); overflow: hidden; animation: modalIn .18s ease-out; }
  @keyframes modalIn { from { transform: scale(.95); opacity: 0 } to { transform: scale(1); opacity: 1 } }
  .modal-header { padding: 14px 18px; background: #f5f8fb; border-bottom: 1px solid #e3e8ee; display: flex; justify-content: space-between; align-items: center; }
  .modal-header h3 { margin: 0; font-size: 15px; }
  .modal-close { background: transparent; border: none; cursor: pointer; color: #666; width: 26px; height: 26px; border-radius: 4px; }
  .modal-close:hover { background: #e8ecf1; color: #c42b1c; }
  .modal-body { padding: 18px; }
  .modal-body .form-group { margin-bottom: 14px; }
  .modal-body label { display: block; font-size: 13px; color: #333; margin-bottom: 5px; font-weight: 500; }
  .modal-body input[type=text], .modal-body input[type=password], .modal-body select { width: 100%; padding: 8px 10px; border: 1px solid #cfd6de; border-radius: 5px; font-size: 13px; box-sizing: border-box; }
  .modal-body input:focus, .modal-body select:focus { outline: none; border-color: #0078d4; box-shadow: 0 0 0 3px rgba(0,120,212,0.15); }
  .modal-footer { padding: 12px 18px; background: #fafbfc; border-top: 1px solid #e3e8ee; display: flex; justify-content: flex-end; gap: 8px; }
  .required { color: #c42b1c; }
  .hint { font-size: 12px; color: #8a8886; margin-top: 4px; }

  .khoa-section { margin-top: 24px; }
  .khoa-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; padding: 16px; background: #fafbfc; border: 1px solid #e3e8ee; border-radius: 6px; }
  .khoa-item { display: flex; align-items: center; gap: 8px; padding: 8px 12px; background: #fff; border: 1px solid #e3e8ee; border-radius: 5px; cursor: pointer; font-size: 13px; transition: all .15s; }
  .khoa-item:hover { border-color: #0078d4; background: #f0f6fc; }
  .khoa-item input[type=checkbox] { margin: 0; }
  .khoa-item.checked { border-color: #0078d4; background: #e3f0fb; font-weight: 600; color: #0078d4; }
  .khoa-item .khoa-count { margin-left: auto; font-size: 11px; color: #8a8886; }
  .khoa-actions { display: flex; gap: 8px; padding: 12px 16px 0; }
  .khoa-actions button { padding: 6px 12px; font-size: 12px; border: 1px solid #cfd6de; background: #fff; border-radius: 4px; cursor: pointer; }
  .khoa-actions button:hover { background: #f0f6fc; border-color: #0078d4; color: #0078d4; }

  .mau-quyen-bar { display:flex; gap:8px; margin-bottom:12px; padding: 0 18px; flex-wrap: wrap; align-items: center; }
  .mau-quyen-bar .mau-label { font-size:13px; color:#666; }
  .btn-mau { padding:5px 12px; font-size:12px; border:1px solid #cfd6de; background:#fff; border-radius:4px; cursor:pointer; transition: all .12s; }
  .btn-mau:hover { background:#e3f0fb; border-color:#0078d4; color:#0078d4; }
  
  .perm-table input[type=checkbox]:disabled { opacity: 0.7; cursor: not-allowed; }

  .ma-nv-badge {
    display: inline-block;
    padding: 2px 8px;
    background: #e1effa;
    color: #0067c0;
    border-radius: 10px;
    font-size: 11.5px;
    font-weight: 700;
    font-family: Consolas, monospace;
  }
  .ma-nv-badge.empty {
    background: #fef4e5;
    color: #a86b00;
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
    <button class="tbtn" id="btn-add-user">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Thêm người dùng
    </button>
    <button class="tbtn" id="btn-edit-user">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
      Sửa
    </button>
    <button class="tbtn" id="btn-delete-user">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
      Xóa
    </button>
    <div class="tsep"></div>
    <button class="tbtn" id="btn-reset-pass">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Đặt lại mật khẩu
    </button>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="side-title">Cài đặt hệ thống</div>
      <ul class="tree">
        <li><a href="hethong.php">Cấu hình chung</a></li>
        <li class="active">Phân quyền người dùng</li>
        <li><a href="nhatkytruycap.php">Nhật ký truy cập</a></li>
        <li><a href="saoluuphuchoi.php">Sao lưu &amp; Phục hồi</a></li>
      </ul>
    </aside>

    <main class="main">
      <div class="page-head">
        <div class="page-title">Phân quyền người dùng <span>· Hệ thống</span></div>
        <div class="head-tools">
          <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="search-user" placeholder="Tìm theo tên hoặc mã NV...">
          </div>
          <select class="select" id="filter-role">
            <option value="">Tất cả vai trò</option>
            <?php foreach ($DS_VAI_TRO as $vt): ?>
              <option value="<?php echo $vt; ?>"><?php echo getRoleLabel($vt); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <?php if (!empty($save_success)): ?>
        <div class="alert-success" style="color:#0b6a0b;background:#e3f4e3;border:1px solid #c8e6c8;border-radius:6px;padding:10px 14px;font-size:13px;margin-bottom:16px;"><?php echo $save_success; ?></div>
      <?php endif; ?>
      <?php if (!empty($save_error)): ?>
        <div class="alert-error" style="color:#a8231a;background:#fde7e5;border:1px solid #f5d5d2;border-radius:6px;padding:10px 14px;font-size:13px;margin-bottom:16px;"><?php echo htmlspecialchars($save_error); ?></div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat total"><div class="lbl">Tổng người dùng</div><div class="val"><?php echo $tong_nguoi_dung; ?></div></div>
        <div class="stat admin"><div class="lbl">Quản trị viên</div><div class="val"><?php echo $tong_admin; ?></div></div>
        <div class="stat doctor"><div class="lbl">Bác sĩ</div><div class="val"><?php echo $tong_bac_si; ?></div></div>
        <div class="stat nurse"><div class="lbl">Điều dưỡng</div><div class="val"><?php echo $tong_dieu_duong; ?></div></div>
      </div>

      <div class="table-wrap">
        <table class="data-table" id="user-table">
          <thead>
            <tr>
              <th style="width:36px"></th>
              <th style="width:60px">Mã TK</th>
              <th style="width:100px">Mã NV</th>
              <th>Tên đăng nhập</th>
              <th>Họ và tên</th>
              <th>Vai trò</th>
              <th>Trạng thái</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($ds_users)): ?>
              <tr><td colspan="7" style="text-align:center;padding:20px;">Không có người dùng nào trong hệ thống.</td></tr>
            <?php else: ?>
              <?php foreach ($ds_users as $user): 
                  $is_selected = ($user['MaTaiKhoan'] == $selected_user_id);
                  $role_class = getRoleClass($user['VaiTro']);
                  $ma_nv = $user['MaNhanVien'] ?? null;
              ?>
              <tr class="user-row <?php echo $is_selected ? 'selected' : ''; ?>" 
                  data-id="<?php echo $user['MaTaiKhoan']; ?>"
                  data-username="<?php echo htmlspecialchars($user['TenDangNhap']); ?>"
                  data-hoten="<?php echo htmlspecialchars($user['HoTen']); ?>"
                  data-vaitro="<?php echo htmlspecialchars($user['VaiTro']); ?>"
                  data-trangthai="<?php echo htmlspecialchars($user['TrangThai']); ?>"
                  data-makhoa="<?php echo htmlspecialchars($user['MaKhoa'] ?? '0'); ?>"
                  data-manv="<?php echo htmlspecialchars($ma_nv ?? '0'); ?>"
                  onclick="selectUser(<?php echo $user['MaTaiKhoan']; ?>)">
                <td><input type="radio" name="selected_user" value="<?php echo $user['MaTaiKhoan']; ?>" <?php echo $is_selected ? 'checked' : ''; ?>></td>
                <td><?php echo htmlspecialchars($user['MaTaiKhoan']); ?></td>
                <td>
                  <?php if ($ma_nv): ?>
                    <span class="ma-nv-badge">#<?php echo htmlspecialchars($ma_nv); ?></span>
                  <?php else: ?>
                    <span class="ma-nv-badge empty" title="Chưa liên kết nhân viên">—</span>
                  <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($user['TenDangNhap']); ?></td>
                <td><strong><?php echo htmlspecialchars($user['HoTen']); ?></strong></td>
                <td><span class="badge <?php echo $role_class; ?>"><?php echo getRoleLabel($user['VaiTro']); ?></span></td>
                <td>
                  <span class="status-dot <?php echo $user['TrangThai'] === 'HOAT_DONG' ? 'active' : 'inactive'; ?>"></span>
                  <?php echo $user['TrangThai'] === 'HOAT_DONG' ? 'Hoạt động' : 'Tạm khóa'; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($selected_user): ?>
      <!-- MA TRẬN PHÂN QUYỀN CHỨC NĂNG -->
      <form class="permission-section" method="POST" action="phanquyennguoidung.php?user_id=<?php echo $selected_user_id; ?>">
        <input type="hidden" name="action" value="save_permissions">
        <input type="hidden" name="user_id" value="<?php echo $selected_user_id; ?>">

        <div class="perm-header">
          <h3>Ma trận phân quyền chức năng — <?php echo htmlspecialchars($selected_user['HoTen']); ?> 
            <span class="role-tag"><?php echo getRoleLabel($selected_user['VaiTro']); ?></span>
          </h3>
          <button type="submit" class="btn btn-primary" <?php echo $isAdminSelected ? 'disabled' : ''; ?>>Lưu phân quyền chức năng</button>
        </div>

        <?php if ($isAdminSelected): ?>
          <div class="alert-info" style="color:#0b4f8a;background:#e6f1fb;border:1px solid #c5ddf3;border-radius:6px;padding:10px 14px;font-size:13px;margin:0 18px 16px;">
            Quản trị viên mặc định có toàn quyền trên tất cả các chức năng. Ma trận phân quyền không thể sửa đổi từ giao diện.
          </div>
        <?php endif; ?>

        <?php if (!$isAdminSelected): ?>
        <div class="mau-quyen-bar">
          <span class="mau-label">⚡ Áp dụng nhanh mẫu quyền:</span>
          <?php foreach ($DS_VAI_TRO as $vt): ?>
            <button type="button" class="btn-mau" data-vaitro="<?php echo $vt; ?>">
              <?php echo getRoleLabel($vt); ?>
            </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <table class="perm-table">
          <thead>
            <tr>
              <th>Chức năng</th>
              <th>Xem</th>
              <th>Thêm</th>
              <th>Sửa</th>
              <th>Xóa</th>
              <th>Xuất báo cáo</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($DS_CHUC_NANG as $chuc_nang): 
                $p = $isAdminSelected ? ['xem'=>1, 'them'=>1, 'sua'=>1, 'xoa'=>1, 'xuat_bao_cao'=>1] : $permissions[$chuc_nang];
                $rowDisabled = $isAdminSelected ? 'disabled' : '';
            ?>
            <tr data-chuc-nang="<?php echo htmlspecialchars($chuc_nang); ?>">
              <td><?php echo htmlspecialchars($chuc_nang); ?></td>
              <td><input type="checkbox" class="perm-cb" data-action="xem"          name="perm[<?php echo htmlspecialchars($chuc_nang); ?>][xem]"          <?php echo $p['xem']          ? 'checked' : ''; ?> <?php echo $rowDisabled; ?>></td>
              <td><input type="checkbox" class="perm-cb" data-action="them"         name="perm[<?php echo htmlspecialchars($chuc_nang); ?>][them]"         <?php echo $p['them']         ? 'checked' : ''; ?> <?php echo $rowDisabled; ?>></td>
              <td><input type="checkbox" class="perm-cb" data-action="sua"          name="perm[<?php echo htmlspecialchars($chuc_nang); ?>][sua]"          <?php echo $p['sua']          ? 'checked' : ''; ?> <?php echo $rowDisabled; ?>></td>
              <td><input type="checkbox" class="perm-cb" data-action="xoa"          name="perm[<?php echo htmlspecialchars($chuc_nang); ?>][xoa]"          <?php echo $p['xoa']          ? 'checked' : ''; ?> <?php echo $rowDisabled; ?>></td>
              <td><input type="checkbox" class="perm-cb" data-action="xuat_bao_cao" name="perm[<?php echo htmlspecialchars($chuc_nang); ?>][xuat_bao_cao]" <?php echo $p['xuat_bao_cao'] ? 'checked' : ''; ?> <?php echo $rowDisabled; ?>></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </form>

      <!-- PHÂN QUYỀN THEO KHOA -->
      <form class="permission-section" method="POST" action="phanquyennguoidung.php?user_id=<?php echo $selected_user_id; ?>" style="margin-top:20px;">
        <input type="hidden" name="action" value="save_khoa_permissions">
        <input type="hidden" name="user_id" value="<?php echo $selected_user_id; ?>">

        <div class="perm-header">
          <h3>Phân quyền theo khoa — <?php echo htmlspecialchars($selected_user['HoTen']); ?>
            <span class="role-tag"><?php echo count($selected_khoa_ids); ?>/<?php echo count($ds_khoa_all); ?> khoa</span>
          </h3>
          <button type="submit" class="btn btn-primary">Lưu phân quyền khoa</button>
        </div>

        <div class="khoa-actions">
          <button type="button" onclick="toggleAllKhoa(true)">✓ Chọn tất cả</button>
          <button type="button" onclick="toggleAllKhoa(false)">✕ Bỏ chọn tất cả</button>
        </div>

        <div class="khoa-grid">
          <?php if (empty($ds_khoa_all)): ?>
            <p style="grid-column:1/-1;color:#8a8886;">Chưa có khoa nào trong CSDL.</p>
          <?php else: ?>
            <?php foreach ($ds_khoa_all as $k): 
                $checked = $isAdminSelected || in_array(intval($k['MaKhoa']), $selected_khoa_ids);
            ?>
            <label class="khoa-item <?php echo $checked ? 'checked' : ''; ?>">
              <input type="checkbox" name="khoa[]" value="<?php echo $k['MaKhoa']; ?>" <?php echo $checked ? 'checked' : ''; ?> onchange="this.parentElement.classList.toggle('checked', this.checked)">
              <span><?php echo htmlspecialchars($k['TenKhoa']); ?></span>
              <span class="khoa-count">#<?php echo $k['MaKhoa']; ?></span>
            </label>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </form>
      <?php endif; ?>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Đang chọn: <?php echo $selected_user ? htmlspecialchars($selected_user['HoTen']) : 'Chưa chọn'; ?></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<!-- MODAL THÊM -->
<div class="modal-overlay" id="modal-add">
  <div class="modal">
    <form method="POST" action="phanquyennguoidung.php">
      <input type="hidden" name="action" value="add_user">
      <div class="modal-header"><h3>➕ Thêm người dùng mới</h3><button type="button" class="modal-close" onclick="closeModal('modal-add')">✕</button></div>
      <div class="modal-body">
        <div class="form-group"><label>Tên đăng nhập <span class="required">*</span></label><input type="text" name="ten_dang_nhap" required autofocus></div>
        <div class="form-group"><label>Mật khẩu <span class="required">*</span></label><input type="password" name="mat_khau" required minlength="6"></div>
        <div class="form-group"><label>Họ và tên <span class="required">*</span></label><input type="text" name="ho_ten" required></div>
        
        <div class="form-group">
          <label>Khoa</label>
          <select name="ma_khoa">
            <option value="0">-- Chưa phân khoa --</option>
            <option value="-1">Tất cả khoa</option>
            <?php foreach ($ds_khoa_all as $k): ?>
              <option value="<?php echo $k['MaKhoa']; ?>"><?php echo htmlspecialchars($k['TenKhoa']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group"><label>Vai trò</label>
          <select name="vai_tro"><?php foreach ($DS_VAI_TRO as $vt): ?><option value="<?php echo $vt; ?>"><?php echo getRoleLabel($vt); ?></option><?php endforeach; ?></select>
          <div class="hint">💡 Nhân viên sẽ được tạo tự động với chức danh tương ứng và áp dụng mẫu quyền mặc định.</div>
        </div>
        <div class="form-group"><label>Trạng thái</label>
          <select name="trang_thai"><option value="HOAT_DONG">Hoạt động</option><option value="NGUNG_HOAT_DONG">Tạm khóa</option></select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-add')">Hủy</button>
        <button type="submit" class="btn btn-primary">Thêm</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL SỬA -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal">
    <form method="POST" action="phanquyennguoidung.php">
      <input type="hidden" name="action" value="edit_user">
      <input type="hidden" name="ma_tai_khoan" id="edit-ma-tk">
      <div class="modal-header"><h3>✏️ Sửa người dùng</h3><button type="button" class="modal-close" onclick="closeModal('modal-edit')">✕</button></div>
      <div class="modal-body">
        <div class="form-group"><label>Tên đăng nhập</label><input type="text" id="edit-ten-dn" disabled></div>
        <div class="form-group"><label>Họ và tên <span class="required">*</span></label><input type="text" name="ho_ten" id="edit-ho-ten" required></div>
        
        <div class="form-group">
          <label>Khoa</label>
          <select name="ma_khoa" id="edit-ma-khoa">
            <option value="0">-- Chưa phân khoa --</option>
            <option value="-1">Tất cả khoa</option>
            <?php foreach ($ds_khoa_all as $k): ?>
              <option value="<?php echo $k['MaKhoa']; ?>"><?php echo htmlspecialchars($k['TenKhoa']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group"><label>Vai trò</label>
          <select name="vai_tro" id="edit-vai-tro"><?php foreach ($DS_VAI_TRO as $vt): ?><option value="<?php echo $vt; ?>"><?php echo getRoleLabel($vt); ?></option><?php endforeach; ?></select>
          <div class="hint">💡 Thay đổi vai trò sẽ cập nhật chức danh nhân viên tương ứng.</div>
        </div>
        <div class="form-group"><label>Trạng thái</label>
          <select name="trang_thai" id="edit-trang-thai"><option value="HOAT_DONG">Hoạt động</option><option value="NGUNG_HOAT_DONG">Tạm khóa</option></select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-edit')">Hủy</button>
        <button type="submit" class="btn btn-primary">Lưu</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL XÓA -->
<div class="modal-overlay" id="modal-delete">
  <div class="modal" style="width:420px;">
    <form method="POST" action="phanquyennguoidung.php">
      <input type="hidden" name="action" value="delete_user">
      <input type="hidden" name="ma_tai_khoan" id="delete-ma-tk">
      <div class="modal-header" style="background:#fde7e5;"><h3 style="color:#a8231a;">⚠️ Xác nhận xóa</h3><button type="button" class="modal-close" onclick="closeModal('modal-delete')">✕</button></div>
      <div class="modal-body">
        <p>Xóa người dùng <strong id="delete-ten-user"></strong>?</p>
        <p style="font-size:12px;color:#a8231a;">Toàn bộ phân quyền chức năng và khoa sẽ bị xóa kèm. Nhân viên liên kết sẽ được <strong>vô hiệu hóa</strong> (không xóa) để giữ lịch sử ca trực.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-delete')">Hủy</button>
        <button type="submit" class="btn btn-danger" style="background:#c42b1c;color:#fff;">Xóa vĩnh viễn</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL ĐẶT LẠI MẬT KHẨU -->
<div class="modal-overlay" id="modal-reset">
  <div class="modal">
    <form method="POST" action="phanquyennguoidung.php">
      <input type="hidden" name="action" value="reset_password">
      <input type="hidden" name="ma_tai_khoan" id="reset-ma-tk">
      <div class="modal-header"><h3>🔑 Đặt lại mật khẩu</h3><button type="button" class="modal-close" onclick="closeModal('modal-reset')">✕</button></div>
      <div class="modal-body">
        <p style="margin-top:0;">Đặt lại mật khẩu cho: <strong id="reset-ten-user"></strong></p>
        <div class="form-group"><label>Mật khẩu mới <span class="required">*</span></label><input type="password" name="mat_khau_moi" required minlength="6"><div class="hint">Tối thiểu 6 ký tự. Mật khẩu sẽ được hash bằng bcrypt.</div></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modal-reset')">Hủy</button>
        <button type="submit" class="btn btn-primary">Đặt lại</button>
      </div>
    </form>
  </div>
</div>

<script>
/* ============================================================
   KHỞI TẠO
   ============================================================ */
var currentUserId = <?php echo $selected_user_id; ?>;
var currentUserData = null;

function selectUser(id) { window.location.href = '?user_id=' + id; }

document.querySelectorAll('.user-row').forEach(function (row) {
  if (parseInt(row.dataset.id) === currentUserId) {
    currentUserData = {
      id: row.dataset.id, username: row.dataset.username,
      hoten: row.dataset.hoten, vaitro: row.dataset.vaitro, trangthai: row.dataset.trangthai,
      makhoa: row.dataset.makhoa, manv: row.dataset.manv
    };
  }
});

function openModal(id) { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }

document.querySelectorAll('.modal-overlay').forEach(function (ov) {
  ov.addEventListener('click', function (e) { if (e.target === ov) ov.classList.remove('show'); });
});
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.show').forEach(function (ov) { ov.classList.remove('show'); });
});

document.getElementById('btn-add-user').addEventListener('click', function () { openModal('modal-add'); });

document.getElementById('btn-edit-user').addEventListener('click', function () {
  if (!currentUserData) { alert('Vui lòng chọn một người dùng.'); return; }
  document.getElementById('edit-ma-tk').value = currentUserData.id;
  document.getElementById('edit-ten-dn').value = currentUserData.username;
  document.getElementById('edit-ho-ten').value = currentUserData.hoten;
  document.getElementById('edit-vai-tro').value = currentUserData.vaitro;
  document.getElementById('edit-trang-thai').value = currentUserData.trangthai;
  document.getElementById('edit-ma-khoa').value = currentUserData.makhoa;
  openModal('modal-edit');
});

document.getElementById('btn-delete-user').addEventListener('click', function () {
  if (!currentUserData) { alert('Vui lòng chọn một người dùng.'); return; }
  if (parseInt(currentUserData.id) === <?php echo $_SESSION['user_id']; ?>) { alert('Không thể xóa chính tài khoản đang đăng nhập.'); return; }
  document.getElementById('delete-ma-tk').value = currentUserData.id;
  document.getElementById('delete-ten-user').textContent = currentUserData.hoten + ' (' + currentUserData.username + ')';
  openModal('modal-delete');
});

document.getElementById('btn-reset-pass').addEventListener('click', function () {
  if (!currentUserData) { alert('Vui lòng chọn một người dùng.'); return; }
  document.getElementById('reset-ma-tk').value = currentUserData.id;
  document.getElementById('reset-ten-user').textContent = currentUserData.hoten + ' (' + currentUserData.username + ')';
  openModal('modal-reset');
});

document.getElementById('search-user').addEventListener('input', function () {
  var kw = this.value.toLowerCase().trim();
  document.querySelectorAll('.user-row').forEach(function (row) {
    row.style.display = (kw === '' || row.textContent.toLowerCase().includes(kw)) ? '' : 'none';
  });
});
document.getElementById('filter-role').addEventListener('change', function () {
  var role = this.value;
  document.querySelectorAll('.user-row').forEach(function (row) {
    row.style.display = (role === '' || row.dataset.vaitro === role) ? '' : 'none';
  });
});

function toggleAllKhoa(checked) {
  document.querySelectorAll('.khoa-item input[type=checkbox]').forEach(function (cb) {
    cb.checked = checked;
    cb.parentElement.classList.toggle('checked', checked);
  });
}

/* ============================================================
   ÁP DỤNG MẪU QUYỀN THEO VAI TRÒ
   ============================================================ */
var MAU_QUYEN = <?php echo json_encode($MAU_QUYEN, JSON_UNESCAPED_UNICODE); ?>;

document.querySelectorAll('.btn-mau').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var vaiTro = this.dataset.vaitro;
    var mau = MAU_QUYEN[vaiTro];
    if (!mau) { alert('Chưa có mẫu quyền cho vai trò này.'); return; }
    if (!confirm('Áp dụng mẫu quyền cho vai trò "' + this.textContent.trim() + '"?\n\nCác tick hiện tại trong bảng sẽ bị ghi đè.')) return;

    document.querySelectorAll('tr[data-chuc-nang]').forEach(function (tr) {
      var cn = tr.dataset.chucNang;
      var quyen = mau[cn] || {xem:0, them:0, sua:0, xoa:0, xuat_bao_cao:0};
      tr.querySelectorAll('input.perm-cb').forEach(function (cb) {
        var act = cb.dataset.action;
        cb.checked = !!quyen[act];
      });
    });
  });
});

// 🔧 ĐỒNG HỒ THỜI GIAN THỰC (#realtime-clock)
(function () {
  const clockEl = document.getElementById('realtime-clock');
  if (!clockEl) return;

  function pad2(n) {
    return String(n).padStart(2, '0');
  }

  function updateClock() {
    const now = new Date();
    const day = pad2(now.getDate());
    const month = pad2(now.getMonth() + 1);
    const year = now.getFullYear();
    const hours = pad2(now.getHours());
    const minutes = pad2(now.getMinutes());
    const seconds = pad2(now.getSeconds());

    clockEl.textContent = `${day}/${month}/${year} ${hours}:${minutes}:${seconds}`;
  }

  updateClock();
  setInterval(updateClock, 1000);
})();
</script>

</body>
</html>