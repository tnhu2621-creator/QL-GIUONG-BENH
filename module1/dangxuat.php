<?php

session_start();

// 1. Ghi nhật ký đăng xuất (nếu có bảng nhat_ky_truy_cap)
if (isset($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/../config/database.php';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ho_ten = $_SESSION['ho_ten'] ?? 'Không xác định';
        $pdo->prepare("
            INSERT INTO nhat_ky_truy_cap (ThoiGian, NguoiDung, HanhDong, DoiTuong, IP, TrangThai)
            VALUES (NOW(), ?, 'logout', 'Hệ thống', ?, 'success')
        ")->execute([$ho_ten, $ip]);
    } catch (Exception $e) {
        // Bỏ qua lỗi ghi log, không ảnh hưởng đến logout
    }
}

// 2. Xóa toàn bộ biến session
$_SESSION = array();

// 3. Xóa cookie session (nếu có)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 4. Hủy session hoàn toàn
session_destroy();

// 5. Xóa cookie "remember_user" nếu có
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, '/');
}

// 6. Chuyển về trang đăng nhập
header('Location: dangnhap.php');
exit;