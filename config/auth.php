<?php

if (session_status() === PHP_SESSION_NONE) {
    // Kiểm tra phiên bản PHP để tương thích
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        // Tương thích với PHP < 7.3
        session_set_cookie_params(0, '/; samesite=Lax', '', false, true);
    }
    session_start();
}

const WEB_BASE = '/web';   // đổi nếu deploy ở thư mục khác

const NHAN_VAI_TRO = [
    'ADMIN'      => 'Quản trị viên',
    'GIAM_DOC'   => 'Giám đốc',
    'BAC_SI'     => 'Bác sĩ',
    'DIEU_DUONG' => 'Điều dưỡng',
];

/**
 * Trang chính sau khi đăng nhập: ưu tiên sơ đồ giường (module 2); nếu file chưa có trong
 * máy thì dùng trang của module 1 để tránh lỗi 404.
 */
function trangChuSauDangNhap(): string
{
    $goc = dirname(__DIR__);
    $uuTien = ['/module2/quanlygiuongbenh.php'];
    $uuTien[] = laAdmin() ? '/module1/quanlydanhmuc.php' : '/module1/tiepnhanbenhnhan.php';
    foreach ($uuTien as $duongDan) {
        if (is_file($goc . $duongDan)) {
            return WEB_BASE . $duongDan;
        }
    }
    return WEB_BASE . '/module1/dangnhap.php';
}

function daDangNhap(): bool
{
    return !empty($_SESSION['user_id']);
}

function vaiTroHienTai(): string
{
    return strtoupper((string)($_SESSION['vai_tro'] ?? ''));
}

function laAdmin(): bool
{
    return daDangNhap() && vaiTroHienTai() === 'ADMIN';
}

function nhanVaiTro(?string $vaiTro = null): string
{
    $vaiTro = strtoupper($vaiTro ?? vaiTroHienTai());
    return NHAN_VAI_TRO[$vaiTro] ?? $vaiTro;
}

/** Bắt buộc đăng nhập, chưa đăng nhập thì chuyển về trang login. */
function yeuCauDangNhap(): void
{
    if (!daDangNhap()) {
        header('Location: ' . WEB_BASE . '/module1/dangnhap.php');
        exit;
    }
}

/** Hiện trang 403 "Không có quyền truy cập" rồi dừng. */
function hienTrang403(string $thongBao = 'Chức năng này không dành cho vai trò của bạn.'): void
{
    http_response_code(403);
    $home = htmlspecialchars(trangChuSauDangNhap());
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
       . '<title>Không có quyền truy cập</title></head>'
       . '<body style="font-family:Segoe UI,Arial,sans-serif;background:#f0f4f8;display:flex;'
       . 'align-items:center;justify-content:center;height:100vh;margin:0">'
       . '<div style="background:#fff;padding:32px 40px;border-radius:10px;'
       . 'box-shadow:0 2px 12px rgba(0,0,0,.08);text-align:center;max-width:420px">'
       . '<h2 style="color:#c42b1c;margin:0 0 10px">Không có quyền truy cập</h2>'
       . '<p style="color:#4a5568;line-height:1.6">' . htmlspecialchars($thongBao) . '</p>'
       . '<a href="' . $home . '" style="color:#0078d4">&larr; Về trang chính</a>'
       . '</div></body></html>';
    exit;
}

/** Bắt buộc là Admin. Người dùng khác nhận trang 403 (kể cả khi gõ URL trực tiếp). */
function yeuCauAdmin(): void
{
    yeuCauDangNhap();
    if (!laAdmin()) {
        hienTrang403('Chức năng này chỉ dành cho Quản trị viên.');
    }
}

/**
 * Bắt buộc vai trò nằm trong danh sách, ví dụ: yeuCauVaiTro(['ADMIN','BAC_SI','DIEU_DUONG']).
 */
function yeuCauVaiTro(array $dsVaiTro): void
{
    yeuCauDangNhap();
    if (!in_array(vaiTroHienTai(), $dsVaiTro, true)) {
        hienTrang403();
    }
}

/** Kiểm tra nhanh để ẩn/hiện giao diện: coVaiTro('ADMIN', 'BAC_SI'). */
function coVaiTro(string ...$dsVaiTro): bool
{
    return daDangNhap() && in_array(vaiTroHienTai(), $dsVaiTro, true);
}

/**
 * Ghi một dòng vào NHAT_KY_TRUY_CAP.
 * $hanhDong : DANG_NHAP | DANG_XUAT | THEM | SUA | XOA
 * $ketQua   : THANH_CONG | THAT_BAI
 * $nguoi    : (tùy chọn) ['MaTaiKhoan'=>, 'TenDangNhap'=>, 'HoTen'=>] khi chưa có session
 * Tôn trọng cấu hình CAU_HINH.ghi_nhat_ky (0 = không ghi). Không bao giờ ném lỗi ra ngoài.
 */
function ghiNhatKy(
    PDO $pdo,
    string $hanhDong,
    string $doiTuong = 'Hệ thống',
    string $ketQua = 'THANH_CONG',
    ?string $chiTiet = null,
    ?array $nguoi = null
): void {
    try {
        $bat = $pdo->query("SELECT GiaTri FROM CAU_HINH WHERE MaCauHinh = 'ghi_nhat_ky'")->fetchColumn();
        if ($bat === '0') {
            return;
        }

        $maTK = $nguoi['MaTaiKhoan'] ?? ($_SESSION['user_id'] ?? null);
        $tenDN = $nguoi['TenDangNhap'] ?? ($_SESSION['ten_dang_nhap'] ?? null);
        $hoTen = $nguoi['HoTen'] ?? ($_SESSION['ho_ten'] ?? 'Không xác định');

        $pdo->prepare(
            "INSERT INTO NHAT_KY_TRUY_CAP
               (ThoiGian, MaTaiKhoan, TenDangNhap, TenNguoiDung, HanhDong, DoiTuong, DiaChiIP, KetQua, ChiTiet)
             VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $maTK,
            $tenDN,
            $hoTen,
            $hanhDong,
            mb_substr($doiTuong, 0, 150),
            $_SERVER['REMOTE_ADDR'] ?? null,
            $ketQua,
            $chiTiet !== null ? mb_substr($chiTiet, 0, 255) : null,
        ]);
    } catch (Throwable $e) {
        error_log('[ghiNhatKy] ' . $e->getMessage());
    }
}