<?php
/**
 * ============================================================
 * CHECK QUYỀN — Bao gồm 2 nhóm chức năng:
 *   1) PHÂN QUYỀN CHỨC NĂNG (xem/them/sua/xoa/xuat_bao_cao)
 *   2) PHÂN QUYỀN KHOA      (user được phép truy cập khoa nào)
 * ============================================================
 * 🔧 Cập nhật lần 2: Tích hợp luôn phần đọc khoa từ bảng
 *    `phan_quyen_khoa` (không cần tạo file check_quyen_khoa.php riêng).
 * ============================================================
 */

$GLOBALS['MAP_CHUCNANG_FILE'] = [
    'Quản lý danh mục' => [
        'quanlydanhmuc.php'
    ],
    'Sơ đồ giường bệnh' => [
        'quanlygiuongbenh.php',
        'capnhattrangthaigiuong.php',
        'them_suaxoa_giuong.php',
        'lichsusudunggiuong.php'
    ],
    'Cập nhật trạng thái giường' => [
        'capnhattrangthaigiuong.php'
    ],
    'Tiếp nhận & chuyển giường' => [
        'tiepnhanbenhnhan.php',
        'chuyengiuong.php',
        'danhsachbenhnhanchogiuong.php',
        'xuatvien.php'
    ],
    'Phân công lịch trực' => [
        'phanCongLichTrucTheoNgay.php',
        'lapLichTrucTheoTuan.php',
        'dangKyCaTruc.php',
        'xemLichTrucKhoa.php'
    ],
    'Báo cáo thống kê' => [
        'baoCaoCongSuatSuDungGiuong.php'
    ],
    'Cấu hình hệ thống' => [
        'hethong.php',
        'phanquyennguoidung.php',
        'nhatkytruycap.php',
        'saoluuphuchoi.php'
    ]
];

/* ============================================================
   PHẦN 1: PHÂN QUYỀN CHỨC NĂNG
   ============================================================ */

/**
 * Load toàn bộ quyền của 1 user vào cache (chỉ query 1 lần)
 */
function loadQuyenUser($pdo = null) {
    static $cache = null;
    if ($cache !== null) return $cache;

    $userId = $_SESSION['user_id'] ?? 0;
    $vaiTro = $_SESSION['vai_tro'] ?? '';

    $vaiTroLower = mb_strtolower($vaiTro, 'UTF-8');
    $isAdmin = (strpos($vaiTroLower, 'admin') !== false
                || strpos($vaiTroLower, 'quản trị') !== false);

    if ($isAdmin) {
        $cache = ['__admin__' => true];
        return $cache;
    }

    $cache = [];
    if ($userId > 0 && $pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("
                SELECT ChucNang, Xem, Them, Sua, Xoa, XuatBaoCao
                FROM phan_quyen
                WHERE MaTaiKhoan = ?
            ");
            $stmt->execute([$userId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $q) {
                $cache[$q['ChucNang']] = [
                    'xem'          => (int)$q['Xem'],
                    'them'         => (int)$q['Them'],
                    'sua'          => (int)$q['Sua'],
                    'xoa'          => (int)$q['Xoa'],
                    'xuat_bao_cao' => (int)$q['XuatBaoCao']
                ];
            }
        } catch (PDOException $e) {
            // Bảng chưa tồn tại → coi như không có quyền
        }
    }
    return $cache;
}

/**
 * Kiểm tra quyền chức năng.
 */
function coQuyen($chucNang, $hanhDong = 'xem') {
    global $pdo;
    $cache = loadQuyenUser($pdo);

    if (!empty($cache['__admin__'])) return true;
    if (!isset($cache[$chucNang])) return false;
    return !empty($cache[$chucNang][$hanhDong]);
}

/**
 * Lấy chức năng của file hiện tại (dựa vào MAP_CHUCNANG_FILE)
 */
function getChucNangTheoFile($filename) {
    foreach ($GLOBALS['MAP_CHUCNANG_FILE'] as $cn => $files) {
        if (in_array($filename, $files)) return $cn;
    }
    return null;
}

/**
 * Chặn truy cập trang nếu không có quyền "xem" chức năng tương ứng.
 */
function requireQuyenXem() {
    $file = basename($_SERVER['PHP_SELF'] ?? '');
    $cn   = getChucNangTheoFile($file);
    if ($cn === null) return;
    if (!coQuyen($cn, 'xem')) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Không có quyền</title>';
        echo '<link rel="stylesheet" href="/web/css/hethong.css"></head><body>';
        echo '<div style="max-width:600px;margin:80px auto;padding:24px;background:#fff;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.1);text-align:center;font-family:Segoe UI,sans-serif;">';
        echo '<h2 style="color:#c42b1c;margin-top:0;">🚫 Không có quyền truy cập</h2>';
        echo '<p>Tài khoản của bạn không được cấp quyền xem chức năng <strong>' . htmlspecialchars($cn) . '</strong>.</p>';
        echo '<p style="color:#666;font-size:13px;">Vui lòng liên hệ quản trị viên để được cấp quyền.</p>';
        echo '<a href="/web/module1/dangnhap.php" style="display:inline-block;margin-top:16px;padding:8px 20px;background:#0078d4;color:#fff;border-radius:5px;text-decoration:none;">← Quay lại</a>';
        echo '</div></body></html>';
        exit;
    }
}

/* ============================================================
   PHẦN 2: PHÂN QUYỀN THEO KHOA
   (Tích hợp từ check_quyen_khoa.php)
   ============================================================ */

if (!function_exists('laAdmin')) {
    /**
     * Kiểm tra user hiện tại có phải là Admin không.
     * (Nếu đã có hàm cùng tên ở nơi khác thì không định nghĩa lại.)
     */
    function laAdmin() {
        $vai_tro = $_SESSION['vai_tro'] ?? '';
        $vt = mb_strtolower($vai_tro, 'UTF-8');
        return (strpos($vt, 'admin') !== false || strpos($vt, 'quản trị') !== false);
    }
}

if (!function_exists('getDanhSachKhoaChoPhep')) {
    /**
     * Lấy danh sách MaKhoa mà user hiện tại được phép truy cập.
     * - Admin → trả về TẤT CẢ khoa đang hoạt động.
     * - User thường → đọc từ bảng phan_quyen_khoa.
     */
    function getDanhSachKhoaChoPhep() {
        global $pdo;

        // Admin → lấy tất cả khoa
        if (laAdmin()) {
            try {
                $st = $pdo->query("SELECT MaKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY MaKhoa");
                return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
            } catch (PDOException $e) {
                error_log('[check_quyen] getDanhSachKhoaChoPhep: ' . $e->getMessage());
                return [];
            }
        }

        // Ưu tiên đọc từ session nếu đã cache
        if (!empty($_SESSION['ma_khoa_list']) && is_array($_SESSION['ma_khoa_list'])) {
            return array_map('intval', $_SESSION['ma_khoa_list']);
        }

        // Truy vấn từ phan_quyen_khoa
        $user_id = (int)($_SESSION['user_id'] ?? 0);
        if ($user_id <= 0) return [];

        try {
            $st = $pdo->prepare("
                SELECT pk.MaKhoa
                FROM phan_quyen_khoa pk
                JOIN khoa k ON k.MaKhoa = pk.MaKhoa
                WHERE pk.MaTaiKhoan = ? AND k.TrangThai = 'HOAT_DONG'
                ORDER BY pk.MaKhoa
            ");
            $st->execute([$user_id]);
            $list = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
            $_SESSION['ma_khoa_list'] = $list;
            return $list;
        } catch (PDOException $e) {
            error_log('[check_quyen] getDanhSachKhoaChoPhep: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getKhoaChinh')) {
    /**
     * Lấy MaKhoa chính (khoa đầu tiên) của user hiện tại.
     * Trả về 0 nếu user không được gán khoa nào.
     */
    function getKhoaChinh() {
        // Ưu tiên session (đã set từ login)
        if (!empty($_SESSION['ma_khoa'])) {
            return (int)$_SESSION['ma_khoa'];
        }
        $list = getDanhSachKhoaChoPhep();
        if (!empty($list)) {
            $_SESSION['ma_khoa'] = $list[0];
            return $list[0];
        }
        return 0;
    }
}

if (!function_exists('getTenKhoaChinh')) {
    /**
     * Lấy tên khoa chính của user hiện tại.
     */
    function getTenKhoaChinh() {
        global $pdo;
        $ma = getKhoaChinh();
        if ($ma <= 0) return '';
        if (!empty($_SESSION['ten_khoa'])) return $_SESSION['ten_khoa'];

        try {
            $st = $pdo->prepare("SELECT TenKhoa FROM khoa WHERE MaKhoa = ?");
            $st->execute([$ma]);
            $ten = (string)$st->fetchColumn();
            $_SESSION['ten_khoa'] = $ten;
            return $ten;
        } catch (PDOException $e) {
            return '';
        }
    }
}

/**
 * Helper: Nạp danh sách khoa vào session sau khi đăng nhập.
 * Gọi hàm này ngay sau khi xác thực đăng nhập thành công trong dangnhap.php
 */
if (!function_exists('napSessionKhoa')) {
    function napSessionKhoa($pdo, $user_id) {
        try {
            $st = $pdo->prepare("
                SELECT pk.MaKhoa, k.TenKhoa
                FROM phan_quyen_khoa pk
                JOIN khoa k ON k.MaKhoa = pk.MaKhoa
                WHERE pk.MaTaiKhoan = ? AND k.TrangThai = 'HOAT_DONG'
                ORDER BY pk.MaKhoa ASC
            ");
            $st->execute([$user_id]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);

            $_SESSION['ma_khoa_list'] = array_map(function ($r) { return (int)$r['MaKhoa']; }, $rows);
            $_SESSION['ma_khoa']      = !empty($rows) ? (int)$rows[0]['MaKhoa'] : 0;
            $_SESSION['ten_khoa']     = !empty($rows) ? $rows[0]['TenKhoa'] : '';
        } catch (PDOException $e) {
            error_log('[check_quyen] napSessionKhoa: ' . $e->getMessage());
            $_SESSION['ma_khoa_list'] = [];
            $_SESSION['ma_khoa'] = 0;
            $_SESSION['ten_khoa'] = '';
        }
    }
}

// Tự động nạp khoa chính vào session nếu chưa có (cho mọi trang)
if (!empty($_SESSION['user_id']) && !laAdmin()) {
    if (empty($_SESSION['ma_khoa'])) {
        getKhoaChinh();
    }
}