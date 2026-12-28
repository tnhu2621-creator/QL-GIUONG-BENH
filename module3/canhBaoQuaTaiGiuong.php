<?php
/**
 * CẢNH BÁO QUÁ TẢI GIƯỜNG
 * 🔧 SỬA: Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 * 🔧 SỬA LẦN 2: Áp dụng font Times New Roman cho cả file xuất Excel và PDF
 * 🔧 SỬA LẦN 3: Thêm chức năng lọc số liệu theo khoảng thời gian (Từ ngày - Đến ngày)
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

// ==================== NGƯỠNG CẢNH BÁO (từ session, mặc định 90/80/70) ====================
$threshold_danger  = $_SESSION['cb_threshold_danger']  ?? 90;
$threshold_warning = $_SESSION['cb_threshold_warning'] ?? 80;
$threshold_note    = $_SESSION['cb_threshold_note']    ?? 70;

$GLOBALS['threshold_danger']  = $threshold_danger;
$GLOBALS['threshold_warning'] = $threshold_warning;
$GLOBALS['threshold_note']    = $threshold_note;

// ==================== XỬ LÝ LƯU NGƯỠNG CẢNH BÁO ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_thresholds'])) {
    $t_danger  = intval($_POST['threshold_danger']  ?? 90);
    $t_warning = intval($_POST['threshold_warning'] ?? 80);
    $t_note    = intval($_POST['threshold_note']    ?? 70);

    $t_danger  = max(50, min(100, $t_danger));
    $t_warning = max(30, min(100, $t_warning));
    $t_note    = max(10, min(100, $t_note));

    if ($t_danger <= $t_warning) $t_warning = $t_danger - 5;
    if ($t_warning <= $t_note)   $t_note    = max(10, $t_warning - 5);

    $_SESSION['cb_threshold_danger']  = $t_danger;
    $_SESSION['cb_threshold_warning'] = $t_warning;
    $_SESSION['cb_threshold_note']    = $t_note;

    header('Location: canhBaoQuaTaiGiuong.php?saved=1');
    exit;
}

// Reset ngưỡng
if (isset($_GET['reset_thresholds'])) {
    unset($_SESSION['cb_threshold_danger'], $_SESSION['cb_threshold_warning'], $_SESSION['cb_threshold_note']);
    header('Location: canhBaoQuaTaiGiuong.php?saved=1');
    exit;
}

// ==================== XỬ LÝ LỌC KHOẢNG THỜI GIAN ====================
$tu_ngay = isset($_GET['tu_ngay']) ? $_GET['tu_ngay'] : date('Y-m-d');
$den_ngay = isset($_GET['den_ngay']) ? $_GET['den_ngay'] : date('Y-m-d');

// Validate định dạng ngày
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tu_ngay)) $tu_ngay = date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $den_ngay)) $den_ngay = date('Y-m-d');

// Đảm bảo Từ ngày <= Đến ngày
if (strtotime($tu_ngay) > strtotime($den_ngay)) {
    $tmp = $tu_ngay;
    $tu_ngay = $den_ngay;
    $den_ngay = $tmp;
}

$is_history = ($den_ngay !== date('Y-m-d') || $tu_ngay !== date('Y-m-d'));

$time_start = $tu_ngay . ' 00:00:00';
$time_end   = $den_ngay . ' 23:59:59';

// ==================== HÀM PHÂN LOẠI MỨC ĐỘ ====================
function getWarningLevel($occ) {
    $t_d = $GLOBALS['threshold_danger']  ?? 90;
    $t_w = $GLOBALS['threshold_warning'] ?? 80;
    $t_n = $GLOBALS['threshold_note']    ?? 70;
    if ($occ >= $t_d) return 'danger';
    if ($occ >= $t_w) return 'warning';
    if ($occ >= $t_n) return 'note';
    return 'safe';
}
function getLevelLabel($level) {
    switch ($level) {
        case 'danger': return 'NGUY HIỂM';
        case 'warning': return 'CẢNH BÁO';
        case 'note': return 'CHÚ Ý';
        default: return 'BÌNH THƯỜNG';
    }
}
function getLevelDescription($level) {
    switch ($level) {
        case 'danger': return 'Ưu tiên cao';
        case 'warning': return 'Đang chú ý';
        case 'note': return 'Cần theo dõi';
        default: return 'Ổn định';
    }
}

// ==================== LẤY DỮ LIỆU ====================
try {
    $stmt = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY TenKhoa");
    $ds_khoa_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $ds_khoa = [];
    $tong_giuong_all = 0;
    $tong_dang_dung_all = 0;
    $tong_cho_vao_all = 0;
    $so_khoa_danger = 0;
    $so_khoa_warning = 0;
    $so_khoa_note = 0;
    $so_khoa_safe = 0;

    foreach ($ds_khoa_raw as $k) {
        $ma_khoa = $k['MaKhoa'];

        // Tổng giường luôn tính theo hiện trạng cơ sở vật chất
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM giuong g JOIN phong p ON g.MaPhong = p.MaPhong WHERE p.MaKhoa = ?");
        $stmt->execute([$ma_khoa]);
        $tong_giuong = intval($stmt->fetchColumn());

        // Đếm số giường đang sử dụng TRONG KHOẢNG THỜI GIAN (dựa vào lịch sử phan_giuong)
        $sql_dang_dung = "
            SELECT COUNT(DISTINCT pg.MaGiuong)
            FROM phan_giuong pg
            JOIN giuong g ON pg.MaGiuong = g.MaGiuong
            JOIN phong p ON g.MaPhong = p.MaPhong
            WHERE p.MaKhoa = ?
              AND pg.ThoiGianNhanGiuong <= ?
              AND (pg.ThoiGianTraGiuong >= ? OR pg.ThoiGianTraGiuong IS NULL)
        ";
        $stmt = $pdo->prepare($sql_dang_dung);
        $stmt->execute([$ma_khoa, $time_end, $time_start]);
        $dang_dung = intval($stmt->fetchColumn());

        // Giường trống tại thời điểm lọc
        $giuong_trong = max(0, $tong_giuong - $dang_dung);

        // Số bệnh nhân chờ vào (chỉ chính xác cho ngày hiện tại)
        if (!$is_history) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND TrangThai = 'CHO_PHAN_GIUONG'");
            $stmt->execute([$ma_khoa]);
            $cho_vao = intval($stmt->fetchColumn());
        } else {
            $cho_vao = 0; // Không thể thống kê chính xác số chờ trong quá khứ
        }

        $stmt = $pdo->prepare("SELECT t.TenTang FROM phong p 
                               LEFT JOIN tang t ON p.MaTang = t.MaTang 
                               WHERE p.MaKhoa = ? LIMIT 1");
        $stmt->execute([$ma_khoa]);
        $ten_tang = $stmt->fetchColumn() ?: 'Chưa xác định';

        $cong_suat = $tong_giuong > 0 ? round(($dang_dung / $tong_giuong) * 100) : 0;
        $level = getWarningLevel($cong_suat);

        if ($level == 'danger') $so_khoa_danger++;
        elseif ($level == 'warning') $so_khoa_warning++;
        elseif ($level == 'note') $so_khoa_note++;
        else $so_khoa_safe++;

        $ds_khoa[] = [
            'MaKhoa' => $ma_khoa,
            'TenKhoa' => $k['TenKhoa'],
            'TenTang' => $ten_tang,
            'TongGiuong' => $tong_giuong,
            'DangDung' => $dang_dung,
            'GiuongTrong' => $giuong_trong,
            'ChoVao' => $cho_vao,
            'CongSuat' => $cong_suat,
            'Level' => $level
        ];

        $tong_giuong_all += $tong_giuong;
        $tong_dang_dung_all += $dang_dung;
        $tong_cho_vao_all += $cho_vao;
    }

    usort($ds_khoa, function($a, $b) { return $b['CongSuat'] <=> $a['CongSuat']; });

    $tong_giuong_trong_all = $tong_giuong_all - $tong_dang_dung_all;
    $cong_suat_all = $tong_giuong_all > 0 ? round(($tong_dang_dung_all / $tong_giuong_all) * 100, 1) : 0;

    $ds_canh_bao = array_filter($ds_khoa, function($k) {
        return $k['Level'] == 'danger' || $k['Level'] == 'warning';
    });
    $so_khoa_canh_bao = count($ds_canh_bao);

    $khoa_nguy_hiem_nhat = !empty($ds_khoa) ? $ds_khoa[0] : null;

    $ds_khoa_by_empty = $ds_khoa;
    usort($ds_khoa_by_empty, function($a, $b) { return $b['GiuongTrong'] <=> $a['GiuongTrong']; });
    $khoa_nhieu_trong = !empty($ds_khoa_by_empty) ? $ds_khoa_by_empty[0] : null;

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// Định dạng chuỗi hiển thị khoảng thời gian
$chuoi_thoi_gian = date('d/m/Y', strtotime($tu_ngay));
if ($tu_ngay !== $den_ngay) {
    $chuoi_thoi_gian .= ' - ' . date('d/m/Y', strtotime($den_ngay));
}

// ==================== XỬ LÝ XUẤT EXCEL ====================
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (ob_get_level()) ob_end_clean();

    $filename = 'CanhBaoQuaTaiGiuong_' . $tu_ngay . '_den_' . $den_ngay . '_' . date('His') . '.xls';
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
    <x:Name>CanhBaoQuaTai</x:Name>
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
  table { border-collapse: collapse; font-family: 'Times New Roman', Times, serif; font-size: 12pt; }
  td, th { padding: 6px 8px; vertical-align: middle; font-family: 'Times New Roman', Times, serif; }
  
  .hospital { font-size: 13pt; font-weight: bold; color: #005A9E; text-align: center; background: #F5F8FC; height: 30px; }
  .hospital-sub { font-size: 11.5pt; font-style: italic; color: #555; text-align: center; background: #F8FBFF; height: 24px; }
  .title-main { font-size: 16pt; font-weight: bold; color: #FFF; background: #C42B1C; text-align: center; height: 40px; }
  .title-sub { font-size: 12pt; font-style: italic; color: #333; background: #FDE7E5; text-align: center; height: 28px; }
  .title-info { font-size: 11pt; color: #555; background: #F5F8FC; text-align: center; height: 24px; }
  .section-header { font-size: 13pt; font-weight: bold; color: #FFF; background: #0078D4; text-align: left; height: 32px; padding-left: 12px; border: 1px solid #005A9E; }
  .th { font-size: 12pt; font-weight: bold; color: #FFF; background: #2E75B6; text-align: center; height: 36px; border: 1px solid #1F4E79; white-space: nowrap; }
  .th-left { text-align: left; padding-left: 10px; }
  .td { font-size: 12pt; color: #1B1B1B; background: #FFF; border: 1px solid #D0D7E2; height: 26px; }
  .td-stt { text-align: center; background: #F5F8FC; font-weight: 600; color: #005A9E; width: 44px; }
  .td-center { text-align: center; }
  .td-num { text-align: center; }
  .td-dept { text-align: left; padding-left: 10px; font-weight: 600; color: #005A9E; }
  .row-even .td { background: #F9FBFD; }
  .row-even .td-stt { background: #EDF4FB; }
  .total-row .td { background: #FFF2CC !important; font-weight: bold; color: #7A5107; border: 1px solid #BF9000; height: 30px; }
  .lv-danger  { background: #FCE4E4 !important; color: #A8231A; font-weight: bold; text-align: center; }
  .lv-warning { background: #FFF2CC !important; color: #7A5107; font-weight: bold; text-align: center; }
  .lv-note    { background: #DDEBF7 !important; color: #1F4E79; font-weight: bold; text-align: center; }
  .lv-safe    { background: #C6EFCE !important; color: #006100; font-weight: bold; text-align: center; }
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
    <col width="50"><col width="240"><col width="110"><col width="100">
    <col width="100"><col width="90"><col width="120"><col width="130">
  </colgroup>

  <tr>
    <td colspan="8" class="hospital"><?php echo htmlspecialchars($ten_benh_vien); ?></td>
  </tr>
  <?php if ($dia_chi_bv !== ''): ?>
  <tr>
    <td colspan="8" class="hospital-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></td>
  </tr>
  <?php endif; ?>

  <tr><td colspan="8" class="title-main">CẢNH BÁO QUÁ TẢI GIƯỜNG</td></tr>
  <tr><td colspan="8" class="title-sub">
    Thời gian: <strong><?php echo $chuoi_thoi_gian; ?></strong>
    · Toàn viện · <?php echo count($ds_khoa); ?> khoa
    · Ngưỡng: <?php echo $threshold_danger; ?>/<?php echo $threshold_warning; ?>/<?php echo $threshold_note; ?>%
  </td></tr>
  <tr><td colspan="8" class="title-info">
    Người lập: <b><?php echo htmlspecialchars($ho_ten_nv); ?></b> — Xuất lúc: <?php echo date('d/m/Y H:i'); ?>
  </td></tr>
  <tr><td colspan="8" class="spacer"></td></tr>

  <tr><td colspan="8" class="section-header">📊 I. TỔNG QUAN TOÀN VIỆN</td></tr>
  <tr><td colspan="3" class="stat-label">Tổng số giường</td><td colspan="5" class="stat-val blue"><?php echo $tong_giuong_all; ?></td></tr>
  <tr><td colspan="3" class="stat-label">Đang sử dụng</td><td colspan="5" class="stat-val"><?php echo $tong_dang_dung_all; ?> (<?php echo number_format($cong_suat_all, 1, ',', '.'); ?>%)</td></tr>
  <tr><td colspan="3" class="stat-label">Giường trống</td><td colspan="5" class="stat-val green"><?php echo $tong_giuong_trong_all; ?></td></tr>
  <?php if (!$is_history): ?>
  <tr><td colspan="3" class="stat-label">Bệnh nhân chờ vào</td><td colspan="5" class="stat-val red"><?php echo $tong_cho_vao_all; ?></td></tr>
  <?php endif; ?>
  <tr><td colspan="3" class="stat-label">Khoa có cảnh báo</td><td colspan="5" class="stat-val red">
    <?php echo $so_khoa_canh_bao; ?> / <?php echo count($ds_khoa); ?>
    (<?php echo $so_khoa_danger; ?> nguy hiểm · <?php echo $so_khoa_warning; ?> cảnh báo)
  </td></tr>
  <tr><td colspan="8" class="spacer"></td></tr>

  <tr><td colspan="8" class="section-header">📋 II. CHI TIẾT TÌNH TRẠNG THEO KHOA</td></tr>
  <tr>
    <th class="th">STT</th>
    <th class="th th-left">Khoa</th>
    <th class="th">Tổng<br>giường</th>
    <th class="th">Đang<br>dùng</th>
    <th class="th">Còn<br>trống</th>
    <th class="th">Chờ<br>vào</th>
    <th class="th">Công suất<br>(%)</th>
    <th class="th">Mức độ</th>
  </tr>
  <?php $stt = 1; foreach ($ds_khoa as $k):
      $lv = $k['Level'];
      $row_class = ($stt % 2 === 0) ? 'row-even' : '';
      $lv_class = 'lv-' . $lv;
  ?>
  <tr class="<?php echo $row_class; ?>">
    <td class="td td-stt"><?php echo $stt++; ?></td>
    <td class="td td-dept"><?php echo htmlspecialchars($k['TenKhoa']); ?></td>
    <td class="td td-num"><?php echo $k['TongGiuong']; ?></td>
    <td class="td td-num"><?php echo $k['DangDung']; ?></td>
    <td class="td td-num" style="color:<?php echo $k['GiuongTrong'] == 0 ? '#C42B1C' : '#107C10'; ?>;font-weight:bold;"><?php echo $k['GiuongTrong']; ?></td>
    <td class="td td-num"><?php echo $k['ChoVao']; ?></td>
    <td class="td td-num" style="font-weight:bold;"><?php echo $k['CongSuat']; ?></td>
    <td class="td <?php echo $lv_class; ?>"><?php echo getLevelLabel($lv); ?></td>
  </tr>
  <?php endforeach; ?>
  <tr class="total-row">
    <td colspan="2" class="td" style="text-align:center;">TỔNG CỘNG TOÀN VIỆN</td>
    <td class="td td-num"><?php echo $tong_giuong_all; ?></td>
    <td class="td td-num"><?php echo $tong_dang_dung_all; ?></td>
    <td class="td td-num"><?php echo $tong_giuong_trong_all; ?></td>
    <td class="td td-num"><?php echo $tong_cho_vao_all; ?></td>
    <td class="td td-num"><?php echo number_format($cong_suat_all, 1, ',', '.'); ?></td>
    <td class="td td-center">—</td>
  </tr>

  <?php if (!empty($ds_canh_bao)): ?>
  <tr><td colspan="8" class="spacer"></td></tr>
  <tr><td colspan="8" class="section-header">⚠️ III. KHOA TRONG TÌNH TRẠNG CẢNH BÁO</td></tr>
  <tr>
    <th class="th">STT</th>
    <th class="th th-left">Khoa</th>
    <th class="th">Công suất<br>(%)</th>
    <th class="th">Giường<br>trống</th>
    <th class="th">Chờ<br>vào</th>
    <th class="th" colspan="3">Mức độ</th>
  </tr>
  <?php $i = 1; foreach ($ds_canh_bao as $k):
      $lv_class = 'lv-' . $k['Level'];
  ?>
  <tr>
    <td class="td td-stt"><?php echo $i++; ?></td>
    <td class="td td-dept"><?php echo htmlspecialchars($k['TenKhoa']); ?></td>
    <td class="td td-num" style="font-weight:bold;"><?php echo $k['CongSuat']; ?></td>
    <td class="td td-num"><?php echo $k['GiuongTrong']; ?></td>
    <td class="td td-num"><?php echo $k['ChoVao']; ?></td>
    <td class="td <?php echo $lv_class; ?>" colspan="3"><?php echo getLevelLabel($k['Level']); ?></td>
  </tr>
  <?php endforeach; ?>
  <?php endif; ?>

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

// ==================== XỬ LÝ IN BÁO CÁO / XUẤT PDF ====================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if (ob_get_level()) ob_end_clean();

    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Cảnh báo quá tải giường — In/PDF</title>
<style>
  @page { size: A4 portrait; margin: 12mm 12mm; }
  * { box-sizing: border-box; }
  body { font-family: 'Times New Roman', Times, serif; font-size: 13px; color: #000; margin: 0; padding: 10px 15px; background: #fff; }
  .header { text-align: center; margin-bottom: 12px; }
  .hospital { font-size: 15px; font-weight: bold; text-transform: uppercase; }
  .hospital-sub { font-size: 13px; font-style: italic; margin-top: 2px; }
  .title { font-size: 20px; font-weight: bold; margin: 14px 0 6px; text-transform: uppercase; text-align: center; color: #A8231A; }
  .subtitle { font-size: 13px; font-style: italic; margin-bottom: 14px; text-align: center; }
  .section-title { font-size: 14px; font-weight: bold; color: #005a9e; margin: 16px 0 8px; padding: 6px 10px; background: #e8f3fc; border-left: 4px solid #0078d4; text-transform: uppercase; }
  .section-title:first-of-type { margin-top: 0; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-family: 'Times New Roman', Times, serif; }
  th, td { border: 1px solid #333; padding: 5px 6px; font-size: 12px; vertical-align: middle; font-family: 'Times New Roman', Times, serif; }
  th { background: #d9e8f5; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 11.5px; }
  td.center { text-align: center; }
  tr.total-row td { background: #f0f0f0; font-weight: bold; }
  .lv-danger  { background: #FCE4E4; color: #A8231A; font-weight: bold; }
  .lv-warning { background: #FFF2CC; color: #7A5107; font-weight: bold; }
  .lv-note    { background: #DDEBF7; color: #1F4E79; font-weight: bold; }
  .lv-safe    { background: #C6EFCE; color: #006100; font-weight: bold; }
  .summary-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 12px; }
  .summary-card { border: 1px solid #999; padding: 10px 12px; background: #f9f9f9; }
  .summary-card .lbl { font-size: 11.5px; color: #555; margin-bottom: 4px; }
  .summary-card .val { font-size: 18px; font-weight: bold; }
  .val.blue { color: #0078d4; } .val.green { color: #107c10; }
  .val.red { color: #c42b1c; } .val.gray { color: #333; }
  .alert-banner-print { padding: 10px 14px; margin-bottom: 12px; background: #FCE4E4; border: 1px solid #C42B1C; border-left: 4px solid #C42B1C; color: #A8231A; font-size: 12.5px; line-height: 1.5; }
  .alert-banner-print strong { color: #8b1a12; }
  .footer { margin-top: 24px; display: flex; justify-content: space-between; font-size: 13px; }
  .sign-area { text-align: center; min-width: 220px; }
  .sign-area .role { font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }
  .sign-area .hint { font-style: italic; color: #666; font-size: 11.5px; }
  .sign-area .space { height: 70px; }
  .toolbar-print { position: fixed; top: 16px; right: 16px; background: #fff; border: 1px solid #ccc; border-radius: 8px; padding: 10px 14px; box-shadow: 0 4px 16px rgba(0,0,0,.15); z-index: 9999; font-family: Arial, sans-serif; }
  .toolbar-print button { padding: 8px 14px; margin-right: 6px; border: 0; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; color: #fff; background: #C42B1C; }
  .toolbar-print button.secondary { background: #6b7280; }
  .toolbar-print .hint-text { display: block; margin-top: 6px; font-size: 11.5px; color: #555; font-style: italic; }
  @media print { .toolbar-print { display: none !important; } body { padding: 0; } .summary-cards { page-break-inside: avoid; } table { page-break-inside: auto; } tr { page-break-inside: avoid; } }
</style>
</head>
<body>

<div class="toolbar-print">
  <button onclick="window.print();">🖨️ In / Lưu PDF</button>
  <button class="secondary" onclick="window.close();">✕ Đóng</button>
  <span class="hint-text">Chọn <strong>"Save as PDF"</strong> trong hộp thoại in.</span>
</div>

<div class="header">
  <div class="hospital"><?php echo htmlspecialchars($ten_benh_vien); ?></div>
  <?php if ($dia_chi_bv !== ''): ?>
    <div class="hospital-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></div>
  <?php endif; ?>
  <div class="hospital-sub">Hệ thống Quản lý Giường bệnh</div>
</div>

<div class="title">⚠️ Cảnh báo quá tải giường</div>
<div class="subtitle">
  Thời gian: <strong><?php echo $chuoi_thoi_gian; ?></strong>
  — Toàn viện — <?php echo count($ds_khoa); ?> khoa
  — Ngưỡng cảnh báo: <?php echo $threshold_danger; ?>/<?php echo $threshold_warning; ?>/<?php echo $threshold_note; ?>%
</div>

<?php if ($so_khoa_canh_bao > 0): ?>
<div class="alert-banner-print">
  <strong>⚠️ CẢNH BÁO:</strong> Có <strong><?php echo $so_khoa_canh_bao; ?></strong> khoa đang trong tình trạng cảnh báo
  (<strong><?php echo $so_khoa_danger; ?></strong> nguy hiểm · <strong><?php echo $so_khoa_warning; ?></strong> cảnh báo).
  Cần có phương án điều phối bệnh nhân kịp thời.
</div>
<?php endif; ?>

<div class="section-title">I. Tổng quan toàn viện</div>
<div class="summary-cards">
  <div class="summary-card"><div class="lbl">Tổng số giường</div><div class="val blue"><?php echo $tong_giuong_all; ?></div></div>
  <div class="summary-card"><div class="lbl">Đang sử dụng</div><div class="val gray"><?php echo $tong_dang_dung_all; ?> <span style="font-size:12px;">(<?php echo number_format($cong_suat_all, 1, ',', '.'); ?>%)</span></div></div>
  <div class="summary-card"><div class="lbl">Giường trống</div><div class="val green"><?php echo $tong_giuong_trong_all; ?></div></div>
  <div class="summary-card"><div class="lbl">Bệnh nhân chờ vào</div><div class="val red"><?php echo $tong_cho_vao_all; ?></div></div>
  <div class="summary-card"><div class="lbl">Khoa nguy hiểm</div><div class="val red"><?php echo $so_khoa_danger; ?></div></div>
  <div class="summary-card"><div class="lbl">Khoa cảnh báo</div><div class="val gray"><?php echo $so_khoa_warning; ?></div></div>
</div>

<div class="section-title">II. Chi tiết tình trạng theo khoa</div>
<table>
  <thead>
    <tr>
      <th style="width:40px;">STT</th>
      <th>Khoa</th>
      <th style="width:80px;">Tổng giường</th>
      <th style="width:80px;">Đang dùng</th>
      <th style="width:80px;">Còn trống</th>
      <th style="width:70px;">Chờ vào</th>
      <th style="width:90px;">Công suất (%)</th>
      <th style="width:110px;">Mức độ</th>
    </tr>
  </thead>
  <tbody>
    <?php $stt = 1; foreach ($ds_khoa as $k):
        $lv = $k['Level']; $lv_class = 'lv-' . $lv;
    ?>
    <tr>
      <td class="center"><?php echo $stt++; ?></td>
      <td><?php echo htmlspecialchars($k['TenKhoa']); ?></td>
      <td class="center"><?php echo $k['TongGiuong']; ?></td>
      <td class="center"><?php echo $k['DangDung']; ?></td>
      <td class="center" style="color:<?php echo $k['GiuongTrong'] == 0 ? '#C42B1C' : '#107C10'; ?>;font-weight:bold;"><?php echo $k['GiuongTrong']; ?></td>
      <td class="center"><?php echo $k['ChoVao']; ?></td>
      <td class="center" style="font-weight:bold;"><?php echo $k['CongSuat']; ?></td>
      <td class="center <?php echo $lv_class; ?>"><?php echo getLevelLabel($lv); ?></td>
    </tr>
    <?php endforeach; ?>
    <tr class="total-row">
      <td colspan="2" class="center">TỔNG CỘNG</td>
      <td class="center"><?php echo $tong_giuong_all; ?></td>
      <td class="center"><?php echo $tong_dang_dung_all; ?></td>
      <td class="center"><?php echo $tong_giuong_trong_all; ?></td>
      <td class="center"><?php echo $tong_cho_vao_all; ?></td>
      <td class="center"><?php echo number_format($cong_suat_all, 1, ',', '.'); ?></td>
      <td class="center">—</td>
    </tr>
  </tbody>
</table>

<?php if (!empty($ds_canh_bao)): ?>
<div class="section-title">III. Khoa trong tình trạng cảnh báo</div>
<table>
  <thead>
    <tr>
      <th style="width:40px;">STT</th>
      <th>Khoa</th>
      <th style="width:90px;">Công suất (%)</th>
      <th style="width:90px;">Giường trống</th>
      <th style="width:80px;">Chờ vào</th>
      <th style="width:110px;">Mức độ</th>
    </tr>
  </thead>
  <tbody>
    <?php $i = 1; foreach ($ds_canh_bao as $k):
        $lv_class = 'lv-' . $k['Level'];
    ?>
    <tr>
      <td class="center"><?php echo $i++; ?></td>
      <td><?php echo htmlspecialchars($k['TenKhoa']); ?></td>
      <td class="center" style="font-weight:bold;"><?php echo $k['CongSuat']; ?></td>
      <td class="center"><?php echo $k['GiuongTrong']; ?></td>
      <td class="center"><?php echo $k['ChoVao']; ?></td>
      <td class="center <?php echo $lv_class; ?>"><?php echo getLevelLabel($k['Level']); ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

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
<title>Cảnh báo quá tải giường — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/canhBaoQuaTaiGiuong.css">
<script src="../js/menu-loader.js" defer></script>

<style>
/* Bổ sung CSS cho thanh lọc khoảng thời gian */
.date-filter-bar {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #fff;
  padding: 10px 16px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  margin-bottom: 16px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  flex-wrap: wrap;
}
.date-filter-bar label {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  margin: 0;
}
.date-filter-bar input[type="date"] {
  padding: 6px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-family: inherit;
  font-size: 13px;
  color: #1b1b1b;
  outline: none;
}
.date-filter-bar input[type="date"]:focus {
  border-color: #0078d4;
  box-shadow: 0 0 0 3px rgba(0,120,212,.15);
}
.date-filter-bar button {
  padding: 6px 16px;
  background: #0078d4;
  color: #fff;
  border: 0;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
}
.date-filter-bar button:hover {
  background: #0067c0;
}
.date-filter-bar .history-badge {
  margin-left: auto;
  font-size: 12px;
  color: #b45309;
  background: #fef3c7;
  padding: 4px 10px;
  border-radius: 6px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 6px;
}

/* Modal khung chính — căn giữa, không bị SVG phình */
dialog#thresholdModal {
  position: fixed !important;
  top: 50% !important;
  left: 50% !important;
  transform: translate(-50%, -50%) !important;
  margin: 0 !important;
  padding: 0 !important;
  width: 560px !important;
  max-width: 94vw !important;
  max-height: 90vh !important;
  background: #fff !important;
  border: 0 !important;
  border-radius: 14px !important;
  box-shadow: 0 20px 60px rgba(0,0,0,.30) !important;
  overflow: hidden !important;
  z-index: 99999 !important;
  color: #1b1b1b !important;
  font-family: 'Segoe UI', Arial, sans-serif !important;
}
dialog#thresholdModal::backdrop {
  background: rgba(15,23,42,.55) !important;
  backdrop-filter: blur(3px) !important;
}

dialog#thresholdModal svg {
  width: 18px !important;
  height: 18px !important;
  max-width: 18px !important;
  max-height: 18px !important;
  min-width: 0 !important;
  min-height: 0 !important;
  flex: 0 0 18px !important;
  display: inline-block !important;
  vertical-align: middle !important;
}
dialog#thresholdModal .threshold-icon svg {
  width: 18px !important;
  height: 18px !important;
  stroke: #fff !important;
}
dialog#thresholdModal .threshold-close svg,
dialog#thresholdModal .btn-threshold-primary svg,
dialog#thresholdModal .btn-threshold-secondary svg {
  width: 14px !important;
  height: 14px !important;
}

dialog#thresholdModal *,
dialog#thresholdModal *::before,
dialog#thresholdModal *::after {
  box-sizing: border-box !important;
}

dialog#thresholdModal form {
  display: flex !important;
  flex-direction: column !important;
  max-height: 90vh !important;
  margin: 0 !important;
  padding: 0 !important;
}

dialog#thresholdModal .threshold-head {
  padding: 18px 22px !important;
  background: linear-gradient(135deg, #e8f3fc, #dceafa) !important;
  border-bottom: 1px solid #cfe0f0 !important;
  display: flex !important;
  justify-content: space-between !important;
  align-items: flex-start !important;
  gap: 12px !important;
}
dialog#thresholdModal .threshold-head h3 {
  margin: 0 0 4px !important;
  font-size: 16px !important;
  font-weight: 700 !important;
  color: #005a9e !important;
}
dialog#thresholdModal .threshold-head p {
  margin: 0 !important;
  font-size: 12.5px !important;
  color: #555 !important;
}
dialog#thresholdModal .threshold-close {
  width: 32px !important;
  height: 32px !important;
  border: 0 !important;
  background: #fff !important;
  border-radius: 8px !important;
  cursor: pointer !important;
  color: #6b7280 !important;
  display: grid !important;
  place-items: center !important;
  box-shadow: 0 1px 3px rgba(0,0,0,.08) !important;
  flex-shrink: 0 !important;
  font-size: 14px !important;
  font-family: inherit !important;
  padding: 0 !important;
}
dialog#thresholdModal .threshold-close:hover {
  background: #fde7e5 !important;
  color: #a8231a !important;
}

dialog#thresholdModal .threshold-body {
  padding: 18px 22px !important;
  overflow-y: auto !important;
  flex: 1 !important;
  display: flex !important;
  flex-direction: column !important;
  gap: 14px !important;
}

dialog#thresholdModal .threshold-field {
  display: flex !important;
  align-items: center !important;
  justify-content: space-between !important;
  gap: 14px !important;
  padding: 14px 16px !important;
  border-radius: 10px !important;
  border: 1.5px solid #e5e7eb !important;
  background: #fff !important;
}
dialog#thresholdModal .threshold-field.danger  { border-left: 4px solid #c42b1c !important; }
dialog#thresholdModal .threshold-field.warning { border-left: 4px solid #f2a900 !important; }
dialog#thresholdModal .threshold-field.note    { border-left: 4px solid #0078d4 !important; }

dialog#thresholdModal .threshold-field > label {
  display: flex !important;
  align-items: center !important;
  gap: 12px !important;
  cursor: pointer !important;
  flex: 1 !important;
  min-width: 0 !important;
  margin: 0 !important;
}
dialog#thresholdModal .threshold-field > label > span:last-child {
  display: flex !important;
  flex-direction: column !important;
  gap: 2px !important;
  min-width: 0 !important;
}
dialog#thresholdModal .threshold-field > label strong {
  font-size: 13.5px !important;
  font-weight: 700 !important;
  color: #1b1b1b !important;
  display: block !important;
}
dialog#thresholdModal .threshold-field > label em {
  font-size: 11.5px !important;
  color: #6b7280 !important;
  font-style: normal !important;
  line-height: 1.4 !important;
  display: block !important;
}

dialog#thresholdModal .threshold-icon {
  width: 36px !important;
  height: 36px !important;
  border-radius: 9px !important;
  display: grid !important;
  place-items: center !important;
  flex: 0 0 36px !important;
}
dialog#thresholdModal .threshold-icon.danger  { background: #c42b1c !important; }
dialog#thresholdModal .threshold-icon.warning { background: #f2a900 !important; }
dialog#thresholdModal .threshold-icon.note    { background: #0078d4 !important; }

dialog#thresholdModal .threshold-input {
  position: relative !important;
  display: flex !important;
  align-items: center !important;
  flex-shrink: 0 !important;
}
dialog#thresholdModal .threshold-input input {
  width: 90px !important;
  padding: 8px 32px 8px 12px !important;
  border: 1px solid #d1d5db !important;
  border-radius: 8px !important;
  font-size: 16px !important;
  font-weight: 700 !important;
  color: #1b1b1b !important;
  text-align: right !important;
  font-family: inherit !important;
}
dialog#thresholdModal .threshold-input input:focus {
  outline: none !important;
  border-color: #0078d4 !important;
  box-shadow: 0 0 0 3px rgba(0,120,212,.15) !important;
}
dialog#thresholdModal .threshold-input span {
  position: absolute !important;
  right: 12px !important;
  font-size: 13px !important;
  color: #6b7280 !important;
  font-weight: 600 !important;
  pointer-events: none !important;
}

dialog#thresholdModal .threshold-hint {
  padding: 10px 14px !important;
  border-radius: 8px !important;
  background: #f0f7ff !important;
  border: 1px solid #cfe4f7 !important;
  font-size: 12px !important;
  color: #005a9e !important;
  line-height: 1.5 !important;
}
dialog#thresholdModal .threshold-hint strong { color: #0067c0 !important; }

dialog#thresholdModal .threshold-foot {
  padding: 14px 22px !important;
  background: #fafbfc !important;
  border-top: 1px solid #f0f1f4 !important;
  display: flex !important;
  justify-content: space-between !important;
  align-items: center !important;
  gap: 10px !important;
  flex-wrap: wrap !important;
}
dialog#thresholdModal .threshold-actions {
  display: flex !important;
  gap: 8px !important;
  margin-left: auto !important;
}

dialog#thresholdModal .btn-threshold-secondary,
dialog#thresholdModal .btn-threshold-primary {
  padding: 9px 18px !important;
  border-radius: 8px !important;
  font-family: inherit !important;
  font-size: 13px !important;
  font-weight: 600 !important;
  cursor: pointer !important;
  display: inline-flex !important;
  align-items: center !important;
  gap: 6px !important;
  text-decoration: none !important;
  border: 1px solid transparent !important;
}
dialog#thresholdModal .btn-threshold-secondary {
  background: #fff !important;
  color: #374151 !important;
  border-color: #d1d5db !important;
}
dialog#thresholdModal .btn-threshold-secondary:hover {
  background: #f3f4f6 !important;
  border-color: #9ca3af !important;
}
dialog#thresholdModal .btn-threshold-primary {
  background: linear-gradient(135deg, #0078d4, #0067c0) !important;
  color: #fff !important;
  box-shadow: 0 3px 10px rgba(0, 120, 212, 0.25) !important;
}
dialog#thresholdModal .btn-threshold-primary:hover {
  background: linear-gradient(135deg, #0067c0, #005a9e) !important;
  box-shadow: 0 5px 14px rgba(0, 120, 212, 0.35) !important;
}

@media (max-width: 600px) {
  dialog#thresholdModal .threshold-field { flex-direction: column !important; align-items: stretch !important; gap: 10px !important; }
  dialog#thresholdModal .threshold-input { align-self: flex-end !important; }
  dialog#thresholdModal .threshold-foot { flex-direction: column !important; }
  dialog#thresholdModal .threshold-actions { width: 100% !important; }
  dialog#thresholdModal .threshold-actions button { flex: 1 !important; justify-content: center !important; }
}
</style>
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
    <button class="tbtn tbtn-primary" id="btn-refresh">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
      </svg>
      Cập nhật ngay
    </button>
    <button class="tbtn" id="btn-threshold">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
      </svg>
      Cài đặt ngưỡng
    </button>
    <div class="tsep"></div>
    <!-- Thêm tham số khoảng ngày vào link xuất file -->
    <a class="tbtn" href="?export=excel&tu_ngay=<?php echo $tu_ngay; ?>&den_ngay=<?php echo $den_ngay; ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
      </svg>
      Xuất Excel
    </a>
    <a class="tbtn" href="?export=pdf&tu_ngay=<?php echo $tu_ngay; ?>&den_ngay=<?php echo $den_ngay; ?>" target="_blank">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>
      </svg>
      In báo cáo
    </a>
  </div>

  <div class="content">
    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Mức độ cảnh báo</div>
        <ul class="tree level-tree">
          <li class="active"><span class="level-dot level-all"></span><span>Tất cả</span><span class="count"><?php echo count($ds_khoa); ?></span></li>
          <li><span class="level-dot level-danger"></span><span>Nguy hiểm</span><span class="count"><?php echo $so_khoa_danger; ?></span></li>
          <li><span class="level-dot level-warning"></span><span>Cảnh báo</span><span class="count"><?php echo $so_khoa_warning; ?></span></li>
          <li><span class="level-dot level-note"></span><span>Chú ý</span><span class="count"><?php echo $so_khoa_note; ?></span></li>
          <li><span class="level-dot level-safe"></span><span>Bình thường</span><span class="count"><?php echo $so_khoa_safe; ?></span></li>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree">
          <?php foreach ($ds_khoa as $k): ?>
            <li>
              <span><?php echo htmlspecialchars($k['TenKhoa']); ?></span>
              <span class="count <?php echo $k['Level'] == 'danger' || $k['Level'] == 'warning' ? 'warn' : ''; ?>"><?php echo $k['TongGiuong']; ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Ngưỡng cảnh báo hiện tại</div>
        <div class="legend-item"><span class="level-dot level-danger"></span><span>≥ <?php echo $threshold_danger; ?>% — Nguy hiểm</span></div>
        <div class="legend-item"><span class="level-dot level-warning"></span><span>≥ <?php echo $threshold_warning; ?>% — Cảnh báo</span></div>
        <div class="legend-item"><span class="level-dot level-note"></span><span>≥ <?php echo $threshold_note; ?>% — Chú ý</span></div>
        <div class="legend-item"><span class="level-dot level-safe"></span><span>&lt; <?php echo $threshold_note; ?>% — Bình thường</span></div>
      </div>
    </aside>

    <main class="main">
      <div class="page-head">
        <div>
          <div class="page-title">Cảnh báo quá tải giường</div>
          <div class="page-subtitle">Toàn viện · Cập nhật lúc <strong><?php echo date('H:i, d/m/Y'); ?></strong> · Tự động làm mới mỗi <strong>5 phút</strong></div>
        </div>
        <div class="head-tools">
          <button class="icon-action" title="Xem hướng dẫn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </button>
          <button class="icon-action" title="Lịch sử cảnh báo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </button>
          <button class="icon-action" title="Cài đặt ngưỡng" id="btn-threshold-2">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          </button>
        </div>
      </div>

      <!-- THÊM THANH LỌC KHOẢNG THỜI GIAN -->
      <form method="GET" class="date-filter-bar">
        <label for="tu_ngay">📅 Từ ngày:</label>
        <input type="date" id="tu_ngay" name="tu_ngay" value="<?php echo $tu_ngay; ?>" max="<?php echo date('Y-m-d'); ?>">
        
        <label for="den_ngay" style="margin-left: 8px;">Đến ngày:</label>
        <input type="date" id="den_ngay" name="den_ngay" value="<?php echo $den_ngay; ?>" max="<?php echo date('Y-m-d'); ?>">
        
        <button type="submit">Lọc dữ liệu</button>
        
        <?php if ($is_history): ?>
          <div class="history-badge">
            ⏳ Đang xem: <?php echo $chuoi_thoi_gian; ?>
            <a href="canhBaoQuaTaiGiuong.php" style="margin-left: 8px; color: #b45309; text-decoration: underline;">Về hôm nay</a>
          </div>
        <?php endif; ?>
      </form>

      <?php if (isset($_GET['saved'])): ?>
        <div style="margin-bottom:16px;padding:12px 16px;font-size:13px;border-radius:6px;color:#0b6a0b;background:#e3f4e3;border:1px solid #c8e6c8;">
          ✅ Đã lưu cài đặt ngưỡng cảnh báo thành công.
        </div>
      <?php endif; ?>

      <?php if ($so_khoa_canh_bao > 0): 
          $ten_canh_bao = [];
          foreach (array_slice($ds_canh_bao, 0, 2) as $cb) {
              $ten_canh_bao[] = $cb['TenKhoa'] . ' (' . $cb['CongSuat'] . '%)';
          }
      ?>
      <div class="alert-banner danger">
        <div class="banner-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
          </svg>
        </div>
        <div class="banner-content">
          <div class="banner-title">⚠️ Cảnh báo: <?php echo $so_khoa_canh_bao; ?> khoa đang trong tình trạng <?php echo $so_khoa_danger > 0 ? 'nguy hiểm' : 'cảnh báo'; ?></div>
          <div class="banner-desc">
            <?php echo implode(' và ', $ten_canh_bao); ?> đã vượt ngưỡng cảnh báo. Cần có phương án điều phối bệnh nhân kịp thời.
          </div>
        </div>
        <button class="banner-action">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
          Xem chi tiết
        </button>
      </div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng số giường</div>
            <div class="val"><?php echo $tong_giuong_all; ?></div>
            <div class="sub">Toàn viện · <?php echo count($ds_khoa); ?> khoa</div>
          </div>
        </div>
        <div class="stat used">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Đang sử dụng</div>
            <div class="val"><?php echo $tong_dang_dung_all; ?></div>
            <div class="sub">Chiếm <?php echo number_format($cong_suat_all, 1, ',', '.'); ?>% công suất</div>
          </div>
        </div>
        <div class="stat available">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Giường trống</div>
            <div class="val"><?php echo $tong_giuong_trong_all; ?></div>
            <div class="sub">Sẵn sàng tiếp nhận</div>
          </div>
        </div>
        <div class="stat danger">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Khoa có cảnh báo</div>
            <div class="val"><?php echo $so_khoa_canh_bao; ?>/<?php echo count($ds_khoa); ?></div>
            <div class="sub"><span class="danger-text"><?php echo $so_khoa_danger; ?> nguy hiểm</span> · <span class="warning-text"><?php echo $so_khoa_warning; ?> cảnh báo</span></div>
          </div>
        </div>
      </div>

      <div class="warning-cards">
        <?php 
        $warning_cards = array_filter($ds_khoa, function($k) {
            return in_array($k['Level'], ['danger', 'warning', 'note']);
        });
        if (empty($warning_cards)): ?>
            <p style="padding: 20px; text-align: center; color: #666;">Tất cả các khoa đều ở mức bình thường trong khoảng thời gian <?php echo $chuoi_thoi_gian; ?>.</p>
        <?php else: ?>
            <?php foreach ($warning_cards as $k): 
                $level = $k['Level'];
                $level_label = getLevelLabel($level);
                $level_desc = getLevelDescription($level);
                $occ = min(100, $k['CongSuat']);
                $has_pulse = ($level == 'danger');
                $warning_msg = '';
                if ($level == 'danger') {
                    $warning_msg = 'Chỉ còn <strong>' . $k['GiuongTrong'] . ' giường trống</strong>. Cần điều phối bệnh nhân ngay hoặc chuyển khoa.';
                } elseif ($level == 'warning') {
                    if ($k['ChoVao'] > 0) {
                        $warning_msg = 'Còn <strong>' . $k['GiuongTrong'] . ' giường trống</strong> nhưng có <strong>' . $k['ChoVao'] . ' bệnh nhân chờ</strong>. Nguy cơ quá tải trong vài giờ tới.';
                    } else {
                        $warning_msg = 'Còn <strong>' . $k['GiuongTrong'] . ' giường trống</strong>. Cần theo dõi sát trong vài giờ tới.';
                    }
                } elseif ($level == 'note') {
                    $warning_msg = 'Đang ở mức <strong>' . $k['CongSuat'] . '%</strong>. Theo dõi thêm trong 24h tới.';
                }
            ?>
            <div class="warning-card <?php echo $level; ?>">
              <div class="warning-card-header">
                <div class="dept-info">
                  <div class="dept-icon <?php echo $level; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                  </div>
                  <div class="dept-text">
                    <div class="dept-name"><?php echo htmlspecialchars($k['TenKhoa']); ?></div>
                    <div class="dept-meta"><?php echo htmlspecialchars($k['TenTang']); ?> · <?php echo $level_desc; ?></div>
                  </div>
                </div>
                <div class="warning-badge <?php echo $level; ?>">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <?php if ($level == 'danger' || $level == 'warning'): ?>
                      <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                      <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                    <?php elseif ($level == 'note'): ?>
                      <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    <?php else: ?>
                      <polyline points="20 6 9 17 4 12"/>
                    <?php endif; ?>
                  </svg>
                  <?php echo $level_label; ?>
                </div>
              </div>
              <div class="warning-card-body">
                <div class="occupancy-meter">
                  <div class="meter-info">
                    <span class="meter-label">Công suất sử dụng</span>
                    <span class="meter-value <?php echo $level; ?>"><?php echo $k['CongSuat']; ?>%</span>
                  </div>
                  <div class="meter-bar">
                    <div class="meter-fill <?php echo $level; ?>" style="width: <?php echo $occ; ?>%">
                      <?php if ($has_pulse): ?><div class="meter-pulse"></div><?php endif; ?>
                    </div>
                    <div class="meter-threshold threshold-90" style="left: <?php echo $threshold_danger; ?>%" title="Ngưỡng <?php echo $threshold_danger; ?>%"></div>
                    <div class="meter-threshold threshold-80" style="left: <?php echo $threshold_warning; ?>%" title="Ngưỡng <?php echo $threshold_warning; ?>%"></div>
                    <div class="meter-threshold threshold-70" style="left: <?php echo $threshold_note; ?>%" title="Ngưỡng <?php echo $threshold_note; ?>%"></div>
                  </div>
                  <div class="meter-legend">
                    <span>0%</span>
                    <span><?php echo $threshold_note; ?>%</span>
                    <span><?php echo $threshold_warning; ?>%</span>
                    <span><?php echo $threshold_danger; ?>%</span>
                    <span>100%</span>
                  </div>
                </div>
                <div class="bed-stats-grid">
                  <div class="bed-stat"><div class="bed-stat-value"><?php echo $k['TongGiuong']; ?></div><div class="bed-stat-label">Tổng giường</div></div>
                  <div class="bed-stat"><div class="bed-stat-value <?php echo $level; ?>"><?php echo $k['DangDung']; ?></div><div class="bed-stat-label">Đang dùng</div></div>
                  <div class="bed-stat"><div class="bed-stat-value safe"><?php echo $k['GiuongTrong']; ?></div><div class="bed-stat-label">Còn trống</div></div>
                  <div class="bed-stat"><div class="bed-stat-value <?php echo $k['ChoVao'] > 0 ? 'info' : 'warning'; ?>"><?php echo $k['ChoVao']; ?></div><div class="bed-stat-label">Chờ vào</div></div>
                </div>
                <div class="warning-msg <?php echo $level; ?>">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                  </svg>
                  <span><?php echo $warning_msg; ?></span>
                </div>
                <div class="warning-actions">
                  <?php if (($level == 'danger' || $level == 'warning') && !$is_history): ?>
                  <button class="btn-action <?php echo $level; ?>" onclick="window.location.href='chuyengiuong.php'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                    Điều phối
                  </button>
                  <?php endif; ?>
                  <button class="btn-action secondary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="3"/><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/></svg>
                    Chi tiết
                  </button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="table-panel">
        <div class="table-head">
          <h3>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
            Tổng hợp tình trạng giường toàn viện (<?php echo $chuoi_thoi_gian; ?>)
          </h3>
          <div class="head-tools">
            <button class="filter-mini active" data-filter="all">Tất cả</button>
            <button class="filter-mini" data-filter="danger">Nguy hiểm</button>
            <button class="filter-mini" data-filter="warning">Cảnh báo</button>
          </div>
        </div>
        <div class="table-body">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:280px">Khoa</th>
                <th style="text-align:center; width:110px;">Tổng giường</th>
                <th style="text-align:center; width:110px;">Đang dùng</th>
                <th style="text-align:center; width:100px;">Còn trống</th>
                <th style="text-align:center; width:90px;">Chờ vào</th>
                <th style="width:180px">Công suất</th>
                <th style="text-align:center; width:130px;">Mức độ</th>
                <th style="width:70px"></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ds_khoa as $k): 
                  $level = $k['Level'];
                  $level_label = getLevelLabel($level);
                  $occ = min(100, $k['CongSuat']);
              ?>
              <tr class="row-<?php echo $level; ?>" data-level="<?php echo $level; ?>">
                <td>
                  <div class="dept-cell">
                    <div class="dept-icon-sm <?php echo $level; ?>">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                    </div>
                    <div>
                      <div class="dept-name-cell"><?php echo htmlspecialchars($k['TenKhoa']); ?></div>
                      <div class="dept-floor"><?php echo htmlspecialchars($k['TenTang']); ?></div>
                    </div>
                  </div>
                </td>
                <td class="num-cell"><?php echo $k['TongGiuong']; ?></td>
                <td class="num-cell"><strong class="<?php echo $level; ?>-text"><?php echo $k['DangDung']; ?></strong></td>
                <td class="num-cell"><span class="badge-mini <?php echo $k['GiuongTrong'] == 0 ? 'danger' : ($k['GiuongTrong'] <= 2 ? 'warning' : 'safe'); ?>"><?php echo $k['GiuongTrong']; ?></span></td>
                <td class="num-cell"><?php echo $k['ChoVao'] > 0 ? '<span class="info-text">' . $k['ChoVao'] . '</span>' : '0'; ?></td>
                <td>
                  <div class="occ-cell">
                    <div class="occ-bar"><div class="occ-fill <?php echo $level; ?>" style="width: <?php echo $occ; ?>%"></div></div>
                    <span class="occ-val <?php echo $level; ?>"><?php echo $k['CongSuat']; ?>%</span>
                  </div>
                </td>
                <td><span class="level-badge <?php echo $level; ?>">● <?php echo ucfirst(mb_strtolower($level_label, 'UTF-8')); ?></span></td>
                <td><button class="row-action" title="Xem chi tiết">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/></svg>
                </button></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="total-row">
                <td><strong>Toàn viện</strong></td>
                <td class="num-cell"><strong><?php echo $tong_giuong_all; ?></strong></td>
                <td class="num-cell"><strong><?php echo $tong_dang_dung_all; ?></strong></td>
                <td class="num-cell"><strong><?php echo $tong_giuong_trong_all; ?></strong></td>
                <td class="num-cell"><strong><?php echo $tong_cho_vao_all; ?></strong></td>
                <td>
                  <div class="occ-cell">
                    <div class="occ-bar"><div class="occ-fill total" style="width: <?php echo $cong_suat_all; ?>%"></div></div>
                    <span class="occ-val total"><strong><?php echo number_format($cong_suat_all, 1, ',', '.'); ?>%</strong></span>
                  </div>
                </td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <div class="info-panels">
        <div class="info-panel">
          <div class="info-head">
            <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Lịch sử cảnh báo gần đây</h3>
            <button class="link-btn-sm">Xem tất cả</button>
          </div>
          <div class="info-body">
            <div class="alert-history">
              <?php 
              $history = [];
              $time_offset = 5;
              foreach (array_slice($ds_khoa, 0, 4) as $k) {
                  if ($k['Level'] == 'danger') {
                      $history[] = ['time' => date('H:i', strtotime('-' . $time_offset . ' minutes')), 'level' => 'danger', 'title' => $k['TenKhoa'] . ' đạt ' . $k['CongSuat'] . '% công suất', 'meta' => 'Vượt ngưỡng nguy hiểm (' . $threshold_danger . '%) — Cần điều phối ngay'];
                  } elseif ($k['Level'] == 'warning') {
                      $history[] = ['time' => date('H:i', strtotime('-' . $time_offset . ' minutes')), 'level' => 'warning', 'title' => $k['TenKhoa'] . ' đạt ' . $k['CongSuat'] . '% công suất', 'meta' => 'Vượt ngưỡng cảnh báo (' . $threshold_warning . '%)'];
                  } elseif ($k['Level'] == 'note') {
                      $history[] = ['time' => date('H:i', strtotime('-' . $time_offset . ' minutes')), 'level' => 'note', 'title' => $k['TenKhoa'] . ' đạt ' . $k['CongSuat'] . '% công suất', 'meta' => 'Đạt mức chú ý (' . $threshold_note . '-' . $threshold_warning . '%)'];
                  }
                  $time_offset += 45;
              }
              ?>
              <?php if (empty($history)): ?>
                  <p style="padding: 10px; color: #666;">Không có cảnh báo nào gần đây.</p>
              <?php else: ?>
                  <?php foreach ($history as $h): ?>
                  <div class="history-item <?php echo $h['level']; ?>">
                    <div class="history-time"><?php echo $h['time']; ?></div>
                    <div class="history-dot <?php echo $h['level']; ?>"></div>
                    <div class="history-content">
                      <div class="history-title"><?php echo htmlspecialchars($h['title']); ?></div>
                      <div class="history-meta"><?php echo htmlspecialchars($h['meta']); ?></div>
                    </div>
                  </div>
                  <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="info-panel">
          <div class="info-head">
            <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></svg> Gợi ý xử lý</h3>
          </div>
          <div class="info-body">
            <?php if ($khoa_nguy_hiem_nhat && $khoa_nguy_hiem_nhat['Level'] == 'danger'): ?>
            <div class="suggestion danger">
              <div class="suggestion-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg></div>
              <div class="suggestion-content">
                <div class="suggestion-title">Điều phối ngay khỏi <?php echo htmlspecialchars($khoa_nguy_hiem_nhat['TenKhoa']); ?></div>
                <div class="suggestion-desc">Công suất <?php echo $khoa_nguy_hiem_nhat['CongSuat']; ?>% — chỉ còn <?php echo $khoa_nguy_hiem_nhat['GiuongTrong']; ?> giường trống. Cần chuyển bệnh nhân ổn định sang khoa khác.</div>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($khoa_nhieu_trong && $khoa_nhieu_trong['GiuongTrong'] > 3): ?>
            <div class="suggestion success">
              <div class="suggestion-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
              <div class="suggestion-content">
                <div class="suggestion-title"><?php echo htmlspecialchars($khoa_nhieu_trong['TenKhoa']); ?> còn nhiều giường trống</div>
                <div class="suggestion-desc"><?php echo $khoa_nhieu_trong['GiuongTrong']; ?>/<?php echo $khoa_nhieu_trong['TongGiuong']; ?> giường trống — có thể tiếp nhận bệnh nhân từ khoa đang quá tải.</div>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($tong_cho_vao_all > 0): ?>
            <div class="suggestion warning">
              <div class="suggestion-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/></svg></div>
              <div class="suggestion-content">
                <div class="suggestion-title">Có <?php echo $tong_cho_vao_all; ?> bệnh nhân đang chờ giường</div>
                <div class="suggestion-desc">Cần ưu tiên gán giường cho bệnh nhân, đặc biệt là các ca cấp cứu.</div>
              </div>
            </div>
            <?php endif; ?>
            <div class="suggestion info">
              <div class="suggestion-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
              <div class="suggestion-content">
                <div class="suggestion-title">Tăng cường vệ sinh giường</div>
                <div class="suggestion-desc">Ưu tiên vệ sinh các giường vừa xuất viện trong vòng 30 phút để giải phóng công suất.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">
      Xem: <strong><?php echo $chuoi_thoi_gian; ?></strong> · 
      Toàn viện: <strong><?php echo number_format($cong_suat_all, 1, ',', '.'); ?>%</strong> · 
      Cảnh báo: <strong><?php echo $so_khoa_canh_bao; ?></strong> khoa · 
      Nguy hiểm: <strong><?php echo $so_khoa_danger; ?></strong> khoa
    </div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>

</div>

<!-- ============ MODAL CÀI ĐẶT NGƯỠNG ============ -->
<dialog id="thresholdModal" class="threshold-modal">
  <form method="POST" class="threshold-inner">
    <input type="hidden" name="save_thresholds" value="1">

    <div class="threshold-head">
      <div>
        <h3>⚙️ Cài đặt ngưỡng cảnh báo</h3>
        <p>Điều chỉnh phần trăm để hệ thống phân loại mức độ cảnh báo.</p>
      </div>
      <button type="button" class="threshold-close" id="btn-close-threshold">✕</button>
    </div>

    <div class="threshold-body">
      <div class="threshold-field danger">
        <label>
          <span class="threshold-icon danger">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4">
              <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
              <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
          </span>
          <span>
            <strong>Ngưỡng NGUY HIỂM</strong>
            <em>Khoa vượt ngưỡng này được đánh dấu đỏ — cần xử lý ngay</em>
          </span>
        </label>
        <div class="threshold-input">
          <input type="number" name="threshold_danger" value="<?php echo $threshold_danger; ?>" min="50" max="100" required>
          <span>%</span>
        </div>
      </div>

      <div class="threshold-field warning">
        <label>
          <span class="threshold-icon warning">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4">
              <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
              <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
          </span>
          <span>
            <strong>Ngưỡng CẢNH BÁO</strong>
            <em>Khoa vượt ngưỡng này được đánh dấu vàng — cần chú ý</em>
          </span>
        </label>
        <div class="threshold-input">
          <input type="number" name="threshold_warning" value="<?php echo $threshold_warning; ?>" min="30" max="100" required>
          <span>%</span>
        </div>
      </div>

      <div class="threshold-field note">
        <label>
          <span class="threshold-icon note">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4">
              <circle cx="12" cy="12" r="10"/>
              <line x1="12" y1="8" x2="12" y2="12"/>
              <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
          </span>
          <span>
            <strong>Ngưỡng CHÚ Ý</strong>
            <em>Khoa vượt ngưỡng này được đánh dấu xanh — cần theo dõi</em>
          </span>
        </label>
        <div class="threshold-input">
          <input type="number" name="threshold_note" value="<?php echo $threshold_note; ?>" min="10" max="100" required>
          <span>%</span>
        </div>
      </div>

      <div class="threshold-hint">
        💡 <strong>Gợi ý:</strong> Thứ tự phải đảm bảo <strong>Nguy hiểm &gt; Cảnh báo &gt; Chú ý</strong>.
        Hệ thống sẽ tự động điều chỉnh nếu bạn nhập sai thứ tự.
      </div>
    </div>

    <div class="threshold-foot">
      <a href="?reset_thresholds=1" class="btn-threshold-secondary"
         onclick="return confirm('Khôi phục ngưỡng mặc định 90% / 80% / 70%?');">
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="23 4 23 10 17 10"/>
          <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
        </svg>
        Mặc định
      </a>
      <div class="threshold-actions">
        <button type="button" class="btn-threshold-secondary" id="btn-cancel-threshold">Hủy</button>
        <button type="submit" class="btn-threshold-primary">
          <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4">
            <polyline points="20 6 9 17 4 12"/>
          </svg>
          Lưu cài đặt
        </button>
      </div>
    </div>
  </form>
</dialog>

<script>
// Refresh button
document.getElementById('btn-refresh').addEventListener('click', function () {
  var btn = this;
  btn.style.pointerEvents = 'none';
  var svg = btn.querySelector('svg');
  svg.style.animation = 'spin 0.8s linear';
  setTimeout(function () {
    svg.style.animation = '';
    btn.style.pointerEvents = '';
    window.location.href = 'canhBaoQuaTaiGiuong.php?tu_ngay=<?php echo $tu_ngay; ?>&den_ngay=<?php echo $den_ngay; ?>';
  }, 800);
});

// Modal ngưỡng
var thresholdModal = document.getElementById('thresholdModal');
function openThresholdModal() { thresholdModal.showModal(); }
function closeThresholdModal() { thresholdModal.close(); }

document.getElementById('btn-threshold').addEventListener('click', openThresholdModal);
document.getElementById('btn-threshold-2').addEventListener('click', openThresholdModal);
document.getElementById('btn-close-threshold').addEventListener('click', closeThresholdModal);
document.getElementById('btn-cancel-threshold').addEventListener('click', closeThresholdModal);
thresholdModal.addEventListener('click', function(e) { if (e.target === thresholdModal) closeThresholdModal(); });

// Sidebar + chips
document.querySelectorAll('.level-tree li').forEach(function (item) {
  item.addEventListener('click', function () {
    document.querySelectorAll('.level-tree li').forEach(function (i) { i.classList.remove('active'); });
    this.classList.add('active');
  });
});
document.querySelectorAll('.tree:not(.level-tree) li').forEach(function (item) {
  item.addEventListener('click', function () {
    var parent = this.closest('.tree');
    parent.querySelectorAll('li').forEach(function (i) { i.classList.remove('active'); });
    this.classList.add('active');
  });
});
document.querySelectorAll('.filter-mini').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.querySelectorAll('.filter-mini').forEach(function (b) { b.classList.remove('active'); });
    this.classList.add('active');
    var filter = this.dataset.filter;
    document.querySelectorAll('.data-table tbody tr').forEach(function (row) {
      var level = row.dataset.level;
      row.style.display = (filter === 'all' || level === filter) ? '' : 'none';
    });
  });
});

// Action buttons
document.querySelectorAll('.btn-action').forEach(function (btn) {
  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    var card = this.closest('.warning-card');
    if (!card) return;
    var deptName = card.querySelector('.dept-name').textContent;
    if (this.textContent.trim().includes('Điều phối')) {
      window.location.href = 'chuyengiuong.php';
    } else if (this.textContent.trim().includes('Chi tiết')) {
      alert('Xem chi tiết khoa: ' + deptName);
    }
  });
});
document.querySelectorAll('.row-action').forEach(function (btn) {
  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    var deptName = this.closest('tr').querySelector('.dept-name-cell').textContent;
    alert('Xem chi tiết: ' + deptName);
  });
});
document.querySelectorAll('.data-table tbody tr').forEach(function (row) {
  row.addEventListener('click', function (e) {
    if (e.target.closest('.row-action')) return;
    alert('Xem chi tiết: ' + this.querySelector('.dept-name-cell').textContent);
  });
});

// Keyframe cho spin
var style = document.createElement('style');
style.textContent = '@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }';
document.head.appendChild(style);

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

// Auto refresh 5 phút (chỉ tự động khi xem ngày hiện tại)
<?php if (!$is_history): ?>
setTimeout(function() { window.location.reload(); }, 5 * 60 * 1000);
<?php endif; ?>
</script>

</body>
</html>