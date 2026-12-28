<?php
/**
 * BÁO CÁO BIẾN ĐỘNG KHOA
 * 🔧 SỬA: Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 *        (đồng bộ với trang Cấu hình hệ thống)
 * 🔧 SỬA LẦN 2: Áp dụng font Times New Roman cho cả file xuất Excel và PDF
 * 🔧 SỬA LẦN 3: Hoàn thiện chức năng lọc nhanh (JS) và lọc theo nhóm chỉ số (PHP + Table columns)
 * 🔧 SỬA LẦN 4: Sửa lỗi Undefined index TongGiuong ở sidebar và lỗi vỡ layout bảng khi ẩn cột.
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

// ==================== LẤY THAM SỐ LỌC ====================
$filter_khoa = isset($_GET['MaKhoa']) ? intval($_GET['MaKhoa']) : 0;
$filter_metric = $_GET['metric'] ?? 'all';

// Xác định tuần hiện tại (T2 - CN)
$today = new DateTime();
$week_start = clone $today;
$week_start->modify('monday this week');
$week_end = clone $week_start;
$week_end->modify('sunday this week');

$from_date = $_GET['from'] ?? $week_start->format('Y-m-d');
$to_date = $_GET['to'] ?? $week_end->format('Y-m-d');

try {
    $from_dt = new DateTime($from_date);
    $to_dt = new DateTime($to_date);
    if ($to_dt < $from_dt) $to_dt = clone $from_dt;
} catch (Exception $e) {
    $from_dt = clone $week_start;
    $to_dt = clone $week_end;
}
$from_date = $from_dt->format('Y-m-d');
$to_date = $to_dt->format('Y-m-d');
$week_number = $from_dt->format('W');
$year = $from_dt->format('Y');
$display_range = $from_dt->format('d/m') . ' – ' . $to_dt->format('d/m/Y');

// ==================== LẤY DỮ LIỆU ====================
try {
    // 1. Danh sách Khoa
    $stmt = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY TenKhoa");
    $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Đếm số giường cho từng khoa để hiển thị ở sidebar
    $map_bed_count = [];
    $stmt_map = $pdo->query("SELECT p.MaKhoa, COUNT(g.MaGiuong) as so_giuong FROM giuong g JOIN phong p ON g.MaPhong = p.MaPhong GROUP BY p.MaKhoa");
    while ($row = $stmt_map->fetch(PDO::FETCH_ASSOC)) {
        $map_bed_count[$row['MaKhoa']] = $row['so_giuong'];
    }

    $ten_khoa_hien_tai = 'Tất cả khoa';
    if ($filter_khoa > 0) {
        foreach ($ds_khoa as $k) {
            if ($k['MaKhoa'] == $filter_khoa) { $ten_khoa_hien_tai = $k['TenKhoa']; break; }
        }
    }

    // 2. Thống kê chi tiết từng khoa
    $stats_by_khoa = [];
    $total_beds_all = 0;
    $total_used_all = 0;
    $total_in_all = 0;
    $total_out_all = 0;
    $total_days_all = 0;
    $total_turns_all = 0;

    foreach ($ds_khoa as $khoa) {
        $ma = $khoa['MaKhoa'];

        // 🔧 NẾU ĐANG LỌC 1 KHOA CỤ THỂ VÀ KHOA HIỆN TẠI KHÔNG KHỚP -> BỎ QUA
        if ($filter_khoa > 0 && $ma != $filter_khoa) {
            continue;
        }

        // Tổng giường
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM giuong g JOIN phong p ON g.MaPhong = p.MaPhong WHERE p.MaKhoa = ?");
        $stmt->execute([$ma]);
        $tong_giuong = intval($stmt->fetchColumn());

        // Giường đang dùng
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM giuong g JOIN phong p ON g.MaPhong = p.MaPhong WHERE p.MaKhoa = ? AND g.TrangThai = 'DANG_DIEU_TRI'");
        $stmt->execute([$ma]);
        $dang_dung = intval($stmt->fetchColumn());

        // Nhập viện trong kỳ
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND DATE(NgayGioTiepNhan) BETWEEN ? AND ?");
        $stmt->execute([$ma, $from_date, $to_date]);
        $nhap_vien = intval($stmt->fetchColumn());

        // Xuất viện trong kỳ
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND NgayRa IS NOT NULL AND DATE(NgayRa) BETWEEN ? AND ?");
        $stmt->execute([$ma, $from_date, $to_date]);
        $xuat_vien = intval($stmt->fetchColumn());

        // Tổng ngày nằm trong kỳ
        $stmt = $pdo->prepare("SELECT SUM(DATEDIFF(IFNULL(NgayRa, CURDATE()), NgayGioTiepNhan)) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND DATE(NgayGioTiepNhan) BETWEEN ? AND ?");
        $stmt->execute([$ma, $from_date, $to_date]);
        $tong_ngay = intval($stmt->fetchColumn());

        // Số lượt sử dụng
        $luot_su_dung = $nhap_vien + $xuat_vien;

        $cong_suat = $tong_giuong > 0 ? round(($dang_dung / $tong_giuong) * 100, 1) : 0;
        $ngay_nam_tb = $luot_su_dung > 0 ? round($tong_ngay / $luot_su_dung, 1) : 0;
        $luan_chuyen = $tong_giuong > 0 ? round($luot_su_dung / $tong_giuong, 1) : 0;

        $stats_by_khoa[] = [
            'MaKhoa' => $ma,
            'TenKhoa' => $khoa['TenKhoa'],
            'TongGiuong' => $tong_giuong,
            'DangDung' => $dang_dung,
            'CongSuat' => $cong_suat,
            'NhapVien' => $nhap_vien,
            'XuatVien' => $xuat_vien,
            'NgayNamTB' => $ngay_nam_tb,
            'LuanChuyen' => $luan_chuyen
        ];

        $total_beds_all += $tong_giuong;
        $total_used_all += $dang_dung;
        $total_in_all += $nhap_vien;
        $total_out_all += $xuat_vien;
        $total_days_all += $tong_ngay;
        $total_turns_all += $luot_su_dung;
    }

    usort($stats_by_khoa, function($a, $b) { return $b['CongSuat'] <=> $a['CongSuat']; });

    $cong_suat_tb = $total_beds_all > 0 ? round(($total_used_all / $total_beds_all) * 100, 1) : 0;
    $ngay_nam_tb_all = $total_turns_all > 0 ? round($total_days_all / $total_turns_all, 1) : 0;
    $luan_chuyen_all = $total_beds_all > 0 ? round($total_turns_all / $total_beds_all, 1) : 0;
    $tong_bien_dong = $total_in_all + $total_out_all;

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// ==================== HÀM HỖ TRỢ ====================
function getLevelByOccupancy($occ) {
    if ($occ >= 90) return 'danger';
    if ($occ >= 75) return 'warning';
    if ($occ >= 60) return 'info';
    return 'safe';
}
function getTrendArrow($diff) {
    if ($diff > 0) return 'up';
    if ($diff < 0) return 'down';
    return 'flat';
}
function getXepLoaiText($occ) {
    if ($occ >= 90) return 'Xuất sắc';
    if ($occ >= 75) return 'Tốt';
    if ($occ >= 60) return 'Trung bình';
    return 'Thấp';
}

// ==================== XỬ LÝ XUẤT EXCEL ====================
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (ob_get_level()) ob_end_clean();

    $filename = 'BienDongKhoa_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Pragma: public');

    // BOM UTF-8 để Excel đọc đúng tiếng Việt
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
    <x:Name>BienDongKhoa</x:Name>
    <x:WorksheetOptions>
     <x:FreezePanes/>
     <x:FrozenNoSplit/>
     <x:SplitHorizontal>6</x:SplitHorizontal>
     <x:TopRowBottomPane>6</x:TopRowBottomPane>
     <x:ActivePane>2</x:ActivePane>
     <x:ProtectContents>False</x:ProtectContents>
     <x:Print>
      <x:ValidPrinterInfo/>
      <x:PaperSizeIndex>9</x:PaperSizeIndex>
      <x:Scale>85</x:Scale>
     </x:Print>
    </x:WorksheetOptions>
   </x:ExcelWorksheet>
  </x:ExcelWorksheets>
 </x:ExcelWorkbook>
</xml>
<![endif]-->
<style>
  /* ============ TOÀN CỤC ============ */
  table {
    border-collapse: collapse;
    font-family: 'Times New Roman', Times, serif;
    font-size: 12pt;
    mso-displayed-decimal-separator: ",";
    mso-displayed-thousand-separator: ".";
  }
  td, th {
    padding: 6px 8px;
    vertical-align: middle;
    font-family: 'Times New Roman', Times, serif;
  }
  /* ============ HEADER BỆNH VIỆN ============ */
  .hospital {
    font-size: 13pt; font-weight: bold; color: #005A9E;
    text-align: center; background: #F5F8FC; height: 30px;
    letter-spacing: 0.3px; vertical-align: middle;
  }
  .hospital-sub {
    font-size: 11.5pt; font-style: italic; color: #555;
    text-align: center; background: #F8FBFF; height: 24px;
    vertical-align: middle;
  }
  /* ============ TIÊU ĐỀ CHÍNH ============ */
  .title-main {
    font-size: 16pt; font-weight: bold; color: #FFFFFF;
    background: #005A9E; text-align: center; height: 40px;
    letter-spacing: 0.5px; vertical-align: middle;
  }
  .title-sub {
    font-size: 12pt; font-style: italic; color: #333;
    background: #DCEAFA; text-align: center; height: 28px; vertical-align: middle;
  }
  .title-info {
    font-size: 11pt; color: #555;
    background: #F5F8FC; text-align: center; height: 24px; vertical-align: middle;
  }
  /* ============ SECTION HEADER ============ */
  .section-header {
    font-size: 13pt; font-weight: bold; color: #FFFFFF;
    background: #0078D4; text-align: left; height: 32px;
    padding-left: 12px; vertical-align: middle; border: 1px solid #005A9E;
  }
  /* ============ TABLE HEADER ============ */
  .th {
    font-size: 12pt; font-weight: bold; color: #FFFFFF;
    background: #2E75B6; text-align: center; height: 36px;
    vertical-align: middle; border: 1px solid #1F4E79; white-space: nowrap;
  }
  .th-left { text-align: left; padding-left: 10px; }
  /* ============ DỮ LIỆU ============ */
  .td {
    font-size: 12pt; color: #1B1B1B; background: #FFFFFF;
    border: 1px solid #D0D7E2; vertical-align: middle; height: 26px;
  }
  .td-stt {
    text-align: center; background: #F5F8FC;
    font-weight: 600; color: #005A9E; width: 44px;
  }
  .td-center { text-align: center; }
  .td-left { text-align: left; padding-left: 10px; }
  .td-num { text-align: center; mso-number-format: "#,##0"; }
  .td-dec { text-align: center; mso-number-format: "#,##0.0"; }
  .td-in {
    text-align: center; color: #107C10; font-weight: bold;
    background: #EAF7EA;
  }
  .td-out {
    text-align: center; color: #C42B1C; font-weight: bold;
    background: #FDEAEA;
  }
  .td-dept {
    text-align: left; padding-left: 10px;
    font-weight: 600; color: #005A9E;
  }
  /* Zebra */
  .row-even .td { background: #F9FBFD; }
  .row-even .td-stt { background: #EDF4FB; }
  .row-even .td-in { background: #E4F4E4; }
  .row-even .td-out { background: #FCE4E4; }

  /* ============ DÒNG TỔNG ============ */
  .total-row .td {
    background: #FFF2CC !important;
    font-weight: bold; color: #7A5107;
    border: 1px solid #BF9000; height: 30px;
  }
  .total-row .td-in { color: #107C10; background: #E0F0E0 !important; }
  .total-row .td-out { color: #C42B1C; background: #FBE0E0 !important; }

  /* ============ XẾP HẠNG ============ */
  .rank-1 { background: #FFF2CC; color: #7A5107; font-weight: bold; text-align: center; }
  .rank-2 { background: #E8ECEF; color: #4A5568; font-weight: bold; text-align: center; }
  .rank-3 { background: #FBE5D6; color: #A0522D; font-weight: bold; text-align: center; }
  .rank-n { text-align: center; color: #666; font-weight: 600; }

  /* ============ XẾP LOẠI ============ */
  .xl-excellent { background: #C6EFCE; color: #006100; font-weight: bold; text-align: center; }
  .xl-good      { background: #DDEBF7; color: #1F4E79; font-weight: bold; text-align: center; }
  .xl-normal    { background: #FFF2CC; color: #7A5107; font-weight: bold; text-align: center; }
  .xl-low       { background: #FCE4E4; color: #A8231A; font-weight: bold; text-align: center; }

  /* ============ THỐNG KÊ TỔNG QUAN ============ */
  .stat-label {
    background: #DCEAFA; color: #005A9E; font-weight: 600;
    text-align: left; padding-left: 12px;
    border: 1px solid #B4C7DD; height: 26px; font-size: 12pt;
  }
  .stat-val {
    background: #FFFFFF; color: #1B1B1B;
    font-weight: bold; text-align: left; padding-left: 12px;
    border: 1px solid #D0D7E2; height: 26px; font-size: 12.5pt;
  }
  .stat-val.blue  { color: #0078D4; }
  .stat-val.green { color: #107C10; }
  .stat-val.red   { color: #C42B1C; }

  /* ============ FOOTER ============ */
  .footer-note {
    font-size: 11pt; font-style: italic; color: #777;
    text-align: right; padding-right: 12px;
    height: 24px; background: #F5F8FC;
  }
  .empty-note {
    text-align: center; font-style: italic;
    color: #888; height: 30px; background: #FAFBFC;
  }
  .spacer { height: 12px; background: #FFFFFF; }
</style>
</head>
<body>

<table>
  <!-- Độ rộng cột -->
  <colgroup>
    <col width="50">   <!-- STT -->
    <col width="240">  <!-- Khoa -->
    <col width="100">  <!-- Tổng giường -->
    <col width="100">  <!-- Đang dùng -->
    <col width="120">  <!-- Công suất -->
    <col width="100">  <!-- Nhập viện -->
    <col width="100">  <!-- Xuất viện -->
    <col width="120">  <!-- Ngày nằm TB -->
    <col width="120">  <!-- Luân chuyển -->
  </colgroup>

  <!-- ============ HEADER BỆNH VIỆN (ĐỘNG TỪ CAU_HINH) ============ -->
  <tr>
    <td colspan="9" class="hospital"><?php echo htmlspecialchars($ten_benh_vien); ?></td>
  </tr>
  <?php if ($dia_chi_bv !== ''): ?>
  <tr>
    <td colspan="9" class="hospital-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></td>
  </tr>
  <?php endif; ?>

  <!-- ============ TIÊU ĐỀ ============ -->
  <tr>
    <td colspan="9" class="title-main">BÁO CÁO BIẾN ĐỘNG KHOA</td>
  </tr>
  <tr>
    <td colspan="9" class="title-sub">
      <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
      &nbsp;·&nbsp; Tuần <?php echo $week_number; ?>/<?php echo $year; ?>
      &nbsp;·&nbsp; Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?>
    </td>
  </tr>
  <tr>
    <td colspan="9" class="title-info">
      Người lập: <b><?php echo htmlspecialchars($ho_ten_nv); ?></b>
      &nbsp;·&nbsp; Xuất lúc: <?php echo date('d/m/Y H:i'); ?>
    </td>
  </tr>
  <tr><td colspan="9" class="spacer"></td></tr>

  <!-- ============ I. THỐNG KÊ TỔNG QUAN ============ -->
  <tr>
    <td colspan="9" class="section-header">📊 I. THỐNG KÊ TỔNG QUAN</td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Tổng số khoa đang hoạt động</td>
    <td colspan="6" class="stat-val blue"><?php echo count($stats_by_khoa); ?></td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Tổng số giường</td>
    <td colspan="6" class="stat-val blue"><?php echo $total_beds_all; ?></td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Giường đang sử dụng</td>
    <td colspan="6" class="stat-val blue"><?php echo $total_used_all; ?></td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Công suất trung bình</td>
    <td colspan="6" class="stat-val blue"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Tổng lượt nhập viện</td>
    <td colspan="6" class="stat-val green">+ <?php echo $total_in_all; ?></td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Tổng lượt xuất viện</td>
    <td colspan="6" class="stat-val red">− <?php echo $total_out_all; ?></td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Tổng biến động trong kỳ</td>
    <td colspan="6" class="stat-val blue"><?php echo $tong_bien_dong; ?></td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Ngày nằm trung bình</td>
    <td colspan="6" class="stat-val"><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?> ngày</td>
  </tr>
  <tr>
    <td colspan="3" class="stat-label">Luân chuyển trung bình</td>
    <td colspan="6" class="stat-val"><?php echo number_format($luan_chuyen_all, 1, ',', '.'); ?></td>
  </tr>
  <tr><td colspan="9" class="spacer"></td></tr>

  <!-- ============ II. CHI TIẾT THEO KHOA ============ -->
  <tr>
    <td colspan="9" class="section-header">📋 II. CHI TIẾT BIẾN ĐỘNG THEO KHOA</td>
  </tr>
  <tr>
    <th class="th">STT</th>
    <th class="th th-left">Khoa</th>
    <th class="th">Tổng<br>giường</th>
    <th class="th">Đang<br>dùng</th>
    <th class="th">Công suất<br>(%)</th>
    <th class="th">Nhập<br>viện</th>
    <th class="th">Xuất<br>viện</th>
    <th class="th">Ngày nằm<br>TB</th>
    <th class="th">Luân<br>chuyển</th>
  </tr>

  <?php if (empty($stats_by_khoa)): ?>
    <tr><td colspan="9" class="empty-note">Không có dữ liệu.</td></tr>
  <?php else: $stt = 1; foreach ($stats_by_khoa as $s):
      $row_class = ($stt % 2 === 0) ? 'row-even' : '';
  ?>
    <tr class="<?php echo $row_class; ?>">
      <td class="td td-stt"><?php echo $stt++; ?></td>
      <td class="td td-dept"><?php echo htmlspecialchars($s['TenKhoa']); ?></td>
      <td class="td td-num"><?php echo $s['TongGiuong']; ?></td>
      <td class="td td-num"><?php echo $s['DangDung']; ?></td>
      <td class="td td-dec" style="color:#0078D4;font-weight:bold;">
        <?php echo number_format($s['CongSuat'], 1, ',', '.'); ?>
      </td>
      <td class="td td-in">+ <?php echo $s['NhapVien']; ?></td>
      <td class="td td-out">− <?php echo $s['XuatVien']; ?></td>
      <td class="td td-dec"><?php echo number_format($s['NgayNamTB'], 1, ',', '.'); ?></td>
      <td class="td td-dec"><?php echo number_format($s['LuanChuyen'], 1, ',', '.'); ?></td>
    </tr>
  <?php endforeach; ?>
    <!-- Dòng tổng -->
    <tr class="total-row">
      <td class="td" colspan="2" style="text-align:center;font-weight:bold;">TỔNG / TRUNG BÌNH</td>
      <td class="td td-num"><?php echo $total_beds_all; ?></td>
      <td class="td td-num"><?php echo $total_used_all; ?></td>
      <td class="td td-dec"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?></td>
      <td class="td td-in">+ <?php echo $total_in_all; ?></td>
      <td class="td td-out">− <?php echo $total_out_all; ?></td>
      <td class="td td-dec"><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?></td>
      <td class="td td-dec"><?php echo number_format($luan_chuyen_all, 1, ',', '.'); ?></td>
    </tr>
  <?php endif; ?>
  <tr><td colspan="9" class="spacer"></td></tr>

  <!-- ============ III. XẾP HẠNG KHOA ============ -->
  <tr>
    <td colspan="9" class="section-header">🏆 III. XẾP HẠNG KHOA THEO CÔNG SUẤT</td>
  </tr>
  <tr>
    <th class="th">Hạng</th>
    <th class="th th-left">Khoa</th>
    <th class="th">Tổng<br>giường</th>
    <th class="th">Đang<br>dùng</th>
    <th class="th">Công suất<br>(%)</th>
    <th class="th" colspan="4">Xếp loại</th>
  </tr>

  <?php if (empty($stats_by_khoa)): ?>
    <tr><td colspan="9" class="empty-note">Không có dữ liệu.</td></tr>
  <?php else: $rank = 1; foreach ($stats_by_khoa as $s):
      // Class xếp hạng
      if ($rank == 1) $rank_class = 'rank-1';
      elseif ($rank == 2) $rank_class = 'rank-2';
      elseif ($rank == 3) $rank_class = 'rank-3';
      else $rank_class = 'rank-n';

      // Class xếp loại theo công suất
      $occ = $s['CongSuat'];
      if ($occ >= 90)      { $xl_class = 'xl-excellent'; $xl_text = 'Xuất sắc'; }
      elseif ($occ >= 75)  { $xl_class = 'xl-good';      $xl_text = 'Tốt'; }
      elseif ($occ >= 60)  { $xl_class = 'xl-normal';    $xl_text = 'Trung bình'; }
      else                 { $xl_class = 'xl-low';       $xl_text = 'Thấp'; }
  ?>
    <tr>
      <td class="td <?php echo $rank_class; ?>"><?php echo $rank; ?></td>
      <td class="td td-dept"><?php echo htmlspecialchars($s['TenKhoa']); ?></td>
      <td class="td td-num"><?php echo $s['TongGiuong']; ?></td>
      <td class="td td-num"><?php echo $s['DangDung']; ?></td>
      <td class="td td-dec" style="color:#0078D4;font-weight:bold;">
        <?php echo number_format($s['CongSuat'], 1, ',', '.'); ?>
      </td>
      <td class="td <?php echo $xl_class; ?>" colspan="4"><?php echo $xl_text; ?></td>
    </tr>
  <?php $rank++; endforeach; endif; ?>

  <tr><td colspan="9" class="spacer"></td></tr>

  <!-- ============ FOOTER ============ -->
  <tr>
    <td colspan="9" class="footer-note">
      Báo cáo được tạo tự động bởi Hệ thống Quản lý Giường bệnh — <?php echo htmlspecialchars($ten_benh_vien); ?>
    </td>
  </tr>
</table>

</body>
</html>
    <?php
    exit;
}

// ==================== XỬ LÝ XUẤT PDF ====================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if (ob_get_level()) ob_end_clean();

    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <title>Báo cáo biến động khoa — PDF</title>
        <style>
            @page { size: A4 landscape; margin: 12mm 10mm; }
            * { box-sizing: border-box; }
            body {
                font-family: 'Times New Roman', Times, serif;
                font-size: 12.5pt;
                color: #000;
                margin: 0;
                padding: 10px 15px;
                background: #fff;
            }
            .header { text-align: center; margin-bottom: 12px; }
            .hospital { font-size: 14pt; font-weight: bold; text-transform: uppercase; }
            .hospital-sub { font-size: 12pt; font-style: italic; margin-top: 2px; }
            .title { font-size: 20pt; font-weight: bold; margin: 14px 0 6px; text-transform: uppercase; text-align: center; }
            .subtitle { font-size: 12pt; font-style: italic; margin-bottom: 14px; text-align: center; }

            .section-title {
                font-size: 14pt; font-weight: bold; color: #005a9e;
                margin: 16px 0 8px; padding: 6px 10px;
                background: #e8f3fc; border-left: 4px solid #0078d4;
                text-transform: uppercase;
            }
            .section-title:first-of-type { margin-top: 0; }

            table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-family: 'Times New Roman', Times, serif; }
            th, td { border: 1px solid #333; padding: 5px 6px; font-size: 12pt; vertical-align: middle; font-family: 'Times New Roman', Times, serif; }
            th {
                background: #d9e8f5; font-weight: bold;
                text-align: center; text-transform: uppercase; font-size: 11.5pt;
            }
            td.center { text-align: center; }
            tr.total-row td { background: #f0f0f0; font-weight: bold; }
            .in-val { color: #107c10; font-weight: bold; }
            .out-val { color: #c42b1c; font-weight: bold; }
            small { font-size: 10.5pt; color: #555; }

            .summary-cards {
                display: grid; grid-template-columns: repeat(4, 1fr);
                gap: 8px; margin-bottom: 12px;
            }
            .summary-card { border: 1px solid #999; padding: 10px 12px; background: #f9f9f9; }
            .summary-card .lbl { font-size: 11pt; color: #555; margin-bottom: 4px; }
            .summary-card .val { font-size: 18pt; font-weight: bold; }
            .val.blue { color: #0078d4; }
            .val.green { color: #107c10; }
            .val.red { color: #c42b1c; }
            .val.gray { color: #333; }

            .footer {
                margin-top: 24px; display: flex;
                justify-content: space-between; font-size: 12pt;
            }
            .sign-area { text-align: center; min-width: 220px; }
            .sign-area .role { font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }
            .sign-area .hint { font-style: italic; color: #666; font-size: 11pt; }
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
            .toolbar-print .hint-text {
                display: block; margin-top: 6px; font-size: 11.5px;
                color: #555; font-style: italic;
            }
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

    <div class="title">Báo cáo biến động khoa</div>
    <div class="subtitle">
        <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
        — Tuần <?php echo $week_number; ?>/<?php echo $year; ?>
        — Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?>
        — Ngày lập: <?php echo date('d/m/Y H:i'); ?>
    </div>

    <!-- I. THỐNG KÊ TỔNG QUAN -->
    <div class="section-title">I. Thống kê tổng quan</div>
    <div class="summary-cards">
        <div class="summary-card">
            <div class="lbl">Tổng số khoa</div>
            <div class="val gray"><?php echo count($stats_by_khoa); ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Tổng số giường</div>
            <div class="val gray"><?php echo $total_beds_all; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Công suất TB</div>
            <div class="val blue"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</div>
        </div>
        <div class="summary-card">
            <div class="lbl">Biến động trong kỳ</div>
            <div class="val gray"><?php echo $tong_bien_dong; ?></div>
        </div>
    </div>

    <div class="summary-cards">
        <div class="summary-card">
            <div class="lbl">Tổng lượt nhập viện</div>
            <div class="val green">+ <?php echo $total_in_all; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Tổng lượt xuất viện</div>
            <div class="val red">− <?php echo $total_out_all; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Ngày nằm TB</div>
            <div class="val gray"><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?> <span style="font-size:12pt;">ngày</span></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Luân chuyển TB</div>
            <div class="val gray"><?php echo number_format($luan_chuyen_all, 1, ',', '.'); ?></div>
        </div>
    </div>

    <!-- II. CHI TIẾT THEO KHOA -->
    <div class="section-title">II. Chi tiết biến động theo khoa</div>
    <table>
        <thead>
            <tr>
                <th style="width:40px;">STT</th>
                <th>Khoa</th>
                <th style="width:80px;">Tổng giường</th>
                <th style="width:80px;">Đang dùng</th>
                <th style="width:90px;">Công suất (%)</th>
                <th style="width:80px;">Nhập viện</th>
                <th style="width:80px;">Xuất viện</th>
                <th style="width:90px;">Ngày nằm TB</th>
                <th style="width:80px;">Luân chuyển</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($stats_by_khoa)): ?>
                <tr><td colspan="9" class="center" style="font-style:italic;">Không có dữ liệu.</td></tr>
            <?php else: $stt = 1; foreach ($stats_by_khoa as $s): ?>
                <tr>
                    <td class="center"><?php echo $stt++; ?></td>
                    <td><?php echo htmlspecialchars($s['TenKhoa']); ?></td>
                    <td class="center"><?php echo $s['TongGiuong']; ?></td>
                    <td class="center"><?php echo $s['DangDung']; ?></td>
                    <td class="center"><?php echo number_format($s['CongSuat'], 1, ',', '.'); ?></td>
                    <td class="center in-val">+ <?php echo $s['NhapVien']; ?></td>
                    <td class="center out-val">− <?php echo $s['XuatVien']; ?></td>
                    <td class="center"><?php echo number_format($s['NgayNamTB'], 1, ',', '.'); ?></td>
                    <td class="center"><?php echo number_format($s['LuanChuyen'], 1, ',', '.'); ?></td>
                </tr>
            <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="2" class="center">TỔNG / TRUNG BÌNH</td>
                    <td class="center"><?php echo $total_beds_all; ?></td>
                    <td class="center"><?php echo $total_used_all; ?></td>
                    <td class="center"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?></td>
                    <td class="center in-val">+ <?php echo $total_in_all; ?></td>
                    <td class="center out-val">− <?php echo $total_out_all; ?></td>
                    <td class="center"><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?></td>
                    <td class="center"><?php echo number_format($luan_chuyen_all, 1, ',', '.'); ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- III. XẾP HẠNG KHOA -->
    <div class="section-title">III. Xếp hạng khoa theo công suất</div>
    <table>
        <thead>
            <tr>
                <th style="width:50px;">Hạng</th>
                <th>Khoa</th>
                <th style="width:90px;">Tổng giường</th>
                <th style="width:90px;">Đang dùng</th>
                <th style="width:100px;">Công suất (%)</th>
                <th style="width:110px;">Xếp loại</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($stats_by_khoa)): ?>
                <tr><td colspan="6" class="center" style="font-style:italic;">Không có dữ liệu.</td></tr>
            <?php else: $rank = 1; foreach ($stats_by_khoa as $s): ?>
                <tr>
                    <td class="center"><strong><?php echo $rank++; ?></strong></td>
                    <td><?php echo htmlspecialchars($s['TenKhoa']); ?></td>
                    <td class="center"><?php echo $s['TongGiuong']; ?></td>
                    <td class="center"><?php echo $s['DangDung']; ?></td>
                    <td class="center"><?php echo number_format($s['CongSuat'], 1, ',', '.'); ?></td>
                    <td class="center"><?php echo getXepLoaiText($s['CongSuat']); ?></td>
                </tr>
            <?php endforeach; endif; ?>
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

// ==================== LOGIC ẨN/HIỆN CỘT DỰA VÀO FILTER METRIC ====================
$hide_occ = ($filter_metric != 'all' && $filter_metric != 'cong_suat') ? 'display:none;' : '';
$hide_inout = ($filter_metric != 'all' && $filter_metric != 'in_out') ? 'display:none;' : '';
$hide_los = ($filter_metric != 'all' && $filter_metric != 'ngay_nam') ? 'display:none;' : '';
$hide_turnover = ($filter_metric != 'all' && $filter_metric != 'luan_chuyen') ? 'display:none;' : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Biến động khoa — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/bienDongKhoa.css">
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
    <a class="tbtn"
       href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Xuất Excel
    </a>
    <a class="tbtn"
       href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>"
       target="_blank">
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
            <a href="bienDongKhoa.php?from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>&metric=<?php echo $filter_metric; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span>Tất cả khoa</span>
              <span class="count"><?php echo count($ds_khoa); ?></span>
            </a>
          </li>
          <?php foreach ($ds_khoa as $k): ?>
            <li class="<?php echo $filter_khoa == $k['MaKhoa'] ? 'active' : ''; ?>">
              <a href="bienDongKhoa.php?MaKhoa=<?php echo $k['MaKhoa']; ?>&from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>&metric=<?php echo $filter_metric; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
                <span><?php echo htmlspecialchars($k['TenKhoa']); ?></span>
                <span class="count"><?php echo $map_bed_count[$k['MaKhoa']] ?? 0; ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Chỉ số theo dõi</div>
        <ul class="tree metric-tree">
          <li class="<?php echo $filter_metric == 'all' ? 'active' : ''; ?>">
            <a href="?<?php echo http_build_query(array_merge($_GET, ['metric' => 'all'])); ?>" style="text-decoration:none;color:inherit;display:flex;gap:8px;align-items:center;">
              <span class="metric-dot metric-all"></span><span>Tất cả chỉ số</span>
            </a>
          </li>
          <li class="<?php echo $filter_metric == 'cong_suat' ? 'active' : ''; ?>">
            <a href="?<?php echo http_build_query(array_merge($_GET, ['metric' => 'cong_suat'])); ?>" style="text-decoration:none;color:inherit;display:flex;gap:8px;align-items:center;">
              <span class="metric-dot metric-occupancy"></span><span>Công suất giường</span>
            </a>
          </li>
          <li class="<?php echo $filter_metric == 'in_out' ? 'active' : ''; ?>">
            <a href="?<?php echo http_build_query(array_merge($_GET, ['metric' => 'in_out'])); ?>" style="text-decoration:none;color:inherit;display:flex;gap:8px;align-items:center;">
              <span class="metric-dot metric-inout"></span><span>Ra vào viện</span>
            </a>
          </li>
          <li class="<?php echo $filter_metric == 'ngay_nam' ? 'active' : ''; ?>">
            <a href="?<?php echo http_build_query(array_merge($_GET, ['metric' => 'ngay_nam'])); ?>" style="text-decoration:none;color:inherit;display:flex;gap:8px;align-items:center;">
              <span class="metric-dot metric-los"></span><span>Ngày nằm TB</span>
            </a>
          </li>
          <li class="<?php echo $filter_metric == 'luan_chuyen' ? 'active' : ''; ?>">
            <a href="?<?php echo http_build_query(array_merge($_GET, ['metric' => 'luan_chuyen'])); ?>" style="text-decoration:none;color:inherit;display:flex;gap:8px;align-items:center;">
              <span class="metric-dot metric-turnover"></span><span>Luân chuyển</span>
            </a>
          </li>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích</div>
        <div class="legend-item"><span class="trend-dot trend-up"></span><span>Tăng trưởng</span></div>
        <div class="legend-item"><span class="trend-dot trend-down"></span><span>Giảm</span></div>
        <div class="legend-item"><span class="trend-dot trend-flat"></span><span>Ổn định</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Biến động khoa</div>
          <div class="page-subtitle"><?php echo htmlspecialchars($ten_khoa_hien_tai); ?> · Tuần <?php echo $week_number; ?>/<?php echo $year; ?> · <?php echo $display_range; ?></div>
        </div>
        <div class="head-tools">
          <a class="icon-action" href="?from=<?php echo date('Y-m-d', strtotime($from_date . ' -7 days')); ?>&to=<?php echo date('Y-m-d', strtotime($to_date . ' -7 days')); ?><?php echo $filter_khoa ? '&MaKhoa=' . $filter_khoa : ''; ?>&metric=<?php echo $filter_metric; ?>" title="Kỳ trước">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
          </a>
          <button class="date-pill">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?php echo $display_range; ?>
          </button>
          <a class="icon-action" href="?from=<?php echo date('Y-m-d', strtotime($from_date . ' +7 days')); ?>&to=<?php echo date('Y-m-d', strtotime($to_date . ' +7 days')); ?><?php echo $filter_khoa ? '&MaKhoa=' . $filter_khoa : ''; ?>&metric=<?php echo $filter_metric; ?>" title="Kỳ sau">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </a>
          <a class="btn-today" href="bienDongKhoa.php" style="text-decoration:none;color:inherit;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Tuần này
          </a>
        </div>
      </div>

      <form class="filter-bar" method="GET" action="bienDongKhoa.php">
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
          <label>Nhóm chỉ số</label>
          <select name="metric">
            <option value="all" <?php echo $filter_metric == 'all' ? 'selected' : ''; ?>>Tất cả chỉ số</option>
            <option value="cong_suat" <?php echo $filter_metric == 'cong_suat' ? 'selected' : ''; ?>>Công suất giường</option>
            <option value="in_out" <?php echo $filter_metric == 'in_out' ? 'selected' : ''; ?>>Ra vào viện</option>
            <option value="ngay_nam" <?php echo $filter_metric == 'ngay_nam' ? 'selected' : ''; ?>>Ngày nằm trung bình</option>
            <option value="luan_chuyen" <?php echo $filter_metric == 'luan_chuyen' ? 'selected' : ''; ?>>Luân chuyển</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
          </svg>
          Lọc
        </button>
        <a href="bienDongKhoa.php" class="btn btn-secondary" style="text-decoration:none;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
          Xóa lọc
        </a>
      </form>

      <div class="quick-filters">
        <span class="quick-label">So sánh với:</span>
        <button class="quick-chip" data-quick="tuan_truoc">Tuần trước</button>
        <button class="quick-chip" data-quick="thang_truoc">Tháng trước</button>
        <button class="quick-chip" data-quick="quy_truoc">Quý trước</button>
        <button class="quick-chip" data-quick="cung_ky">Cùng kỳ năm trước</button>
      </div>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng số khoa</div>
            <div class="val"><?php echo count($stats_by_khoa); ?></div>
            <div class="sub">Đang hoạt động</div>
          </div>
        </div>
        <div class="stat beds">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng số giường</div>
            <div class="val"><?php echo $total_beds_all; ?></div>
            <div class="sub">Trên <?php echo count($stats_by_khoa); ?> khoa</div>
          </div>
        </div>
        <div class="stat occupancy">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Công suất TB</div>
            <div class="val"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</div>
            <div class="sub">Trung bình <?php echo $filter_khoa > 0 ? 'khoa' : 'toàn viện'; ?></div>
          </div>
        </div>
        <div class="stat changes">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Biến động trong kỳ</div>
            <div class="val"><?php echo $tong_bien_dong; ?></div>
            <div class="sub">Nhập: <?php echo $total_in_all; ?> · Xuất: <?php echo $total_out_all; ?></div>
          </div>
        </div>
      </div>

      <!-- So sánh công suất các khoa (Chỉ hiện khi xem tất cả khoa) -->
      <?php if ($filter_khoa == 0): ?>
      <div class="chart-panel">
        <div class="chart-head">
          <h3>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            So sánh công suất sử dụng giường theo khoa
          </h3>
          <div class="chart-legend">
            <span class="legend-chip"><span class="legend-dot dot-current"></span>Tuần này</span>
            <span class="legend-chip"><span class="legend-dot dot-avg"></span>Trung bình toàn viện (<?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%)</span>
          </div>
        </div>
        <div class="chart-body-horizontal">
          <?php foreach ($stats_by_khoa as $s): 
              $level = getLevelByOccupancy($s['CongSuat']);
              $occ = min(100, $s['CongSuat']);
          ?>
          <div class="hbar-row">
            <div class="hbar-label">
              <span class="dept-name"><?php echo htmlspecialchars($s['TenKhoa']); ?></span>
              <span class="dept-beds"><?php echo $s['TongGiuong']; ?> giường</span>
            </div>
            <div class="hbar-track">
              <div class="hbar-fill fill-<?php echo $level; ?>" style="width: <?php echo $occ; ?>%">
                <span class="hbar-val"><?php echo number_format($s['CongSuat'], 1, ',', '.'); ?>%</span>
              </div>
              <div class="hbar-marker avg-marker" style="left: <?php echo $cong_suat_tb; ?>%" title="TB toàn viện: <?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%"></div>
            </div>
            <div class="hbar-trend trend-<?php echo $s['CongSuat'] >= $cong_suat_tb ? 'up' : 'down'; ?>">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <?php if ($s['CongSuat'] >= $cong_suat_tb): ?>
                  <polyline points="18 15 12 9 6 15"/>
                <?php else: ?>
                  <polyline points="6 9 12 15 18 9"/>
                <?php endif; ?>
              </svg>
              <?php echo ($s['CongSuat'] >= $cong_suat_tb ? '+' : '') . number_format($s['CongSuat'] - $cong_suat_tb, 1, ',', '.'); ?>%
            </div>
          </div>
          <?php endforeach; ?>
          <div class="chart-axis">
            <span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Bảng chi tiết -->
      <div class="table-panel">
        <div class="table-head">
          <h3>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
            Chi tiết biến động theo khoa
          </h3>
        </div>
        <div class="table-body">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:200px">Khoa</th>
                <th style="text-align:center">Tổng giường</th>
                <th style="text-align:center">Đang dùng</th>
                <th style="text-align:center; <?php echo $hide_occ; ?>">Công suất</th>
                <th style="text-align:center; <?php echo $hide_inout; ?>">Nhập viện</th>
                <th style="text-align:center; <?php echo $hide_inout; ?>">Xuất viện</th>
                <th style="text-align:center; <?php echo $hide_los; ?>">Ngày nằm TB</th>
                <th style="text-align:center; <?php echo $hide_turnover; ?>">Luân chuyển</th>
                <th style="width:100px"></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($stats_by_khoa as $s): 
                  $level = getLevelByOccupancy($s['CongSuat']);
                  $occ = min(100, $s['CongSuat']);
              ?>
              <tr class="row-<?php echo $level; ?>">
                <td>
                  <div class="dept-cell">
                    <div class="dept-icon <?php echo $level; ?>">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                    </div>
                    <div class="dept-info">
                      <div class="dept-name-cell"><?php echo htmlspecialchars($s['TenKhoa']); ?></div>
                      <div class="dept-tag"><?php echo $s['CongSuat'] >= 90 ? 'Ưu tiên cao' : ($s['CongSuat'] >= 75 ? 'Đang chú ý' : 'Ổn định'); ?></div>
                    </div>
                  </div>
                </td>
                <td class="num-cell"><?php echo $s['TongGiuong']; ?></td>
                <td class="num-cell"><strong><?php echo $s['DangDung']; ?></strong></td>
                <td style="<?php echo $hide_occ; ?>">
                  <div class="occupancy-cell">
                    <div class="occ-bar"><div class="occ-fill <?php echo $level; ?>" style="width: <?php echo $occ; ?>%"></div></div>
                    <span class="occ-val <?php echo $level; ?>"><?php echo number_format($s['CongSuat'], 1, ',', '.'); ?>%</span>
                  </div>
                </td>
                <td class="num-cell" style="<?php echo $hide_inout; ?>"><span class="in-val">+ <?php echo $s['NhapVien']; ?></span></td>
                <td class="num-cell" style="<?php echo $hide_inout; ?>"><span class="out-val">− <?php echo $s['XuatVien']; ?></span></td>
                <td class="num-cell" style="<?php echo $hide_los; ?>"><?php echo number_format($s['NgayNamTB'], 1, ',', '.'); ?> <small>ngày</small></td>
                <td class="num-cell" style="<?php echo $hide_turnover; ?>"><span class="turnover-val"><?php echo number_format($s['LuanChuyen'], 1, ',', '.'); ?></span></td>
                <td>
                  <button class="row-action" title="Xem chi tiết">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/></svg>
                  </button>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="total-row">
                <td><strong>Tổng cộng / Trung bình</strong></td>
                <td class="num-cell"><strong><?php echo $total_beds_all; ?></strong></td>
                <td class="num-cell"><strong><?php echo $total_used_all; ?></strong></td>
                <td style="<?php echo $hide_occ; ?>">
                  <div class="occupancy-cell">
                    <div class="occ-bar"><div class="occ-fill total" style="width: <?php echo $cong_suat_tb; ?>%"></div></div>
                    <span class="occ-val total"><strong><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</strong></span>
                  </div>
                </td>
                <td class="num-cell" style="<?php echo $hide_inout; ?>"><span class="in-val"><strong>+ <?php echo $total_in_all; ?></strong></span></td>
                <td class="num-cell" style="<?php echo $hide_inout; ?>"><span class="out-val"><strong>− <?php echo $total_out_all; ?></strong></span></td>
                <td class="num-cell" style="<?php echo $hide_los; ?>"><strong><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?></strong> <small>ngày</small></td>
                <td class="num-cell" style="<?php echo $hide_turnover; ?>"><strong><?php echo number_format($luan_chuyen_all, 1, ',', '.'); ?></strong></td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Info panels (Chỉ hiện xếp hạng khi xem tất cả khoa) -->
      <div class="info-panels">
        <?php if ($filter_khoa == 0): ?>
        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              Xếp hạng khoa theo công suất
            </h3>
          </div>
          <div class="info-body">
            <?php $rank = 1; foreach ($stats_by_khoa as $s): 
                $level = getLevelByOccupancy($s['CongSuat']);
                $rank_class = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : 'normal'));
                $occ = min(100, $s['CongSuat']);
            ?>
            <div class="ranking-item rank-<?php echo $rank <= 3 ? $rank : 'normal'; ?>">
              <div class="rank-badge <?php echo $rank_class; ?>"><?php echo $rank; ?></div>
              <div class="rank-info">
                <div class="rank-name"><?php echo htmlspecialchars($s['TenKhoa']); ?></div>
                <div class="rank-dept"><?php echo $s['TongGiuong']; ?> giường</div>
              </div>
              <div class="rank-value <?php echo $level; ?>">
                <?php echo number_format($s['CongSuat'], 1, ',', '.'); ?>%
                <div class="rank-bar"><div class="rank-fill <?php echo $level; ?>" style="width: <?php echo $occ; ?>%"></div></div>
              </div>
            </div>
            <?php $rank++; endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
              Cảnh báo & gợi ý
            </h3>
          </div>
          <div class="info-body">
            <?php 
            $khoa_cao = !empty($stats_by_khoa) ? $stats_by_khoa[0] : null;
            $khoa_thap = !empty($stats_by_khoa) ? end($stats_by_khoa) : null;
            reset($stats_by_khoa);
            ?>
            <?php if ($khoa_cao && $khoa_cao['CongSuat'] >= 90): ?>
            <div class="alert-item danger">
              <strong>Nguy cơ quá tải:</strong> <?php echo htmlspecialchars($khoa_cao['TenKhoa']); ?> đạt <strong><?php echo number_format($khoa_cao['CongSuat'], 1, ',', '.'); ?>% công suất</strong> — chỉ còn <?php echo $khoa_cao['TongGiuong'] - $khoa_cao['DangDung']; ?> giường trống.
            </div>
            <?php endif; ?>

            <?php if ($khoa_cao && $khoa_cao['CongSuat'] >= 75 && $khoa_cao['CongSuat'] < 90): ?>
            <div class="alert-item warning">
              <strong>Đang chú ý:</strong> <?php echo htmlspecialchars($khoa_cao['TenKhoa']); ?> đạt <strong><?php echo number_format($khoa_cao['CongSuat'], 1, ',', '.'); ?>% công suất</strong>. Nên chuẩn bị phương án.
            </div>
            <?php endif; ?>

            <?php if ($khoa_thap && $khoa_thap['CongSuat'] < 75): ?>
            <div class="alert-item info">
              <strong>Đề xuất điều phối:</strong> <?php echo htmlspecialchars($khoa_thap['TenKhoa']); ?> còn <strong><?php echo $khoa_thap['TongGiuong'] - $khoa_thap['DangDung']; ?>/<?php echo $khoa_thap['TongGiuong']; ?> giường trống</strong> (<?php echo number_format($khoa_thap['CongSuat'], 1, ',', '.'); ?>% công suất). Có thể tiếp nhận bệnh nhân từ khoa khác.
            </div>
            <?php endif; ?>

            <div class="alert-item success">
              <strong>Hiệu quả:</strong> Tổng lượt sử dụng trong kỳ đạt <strong><?php echo $total_turns_all; ?></strong> lượt · Ngày nằm TB <strong><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?> ngày</strong>.
            </div>

            <div class="alert-item info">
              <strong>Tổng quan:</strong> Nhập viện <strong>+<?php echo $total_in_all; ?></strong> · Xuất viện <strong>−<?php echo $total_out_all; ?></strong> trong kỳ báo cáo.
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Tuần: <strong><?php echo $week_number; ?>/<?php echo $year; ?></strong> · Khoa: <strong><?php echo $ten_khoa_hien_tai; ?></strong> · Công suất TB: <strong><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>

</div>

<script>
document.querySelectorAll('.quick-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
        document.querySelectorAll('.quick-chip').forEach(function (c) { c.classList.remove('active'); });
        this.classList.add('active');
        
        var type = this.getAttribute('data-quick');
        if (!type) return;
        
        var url = new URL(window.location.href);
        var today = new Date();
        var from = new Date();
        var to = new Date();
        
        if (type === 'tuan_truoc') {
            var day = today.getDay() || 7; 
            from.setDate(today.getDate() - day - 6); 
            to.setDate(today.getDate() - day);
        } else if (type === 'thang_truoc') {
            from = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            to = new Date(today.getFullYear(), today.getMonth(), 0);
        } else if (type === 'quy_truoc') {
            var currentQuarter = Math.floor(today.getMonth() / 3);
            var prevQuarter = currentQuarter - 1;
            var year = today.getFullYear();
            if (prevQuarter < 0) {
                prevQuarter = 3;
                year--;
            }
            from = new Date(year, prevQuarter * 3, 1);
            to = new Date(year, (prevQuarter + 1) * 3, 0);
        } else if (type === 'cung_ky') {
            var curFrom = new Date(url.searchParams.get('from') || today);
            var curTo = new Date(url.searchParams.get('to') || today);
            curFrom.setFullYear(curFrom.getFullYear() - 1);
            curTo.setFullYear(curTo.getFullYear() - 1);
            from = curFrom;
            to = curTo;
        }
        
        url.searchParams.set('from', formatDate(from));
        url.searchParams.set('to', formatDate(to));
        window.location.href = url.toString();
    });
});

function formatDate(d) {
    var m = d.getMonth() + 1;
    var day = d.getDate();
    return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
}

document.querySelectorAll('.hbar-row').forEach(function (row) {
  row.addEventListener('click', function () {
    var deptName = this.querySelector('.dept-name').textContent;
    alert('Xem chi tiết biến động của: ' + deptName);
  });
});
document.querySelectorAll('.data-table tbody tr').forEach(function (row) {
  row.addEventListener('click', function (e) {
    if (e.target.closest('.row-action')) return;
    var deptName = this.querySelector('.dept-name-cell').textContent;
    alert('Xem chi tiết biến động của: ' + deptName);
  });
});
document.querySelectorAll('.row-action').forEach(function (btn) {
  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    var deptName = this.closest('tr').querySelector('.dept-name-cell').textContent;
    alert('Mở trang chi tiết: ' + deptName);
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