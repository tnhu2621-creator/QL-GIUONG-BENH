<?php
require_once __DIR__ . '/../config/auth.php';
yeuCauDangNhap();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

if (!coreCoQuyen($pdo, 'lich_truc', 'xem')) {
    http_response_code(403);
    echo 'Bạn không có quyền truy cập chức năng này.';
    exit;
}

$coQuyenThem = coreCoQuyen($pdo, 'lich_truc', 'them');
$coQuyenSua  = coreCoQuyen($pdo, 'lich_truc', 'sua');
$coQuyenXoa  = coreCoQuyen($pdo, 'lich_truc', 'xoa');
$coQuyenXuat = coreCoQuyen($pdo, 'lich_truc', 'xuat');

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = nhanVaiTro();

// ==================== LẤY KHOA CỦA NGƯỜI DÙNG ====================
// 🔧 FIX LỖI: Kiểm tra quyền Admin chính xác (không phân biệt hoa/thường)
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

// Nếu hệ thống có sẵn hàm laAdmin() từ core.php thì ưu tiên dùng để chắc chắn
if (function_exists('laAdmin') && laAdmin()) {
    $is_admin = true;
}

$current_user_ma_khoa = $_SESSION['ma_khoa'] ?? null;

if (!$is_admin) {
    // Chỉ tìm MaKhoa nếu không phải là Admin
    if (empty($current_user_ma_khoa)) {
        try {
            $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
            $st->execute([$_SESSION['user_id']]);
            $current_user_ma_khoa = $st->fetchColumn();
            if ($current_user_ma_khoa) $_SESSION['ma_khoa'] = $current_user_ma_khoa;
        } catch (PDOException $e) { }
    }
} else {
    // 🔧 Nếu là Admin, gán lại thành null để không bị giới hạn quyền xem theo khoa
    $current_user_ma_khoa = null; 
}

$selected_khoa = $is_admin
    ? (isset($_GET['khoa']) ? (int)$_GET['khoa'] : null)
    : (int)$current_user_ma_khoa;

// ==================== TÍNH TOÁN TUẦN HIỆN TẠI ====================
$today = new DateTime();
$week_start = clone $today; $week_start->modify('monday this week');
$week_end = clone $week_start; $week_end->modify('sunday this week');
$start_date_str = $week_start->format('Y-m-d');
$end_date_str = $week_end->format('Y-m-d');
$week_number = $week_start->format('W');
$year = $week_start->format('Y');
$display_week_range = $week_start->format('d/m') . ' – ' . $week_end->format('d/m/Y');

// ==================== HÀM HỖ TRỢ ====================
function getInitials($name) {
    $words = preg_split('/\s+/', trim($name));
    if (count($words) >= 2) {
        return mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr(end($words), 0, 1, 'UTF-8');
    }
    return mb_substr($name, 0, 2, 'UTF-8');
}
function getRoleInfo($chuc_danh) {
    $map = [
        'LANH_DAO'   => ['text' => 'Lãnh đạo',   'prefix' => 'LĐ. ', 'avatar' => 'avatar-ld'],
        'BAC_SI'     => ['text' => 'Bác sĩ',     'prefix' => 'BS. ', 'avatar' => 'avatar-bs'],
        'DIEU_DUONG' => ['text' => 'Điều dưỡng', 'prefix' => 'ĐD. ', 'avatar' => 'avatar-dd'],
        'HO_LY'      => ['text' => 'Hộ lý',      'prefix' => 'HL. ', 'avatar' => 'avatar-hl'],
    ];
    if (isset($map[$chuc_danh])) return $map[$chuc_danh];
    return ['text' => $chuc_danh ?: 'Khác', 'prefix' => 'NV. ', 'avatar' => 'avatar-khac'];
}

// ==================== AJAX HANDLERS ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'] ?? '';

    // ---- Thêm nhanh nhân viên mới ----
    if ($action === 'add_new_staff') {
        $ho_ten = trim($_POST['ho_ten'] ?? '');
        $chuc_danh = trim($_POST['chuc_danh'] ?? 'DIEU_DUONG');
        $ma_khoa_insert = (int)($_POST['ma_khoa'] ?? 0);
        if ($chuc_danh === '') $chuc_danh = 'DIEU_DUONG';
        if ($ho_ten === '') { echo json_encode(['ok' => false, 'error' => 'Vui lòng nhập họ tên.']); exit; }
        if ($ma_khoa_insert <= 0) { echo json_encode(['ok' => false, 'error' => 'Khoa không hợp lệ.']); exit; }
        try {
            $st = $pdo->prepare("INSERT INTO nhan_vien (HoTen, ChucDanh, MaKhoa, TrangThai) VALUES (?, ?, ?, 'HOAT_DONG')");
            $st->execute([$ho_ten, $chuc_danh, $ma_khoa_insert]);
            $id = (int)$pdo->lastInsertId();
            $r = getRoleInfo($chuc_danh);
            echo json_encode([
                'ok' => true, 'id' => $id, 'ho_ten' => $ho_ten,
                'chuc_danh_text' => $r['text'], 'prefix' => $r['prefix'],
                'initials' => getInitials($ho_ten), 'avatar_class' => $r['avatar'],
            ]);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }

    // ---- Thêm nhân viên vào ca trực ----
    if ($action === 'add_staff_weekly') {
        $ngay_truc = $_POST['ngay_truc'] ?? '';
        $ca_truc = $_POST['ca_truc'] ?? '';
        $ma_khoa = (int)($_POST['ma_khoa'] ?? 0);
        $ds_ma_nv = isset($_POST['ma_nhan_vien']) && is_array($_POST['ma_nhan_vien'])
            ? array_filter(array_map('intval', $_POST['ma_nhan_vien'])) : [];
        if (empty($ngay_truc) || empty($ca_truc) || empty($ds_ma_nv) || $ma_khoa <= 0) {
            echo json_encode(['ok' => false, 'error' => 'Dữ liệu không hợp lệ.']); exit;
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ds_ma_nv), '?'));
            $st_c = $pdo->prepare("SELECT COUNT(*) FROM nhan_vien WHERE MaNhanVien IN ($placeholders) AND MaKhoa = ?");
            $st_c->execute(array_merge($ds_ma_nv, [$ma_khoa]));
            if ($st_c->fetchColumn() != count($ds_ma_nv)) {
                echo json_encode(['ok' => false, 'error' => 'Có nhân viên không thuộc khoa này.']); exit;
            }
            $st = $pdo->prepare("INSERT IGNORE INTO dang_ky_ca_truc (MaNhanVien, NgayTruc, CaTruc) VALUES (?, ?, ?)");
            $so_them = 0;
            foreach ($ds_ma_nv as $ma_nv) { $st->execute([$ma_nv, $ngay_truc, $ca_truc]); $so_them += $st->rowCount(); }
            echo json_encode($so_them > 0
                ? ['ok' => true, 'message' => 'Đã thêm ' . $so_them . ' nhân viên vào ca trực.']
                : ['ok' => false, 'error' => 'Nhân viên đã có trong ca trực này.']);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }

    // ---- XÓA lịch trực đã phân công ----
    if ($action === 'delete_assignment') {
        $ma_nv = (int)($_POST['ma_nhan_vien'] ?? 0);
        $ngay_truc = $_POST['ngay_truc'] ?? '';
        $ca_truc = $_POST['ca_truc'] ?? '';
        $ma_khoa = (int)($_POST['ma_khoa'] ?? 0);
        if ($ma_nv <= 0 || empty($ngay_truc) || empty($ca_truc) || $ma_khoa <= 0) {
            echo json_encode(['ok' => false, 'error' => 'Dữ liệu không hợp lệ.']); exit;
        }
        try {
            $st_c = $pdo->prepare("SELECT COUNT(*) FROM nhan_vien WHERE MaNhanVien = ? AND MaKhoa = ?");
            $st_c->execute([$ma_nv, $ma_khoa]);
            if ($st_c->fetchColumn() == 0) { echo json_encode(['ok' => false, 'error' => 'Không có quyền.']); exit; }
            $st = $pdo->prepare("DELETE FROM dang_ky_ca_truc WHERE MaNhanVien = ? AND NgayTruc = ? AND CaTruc = ?");
            $st->execute([$ma_nv, $ngay_truc, $ca_truc]);
            echo json_encode($st->rowCount() > 0
                ? ['ok' => true, 'message' => 'Đã xóa nhân viên khỏi ca trực.']
                : ['ok' => false, 'error' => 'Không tìm thấy ca trực để xóa.']);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }

    // ---- SỬA lịch trực ----
    if ($action === 'edit_assignment') {
        $ma_nv = (int)($_POST['ma_nhan_vien'] ?? 0);
        $ngay_cu = $_POST['ngay_truc_cu'] ?? '';
        $ca_cu = $_POST['ca_truc_cu'] ?? '';
        $ngay_moi = $_POST['ngay_truc_moi'] ?? '';
        $ca_moi = $_POST['ca_truc_moi'] ?? '';
        $ma_khoa = (int)($_POST['ma_khoa'] ?? 0);
        $CA_HOP_LE = ['SANG', 'CHIEU', 'DEM'];

        if ($ma_nv <= 0 || empty($ngay_cu) || !in_array($ca_cu, $CA_HOP_LE, true)
            || empty($ngay_moi) || !in_array($ca_moi, $CA_HOP_LE, true) || $ma_khoa <= 0) {
            echo json_encode(['ok' => false, 'error' => 'Dữ liệu không hợp lệ.']); exit;
        }
        if ($ngay_cu === $ngay_moi && $ca_cu === $ca_moi) {
            echo json_encode(['ok' => true, 'message' => 'Không có thay đổi nào.']); exit;
        }
        try {
            $st_c = $pdo->prepare("SELECT COUNT(*) FROM nhan_vien WHERE MaNhanVien = ? AND MaKhoa = ?");
            $st_c->execute([$ma_nv, $ma_khoa]);
            if ($st_c->fetchColumn() == 0) { echo json_encode(['ok' => false, 'error' => 'Không có quyền.']); exit; }

            $st_chk = $pdo->prepare("SELECT COUNT(*) FROM dang_ky_ca_truc WHERE MaNhanVien = ? AND NgayTruc = ? AND CaTruc = ?");
            $st_chk->execute([$ma_nv, $ngay_moi, $ca_moi]);
            if ($st_chk->fetchColumn() > 0) {
                echo json_encode(['ok' => false, 'error' => 'Nhân viên đã có ca trực này rồi.']); exit;
            }

            $pdo->beginTransaction();
            $st_del = $pdo->prepare("DELETE FROM dang_ky_ca_truc WHERE MaNhanVien = ? AND NgayTruc = ? AND CaTruc = ?");
            $st_del->execute([$ma_nv, $ngay_cu, $ca_cu]);
            if ($st_del->rowCount() == 0) {
                $pdo->rollBack();
                echo json_encode(['ok' => false, 'error' => 'Không tìm thấy ca trực cũ để sửa.']); exit;
            }
            $st_ins = $pdo->prepare("INSERT INTO dang_ky_ca_truc (MaNhanVien, NgayTruc, CaTruc) VALUES (?, ?, ?)");
            $st_ins->execute([$ma_nv, $ngay_moi, $ca_moi]);
            $pdo->commit();

            echo json_encode(['ok' => true, 'message' => 'Đã cập nhật ca trực thành công.']);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }
}

// ==================== LẤY DỮ LIỆU ====================
try {
    if ($is_admin) {
        $ds_khoa = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG'")->fetchAll(PDO::FETCH_ASSOC);
        if (!$selected_khoa && !empty($ds_khoa)) $selected_khoa = $ds_khoa[0]['MaKhoa'];
    } else {
        $st_khoa = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $st_khoa->execute([$current_user_ma_khoa]);
        $ds_khoa = $st_khoa->fetchAll(PDO::FETCH_ASSOC);
    }

    $current_khoa_name = 'Không xác định';
    foreach ($ds_khoa as $k) if ($k['MaKhoa'] == $selected_khoa) { $current_khoa_name = $k['TenKhoa']; break; }

    // Đếm số NV phân công mỗi khoa (sidebar)
    $ds_khoa_count = [];
    $st_count = $pdo->prepare("SELECT nv.MaKhoa, COUNT(DISTINCT lt.MaNhanVien) as SoNhanVien
                               FROM dang_ky_ca_truc lt JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
                               WHERE lt.NgayTruc BETWEEN ? AND ? GROUP BY nv.MaKhoa");
    $st_count->execute([$start_date_str, $end_date_str]);
    while ($row = $st_count->fetch(PDO::FETCH_ASSOC)) $ds_khoa_count[$row['MaKhoa']] = $row['SoNhanVien'];

    // Tổng số NV của khoa
    $st_c = $pdo->prepare("SELECT COUNT(*) FROM nhan_vien WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
    $st_c->execute([$selected_khoa]);
    $tong_nhan_vien = $st_c->fetchColumn();

    // Danh sách NV trong khoa (cho modal)
    $st_nv = $pdo->prepare("SELECT MaNhanVien, HoTen, ChucDanh, MaKhoa FROM nhan_vien
                            WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ? ORDER BY HoTen");
    $st_nv->execute([$selected_khoa]);
    $ds_nv_all = $st_nv->fetchAll(PDO::FETCH_ASSOC);

    // Lịch trực tuần
    $st = $pdo->prepare("SELECT lt.NgayTruc, lt.CaTruc, nv.MaNhanVien, nv.HoTen, nv.ChucDanh, nv.MaKhoa
                         FROM dang_ky_ca_truc lt JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
                         WHERE lt.NgayTruc BETWEEN ? AND ? AND nv.MaKhoa = ?
                         ORDER BY lt.NgayTruc, FIELD(lt.CaTruc, 'SANG', 'CHIEU', 'DEM')");
    $st->execute([$start_date_str, $end_date_str, $selected_khoa]);
    $ds_lich = $st->fetchAll(PDO::FETCH_ASSOC);

    $schedule = [];
    $thong_ke_nhan_vien = [];
    $so_ca_co_nguoi = 0; $so_ca_trong = 0;
    $ca_list = ['SANG', 'CHIEU', 'DEM'];
    for ($i = 0; $i < 7; $i++) {
        $date = date('Y-m-d', strtotime($start_date_str . " +$i days"));
        foreach ($ca_list as $ca) $schedule[$date][$ca] = [];
    }
    foreach ($ds_lich as $row) {
        $schedule[$row['NgayTruc']][$row['CaTruc']][] = $row;
        if (!isset($thong_ke_nhan_vien[$row['MaNhanVien']])) {
            $thong_ke_nhan_vien[$row['MaNhanVien']] = [
                'HoTen' => $row['HoTen'], 'ChucDanh' => $row['ChucDanh'], 'SoCa' => 0
            ];
        }
        $thong_ke_nhan_vien[$row['MaNhanVien']]['SoCa']++;
    }
    for ($i = 0; $i < 7; $i++) {
        $date = date('Y-m-d', strtotime($start_date_str . " +$i days"));
        foreach ($ca_list as $ca) {
            if (!empty($schedule[$date][$ca])) $so_ca_co_nguoi++; else $so_ca_trong++;
        }
    }
    // FIX: Dùng function() truyền thống thay vì fn() để tương thích PHP < 7.4
    usort($thong_ke_nhan_vien, function($a, $b) { return $b['SoCa'] - $a['SoCa']; });
    $thong_ke_nhan_vien = array_slice($thong_ke_nhan_vien, 0, 4);
    $phan_tram = round(($so_ca_co_nguoi / 21) * 100, 1);
} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// ==================== XUẤT EXCEL ====================
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (ob_get_level()) ob_end_clean();
    
    $safe_khoa = preg_replace('/[^a-zA-Z0-9_]/', '_', $current_khoa_name);
    $filename = 'LichTruc_' . $safe_khoa . '_Tuan' . $week_number . '_' . $year . '.xls';
    
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    echo "\xEF\xBB\xBF"; // BOM UTF-8
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head>';
    echo '<meta charset="UTF-8">';
    echo '<style>
        table { border-collapse: collapse; }
        td, th { border: 1px solid #666; padding: 6px; font-family: Arial; font-size: 11pt; vertical-align: middle; }
        th { background: #0078d4; color: #fff; font-weight: bold; text-align: center; }
        .title { font-size: 16pt; font-weight: bold; color: #005a9e; text-align: center; background: #e8f3fc; }
        .subtitle { font-size: 11pt; text-align: center; background: #f8fbff; font-style: italic; }
        .shift-cell { background: #f7f9fc; font-weight: bold; text-align: center; }
        .empty { color: #999; text-align: center; font-style: italic; }
    </style></head><body>';
    
    echo '<table>';
    echo '<tr><td colspan="8" class="title">LỊCH TRỰC TUẦN ' . $week_number . '/' . $year . '</td></tr>';
    echo '<tr><td colspan="8" class="subtitle">Khoa: ' . htmlspecialchars($current_khoa_name) . ' — Từ ' . $week_start->format('d/m/Y') . ' đến ' . $week_end->format('d/m/Y') . '</td></tr>';
    echo '<tr><td colspan="8"></td></tr>';
    
    $day_names_export = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
    echo '<tr><th>Ca trực</th>';
    for ($i = 0; $i < 7; $i++) {
        $cur = date('Y-m-d', strtotime($start_date_str . " +$i days"));
        echo '<th>' . $day_names_export[$i] . ' — ' . date('d/m', strtotime($cur)) . '</th>';
    }
    echo '</tr>';
    
    $shift_labels = [
        'SANG'  => 'Ca Sáng (06h-14h)',
        'CHIEU' => 'Ca Chiều (14h-22h)',
        'DEM'   => 'Ca Đêm (22h-06h)'
    ];
    foreach ($shift_labels as $shift_key => $shift_label) {
        echo '<tr>';
        echo '<td class="shift-cell">' . $shift_label . '</td>';
        for ($i = 0; $i < 7; $i++) {
            $cur = date('Y-m-d', strtotime($start_date_str . " +$i days"));
            $staff_list = $schedule[$cur][$shift_key] ?? [];
            echo '<td>';
            if (empty($staff_list)) {
                echo '<div class="empty">— Chưa phân công —</div>';
            } else {
                $lines = [];
                foreach ($staff_list as $s) {
                    $r = getRoleInfo($s['ChucDanh']);
                    $lines[] = $r['prefix'] . htmlspecialchars($s['HoTen']);
                }
                echo implode('<br>', $lines);
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    
    echo '<tr><td colspan="8"></td></tr>';
    echo '<tr><td colspan="8" class="title" style="font-size:13pt;background:#e3f4e3;color:#0b6a0b;">THỐNG KÊ NHÂN VIÊN TRỰC TRONG TUẦN</td></tr>';
    echo '<tr><th>STT</th><th>Họ và tên</th><th>Chức danh</th><th colspan="5">Số ca trực</th></tr>';
    
    $full_stats = [];
    foreach ($ds_lich as $row) {
        if (!isset($full_stats[$row['MaNhanVien']])) {
            $full_stats[$row['MaNhanVien']] = [
                'HoTen' => $row['HoTen'], 'ChucDanh' => $row['ChucDanh'], 'SoCa' => 0
            ];
        }
        $full_stats[$row['MaNhanVien']]['SoCa']++;
    }
    usort($full_stats, function($a, $b) { return $b['SoCa'] - $a['SoCa']; });
    
    if (empty($full_stats)) {
        echo '<tr><td colspan="8" style="text-align:center;font-style:italic;">Chưa có nhân viên nào được phân công.</td></tr>';
    } else {
        $stt = 1;
        foreach ($full_stats as $nv) {
            $r = getRoleInfo($nv['ChucDanh']);
            echo '<tr>';
            echo '<td style="text-align:center;">' . $stt++ . '</td>';
            echo '<td>' . htmlspecialchars($nv['HoTen']) . '</td>';
            echo '<td>' . $r['text'] . '</td>';
            echo '<td colspan="5" style="text-align:center;font-weight:bold;">' . $nv['SoCa'] . '</td>';
            echo '</tr>';
        }
    }
    
    echo '<tr><td colspan="8"></td></tr>';
    echo '<tr><td colspan="4" style="text-align:left;font-style:italic;">Tổng: ' . $so_ca_co_nguoi . '/21 ca đã phân công (' . $phan_tram . '%)</td>';
    echo '<td colspan="4" style="text-align:right;font-style:italic;">Xuất lúc: ' . date('d/m/Y H:i') . ' — ' . htmlspecialchars($ho_ten_nv) . '</td></tr>';
    
    echo '</table></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lập lịch trực theo tuần — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/lapLichTrucTheoTuan.css?v=<?php echo time(); ?>">
<script src="../js/menu-loader.js" defer></script>
<style>
  .avatar-ld   { background: linear-gradient(135deg, #d97706, #f59e0b); }
  .avatar-hl   { background: linear-gradient(135deg, #6b7280, #9ca3af); }
  .avatar-khac { background: linear-gradient(135deg, #4b5563, #6b7280); }
  .tree li a { display: flex; justify-content: space-between; align-items: center;
    padding: 8px 12px; text-decoration: none; color: #374151; border-radius: 6px;
    transition: all .15s; width: 100%; box-sizing: border-box; }
  .tree li a:hover { background: #eef4fb; color: #0067c0; }
  .tree li.active a { background: #e6f1fb; color: #0067c0; font-weight: 700; }
  .tree li .count { background: #e5e7eb; color: #4b5563; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; }
  .tree li.active .count { background: #0078d4; color: #fff; }

  /* Nút Sửa/Xóa trên mini-staff */
  .mini-staff { position: relative; }
  .mini-actions {
    position: absolute; top: 2px; right: 2px;
    display: none; gap: 2px;
  }
  .mini-staff:hover .mini-actions { display: flex; }
  .mini-act {
    width: 20px; height: 20px; border: 0; border-radius: 4px;
    background: #fff; color: #6b7280; cursor: pointer;
    display: grid; place-items: center; padding: 0;
    box-shadow: 0 1px 3px rgba(0,0,0,.15); transition: all .12s;
  }
  .mini-act svg { width: 11px; height: 11px; }
  .mini-act.edit:hover { background: #eef4fb; color: #0078d4; }
  .mini-act.del:hover  { background: #fde7e5; color: #a8231a; }

  /* Modal chung */
  .staff-modal {
    border: 0; border-radius: 14px; padding: 0; width: 720px;
    max-width: 94vw; max-height: 88vh; box-shadow: 0 20px 60px rgba(0,0,0,.30);
  }
  .staff-modal::backdrop { background: rgba(15,23,42,.5); backdrop-filter: blur(3px); }
  .staff-modal-inner { display: flex; flex-direction: column; max-height: 88vh; }
  .staff-modal-head {
    padding: 18px 22px; border-bottom: 1px solid #f0f1f4;
    background: linear-gradient(180deg, #fbfcfe, #f5f7fa);
    display: flex; justify-content: space-between; align-items: flex-start;
  }
  .staff-modal-head h3 { margin: 0 0 4px; font-size: 16px; font-weight: 700; color: #005a9e; }
  .staff-modal-head p { margin: 0; font-size: 12.5px; color: #6b7280; }
  .staff-modal-close {
    width: 32px; height: 32px; border: 0; background: #fff; border-radius: 8px;
    cursor: pointer; color: #6b7280; display: grid; place-items: center;
    transition: all .12s; box-shadow: 0 1px 3px rgba(0,0,0,.08);
  }
  .staff-modal-close:hover { background: #fde7e5; color: #a8231a; }
  .staff-modal-body { padding: 16px 22px; overflow-y: auto; flex: 1; }
  .staff-search { position: relative; margin-bottom: 12px; }
  .staff-search input {
    width: 100%; padding: 10px 14px 10px 38px; border: 1px solid #d1d5db;
    border-radius: 8px; font-size: 13px; font-family: inherit; transition: all .15s;
  }
  .staff-search input:focus { outline: none; border-color: #0078d4; box-shadow: 0 0 0 3px rgba(0,120,212,.15); }
  .staff-search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #9ca3af; }
  .staff-pick-list { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
  @media (max-width: 600px) { .staff-pick-list { grid-template-columns: 1fr; } }
  .staff-pick-item {
    display: flex; align-items: center; gap: 10px; padding: 10px 12px;
    border: 1.5px solid #e5e7eb; border-radius: 10px; background: #fff;
    cursor: pointer; transition: all .15s; position: relative;
  }
  .staff-pick-item:hover { border-color: #b8d4ee; background: #f8fbff; }
  .staff-pick-item.checked { border-color: #0078d4; background: linear-gradient(135deg, #e8f3fc, #dceafa); box-shadow: 0 0 0 2px rgba(0,120,212,.15); }
  .staff-pick-item input[type=checkbox] { position: absolute; opacity: 0; pointer-events: none; }
  .staff-pick-item .staff-avatar { width: 38px; height: 38px; font-size: 12px; }
  .staff-pick-item .pick-info { flex: 1; min-width: 0; }
  .staff-pick-item .pick-name { font-size: 13px; font-weight: 700; color: #1b1b1b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .staff-pick-item .pick-role { font-size: 11.5px; color: #6b7280; margin-top: 1px; }
  .staff-modal-foot { padding: 14px 22px; border-top: 1px solid #f0f1f4; background: #fafbfc; display: flex; justify-content: space-between; align-items: center; }
  .staff-modal-foot .count { font-size: 13px; color: #6b7280; font-weight: 600; }
  .staff-modal-foot .count strong { color: #0078d4; font-size: 15px; }
  .staff-modal-foot .actions { display: flex; gap: 8px; }
  .btn-cancel { padding: 9px 18px; background: #fff; color: #374151; border: 1px solid #d1d5db; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; }
  .btn-cancel:hover { background: #f3f4f6; }
  .btn-confirm { padding: 9px 20px; background: linear-gradient(135deg, #0078d4, #0067c0); color: #fff; border: 0; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; box-shadow: 0 3px 10px rgba(0,120,212,.25); display: inline-flex; align-items: center; gap: 6px; }
  .btn-confirm:hover { background: linear-gradient(135deg, #0067c0, #005a9e); box-shadow: 0 5px 14px rgba(0,120,212,.35); }
  .btn-confirm:disabled { opacity: .5; cursor: not-allowed; box-shadow: none; }
  .quick-add { display: flex; gap: 8px; margin-bottom: 12px; padding: 10px; background: #f8fbff; border: 1.5px dashed #b8d4ee; border-radius: 10px; }
  .quick-add input[type=text], .quick-add select { padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; font-family: inherit; background: #fff; }
  .quick-add input[type=text] { flex: 1; }
  .quick-add button { padding: 9px 14px; border: 0; background: linear-gradient(135deg, #0078d4, #0067c0); color: #fff; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
  .quick-add button:disabled { opacity: .6; cursor: not-allowed; }

  /* Form trong modal Sửa */
  .edit-form { padding: 6px 4px; }
  .edit-form label { display: block; font-size: 12.5px; font-weight: 600; color: #374151; margin-bottom: 6px; margin-top: 14px; }
  .edit-form select, .edit-form input {
    width: 100%; padding: 10px 12px; border: 1px solid #d1d5db;
    border-radius: 8px; font-size: 13.5px; font-family: inherit;
    transition: all .15s; box-sizing: border-box;
  }
  .edit-form select:focus, .edit-form input:focus {
    outline: none; border-color: #0078d4; box-shadow: 0 0 0 3px rgba(0,120,212,.15);
  }
  .edit-info {
    padding: 14px; background: #f8fbff; border-radius: 10px;
    display: flex; align-items: center; gap: 12px; margin-bottom: 4px;
  }
  .edit-info .staff-avatar { width: 44px; height: 44px; font-size: 13px; }
  .edit-info .staff-name { font-size: 14px; font-weight: 700; color: #1b1b1b; }
  .edit-info .staff-role { font-size: 12px; color: #6b7280; margin-top: 2px; }
  .edit-current { font-size: 12.5px; color: #6b7280; padding: 8px 12px; background: #fef3c7; border-radius: 6px; margin-top: 12px; border-left: 3px solid #f59e0b; }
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

  <!-- TOOLBAR: Đã xóa nút In, Xuất Excel hoạt động -->
  <div class="toolbar">
    <?php if ($coQuyenXuat): ?>
    <a class="tbtn tbtn-primary"
       href="?khoa=<?php echo $selected_khoa; ?>&week=<?php echo $week_number; ?>&year=<?php echo $year; ?>&export=excel"
       style="text-decoration:none; color:#fff;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
        <polyline points="7 10 12 15 17 10"/>
        <line x1="12" y1="15" x2="12" y2="3"/>
      </svg>
      Xuất Excel
    </a>
    <?php endif; ?>

    <div class="tsep"></div>
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/>
        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
      </svg>
      Làm mới
    </button>
  </div>

  <div class="content">
    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree">
          <?php if (empty($ds_khoa)): ?>
            <li class="active" style="color: #a8231a; font-weight: bold;"><span>Chưa có khoa nào</span></li>
          <?php else: ?>
            <?php foreach ($ds_khoa as $khoa): 
                $count = $ds_khoa_count[$khoa['MaKhoa']] ?? 0;
                $active = ($khoa['MaKhoa'] == $selected_khoa) ? 'active' : '';
            ?>
              <li class="<?php echo $active; ?>">
                <a href="?khoa=<?php echo $khoa['MaKhoa']; ?>&week=<?php echo $week_number; ?>&year=<?php echo $year; ?>">
                  <span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span>
                  <span class="count"><?php echo $count; ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>
      <div class="sidebar-section">
        
      <div class="sidebar-section legend">
        <div class="side-title">Chú thích ca</div>
        <div class="legend-item"><span class="shift-dot dot-morning"></span><span>Ca Sáng</span></div>
        <div class="legend-item"><span class="shift-dot dot-afternoon"></span><span>Ca Chiều</span></div>
        <div class="legend-item"><span class="shift-dot dot-night"></span><span>Ca Đêm</span></div>
        <div class="legend-divider"></div>
        <div class="legend-item"><span class="role-dot role-bs"></span><span>Bác sĩ</span></div>
        <div class="legend-item"><span class="role-dot role-dd"></span><span>Điều dưỡng</span></div>
        <div class="legend-item"><span class="role-dot role-hs"></span><span>Hộ sinh</span></div>
        <div class="legend-item"><span class="role-dot role-kty"></span><span>Kỹ thuật viên</span></div>
      </div>
    </aside>

    <main class="main">
      <div class="page-head">
        <div>
          <div class="page-title">Lập lịch trực theo tuần - <?php echo htmlspecialchars($current_khoa_name); ?></div>
          <div class="page-subtitle">Tuần <?php echo $week_number; ?>/<?php echo $year; ?></div>
        </div>
        <div class="head-tools">
          <button class="icon-action" id="btn-prev-week" title="Tuần trước">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
          </button>
          <button class="date-pill" id="btn-week-picker">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?php echo $display_week_range; ?>
          </button>
          <button class="icon-action" id="btn-next-week" title="Tuần sau">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </button>
          <button class="btn-today" id="btn-today">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Hôm nay
          </button>
        </div>
      </div>

      <div class="stats">
        <div class="stat total"><div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div><div class="stat-content"><div class="lbl">Tổng ca trực</div><div class="val">21</div><div class="sub">7 ngày × 3 ca</div></div></div>
        <div class="stat covered"><div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div><div class="stat-content"><div class="lbl">Ca đã phân công</div><div class="val"><?php echo $so_ca_co_nguoi; ?></div><div class="sub"><?php echo $phan_tram; ?>% hoàn thành</div></div></div>
        <div class="stat missing"><div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div><div class="stat-content"><div class="lbl">Ca còn trống</div><div class="val"><?php echo $so_ca_trong; ?></div><div class="sub">Cần phân công</div></div></div>
        <div class="stat staff"><div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div><div class="stat-content"><div class="lbl">Nhân viên tham gia</div><div class="val"><?php echo count($thong_ke_nhan_vien); ?></div><div class="sub">Trên tổng số <?php echo $tong_nhan_vien; ?> NV</div></div></div>
      </div>

      <div class="week-grid-wrapper">
        <div class="week-header">
          <div class="week-header-cell week-header-shift"><span>Ca trực</span></div>
          <?php 
          $day_names = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
          for ($i = 0; $i < 7; $i++): 
              $current_date = date('Y-m-d', strtotime($start_date_str . " +$i days"));
              $is_today = ($current_date === date('Y-m-d'));
              $is_weekend = ($i >= 5);
          ?>
          <div class="week-header-cell <?php echo $is_today ? 'today' : ''; ?> <?php echo $is_weekend ? 'weekend' : ''; ?>">
            <div class="day-name"><?php echo $day_names[$i]; ?></div>
            <div class="day-date"><?php echo date('d/m', strtotime($current_date)); ?></div>
          </div>
          <?php endfor; ?>
        </div>

        <?php 
        $shifts = [
            'SANG'  => ['name' => 'Ca Sáng',  'class' => 'shift-morning-label',   'dot' => 'dot-morning',   'time' => '06:00 - 14:00'],
            'CHIEU' => ['name' => 'Ca Chiều', 'class' => 'shift-afternoon-label', 'dot' => 'dot-afternoon', 'time' => '14:00 - 22:00'],
            'DEM'   => ['name' => 'Ca Đêm',   'class' => 'shift-night-label',     'dot' => 'dot-night',     'time' => '22:00 - 06:00']
        ];
        foreach ($shifts as $shift_key => $shift_info): 
        ?>
        <div class="week-row">
          <div class="shift-label <?php echo $shift_info['class']; ?>">
            <div class="shift-label-name"><span class="shift-dot <?php echo $shift_info['dot']; ?>"></span><?php echo $shift_info['name']; ?></div>
            <div class="shift-label-time"><?php echo $shift_info['time']; ?></div>
          </div>

          <?php for ($i = 0; $i < 7; $i++): 
              $current_date = date('Y-m-d', strtotime($start_date_str . " +$i days"));
              $is_weekend = ($i >= 5);
              $staff_list = $schedule[$current_date][$shift_key] ?? [];
          ?>
          <div class="shift-cell <?php echo empty($staff_list) ? 'empty-cell' : ''; ?> <?php echo $is_weekend ? 'weekend' : ''; ?>"
               data-date="<?php echo $current_date; ?>" data-shift="<?php echo $shift_key; ?>">
            <?php if (empty($staff_list)): ?>
                <div class="empty-state">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  <span>Chưa phân công</span>
                </div>
                <?php if ($coQuyenSua): ?>
                <button class="mini-add add-urgent btn-open-modal">+ Phân công ngay</button>
                <?php endif; ?>
            <?php else: ?>
                <?php foreach ($staff_list as $staff): 
                    $role_info = getRoleInfo($staff['ChucDanh']);
                    $avatar_class = $role_info['avatar'];
                    $initials = getInitials($staff['HoTen']);
                    $prefix = $role_info['prefix'];
                    $short_role = $role_info['text'];
                ?>
                <div class="mini-staff"
                     data-ma-nv="<?php echo (int)$staff['MaNhanVien']; ?>"
                     data-ho-ten="<?php echo htmlspecialchars($staff['HoTen']); ?>"
                     data-chuc-danh="<?php echo htmlspecialchars($short_role); ?>"
                     data-prefix="<?php echo htmlspecialchars($prefix); ?>"
                     data-avatar-class="<?php echo $avatar_class; ?>"
                     data-initials="<?php echo $initials; ?>"
                     data-ngay="<?php echo $current_date; ?>"
                     data-ca="<?php echo $shift_key; ?>">
                  <div class="mini-avatar <?php echo $avatar_class; ?>"><?php echo $initials; ?></div>
                  <div class="mini-info">
                    <div class="mini-name"><?php echo $prefix . htmlspecialchars($staff['HoTen']); ?></div>
                    <div class="mini-role"><?php echo $short_role; ?></div>
                  </div>
                  <?php if ($coQuyenSua || $coQuyenXoa): ?>
                  <div class="mini-actions">
                    <?php if ($coQuyenSua): ?>
                    <button type="button" class="mini-act edit btn-edit-assign" title="Sửa ca trực">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    </button>
                    <?php endif; ?>
                    <?php if ($coQuyenXoa): ?>
                    <button type="button" class="mini-act del btn-del-assign" title="Xóa khỏi ca">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                    <?php endif; ?>
                  </div>
                  <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php if ($coQuyenSua): ?>
                <button class="mini-add btn-open-modal">+ Thêm</button>
                <?php endif; ?>
            <?php endif; ?>
          </div>
          <?php endfor; ?>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="info-panels">
        <div class="info-panel">
          <div class="info-head"><h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg> Thống kê công trực trong tuần</h3></div>
          <div class="info-body">
            <div class="week-stat-list">
              <?php if (empty($thong_ke_nhan_vien)): ?>
                  <p style="padding: 10px; color: #666;">Chưa có dữ liệu thống kê.</p>
              <?php else: foreach ($thong_ke_nhan_vien as $nv): 
                  $role_info = getRoleInfo($nv['ChucDanh']);
              ?>
                <div class="week-stat-item">
                  <div class="staff-avatar <?php echo $role_info['avatar']; ?> sm"><?php echo getInitials($nv['HoTen']); ?></div>
                  <div class="week-stat-info">
                    <div class="week-stat-name"><?php echo $role_info['prefix'] . htmlspecialchars($nv['HoTen']); ?></div>
                    <div class="week-stat-dept"><?php echo htmlspecialchars($current_khoa_name); ?></div>
                  </div>
                  <div class="week-stat-count"><span class="count-num"><?php echo $nv['SoCa']; ?></span><span class="count-lbl">ca</span></div>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>
        <div class="info-panel">
          <div class="info-head"><h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Cảnh báo & gợi ý</h3></div>
          <div class="info-body">
            <?php if ($so_ca_trong > 0): ?><div class="alert-item warning"><strong><?php echo $so_ca_trong; ?> ca chưa phân công:</strong> Cần bổ sung nhân viên.</div><?php endif; ?>
            <div class="alert-item info"><strong>Gợi ý:</strong> Di chuột vào thẻ nhân viên để hiện nút Sửa (✎) và Xóa (×).</div>
            <div class="alert-item success"><strong>Hoàn thành <?php echo $phan_tram; ?>%</strong> lịch trực tuần này.</div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Tuần: <strong><?php echo $week_number; ?>/<?php echo $year; ?></strong> · Ca trực: <strong>21</strong> · Đã phân: <strong><?php echo $so_ca_co_nguoi; ?></strong> · Khoa: <strong><?php echo htmlspecialchars($current_khoa_name); ?></strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<!-- ============ MODAL THÊM NHÂN VIÊN ============ -->
<dialog id="staffModal" class="staff-modal">
  <form method="POST" class="staff-modal-inner" id="staffForm">
    <input type="hidden" name="action" value="add_staff_weekly">
    <input type="hidden" name="ngay_truc" id="modal-ngay-truc" value="">
    <input type="hidden" name="ca_truc" id="modal-ca-truc" value="">
    <input type="hidden" name="ma_khoa" value="<?php echo $selected_khoa; ?>">

    <div class="staff-modal-head">
      <div>
        <h3 id="modal-title">Chọn nhân viên phân công</h3>
        <p id="modal-subtitle">Tick chọn một hoặc nhiều nhân viên để thêm vào lịch.</p>
      </div>
      <button type="button" class="staff-modal-close" id="modal-close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>

    <div class="staff-modal-body">
      <div class="quick-add">
        <input type="text" id="quick-name" placeholder="Họ tên nhân viên mới..." maxlength="100">
        <select id="quick-role">
          <option value="LANH_DAO">Lãnh đạo trực</option>
          <option value="BAC_SI">Bác sĩ trực</option>
          <option value="DIEU_DUONG" selected>Điều dưỡng trực</option>
          <option value="HO_LY">Hộ lý trực</option>
          <option value="KHAC">Khác...</option>
        </select>
        <input type="text" id="quick-role-custom" placeholder="Nhập chức danh..." style="display: none; flex: 1; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
        <button type="button" id="quick-add-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Thêm
        </button>
      </div>
      <div style="font-size: 11.5px; color: #6b7280; margin: -6px 0 10px; padding-left: 4px;">
        Nhân viên mới sẽ tự động thuộc <strong><?php echo htmlspecialchars($current_khoa_name); ?></strong>.
      </div>

      <div class="staff-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="modal-search" placeholder="Tìm theo tên nhân viên...">
      </div>

      <div class="staff-pick-list" id="modal-list">
        <?php if (empty($ds_nv_all)): ?>
          <div style="grid-column: 1/-1; text-align: center; color: #9ca3af; padding: 20px;">Không có nhân viên nào trong khoa này.</div>
        <?php else: foreach ($ds_nv_all as $nv):
              $r = getRoleInfo($nv['ChucDanh']);
          ?>
            <label class="staff-pick-item" data-name="<?php echo htmlspecialchars(mb_strtolower($nv['HoTen'], 'UTF-8')); ?>" data-id="<?php echo (int)$nv['MaNhanVien']; ?>">
              <input type="checkbox" name="ma_nhan_vien[]" value="<?php echo (int)$nv['MaNhanVien']; ?>">
              <div class="staff-avatar <?php echo $r['avatar']; ?>"><?php echo getInitials($nv['HoTen']); ?></div>
              <div class="pick-info">
                <div class="pick-name"><?php echo $r['prefix'] . htmlspecialchars($nv['HoTen']); ?></div>
                <div class="pick-role"><?php echo $r['text']; ?></div>
              </div>
            </label>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <div class="staff-modal-foot">
      <div class="count">Đã chọn: <strong id="modal-count">0</strong> nhân viên</div>
      <div class="actions">
        <button type="button" class="btn-cancel" id="modal-cancel">Hủy</button>
        <button type="submit" class="btn-confirm" id="modal-confirm" disabled>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><polyline points="20 6 9 17 4 12"/></svg>
          Xác nhận phân công
        </button>
      </div>
    </div>
  </form>
</dialog>

<!-- ============ MODAL SỬA LỊCH TRỰC ============ -->
<dialog id="editModal" class="staff-modal">
  <form method="POST" class="staff-modal-inner" id="editForm">
    <input type="hidden" name="action" value="edit_assignment">
    <input type="hidden" name="ma_nhan_vien" id="edit-ma-nv" value="">
    <input type="hidden" name="ngay_truc_cu" id="edit-ngay-cu" value="">
    <input type="hidden" name="ca_truc_cu" id="edit-ca-cu" value="">
    <input type="hidden" name="ma_khoa" value="<?php echo $selected_khoa; ?>">

    <div class="staff-modal-head">
      <div>
        <h3>Sửa ca trực</h3>
        <p>Thay đổi ngày hoặc ca trực của nhân viên.</p>
      </div>
      <button type="button" class="staff-modal-close" id="edit-modal-close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>

    <div class="staff-modal-body">
      <div class="edit-form">
        <div class="edit-info" id="edit-staff-info">
          <div class="staff-avatar avatar-dd" id="edit-avatar">NV</div>
          <div>
            <div class="staff-name" id="edit-staff-name">—</div>
            <div class="staff-role" id="edit-staff-role">—</div>
          </div>
        </div>

        <div class="edit-current" id="edit-current-info">Ca trực hiện tại: —</div>

        <label for="edit-ngay-moi">📅 Ngày trực mới</label>
        <input type="date" name="ngay_truc_moi" id="edit-ngay-moi" required>

        <label for="edit-ca-moi">⏰ Ca trực mới</label>
        <select name="ca_truc_moi" id="edit-ca-moi" required>
          <option value="SANG">Ca Sáng (06:00 - 14:00)</option>
          <option value="CHIEU">Ca Chiều (14:00 - 22:00)</option>
          <option value="DEM">Ca Đêm (22:00 - 06:00)</option>
        </select>
      </div>
    </div>

    <div class="staff-modal-foot">
      <div class="count" style="color: #6b7280;">Nhấn "Lưu thay đổi" để cập nhật</div>
      <div class="actions">
        <button type="button" class="btn-cancel" id="edit-modal-cancel">Hủy</button>
        <button type="submit" class="btn-confirm" id="edit-modal-confirm">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><polyline points="20 6 9 17 4 12"/></svg>
          Lưu thay đổi
        </button>
      </div>
    </div>
  </form>
</dialog>

<script>
(function () {
  var TEN_CA = { SANG: 'Ca Sáng', CHIEU: 'Ca Chiều', DEM: 'Ca Đêm' };
  var MA_KHOA = <?php echo (int)$selected_khoa; ?>;

  // ============ MODAL THÊM NHÂN VIÊN ============
  var modal = document.getElementById('staffModal');
  var form = document.getElementById('staffForm');
  var ngayTrucInput = document.getElementById('modal-ngay-truc');
  var caTrucInput = document.getElementById('modal-ca-truc');
  var titleEl = document.getElementById('modal-title');
  var subtitleEl = document.getElementById('modal-subtitle');
  var listEl = document.getElementById('modal-list');
  var searchEl = document.getElementById('modal-search');
  var countEl = document.getElementById('modal-count');
  var confirmBtn = document.getElementById('modal-confirm');
  var quickName = document.getElementById('quick-name');
  var quickRole = document.getElementById('quick-role');
  var quickRoleCustom = document.getElementById('quick-role-custom');
  var quickBtn = document.getElementById('quick-add-btn');

  function capNhatDem() {
    var dem = listEl.querySelectorAll('input[type=checkbox]:checked').length;
    countEl.textContent = dem;
    confirmBtn.disabled = dem === 0;
  }
  function attachPickHandler(item) {
    item.addEventListener('click', function (e) {
      var cb = this.querySelector('input[type=checkbox]');
      setTimeout(function () { item.classList.toggle('checked', cb.checked); capNhatDem(); }, 0);
    });
  }
  function createPickItem(data, checked) {
    var label = document.createElement('label');
    label.className = 'staff-pick-item' + (checked ? ' checked' : '');
    label.setAttribute('data-name', (data.ho_ten || '').toLowerCase());
    var cb = document.createElement('input'); cb.type = 'checkbox'; cb.name = 'ma_nhan_vien[]'; cb.value = data.id; cb.checked = !!checked;
    label.appendChild(cb);
    var av = document.createElement('div'); av.className = 'staff-avatar ' + data.avatar_class; av.textContent = data.initials; label.appendChild(av);
    var info = document.createElement('div'); info.className = 'pick-info';
    info.innerHTML = '<div class="pick-name">' + data.prefix + data.ho_ten + '</div><div class="pick-role">' + data.chuc_danh_text + '</div>';
    label.appendChild(info);
    attachPickHandler(label);
    return label;
  }
  function moModal(ngay, ca) {
    ngayTrucInput.value = ngay; caTrucInput.value = ca;
    titleEl.textContent = 'Chọn nhân viên cho ' + (TEN_CA[ca] || ca);
    subtitleEl.textContent = 'Ngày ' + ngay.split('-').reverse().join('/') + ' — Nhân viên được chọn sẽ trực ' + (TEN_CA[ca] || ca) + '.';
    listEl.querySelectorAll('input[type=checkbox]').forEach(function (cb) { cb.checked = false; cb.closest('.staff-pick-item').classList.remove('checked'); });
    capNhatDem(); searchEl.value = ''; quickName.value = ''; locDanhSach('');
    modal.showModal();
  }
  function locDanhSach(kw) {
    kw = kw.toLowerCase().trim();
    listEl.querySelectorAll('.staff-pick-item').forEach(function (item) {
      var name = item.getAttribute('data-name') || '';
      item.style.display = (kw === '' || name.indexOf(kw) !== -1) ? '' : 'none';
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-open-modal');
    if (!btn) return;
    e.stopPropagation();
    var cell = btn.closest('.shift-cell');
    moModal(cell.getAttribute('data-date'), cell.getAttribute('data-shift'));
  });

  searchEl.addEventListener('input', function () { locDanhSach(this.value); });
  document.getElementById('modal-close').addEventListener('click', function () { modal.close(); });
  document.getElementById('modal-cancel').addEventListener('click', function () { modal.close(); });
  modal.addEventListener('click', function (e) { if (e.target === modal) modal.close(); });

  quickRole.addEventListener('change', function() {
    if (this.value === 'KHAC') { quickRoleCustom.style.display = 'block'; quickRoleCustom.focus(); quickRole.style.display = 'none'; }
  });
  function resetQuickAdd() { quickRole.style.display = 'block'; quickRole.value = 'DIEU_DUONG'; quickRoleCustom.style.display = 'none'; quickRoleCustom.value = ''; }

  function themNhanVienMoi() {
    var name = quickName.value.trim(); if (!name) { quickName.focus(); return; }
    var roleValue = quickRole.value;
    if (roleValue === 'KHAC') { roleValue = quickRoleCustom.value.trim(); if (!roleValue) { alert('Vui lòng nhập chức danh.'); quickRoleCustom.focus(); return; } }
    quickBtn.disabled = true;
    var oldHtml = quickBtn.innerHTML; quickBtn.textContent = 'Đang thêm...';
    var fd = new FormData();
    fd.append('action', 'add_new_staff'); fd.append('ho_ten', name); fd.append('chuc_danh', roleValue); fd.append('ma_khoa', MA_KHOA);
    fetch(window.location.pathname + window.location.search, { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (!res.ok) { alert(res.error); return; }
        listEl.prepend(createPickItem(res, true));
        capNhatDem(); quickName.value = ''; quickName.focus(); resetQuickAdd();
      })
      .catch(() => alert('Lỗi kết nối.'))
      .finally(() => { quickBtn.disabled = false; quickBtn.innerHTML = oldHtml; });
  }
  quickBtn.addEventListener('click', themNhanVienMoi);
  quickName.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); themNhanVienMoi(); } });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    confirmBtn.disabled = true;
    var old = confirmBtn.innerHTML; confirmBtn.textContent = 'Đang xử lý...';
    fetch(window.location.pathname + window.location.search, { method: 'POST', body: new FormData(form) })
      .then(r => r.json())
      .then(res => {
        if (res.ok) { alert(res.message); window.location.reload(); }
        else { alert(res.error); confirmBtn.disabled = false; confirmBtn.innerHTML = old; }
      })
      .catch(() => { alert('Lỗi kết nối.'); confirmBtn.disabled = false; confirmBtn.innerHTML = old; });
  });
  listEl.querySelectorAll('.staff-pick-item').forEach(attachPickHandler);

  // ============ MODAL SỬA LỊCH TRỰC ============
  var editModal = document.getElementById('editModal');
  var editForm = document.getElementById('editForm');
  var editMaNv = document.getElementById('edit-ma-nv');
  var editNgayCu = document.getElementById('edit-ngay-cu');
  var editCaCu = document.getElementById('edit-ca-cu');
  var editNgayMoi = document.getElementById('edit-ngay-moi');
  var editCaMoi = document.getElementById('edit-ca-moi');
  var editAvatar = document.getElementById('edit-avatar');
  var editStaffName = document.getElementById('edit-staff-name');
  var editStaffRole = document.getElementById('edit-staff-role');
  var editCurrent = document.getElementById('edit-current-info');
  var editConfirm = document.getElementById('edit-modal-confirm');

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-edit-assign');
    if (!btn) return;
    e.stopPropagation();
    var card = btn.closest('.mini-staff');
    var maNv = card.getAttribute('data-ma-nv');
    var hoTen = card.getAttribute('data-ho-ten');
    var chucDanh = card.getAttribute('data-chuc-danh');
    var prefix = card.getAttribute('data-prefix');
    var avatarClass = card.getAttribute('data-avatar-class');
    var initials = card.getAttribute('data-initials');
    var ngay = card.getAttribute('data-ngay');
    var ca = card.getAttribute('data-ca');

    editMaNv.value = maNv;
    editNgayCu.value = ngay;
    editCaCu.value = ca;
    editNgayMoi.value = ngay;
    editCaMoi.value = ca;

    editAvatar.className = 'staff-avatar ' + avatarClass;
    editAvatar.textContent = initials;
    editStaffName.textContent = prefix + hoTen;
    editStaffRole.textContent = chucDanh;
    editCurrent.textContent = '📌 Ca trực hiện tại: ' + (TEN_CA[ca] || ca) + ' — Ngày ' + ngay.split('-').reverse().join('/');
    editModal.showModal();
  });

  document.getElementById('edit-modal-close').addEventListener('click', () => editModal.close());
  document.getElementById('edit-modal-cancel').addEventListener('click', () => editModal.close());
  editModal.addEventListener('click', e => { if (e.target === editModal) editModal.close(); });

  editForm.addEventListener('submit', function (e) {
    e.preventDefault();
    editConfirm.disabled = true;
    var old = editConfirm.innerHTML; editConfirm.textContent = 'Đang lưu...';
    fetch(window.location.pathname + window.location.search, { method: 'POST', body: new FormData(editForm) })
      .then(r => r.json())
      .then(res => {
        if (res.ok) { alert(res.message); window.location.reload(); }
        else { alert(res.error); editConfirm.disabled = false; editConfirm.innerHTML = old; }
      })
      .catch(() => { alert('Lỗi kết nối.'); editConfirm.disabled = false; editConfirm.innerHTML = old; });
  });

  // ============ XÓA LỊCH TRỰC ============
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-del-assign');
    if (!btn) return;
    e.stopPropagation();
    var card = btn.closest('.mini-staff');
    var maNv = card.getAttribute('data-ma-nv');
    var hoTen = card.getAttribute('data-ho-ten');
    var prefix = card.getAttribute('data-prefix');
    var ngay = card.getAttribute('data-ngay');
    var ca = card.getAttribute('data-ca');

    if (!confirm('Xóa ' + prefix + hoTen + ' khỏi ' + (TEN_CA[ca] || ca) + ' ngày ' + ngay.split('-').reverse().join('/') + '?')) return;

    var fd = new FormData();
    fd.append('action', 'delete_assignment');
    fd.append('ma_nhan_vien', maNv);
    fd.append('ngay_truc', ngay);
    fd.append('ca_truc', ca);
    fd.append('ma_khoa', MA_KHOA);

    fetch(window.location.pathname + window.location.search, { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.ok) { window.location.reload(); }
        else { alert(res.error || 'Không thể xóa.'); }
      })
      .catch(() => alert('Lỗi kết nối.'));
  });
})();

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

// Điều hướng tuần
document.getElementById('btn-prev-week').addEventListener('click', function () {
  window.location.href = '?khoa=<?php echo $selected_khoa; ?>&week=<?php echo $week_number - 1; ?>&year=<?php echo $year; ?>';
});
document.getElementById('btn-next-week').addEventListener('click', function () {
  window.location.href = '?khoa=<?php echo $selected_khoa; ?>&week=<?php echo $week_number + 1; ?>&year=<?php echo $year; ?>';
});
document.getElementById('btn-today').addEventListener('click', function () {
  window.location.href = 'lapLichTrucTheoTuan.php?khoa=<?php echo $selected_khoa; ?>';
});
document.getElementById('btn-week-picker').addEventListener('click', function () {
  alert('Mở bộ chọn tuần');
});
</script>

</body>
</html>