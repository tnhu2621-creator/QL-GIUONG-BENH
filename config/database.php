<?php

// ==================== THÔNG TIN KẾT NỐI ====================
$host     = 'localhost';       // XAMPP: localhost
$port     = '3307';            // MySQL mặc định: 3306
$dbname   = 'quanlygiuongbenh'; // Tên database trong phpMyAdmin
$username = 'root';            // XAMPP mặc định: root
$password = '';                // XAMPP mặc định: rỗng (không có mật khẩu)
$charset  = 'utf8mb4';         // Bộ ký tự Unicode

// ==================== KẾT NỐI PDO ====================
$pdo = null;
$ketNoiThanhCong = false;
$loiKetNoi = '';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Báo lỗi qua Exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Trả về mảng kết hợp
        PDO::ATTR_EMULATE_PREPARES   => false,                    // Prepared statement thật
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES $charset",     // Đảm bảo UTF-8
    ]);
    $ketNoiThanhCong = true;
} catch (PDOException $e) {
    $loiKetNoi = $e->getMessage();
}

// ==================== NẾU TRUY CẬP TRỰC TIẾP → HIỂN THỊ GIAO DIỆN KIỂM TRA ====================
// (Khi file này được require từ file khác thì bỏ qua phần dưới, chỉ lấy biến $pdo)
if (basename($_SERVER['PHP_SELF'] ?? '') === basename(__FILE__)) {
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Kiểm tra kết nối CSDL — XAMPP</title>
<style>
    body {
        font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        background: #f0f4f8;
        padding: 30px;
        color: #1a202c;
    }
    h1 { color: #0078d4; margin-bottom: 6px; }
    h2 { color: #2d3748; margin: 24px 0 12px; border-bottom: 2px solid #cce8ff; padding-bottom: 6px; }
    p.info { color: #718096; margin-bottom: 20px; font-size: 13px; }
    p.info code { background: #e2e8f0; padding: 2px 6px; border-radius: 4px; font-size: 12px; }

    .status-box {
        padding: 14px 18px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        line-height: 1.6;
    }
    .status-box.success {
        background: #e3f4e3;
        color: #0b6a0b;
        border-left: 4px solid #107c10;
    }
    .status-box.error {
        background: #fde7e5;
        color: #a8231a;
        border-left: 4px solid #c42b1c;
    }
    .status-box.error ul { margin-left: 20px; margin-top: 8px; }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .info-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #0078d4;
        border-radius: 8px;
        padding: 14px 16px;
    }
    .info-card .lbl { font-size: 11.5px; color: #718096; text-transform: uppercase; }
    .info-card .val { font-size: 20px; font-weight: 700; color: #1a202c; margin-top: 4px; }

    table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        margin-bottom: 20px;
    }
    th, td {
        padding: 10px 14px;
        text-align: left;
        border-bottom: 1px solid #edf2f7;
        font-size: 13px;
    }
    th {
        background: #f7fafc;
        font-weight: 600;
        color: #4a5568;
        text-transform: uppercase;
        font-size: 11.5px;
        letter-spacing: 0.3px;
    }
    tr:hover { background: #f8fbff; }
    .empty { text-align: center; color: #a0aec0; font-style: italic; padding: 20px; }
</style>
</head>
<body>

<h1>🔌 Kiểm tra kết nối CSDL XAMPP</h1>
<p class="info">
    Host: <code><?php echo htmlspecialchars($host); ?></code> ·
    Port: <code><?php echo htmlspecialchars($port); ?></code> ·
    Database: <code><?php echo htmlspecialchars($dbname); ?></code> ·
    User: <code><?php echo htmlspecialchars($username); ?></code>
</p>

<?php if (!$ketNoiThanhCong): ?>

    <div class="status-box error">
        ❌ <strong>Không kết nối được CSDL!</strong><br>
        Lỗi: <code><?php echo htmlspecialchars($loiKetNoi); ?></code>
        <br><br>
        <strong>Kiểm tra các bước sau:</strong>
        <ul>
            <li>XAMPP đã bấm <strong>Start</strong> cho cả <strong>Apache</strong> và <strong>MySQL</strong> chưa?</li>
            <li>Database <code><?php echo htmlspecialchars($dbname); ?></code> đã tạo trong phpMyAdmin chưa?</li>
            <li>Tài khoản MySQL có đúng không? (XAMPP mặc định: <code>root</code> / rỗng)</li>
            <li>Nếu MySQL chạy port khác (không phải 3306), sửa lại biến <code>$port</code>.</li>
        </ul>
    </div>

<?php else: ?>

    <div class="status-box success">
        ✅ <strong>Kết nối thành công!</strong>
        Đã kết nối đến database <code><?php echo htmlspecialchars($dbname); ?></code> qua XAMPP.
    </div>

    <?php
    // ==================== LẤY DỮ LIỆU MẪU ====================

    // 1. Danh sách người dùng
    try {
        $users = $pdo->query("
            SELECT ma_nv, ho_ten, khoa_phong, vai_tro, trang_thai
            FROM users
            ORDER BY ma_nv
        ")->fetchAll();
    } catch (Exception $e) {
        $users = [];
    }

    // 2. Danh sách giường
    try {
        $beds = $pdo->query("
            SELECT g.ma_giuong, g.ten_giuong, g.trang_thai,
                   p.ten_phong, k.ten_khoa
            FROM giuong g
            LEFT JOIN phong p ON p.id = g.phong_id
            LEFT JOIN khoa  k ON k.id = p.khoa_id
            ORDER BY g.ma_giuong
        ")->fetchAll();
    } catch (Exception $e) {
        $beds = [];
    }

    // 3. Thống kê giường
    try {
        $stats = $pdo->query("
            SELECT
                COUNT(*) AS tong,
                SUM(trang_thai = 'occupied')    AS dang_dung,
                SUM(trang_thai = 'empty')       AS trong,
                SUM(trang_thai = 'cleaning')    AS ve_sinh,
                SUM(trang_thai = 'maintenance') AS bao_tri
            FROM giuong
        ")->fetch();
    } catch (Exception $e) {
        $stats = ['tong' => 0, 'dang_dung' => 0, 'trong' => 0, 've_sinh' => 0, 'bao_tri' => 0];
    }

    // 4. Liệt kê các bảng trong database (để kiểm tra)
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $tables = [];
    }
    ?>

    <h2>📋 Các bảng có trong database</h2>
    <table>
        <thead><tr><th style="width:60px">STT</th><th>Tên bảng</th></tr></thead>
        <tbody>
            <?php if (empty($tables)): ?>
                <tr><td colspan="2" class="empty">Chưa có bảng nào — hãy import SQL vào phpMyAdmin</td></tr>
            <?php else: ?>
                <?php foreach ($tables as $i => $t): ?>
                    <tr><td><?php echo $i + 1; ?></td><td><code><?php echo htmlspecialchars($t); ?></code></td></tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>📊 Thống kê giường bệnh</h2>
    <div class="info-grid">
        <div class="info-card"><div class="lbl">Tổng giường</div><div class="val"><?php echo (int)$stats['tong']; ?></div></div>
        <div class="info-card"><div class="lbl">Đang sử dụng</div><div class="val"><?php echo (int)$stats['dang_dung']; ?></div></div>
        <div class="info-card"><div class="lbl">Trống</div><div class="val"><?php echo (int)$stats['trong']; ?></div></div>
        <div class="info-card"><div class="lbl">Vệ sinh</div><div class="val"><?php echo (int)$stats['ve_sinh']; ?></div></div>
        <div class="info-card"><div class="lbl">Bảo trì</div><div class="val"><?php echo (int)$stats['bao_tri']; ?></div></div>
    </div>

    <h2>👥 Danh sách người dùng</h2>
    <table>
        <thead>
            <tr><th>Mã NV</th><th>Họ tên</th><th>Khoa/Phòng</th><th>Vai trò</th><th>Trạng thái</th></tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="5" class="empty">Chưa có dữ liệu trong bảng <code>users</code></td></tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['ma_nv']); ?></td>
                        <td><strong><?php echo htmlspecialchars($u['ho_ten']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['khoa_phong']); ?></td>
                        <td><?php echo htmlspecialchars($u['vai_tro']); ?></td>
                        <td><?php echo $u['trang_thai'] === 'active' ? '✅ Hoạt động' : '⛔ Tạm khóa'; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <h2>🛏️ Danh sách giường bệnh</h2>
    <table>
        <thead>
            <tr><th>Mã giường</th><th>Tên giường</th><th>Phòng</th><th>Khoa</th><th>Trạng thái</th></tr>
        </thead>
        <tbody>
            <?php if (empty($beds)): ?>
                <tr><td colspan="5" class="empty">Chưa có dữ liệu trong bảng <code>giuong</code></td></tr>
            <?php else: ?>
                <?php foreach ($beds as $b): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($b['ma_giuong']); ?></td>
                        <td><strong><?php echo htmlspecialchars($b['ten_giuong']); ?></strong></td>
                        <td><?php echo htmlspecialchars($b['ten_phong'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($b['ten_khoa'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($b['trang_thai']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

<?php endif; ?>

</body>
</html>
<?php
} // Kết thúc if (truy cập trực tiếp)
?>