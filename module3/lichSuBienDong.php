<?php
/**
 * LỊCH SỬ BIẾN ĐỘNG
 * 🔧 SỬA: 
 *   - Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 *   - Tự động lọc theo các khoa mà tài khoản được phân quyền (bảng phan_quyen_khoa)
 *     (đồng bộ với trang Phân quyền người dùng)
 * 🔧 SỬA LẦN 2: Áp dụng font Times New Roman cho cả file xuất Excel và PDF/In
 */
session_start();

// ==================== KẾT NỐI CSDL ====================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';

// ==================== 🔧 ĐỌC THÔNG TIN BỆNH VIỆN TỪ CAU_HINH ====================
$ten_benh_vien = 'Bệnh viện Đa khoa Trung ương';
$dia_chi_bv    = '';
try {
    $st = $pdo->prepare("SELECT MaCauHinh, GiaTri FROM CAU_HINH WHERE MaCauHinh IN ('ten_benh_vien', 'dia_chi')");
    $st->execute();
    foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) {
        if ($k === 'ten_benh_vien' && $v !== '') $ten_benh_vien = $v;
        if ($k === 'dia_chi' && $v !== '')       $dia_chi_bv    = $v;
    }
} catch (Throwable $e) { /* giữ mặc định */ }

// ==================== 🔧 XÁC ĐỊNH KHOA ĐƯỢC PHÉP TRUY CẬP ====================
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

$ds_khoa_duoc_phep_ids = [];

if ($is_admin) {
    // Admin: lấy tất cả khoa đang hoạt động
    $st = $pdo->query("SELECT MaKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG'");
    $ds_khoa_duoc_phep_ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
} else {
    // User thường: lấy từ bảng phan_quyen_khoa
    try {
        $st = $pdo->prepare("SELECT MaKhoa FROM phan_quyen_khoa WHERE MaTaiKhoan = ?");
        $st->execute([$_SESSION['user_id']]);
        $ds_khoa_duoc_phep_ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        $ds_khoa_duoc_phep_ids = [];
    }

    // Nếu không có trong phan_quyen_khoa, fallback về khoa gốc của nhân viên
    if (empty($ds_khoa_duoc_phep_ids)) {
        try {
            $st_fb = $pdo->prepare("
                SELECT nv.MaKhoa 
                FROM tai_khoan tk
                LEFT JOIN nhan_vien nv ON nv.MaNhanVien = tk.MaNhanVien
                WHERE tk.MaTaiKhoan = ? AND nv.MaKhoa IS NOT NULL
            ");
            $st_fb->execute([$_SESSION['user_id']]);
            $ma_khoa_goc = $st_fb->fetchColumn();
            if ($ma_khoa_goc) {
                $ds_khoa_duoc_phep_ids[] = (int)$ma_khoa_goc;
            }
        } catch (Throwable $e) { /* bỏ qua */ }
    }
}

// ==================== XỬ LÝ THAM SỐ ====================
$filter_khoa = isset($_GET['MaKhoa']) ? intval($_GET['MaKhoa']) : 0;

// Bảo vệ: nếu user chọn khoa không được phép, reset về 0
if ($filter_khoa > 0 && !in_array($filter_khoa, $ds_khoa_duoc_phep_ids)) {
    $filter_khoa = 0;
}

$filter_type = $_GET['type'] ?? 'all';
$filter_user = $_GET['user'] ?? '';
$filter_from = $_GET['from'] ?? date('Y-m-d', strtotime('-5 days'));
$filter_to = $_GET['to'] ?? date('Y-m-d');

try {
    $from_dt = new DateTime($filter_from);
    $to_dt = new DateTime($filter_to);
    if ($to_dt < $from_dt) $to_dt = clone $from_dt;
} catch (Exception $e) {
    $from_dt = new DateTime('-5 days');
    $to_dt = new DateTime();
}
$from_date = $from_dt->format('Y-m-d');
$to_date = $to_dt->format('Y-m-d');

// Phân trang
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// ==================== LẤY DỮ LIỆU ====================
try {
    // 1. Danh sách Khoa (chỉ những khoa được phép)
    $ds_khoa = [];
    if (!empty($ds_khoa_duoc_phep_ids)) {
        $placeholders = implode(',', array_fill(0, count($ds_khoa_duoc_phep_ids), '?'));
        $st = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa IN ($placeholders) ORDER BY TenKhoa");
        $st->execute($ds_khoa_duoc_phep_ids);
        $ds_khoa = $st->fetchAll(PDO::FETCH_ASSOC);
    }

    $ten_khoa_hien_tai = 'Tất cả khoa';
    if ($filter_khoa > 0) {
        foreach ($ds_khoa as $k) {
            if ($k['MaKhoa'] == $filter_khoa) { $ten_khoa_hien_tai = $k['TenKhoa']; break; }
        }
    }

    // 2. Danh sách người dùng (chỉ trong các khoa được phép)
    $ds_nguoi_dung = [];
    if (!empty($ds_khoa_duoc_phep_ids)) {
        $placeholders = implode(',', array_fill(0, count($ds_khoa_duoc_phep_ids), '?'));
        $st = $pdo->prepare("SELECT DISTINCT BacSiTiepNhan FROM tiep_nhan_noi_tru WHERE BacSiTiepNhan IS NOT NULL AND BacSiTiepNhan != '' AND MaKhoa IN ($placeholders) ORDER BY BacSiTiepNhan");
        $st->execute($ds_khoa_duoc_phep_ids);
        $ds_nguoi_dung = $st->fetchAll(PDO::FETCH_COLUMN);
    }

    // 3. Xây dựng điều kiện lọc
    $where_in = ["DATE(tn.NgayGioTiepNhan) BETWEEN ? AND ?"];
    $where_out = ["tn.NgayRa IS NOT NULL AND DATE(tn.NgayRa) BETWEEN ? AND ?"];
    $params_in = [$from_date, $to_date];
    $params_out = [$from_date, $to_date];

    // Nếu chọn 1 khoa cụ thể -> lọc theo khoa đó
    if ($filter_khoa > 0) {
        $where_in[] = "tn.MaKhoa = ?";
        $where_out[] = "tn.MaKhoa = ?";
        $params_in[] = $filter_khoa;
        $params_out[] = $filter_khoa;
    } 
    // Nếu không chọn khoa -> lọc theo tất cả khoa được phép
    elseif (!$is_admin && !empty($ds_khoa_duoc_phep_ids)) {
        $placeholders = implode(',', array_fill(0, count($ds_khoa_duoc_phep_ids), '?'));
        $where_in[] = "tn.MaKhoa IN ($placeholders)";
        $where_out[] = "tn.MaKhoa IN ($placeholders)";
        foreach ($ds_khoa_duoc_phep_ids as $id) {
            $params_in[] = $id;
            $params_out[] = $id;
        }
    }
    // Nếu user không có khoa nào được phép (và không phải admin) -> không hiển thị gì
    elseif (!$is_admin && empty($ds_khoa_duoc_phep_ids)) {
        $where_in[] = "1=0";
        $where_out[] = "1=0";
    }

    if (!empty($filter_user)) {
        $where_in[] = "tn.BacSiTiepNhan LIKE ?";
        $where_out[] = "tn.BacSiTiepNhan LIKE ?";
        $params_in[] = '%' . $filter_user . '%';
        $params_out[] = '%' . $filter_user . '%';
    }

    $where_in_sql = implode(" AND ", $where_in);
    $where_out_sql = implode(" AND ", $where_out);

    // 4. Đếm
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru tn WHERE $where_in_sql");
    $stmt->execute($params_in);
    $tong_nhap_vien = intval($stmt->fetchColumn());

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru tn WHERE $where_out_sql");
    $stmt->execute($params_out);
    $tong_xuat_vien = intval($stmt->fetchColumn());

    $tong_bien_dong = $tong_nhap_vien + $tong_xuat_vien;

    // 5. Đếm số nhân viên
    $sql_users = "SELECT COUNT(DISTINCT BacSiTiepNhan) FROM tiep_nhan_noi_tru 
                  WHERE (DATE(NgayGioTiepNhan) BETWEEN ? AND ? OR (NgayRa IS NOT NULL AND DATE(NgayRa) BETWEEN ? AND ?))
                  AND BacSiTiepNhan IS NOT NULL AND BacSiTiepNhan != ''";
    $params_users = [$from_date, $to_date, $from_date, $to_date];
    
    if ($filter_khoa > 0) {
        $sql_users .= " AND MaKhoa = ?";
        $params_users[] = $filter_khoa;
    } elseif (!$is_admin && !empty($ds_khoa_duoc_phep_ids)) {
        $placeholders = implode(',', array_fill(0, count($ds_khoa_duoc_phep_ids), '?'));
        $sql_users .= " AND MaKhoa IN ($placeholders)";
        foreach ($ds_khoa_duoc_phep_ids as $id) {
            $params_users[] = $id;
        }
    } elseif (!$is_admin && empty($ds_khoa_duoc_phep_ids)) {
        $sql_users .= " AND 1=0";
    }
    
    $stmt = $pdo->prepare($sql_users);
    $stmt->execute($params_users);
    $so_nguoi_thuc_hien = intval($stmt->fetchColumn());

    // 6. Lấy TẤT CẢ biến động (không phân trang) — dùng cho timeline + export
    $sql_all = "
        SELECT tn.MaTiepNhan, 'in' as LoaiBienDong, tn.NgayGioTiepNhan as ThoiGian,
               bn.HoTen, bn.MaHoSo, bn.GioiTinh, bn.NgaySinh,
               g.MaGiuong, p.TenPhong, k.TenKhoa,
               tn.ChanDoanSoBo, tn.BacSiTiepNhan,
               NULL as TuGiuong, NULL as DenGiuong
        FROM tiep_nhan_noi_tru tn
        JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
        LEFT JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
        LEFT JOIN phong p ON g.MaPhong = p.MaPhong
        LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa
        WHERE $where_in_sql
        UNION ALL
        SELECT tn.MaTiepNhan, 'out' as LoaiBienDong, tn.NgayRa as ThoiGian,
               bn.HoTen, bn.MaHoSo, bn.GioiTinh, bn.NgaySinh,
               g.MaGiuong, p.TenPhong, k.TenKhoa,
               tn.ChanDoanSoBo, tn.BacSiTiepNhan,
               NULL, NULL
        FROM tiep_nhan_noi_tru tn
        JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
        LEFT JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
        LEFT JOIN phong p ON g.MaPhong = p.MaPhong
        LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa
        WHERE $where_out_sql
        ORDER BY ThoiGian DESC
    ";

    $params_all = array_merge($params_in, $params_out);
    $stmt = $pdo->prepare($sql_all);
    $stmt->execute($params_all);
    $ds_all = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Áp dụng filter type
    if ($filter_type == 'in') {
        $ds_all = array_filter($ds_all, function($r) { return $r['LoaiBienDong'] == 'in'; });
    } elseif ($filter_type == 'out') {
        $ds_all = array_filter($ds_all, function($r) { return $r['LoaiBienDong'] == 'out'; });
    } elseif (in_array($filter_type, ['transfer', 'maint', 'clean'])) {
        $ds_all = [];
    }
    $ds_all = array_values($ds_all);
    $total_records = count($ds_all);

    // Phân trang cho bảng
    $ds_table = array_slice($ds_all, $offset, $limit);
    $total_pages = $total_records > 0 ? ceil($total_records / $limit) : 1;

    // Nhóm timeline theo ngày (lấy 2 ngày đầu)
    $timeline_by_day = [];
    foreach ($ds_all as $ev) {
        $date = date('Y-m-d', strtotime($ev['ThoiGian']));
        if (!isset($timeline_by_day[$date])) {
            $timeline_by_day[$date] = [];
        }
        if (count($timeline_by_day[$date]) < 20) {
            $timeline_by_day[$date][] = $ev;
        }
    }
    $timeline_by_day = array_slice($timeline_by_day, 0, 2, true);

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// ==================== HÀM HỖ TRỢ ====================
function tinhTuoi($ngay_sinh) {
    if (empty($ngay_sinh) || $ngay_sinh === '0000-00-00') return 'N/A';
    $birthDate = new DateTime($ngay_sinh);
    $today = new DateTime('today');
    return $birthDate->diff($today)->y;
}

function getInitials($name) {
    if (empty($name)) return 'NA';
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr(end($words), 0, 1, 'UTF-8');
    }
    return mb_substr($name, 0, 2, 'UTF-8');
}

function getAvatarClass($vai_tro) {
    $vt = mb_strtolower($vai_tro, 'UTF-8');
    if (strpos($vt, 'bác sĩ') !== false || strpos($vt, 'bac si') !== false) return 'avatar-bs';
    if (strpos($vt, 'điều dưỡng') !== false || strpos($vt, 'dieu duong') !== false) return 'avatar-dd';
    if (strpos($vt, 'hộ sinh') !== false) return 'avatar-hs';
    if (strpos($vt, 'kỹ thuật') !== false) return 'avatar-kty';
    return 'avatar-dd';
}

function getTypeLabel($type) {
    switch ($type) {
        case 'in': return 'Nhập viện';
        case 'out': return 'Xuất viện';
        case 'transfer': return 'Chuyển giường';
        case 'maint': return 'Bảo trì';
        case 'clean': return 'Vệ sinh';
        default: return $type;
    }
}

function getTypeBadgeClass($type) {
    switch ($type) {
        case 'in': return 'badge-in';
        case 'out': return 'badge-out';
        case 'transfer': return 'badge-transfer';
        case 'maint': return 'badge-maint';
        case 'clean': return 'badge-clean';
        default: return 'badge-in';
    }
}

function getIconClass($type) {
    switch ($type) {
        case 'in': return 'icon-in';
        case 'out': return 'icon-out';
        case 'transfer': return 'icon-transfer';
        case 'maint': return 'icon-maint';
        case 'clean': return 'icon-clean';
        default: return 'icon-in';
    }
}

function getDayName($date) {
    $dow = date('N', strtotime($date));
    $names = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ Nhật'];
    return $names[$dow] ?? '';
}

// ==================== XỬ LÝ XUẤT EXCEL ====================
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (ob_get_level()) ob_end_clean();

    $filename = 'LichSuBienDong_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');

    echo "\xEF\xBB\xBF";
    ?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="UTF-8">
<!--[if gte mso 9]>
<xml>
 <x:ExcelWorkbook>
  <x:ExcelWorksheets>
   <x:ExcelWorksheet>
    <x:Name>LichSuBienDong</x:Name>
    <x:WorksheetOptions>
     <x:FreezePanes/><x:FrozenNoSplit/>
     <x:SplitHorizontal>5</x:SplitHorizontal>
     <x:TopRowBottomPane>5</x:TopRowBottomPane>
     <x:ActivePane>2</x:ActivePane>
    </x:WorksheetOptions>
   </x:ExcelWorksheet>
  </x:ExcelWorksheets>
 </x:ExcelWorkbook>
</xml>
<![endif]-->
<style>
  /* 🔧 SỬ DỤNG FONT TIMES NEW ROMAN */
  table { border-collapse: collapse; font-family: 'Times New Roman', Times, serif; font-size: 12pt; }
  td, th { padding: 6px 8px; vertical-align: middle; font-family: 'Times New Roman', Times, serif; }
  
  .hospital { font-size: 13pt; font-weight: bold; color: #005A9E; text-align: center; background: #F5F8FC; height: 30px; }
  .hospital-sub { font-size: 11.5pt; font-style: italic; color: #555; text-align: center; background: #F8FBFF; height: 24px; }
  .title-main { font-size: 16pt; font-weight: bold; color: #FFF; background: #0078D4; text-align: center; height: 40px; }
  .title-sub { font-size: 12pt; font-style: italic; color: #333; background: #E1EFFA; text-align: center; height: 28px; }
  .title-info { font-size: 11pt; color: #555; background: #F5F8FC; text-align: center; height: 24px; }
  .section-header { font-size: 13pt; font-weight: bold; color: #FFF; background: #2E75B6; text-align: left; height: 32px; padding-left: 12px; border: 1px solid #1F4E79; }
  .th { font-size: 12pt; font-weight: bold; color: #FFF; background: #2E75B6; text-align: center; height: 36px; border: 1px solid #1F4E79; white-space: nowrap; }
  .th-left { text-align: left; padding-left: 10px; }
  .td { font-size: 12pt; color: #1B1B1B; background: #FFF; border: 1px solid #D0D7E2; height: 26px; }
  .td-stt { text-align: center; background: #F5F8FC; font-weight: 600; color: #005A9E; width: 44px; }
  .td-center { text-align: center; }
  .td-time { mso-number-format:"\@"; text-align: center; }
  .td-name { text-align: left; padding-left: 10px; font-weight: 600; color: #005A9E; }
  .row-even .td { background: #F9FBFD; }
  .row-even .td-stt { background: #EDF4FB; }
  .total-row .td { background: #FFF2CC !important; font-weight: bold; color: #7A5107; border: 1px solid #BF9000; height: 30px; }
  .lv-in  { background: #C6EFCE !important; color: #006100; font-weight: bold; text-align: center; }
  .lv-out { background: #FCE4E4 !important; color: #A8231A; font-weight: bold; text-align: center; }
  .stat-label { background: #DCEAFA; color: #005A9E; font-weight: 600; text-align: left; padding-left: 12px; border: 1px solid #B4C7DD; height: 26px; font-size: 12pt; }
  .stat-val { background: #FFF; color: #1B1B1B; font-weight: bold; text-align: left; padding-left: 12px; border: 1px solid #D0D7E2; height: 26px; font-size: 12.5pt; }
  .stat-val.red { color: #C42B1C; }
  .stat-val.green { color: #107C10; }
  .stat-val.blue { color: #0078D4; }
  .footer-note { font-size: 11pt; font-style: italic; color: #777; text-align: right; padding-right: 12px; height: 24px; background: #F5F8FC; }
  .spacer { height: 12px; background: #FFF; }
</style>
</head>
<body>
<table>
  <colgroup>
    <col width="50"><col width="160"><col width="100"><col width="220">
    <col width="100"><col width="180"><col width="160"><col width="180">
  </colgroup>

  <!-- 🔧 HEADER ĐỘNG: TÊN BỆNH VIỆN TỪ CAU_HINH -->
  <tr>
    <td colspan="8" class="hospital"><?php echo htmlspecialchars($ten_benh_vien); ?></td>
  </tr>
  <?php if ($dia_chi_bv !== ''): ?>
  <tr>
    <td colspan="8" class="hospital-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></td>
  </tr>
  <?php endif; ?>

  <tr><td colspan="8" class="title-main">LỊCH SỬ BIẾN ĐỘNG GIƯỜNG BỆNH</td></tr>
  <tr><td colspan="8" class="title-sub">
    <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
    · Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?>
    · Loại: <?php echo getTypeLabel($filter_type); ?>
    <?php if (!empty($filter_user)): ?> · Người TH: <?php echo htmlspecialchars($filter_user); ?><?php endif; ?>
  </td></tr>
  <tr><td colspan="8" class="title-info">
    Người lập: <b><?php echo htmlspecialchars($ho_ten_nv); ?></b>
    · Xuất lúc: <?php echo date('d/m/Y H:i'); ?>
  </td></tr>
  <tr><td colspan="8" class="spacer"></td></tr>

  <!-- I. TỔNG QUAN -->
  <tr><td colspan="8" class="section-header">📊 I. TỔNG QUAN</td></tr>
  <tr><td colspan="3" class="stat-label">Tổng biến động</td><td colspan="5" class="stat-val blue"><?php echo $tong_bien_dong; ?></td></tr>
  <tr><td colspan="3" class="stat-label">Nhập viện</td><td colspan="5" class="stat-val green"><?php echo $tong_nhap_vien; ?></td></tr>
  <tr><td colspan="3" class="stat-label">Xuất viện</td><td colspan="5" class="stat-val red"><?php echo $tong_xuat_vien; ?></td></tr>
  <tr><td colspan="3" class="stat-label">Người thực hiện</td><td colspan="5" class="stat-val"><?php echo $so_nguoi_thuc_hien; ?></td></tr>
  <tr><td colspan="8" class="spacer"></td></tr>

  <!-- II. CHI TIẾT -->
  <tr><td colspan="8" class="section-header">📋 II. CHI TIẾT BIẾN ĐỘNG</td></tr>
  <tr>
    <th class="th">STT</th>
    <th class="th">Thời gian</th>
    <th class="th">Loại</th>
    <th class="th th-left">Bệnh nhân</th>
    <th class="th">Mã HS</th>
    <th class="th th-left">Khoa / Giường</th>
    <th class="th th-left">Chẩn đoán</th>
    <th class="th th-left">Người thực hiện</th>
  </tr>
  <?php if (empty($ds_all)): ?>
    <tr><td colspan="8" class="td td-center" style="font-style:italic;">Không có dữ liệu.</td></tr>
  <?php else: $stt = 1; foreach ($ds_all as $ev):
      $row_class = ($stt % 2 === 0) ? 'row-even' : '';
      $lv_class = ($ev['LoaiBienDong'] === 'in') ? 'lv-in' : 'lv-out';
  ?>
  <tr class="<?php echo $row_class; ?>">
    <td class="td td-stt"><?php echo $stt++; ?></td>
    <td class="td td-time"><?php echo date('d/m/Y H:i', strtotime($ev['ThoiGian'])); ?></td>
    <td class="td <?php echo $lv_class; ?>"><?php echo getTypeLabel($ev['LoaiBienDong']); ?></td>
    <td class="td td-name"><?php echo htmlspecialchars($ev['HoTen']); ?></td>
    <td class="td td-center"><?php echo htmlspecialchars($ev['MaHoSo']); ?></td>
    <td class="td"><?php echo htmlspecialchars(($ev['TenKhoa'] ?? '—') . ($ev['MaGiuong'] ? ' · ' . $ev['MaGiuong'] : '')); ?></td>
    <td class="td"><?php echo htmlspecialchars($ev['ChanDoanSoBo'] ?? '—'); ?></td>
    <td class="td"><?php echo htmlspecialchars($ev['BacSiTiepNhan'] ?? '—'); ?></td>
  </tr>
  <?php endforeach; endif; ?>

  <tr><td colspan="8" class="spacer"></td></tr>
  <tr>
    <td colspan="8" class="footer-note">
      Báo cáo được tạo tự động bởi Hệ thống Quản lý Giường bệnh — <?php echo htmlspecialchars($ten_benh_vien); ?>
    </td>
  </tr>
</table>
</body>
</html>
    <?php
    exit;
}

// ==================== XỬ LÝ XUẤT PDF / IN ====================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if (ob_get_level()) ob_end_clean();

    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Lịch sử biến động — In/PDF</title>
<style>
  @page { size: A4 landscape; margin: 12mm 10mm; }
  * { box-sizing: border-box; }
  /* 🔧 SỬ DỤNG FONT TIMES NEW ROMAN */
  body {
    font-family: 'Times New Roman', Times, serif;
    font-size: 13px; color: #000; margin: 0; padding: 10px 15px; background: #fff;
  }
  .header { text-align: center; margin-bottom: 12px; }
  .hospital { font-size: 15px; font-weight: bold; text-transform: uppercase; }
  .hospital-sub { font-size: 13px; font-style: italic; margin-top: 2px; }
  .title { font-size: 20px; font-weight: bold; margin: 14px 0 6px; text-transform: uppercase; text-align: center; color: #005a9e; }
  .subtitle { font-size: 13px; font-style: italic; margin-bottom: 14px; text-align: center; }
  .section-title {
    font-size: 14px; font-weight: bold; color: #005a9e;
    margin: 16px 0 8px; padding: 6px 10px;
    background: #e8f3fc; border-left: 4px solid #0078d4; text-transform: uppercase;
  }
  .section-title:first-of-type { margin-top: 0; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-family: 'Times New Roman', Times, serif; }
  th, td { border: 1px solid #333; padding: 5px 6px; font-size: 12.5px; vertical-align: middle; font-family: 'Times New Roman', Times, serif; }
  th { background: #d9e8f5; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 12px; }
  td.center { text-align: center; }
  tr.total-row td { background: #f0f0f0; font-weight: bold; }
  .lv-in  { background: #C6EFCE; color: #006100; font-weight: bold; }
  .lv-out { background: #FCE4E4; color: #A8231A; font-weight: bold; }
  .summary-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 12px; }
  .summary-card { border: 1px solid #999; padding: 10px 12px; background: #f9f9f9; }
  .summary-card .lbl { font-size: 12px; color: #555; margin-bottom: 4px; }
  .summary-card .val { font-size: 18px; font-weight: bold; }
  .val.blue { color: #0078d4; } .val.green { color: #107c10; }
  .val.red { color: #c42b1c; } .val.gray { color: #333; }
  .footer { margin-top: 24px; display: flex; justify-content: space-between; font-size: 13px; }
  .sign-area { text-align: center; min-width: 220px; }
  .sign-area .role { font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }
  .sign-area .hint { font-style: italic; color: #666; font-size: 11px; }
  .sign-area .space { height: 70px; }
  .toolbar-print {
    position: fixed; top: 16px; right: 16px;
    background: #fff; border: 1px solid #ccc; border-radius: 8px;
    padding: 10px 14px; box-shadow: 0 4px 16px rgba(0,0,0,.15);
    z-index: 9999; font-family: Arial, sans-serif;
  }
  .toolbar-print button {
    padding: 8px 14px; margin-right: 6px; border: 0;
    border-radius: 6px; font-size: 13px; font-weight: 600;
    cursor: pointer; color: #fff; background: #0078d4;
  }
  .toolbar-print button.secondary { background: #6b7280; }
  .toolbar-print .hint-text { display: block; margin-top: 6px; font-size: 11.5px; color: #555; font-style: italic; }
  @media print {
    .toolbar-print { display: none !important; }
    body { padding: 0; }
    .summary-cards { page-break-inside: avoid; }
    table { page-break-inside: auto; }
    tr { page-break-inside: avoid; }
  }
</style>
</head>
<body>

<div class="toolbar-print">
  <button onclick="window.print();">🖨️ In / Lưu PDF</button>
  <button class="secondary" onclick="window.close();">✕ Đóng</button>
  <span class="hint-text">Chọn <strong>"Save as PDF"</strong> trong hộp thoại in.</span>
</div>

<div class="header">
  <!-- 🔧 ĐỌC TỪ CAU_HINH -->
  <div class="hospital"><?php echo htmlspecialchars($ten_benh_vien); ?></div>
  <?php if ($dia_chi_bv !== ''): ?>
    <div class="hospital-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></div>
  <?php endif; ?>
  <div class="hospital-sub">Hệ thống Quản lý Giường bệnh</div>
</div>

<div class="title">LỊCH SỬ BIẾN ĐỘNG GIƯỜNG BỆNH</div>
<div class="subtitle">
  <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
  — Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?>
  — Loại: <?php echo getTypeLabel($filter_type); ?>
  <?php if (!empty($filter_user)): ?> — Người TH: <?php echo htmlspecialchars($filter_user); ?><?php endif; ?>
  — Ngày lập: <?php echo date('d/m/Y H:i'); ?>
</div>

<div class="section-title">I. Tổng quan</div>
<div class="summary-cards">
  <div class="summary-card"><div class="lbl">Tổng biến động</div><div class="val blue"><?php echo $tong_bien_dong; ?></div></div>
  <div class="summary-card"><div class="lbl">Nhập viện</div><div class="val green"><?php echo $tong_nhap_vien; ?></div></div>
  <div class="summary-card"><div class="lbl">Xuất viện</div><div class="val red"><?php echo $tong_xuat_vien; ?></div></div>
  <div class="summary-card"><div class="lbl">Người thực hiện</div><div class="val gray"><?php echo $so_nguoi_thuc_hien; ?></div></div>
</div>

<div class="section-title">II. Chi tiết biến động</div>
<table>
  <thead>
    <tr>
      <th style="width:40px;">STT</th>
      <th style="width:100px;">Thời gian</th>
      <th style="width:90px;">Loại</th>
      <th>Bệnh nhân</th>
      <th style="width:90px;">Mã HS</th>
      <th>Khoa / Giường</th>
      <th>Chẩn đoán</th>
      <th style="width:150px;">Người thực hiện</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($ds_all)): ?>
      <tr><td colspan="8" class="center" style="font-style:italic;">Không có dữ liệu.</td></tr>
    <?php else: $stt = 1; foreach ($ds_all as $ev):
        $lv_class = ($ev['LoaiBienDong'] === 'in') ? 'lv-in' : 'lv-out';
    ?>
    <tr>
      <td class="center"><?php echo $stt++; ?></td>
      <td class="center"><?php echo date('d/m/Y H:i', strtotime($ev['ThoiGian'])); ?></td>
      <td class="center <?php echo $lv_class; ?>"><?php echo getTypeLabel($ev['LoaiBienDong']); ?></td>
      <td><strong><?php echo htmlspecialchars($ev['HoTen']); ?></strong></td>
      <td class="center"><?php echo htmlspecialchars($ev['MaHoSo']); ?></td>
      <td><?php echo htmlspecialchars(($ev['TenKhoa'] ?? '—') . ($ev['MaGiuong'] ? ' · ' . $ev['MaGiuong'] : '')); ?></td>
      <td><?php echo htmlspecialchars($ev['ChanDoanSoBo'] ?? '—'); ?></td>
      <td><?php echo htmlspecialchars($ev['BacSiTiepNhan'] ?? '—'); ?></td>
    </tr>
    <?php endforeach; endif; ?>
    <tr class="total-row">
      <td colspan="2" class="center">TỔNG</td>
      <td class="center"><?php echo $tong_bien_dong; ?> biến động</td>
      <td colspan="5">Trong đó: <?php echo $tong_nhap_vien; ?> nhập viện · <?php echo $tong_xuat_vien; ?> xuất viện</td>
    </tr>
  </tbody>
</table>

<div class="footer">
  <div class="sign-area">
    <div class="role">Người lập báo cáo</div>
    <div class="hint">(Ký, ghi rõ họ tên)</div>
    <div class="space"></div>
    <div><?php echo htmlspecialchars($ho_ten_nv); ?></div>
  </div>
  <div class="sign-area">
    <div class="role">Giám đốc bệnh viện</div>
    <div class="hint">(Ký, đóng dấu)</div>
    <div class="space"></div>
    <div>___________________</div>
  </div>
</div>

</body>
</html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lịch sử biến động — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/lichSuBienDong.css">
<script src="../js/menu-loader.js" defer></script>
</head>
<body>

<div class="window">

  <header class="titlebar">
    <div class="tb-left">
      <div class="app-icon">H</div>
      <span class="app-title">Hệ thống Quản lý Giường bệnh</span>
      <span class="app-sub">— <?php echo htmlspecialchars($ten_benh_vien); ?></span>
    </div>
    <div class="tb-right">
      <button class="wc" title="Thu nhỏ"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc" title="Phóng to"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close" title="Đóng"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <div id="menu-placeholder"></div>

  <div class="toolbar">
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Làm mới
    </button>
    <a class="tbtn" href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Xuất Excel
    </a>
    <a class="tbtn" href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>" target="_blank">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Xuất PDF
    </a>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree">
          <li class="<?php echo $filter_khoa == 0 ? 'active' : ''; ?>">
            <a href="?from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span>Tất cả khoa</span>
              <span class="count"><?php echo count($ds_khoa); ?></span>
            </a>
          </li>
          <?php foreach ($ds_khoa as $k): ?>
            <li class="<?php echo $filter_khoa == $k['MaKhoa'] ? 'active' : ''; ?>">
              <a href="?MaKhoa=<?php echo $k['MaKhoa']; ?>&from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
                <span><?php echo htmlspecialchars($k['TenKhoa']); ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Loại biến động</div>
        <ul class="tree type-tree">
          <li class="<?php echo $filter_type == 'all' ? 'active' : ''; ?>">
            <a href="?MaKhoa=<?php echo $filter_khoa; ?>&from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span class="type-dot type-all"></span><span>Tất cả</span><span class="count"><?php echo $tong_bien_dong; ?></span>
            </a>
          </li>
          <li class="<?php echo $filter_type == 'in' ? 'active' : ''; ?>">
            <a href="?MaKhoa=<?php echo $filter_khoa; ?>&from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>&type=in" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span class="type-dot type-in"></span><span>Nhập viện</span><span class="count"><?php echo $tong_nhap_vien; ?></span>
            </a>
          </li>
          <li class="<?php echo $filter_type == 'out' ? 'active' : ''; ?>">
            <a href="?MaKhoa=<?php echo $filter_khoa; ?>&from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>&type=out" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span class="type-dot type-out"></span><span>Xuất viện</span><span class="count"><?php echo $tong_xuat_vien; ?></span>
            </a>
          </li>
          <li><span class="type-dot type-transfer"></span><span>Chuyển giường</span><span class="count">0</span></li>
          <li><span class="type-dot type-maint"></span><span>Bảo trì</span><span class="count">0</span></li>
          <li><span class="type-dot type-clean"></span><span>Vệ sinh</span><span class="count">0</span></li>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích</div>
        <div class="legend-item"><span class="type-dot type-in"></span><span>Nhập viện</span></div>
        <div class="legend-item"><span class="type-dot type-out"></span><span>Xuất viện</span></div>
        <div class="legend-item"><span class="type-dot type-transfer"></span><span>Chuyển giường</span></div>
        <div class="legend-item"><span class="type-dot type-maint"></span><span>Bảo trì</span></div>
        <div class="legend-item"><span class="type-dot type-clean"></span><span>Vệ sinh</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Lịch sử biến động</div>
          <div class="page-subtitle"><?php echo htmlspecialchars($ten_khoa_hien_tai); ?> · Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?> · <strong><?php echo $total_records; ?> bản ghi</strong></div>
        </div>
        <div class="head-tools">
          <button class="icon-action" title="Xem hướng dẫn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </button>
          <button class="icon-action" title="Cài đặt hiển thị">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          </button>
        </div>
      </div>

      <form class="filter-bar" method="GET" action="lichSuBienDong.php">
        <div class="filter-group">
          <label>Từ ngày</label>
          <input type="date" name="from" value="<?php echo $from_date; ?>">
        </div>
        <div class="filter-group">
          <label>Đến ngày</label>
          <input type="date" name="to" value="<?php echo $to_date; ?>">
        </div>
        <div class="filter-group">
          <label>Khoa</label>
          <select name="MaKhoa">
            <option value="0">Tất cả khoa</option>
            <?php foreach ($ds_khoa as $k): ?>
              <option value="<?php echo $k['MaKhoa']; ?>" <?php echo ($filter_khoa == $k['MaKhoa']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($k['TenKhoa']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label>Loại biến động</label>
          <select name="type">
            <option value="all" <?php echo $filter_type == 'all' ? 'selected' : ''; ?>>Tất cả loại</option>
            <option value="in" <?php echo $filter_type == 'in' ? 'selected' : ''; ?>>Nhập viện</option>
            <option value="out" <?php echo $filter_type == 'out' ? 'selected' : ''; ?>>Xuất viện</option>
            <option value="transfer" <?php echo $filter_type == 'transfer' ? 'selected' : ''; ?>>Chuyển giường</option>
            <option value="maint" <?php echo $filter_type == 'maint' ? 'selected' : ''; ?>>Bảo trì / Vệ sinh</option>
          </select>
        </div>
        <div class="filter-group">
          <label>Người thực hiện</label>
          <select name="user">
            <option value="">Tất cả người dùng</option>
            <?php foreach ($ds_nguoi_dung as $u): ?>
              <option value="<?php echo htmlspecialchars($u); ?>" <?php echo ($filter_user == $u) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($u); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
          </svg>
          Lọc
        </button>
        <a href="lichSuBienDong.php" class="btn btn-secondary" style="text-decoration:none;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
          Xóa lọc
        </a>
      </form>

      <div class="quick-filters">
        <span class="quick-label">Lọc nhanh:</span>
        <button class="quick-chip">Hôm nay</button>
        <button class="quick-chip">Hôm qua</button>
        <button class="quick-chip active">Tuần này</button>
        <button class="quick-chip">Tháng này</button>
        <button class="quick-chip">Quý này</button>
        <button class="quick-chip">Năm nay</button>
        <button class="quick-chip">Tùy chọn</button>
      </div>

      <div class="view-toggle">
        <button class="view-toggle-btn active" data-view="timeline">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          Xem dạng Timeline
        </button>
        <button class="view-toggle-btn" data-view="table">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
          Xem dạng Bảng
        </button>
      </div>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng biến động</div>
            <div class="val"><?php echo $tong_bien_dong; ?></div>
            <div class="sub">Trong khoảng thời gian lọc</div>
          </div>
        </div>
        <div class="stat in">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14"/><polyline points="19 12 12 19 5 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Nhập viện</div>
            <div class="val"><?php echo $tong_nhap_vien; ?></div>
            <div class="sub">Trong kỳ báo cáo</div>
          </div>
        </div>
        <div class="stat out">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5"/><polyline points="5 12 12 5 19 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Xuất viện</div>
            <div class="val"><?php echo $tong_xuat_vien; ?></div>
            <div class="sub">Trong kỳ báo cáo</div>
          </div>
        </div>
        <div class="stat user">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Người thực hiện</div>
            <div class="val"><?php echo $so_nguoi_thuc_hien; ?></div>
            <div class="sub">Nhân viên tham gia</div>
          </div>
        </div>
      </div>

      <div class="view-content active" id="view-timeline">
        <?php if (empty($timeline_by_day)): ?>
            <p style="padding: 40px; text-align: center; color: #666;">Không có biến động nào trong khoảng thời gian này.</p>
        <?php else: ?>
            <?php foreach ($timeline_by_day as $date => $events): 
                $is_today = ($date === date('Y-m-d'));
            ?>
            <div class="timeline-day-group">
              <div class="day-header">
                <div class="day-title">
                  <span class="day-name"><?php echo $is_today ? 'Hôm nay, ' : ''; ?><?php echo date('d/m/Y', strtotime($date)); ?></span>
                  <span class="day-weekday"><?php echo getDayName($date); ?></span>
                </div>
                <span class="day-count"><?php echo count($events); ?> biến động</span>
              </div>

              <div class="timeline-list">
                <?php foreach ($events as $ev): 
                    $type = $ev['LoaiBienDong'];
                    $avatar_class = getAvatarClass('Điều dưỡng');
                    $initials = getInitials($ev['BacSiTiepNhan']);
                    $is_in = ($type == 'in');
                    $title_prefix = $is_in ? 'Nhập viện — ' : 'Xuất viện — ';
                    $badge_text = $is_in ? 'Nhập viện' : 'Xuất viện';
                ?>
                <div class="timeline-item <?php echo $type; ?>">
                  <div class="tl-time">
                    <div class="tl-time-value"><?php echo date('H:i', strtotime($ev['ThoiGian'])); ?></div>
                    <div class="tl-time-date"><?php echo date('d/m', strtotime($ev['ThoiGian'])); ?></div>
                  </div>
                  <div class="tl-marker">
                    <div class="tl-icon <?php echo getIconClass($type); ?>">
                      <?php if ($is_in): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                      <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="tl-content">
                    <div class="tl-header">
                      <div class="tl-title"><?php echo $title_prefix . htmlspecialchars($ev['HoTen']); ?></div>
                      <span class="tl-badge <?php echo getTypeBadgeClass($type); ?>"><?php echo $badge_text; ?></span>
                    </div>
                    <div class="tl-meta">
                      <?php if (!empty($ev['MaGiuong'])): ?>
                        <span class="meta-item"><strong>Giường:</strong> <?php echo htmlspecialchars($ev['MaGiuong']); ?></span>
                      <?php endif; ?>
                      <?php if (!empty($ev['TenKhoa'])): ?>
                        <span class="meta-item"><strong>Khoa:</strong> <?php echo htmlspecialchars($ev['TenKhoa']); ?></span>
                      <?php endif; ?>
                      <span class="meta-item"><strong>Mã BN:</strong> <?php echo htmlspecialchars($ev['MaHoSo']); ?></span>
                    </div>
                    <?php if (!empty($ev['ChanDoanSoBo'])): ?>
                    <div class="tl-note">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                      Chẩn đoán: <?php echo htmlspecialchars($ev['ChanDoanSoBo']); ?>
                    </div>
                    <?php endif; ?>
                  </div>
                  <div class="tl-user">
                    <div class="mini-avatar <?php echo $avatar_class; ?>"><?php echo $initials; ?></div>
                    <div class="tl-user-info">
                      <div class="tl-user-name"><?php echo htmlspecialchars($ev['BacSiTiepNhan'] ?? 'Hệ thống'); ?></div>
                      <div class="tl-user-role">Bác sĩ điều trị</div>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>

            <?php if ($total_records > 20): ?>
            <div class="load-more-wrap">
              <a href="?MaKhoa=<?php echo $filter_khoa; ?>&from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>&type=<?php echo $filter_type; ?>&view=table" class="btn-more" style="text-decoration:none;color:inherit;display:inline-flex;align-items:center;gap:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="6 9 12 15 18 9"/></svg>
                Xem tất cả <?php echo $total_records; ?> bản ghi (dạng bảng)
              </a>
            </div>
            <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="view-content" id="view-table">
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px">STT</th>
                <th style="width:160px">Thời gian</th>
                <th style="width:140px">Loại</th>
                <th>Đối tượng</th>
                <th>Khoa</th>
                <th>Chi tiết</th>
                <th style="width:180px">Người thực hiện</th>
                <th style="width:80px"></th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($ds_table)): ?>
                  <tr><td colspan="8" style="text-align: center; padding: 40px; color: #666;">Không có dữ liệu.</td></tr>
              <?php else: ?>
                  <?php $stt = $offset + 1; foreach ($ds_table as $ev): 
                      $type = $ev['LoaiBienDong'];
                      $is_in = ($type == 'in');
                      $action_class = $type;
                      $action_text = $is_in ? 'Nhập viện' : 'Xuất viện';
                      $avatar_class = getAvatarClass('Điều dưỡng');
                      $initials = getInitials($ev['BacSiTiepNhan']);
                  ?>
                  <tr>
                    <td><?php echo $stt; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($ev['ThoiGian'])); ?></td>
                    <td><span class="action <?php echo $action_class; ?>"><?php echo $action_text; ?></span></td>
                    <td><strong><?php echo htmlspecialchars($ev['HoTen']); ?></strong></td>
                    <td><?php echo htmlspecialchars($ev['TenKhoa'] ?? '—'); ?></td>
                    <td>
                      <?php if (!empty($ev['MaGiuong'])): ?>
                          Giường <?php echo htmlspecialchars($ev['MaGiuong']); ?>
                      <?php else: ?>
                          —
                      <?php endif; ?>
                      · HS <?php echo htmlspecialchars($ev['MaHoSo']); ?>
                    </td>
                    <td>
                      <div class="user-cell">
                        <div class="mini-avatar <?php echo $avatar_class; ?>"><?php echo $initials; ?></div>
                        <span><?php echo htmlspecialchars($ev['BacSiTiepNhan'] ?? 'Hệ thống'); ?></span>
                      </div>
                    </td>
                    <td><button class="row-action" title="Xem chi tiết">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/></svg>
                    </button></td>
                  </tr>
                  <?php $stt++; endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
          <div class="page-info">Hiển thị <strong><?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_records); ?></strong> trên <strong><?php echo $total_records; ?></strong> bản ghi</div>
          <div class="page-controls">
            <?php 
            $base_url = "?MaKhoa=$filter_khoa&from=$from_date&to=$to_date&type=$filter_type&user=" . urlencode($filter_user) . "&view=table";
            ?>
            <?php if ($page > 1): ?>
              <a href="<?php echo $base_url; ?>&page=1" class="page-btn">« Đầu</a>
              <a href="<?php echo $base_url; ?>&page=<?php echo $page - 1; ?>" class="page-btn">‹ Trước</a>
            <?php endif; ?>

            <?php 
            $start_p = max(1, $page - 2);
            $end_p = min($total_pages, $page + 2);
            for ($i = $start_p; $i <= $end_p; $i++): 
            ?>
              <a href="<?php echo $base_url; ?>&page=<?php echo $i; ?>" class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
              <a href="<?php echo $base_url; ?>&page=<?php echo $page + 1; ?>" class="page-btn">Sau ›</a>
              <a href="<?php echo $base_url; ?>&page=<?php echo $total_pages; ?>" class="page-btn">Cuối »</a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Khoảng thời gian: <strong><?php echo $from_dt->format('d/m/Y'); ?> – <?php echo $to_dt->format('d/m/Y'); ?></strong> · Bản ghi: <strong><?php echo $total_records; ?></strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>

</div>

<script>
function switchView(viewName) {
  document.querySelectorAll('.view-toggle-btn').forEach(function (b) {
    b.classList.toggle('active', b.dataset.view === viewName);
  });
  document.querySelectorAll('.view-content').forEach(function (c) {
    c.classList.remove('active');
  });
  var target = document.getElementById('view-' + viewName);
  if (target) target.classList.add('active');

  var url = new URL(window.location.href);
  url.searchParams.set('view', viewName);
  window.history.replaceState({}, '', url);
}

document.querySelectorAll('.view-toggle-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    switchView(this.dataset.view);
  });
});

var urlParams = new URLSearchParams(window.location.search);
var viewParam = urlParams.get('view');
if (viewParam === 'table') {
    switchView('table');
}

document.querySelectorAll('.type-tree li').forEach(function (item) {
  item.addEventListener('click', function () {
    document.querySelectorAll('.type-tree li').forEach(function (i) { i.classList.remove('active'); });
    this.classList.add('active');
  });
});

document.querySelectorAll('.quick-chip').forEach(function (chip) {
  chip.addEventListener('click', function () {
    document.querySelectorAll('.quick-chip').forEach(function (c) { c.classList.remove('active'); });
    this.classList.add('active');
  });
});

document.querySelectorAll('.timeline-item').forEach(function (item) {
  item.addEventListener('click', function (e) {
    if (e.target.closest('.tl-user')) return;
    var title = this.querySelector('.tl-title').textContent;
    alert('Xem chi tiết: ' + title);
  });
});

document.querySelectorAll('.data-table tbody tr').forEach(function (row) {
  row.addEventListener('click', function (e) {
    if (e.target.closest('.row-action')) return;
    var title = this.querySelector('td:nth-child(4)').textContent;
    alert('Xem chi tiết biến động: ' + title);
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
</script>

</body>
</html>