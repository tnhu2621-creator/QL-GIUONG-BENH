<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// ==================== ĐĂNG XUẤT (phải xử lý TRƯỚC khi chuyển hướng "đã đăng nhập") ====================
if (isset($_GET['logout'])) {
    if (daDangNhap() && $pdo) {
        ghiNhatKy($pdo, 'DANG_XUAT');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
    }
    session_destroy();
    header('Location: ' . WEB_BASE . '/module1/dangnhap.php');
    exit;
}

// Đã đăng nhập rồi thì chuyển đến trang chính
if (daDangNhap()) {
    header('Location: ' . WEB_BASE . '/module2/quanlygiuongbenh.php');
    exit;
}

$error_message = '';

// ==================== XỬ LÝ ĐĂNG NHẬP ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';          // không trim: khoảng trắng có thể là một phần mật khẩu
    $remember = isset($_POST['remember']);

    if ($username === '' || $password === '') {
        $error_message = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } elseif (!$ketNoiThanhCong) {
        $error_message = 'Không kết nối được cơ sở dữ liệu. Vui lòng liên hệ Phòng CNTT.';
        error_log('[dangnhap] ' . $loiKetNoi);
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT tk.MaTaiKhoan, tk.MaNhanVien, tk.TenDangNhap, tk.HoTen, tk.VaiTro,
                       tk.MatKhau, tk.TrangThai, tk.MaKhoa, k.TenKhoa
                FROM TAI_KHOAN tk
                LEFT JOIN KHOA k ON k.MaKhoa = tk.MaKhoa
                WHERE tk.TenDangNhap = ?
                LIMIT 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // Mật khẩu lưu dạng thô trong DB (đồ án/demo, để xem được trong phpMyAdmin) nên so sánh trực tiếp.
            // hash_equals() so sánh thời gian không đổi. Nếu một tài khoản nào đó vẫn còn bcrypt thì vẫn đăng nhập được.
            $matKhauDB   = $user['MatKhau'] ?? '';
            $matKhauDung = $user && (
                hash_equals((string)$matKhauDB, (string)$password)
                || (strpos($matKhauDB, '$2y$') === 0 && password_verify($password, $matKhauDB))
            );

            if (!$user || !$matKhauDung) {
                $error_message = 'Tên đăng nhập hoặc mật khẩu không đúng.';
                ghiNhatKy($pdo, 'DANG_NHAP', 'Hệ thống', 'THAT_BAI',
                    $user ? 'Sai mật khẩu' : 'Tên đăng nhập không tồn tại',
                    ['MaTaiKhoan' => $user['MaTaiKhoan'] ?? null, 'TenDangNhap' => $username, 'HoTen' => $user['HoTen'] ?? 'Không xác định']);
            } elseif ($user['TrangThai'] !== 'HOAT_DONG') {
                // Chỉ báo "bị khóa" sau khi đã xác thực đúng mật khẩu
                $error_message = 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.';
                ghiNhatKy($pdo, 'DANG_NHAP', 'Hệ thống', 'THAT_BAI', 'Tài khoản bị khóa',
                    ['MaTaiKhoan' => $user['MaTaiKhoan'], 'TenDangNhap' => $user['TenDangNhap'], 'HoTen' => $user['HoTen']]);
            } else {
                // ==================== ĐĂNG NHẬP THÀNH CÔNG ====================
                session_regenerate_id(true);   // chống session fixation

                $_SESSION['user_id']       = (int)$user['MaTaiKhoan'];
                $_SESSION['ma_nv']         = $user['MaNhanVien'];
                $_SESSION['ten_dang_nhap'] = $user['TenDangNhap'];
                $_SESSION['username']      = $user['HoTen'];
                $_SESSION['ho_ten']        = $user['HoTen'];
                $_SESSION['vai_tro']       = $user['VaiTro'];          // ADMIN | GIAM_DOC | BAC_SI | DIEU_DUONG
                $_SESSION['ma_khoa']       = $user['MaKhoa'];          // NULL = toàn viện
                $_SESSION['khoa_phong']    = $user['TenKhoa'] ?? 'Toàn viện';
                $_SESSION['login_time']    = date('Y-m-d H:i:s');

                $pdo->prepare("UPDATE TAI_KHOAN SET LanDangNhapCuoi = NOW() WHERE MaTaiKhoan = ?")
                    ->execute([$user['MaTaiKhoan']]);

                ghiNhatKy($pdo, 'DANG_NHAP', 'Hệ thống', 'THANH_CONG');

                // Ghi nhớ tên đăng nhập (chỉ lưu username, KHÔNG lưu mật khẩu) 30 ngày
                if ($remember) {
                    setcookie('remember_user', $user['TenDangNhap'], [
                        'expires' => time() + 86400 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
                    ]);
                } else {
                    setcookie('remember_user', '', time() - 3600, '/');
                }

                header('Location: ' . WEB_BASE . '/module2/quanlygiuongbenh.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log('[dangnhap] ' . $e->getMessage());
            $error_message = 'Lỗi hệ thống. Vui lòng thử lại hoặc liên hệ Phòng CNTT.';
        }
    }
}

// ==================== ĐỌC USERNAME TỪ COOKIE (Ghi nhớ đăng nhập) ====================
$saved_username = $_COOKIE['remember_user'] ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Đăng nhập — Hệ thống Quản lý Giường bệnh Nội trú</title>
<link rel="stylesheet" href="../css/dangnhap.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">
</head>
<body>

<div class="login-container">
  <div class="login-card">

    <!-- LOGO BỆNH VIỆN -->
    <div class="logo-wrapper">
      <img src="../images/Logo.png" alt="Bệnh viện Đa khoa Tâm Trí Cao Lãnh">
    </div>

    <!-- TIÊU ĐỀ HỆ THỐNG -->
    <h1 class="system-title">Hệ thống Quản lý Giường bệnh Nội trú</h1>
    <h2 class="hospital-name">Bệnh viện Đa khoa Tâm Trí Cao Lãnh</h2>

    <?php if (!empty($error_message)): ?>
      <div class="login-error" style="color:#c42b1c;background:#fde7e5;border:1px solid #f5d5d2;border-radius:6px;padding:10px 14px;font-size:13px;margin-bottom:14px;text-align:left;">
        <?php echo htmlspecialchars($error_message); ?>
      </div>
    <?php endif; ?>

    <!-- FORM ĐĂNG NHẬP -->
    <form class="login-form" action="dangnhap.php" method="POST">

      <div class="input-group">
        <label for="username">Tên đăng nhập</label>
        <div class="input-wrapper">
          <!-- Icon User -->
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
          </svg>
          <input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" value="<?php echo htmlspecialchars($saved_username); ?>" required autofocus>
        </div>
      </div>

      <div class="input-group">
        <label for="password">Mật khẩu</label>
        <div class="input-wrapper">
          <!-- Icon Lock -->
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" required>
        </div>
      </div>

      <div class="form-options">
        <label class="remember-me">
          <input type="checkbox" name="remember" <?php echo !empty($saved_username) ? 'checked' : ''; ?>>
          <span>Ghi nhớ đăng nhập</span>
        </label>
        <a href="#" class="forgot-password" onclick="alert('Vui lòng liên hệ quản trị viên (Phòng CNTT) để được cấp lại mật khẩu.');return false;">Quên mật khẩu?</a>
      </div>

      <button type="submit" class="btn-login">Đăng nhập hệ thống</button>

    </form>
  </div>

  <!-- FOOTER -->
  <div class="login-footer">
    <p>&copy; 2026 Bệnh viện Đa khoa Tâm Trí Cao Lãnh. Phiên bản 2.4.1</p>
    <p>Hỗ trợ kỹ thuật: Phòng CNTT — Ext: 123</p>
  </div>
</div>

</body>
</html>