<?php
/**
 * ============================================================
 * TRANG NHẬT KÝ TRUY CẬP
 * Hệ thống Quản lý Giường bệnh — Bệnh viện Đa khoa Trung ương
 * ------------------------------------------------------------
 * 🔧 SỬA: Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 *        (đồng bộ với trang Cấu hình hệ thống)
 * 🔧 SỬA LẦN 2: Đổi font chữ xuất Excel và In/PDF thành Times New Roman
 * ============================================================
 */
require_once __DIR__ . '/../config/auth.php';
yeuCauAdmin();   // chỉ Quản trị viên
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

// 🔧 FIX: Khai báo biến $hoTenToi ở đây để dùng được trong các khối export phía dưới
$hoTenToi = $_SESSION['ho_ten'] ?? ($_SESSION['username'] ?? 'Quản trị viên');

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

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

const NK_SO_DONG_MOI_TRANG = 20;
const NK_GIOI_HAN_XUAT = 100000;

// Nhãn hiển thị cho hành động: giá trị trong CSDL => [nhãn, lớp CSS]
const NK_HANH_DONG = [
    'DANG_NHAP' => ['Đăng nhập', 'login'],
    'DANG_XUAT' => ['Đăng xuất', 'logout'],
    'THEM'      => ['Thêm mới',  'add'],
    'SUA'       => ['Cập nhật',  'update'],
    'XOA'       => ['Xóa',       'delete'],
];
const NK_LOC_NHANH = [
    'hom-nay'   => 'Hôm nay',
    'hom-qua'   => 'Hôm qua',
    'tuan-nay'  => 'Tuần này',
    'thang-nay' => 'Tháng này',
    'quy-nay'   => 'Quý này',
    'nam-nay'   => 'Năm nay',
    'tuy-chon'  => 'Tùy chọn',
];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

if (!$ketNoiThanhCong) {
    http_response_code(500);
    echo 'Không kết nối được cơ sở dữ liệu. Vui lòng kiểm tra lại cấu hình kết nối.';
    error_log('[nhatky] ' . $loiKetNoi);
    exit;
}

// Múi giờ theo cấu hình hệ thống
try {
    $tz = $pdo->query("SELECT GiaTri FROM CAU_HINH WHERE MaCauHinh = 'mui_gio'")->fetchColumn();
    date_default_timezone_set($tz ?: 'Asia/Ho_Chi_Minh');
} catch (Throwable $e) {
    date_default_timezone_set('Asia/Ho_Chi_Minh');
}

function nkNgayHopLe(?string $s): ?string
{
    if ($s === null || $s === '') {
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : null;
}

// ==================== XÓA NHẬT KÝ CŨ (POST) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $_SESSION['flash_nhatky'] = ['loai' => 'error', 'nd' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang rồi thử lại.'];
    } elseif (($_POST['action'] ?? '') === 'xoa_cu') {
        $giuNgay = (int)($_POST['giu_ngay'] ?? 0);
        if (!in_array($giuNgay, [30, 90, 180, 365], true)) {
            $_SESSION['flash_nhatky'] = ['loai' => 'error', 'nd' => 'Số ngày giữ lại không hợp lệ.'];
        } else {
            try {
                $st = $pdo->prepare('DELETE FROM NHAT_KY_TRUY_CAP WHERE ThoiGian < (NOW() - INTERVAL ? DAY)');
                $st->execute([$giuNgay]);
                $soXoa = $st->rowCount();
                ghiNhatKy($pdo, 'XOA', 'Nhật ký truy cập', 'THANH_CONG', "Xóa $soXoa bản ghi cũ hơn $giuNgay ngày");
                $_SESSION['flash_nhatky'] = ['loai' => 'success', 'nd' => "Đã xóa $soXoa bản ghi nhật ký cũ hơn $giuNgay ngày."];
            } catch (Throwable $e) {
                error_log('[nhatky] ' . $e->getMessage());
                $_SESSION['flash_nhatky'] = ['loai' => 'error', 'nd' => 'Không xóa được nhật ký, vui lòng thử lại.'];
            }
        }
    }
    header('Location: nhatkytruycap.php');
    exit;
}

$thongBao = $_SESSION['flash_nhatky'] ?? null;
unset($_SESSION['flash_nhatky']);

// ==================== BỘ LỌC ====================
$homNay = date('Y-m-d');
$quick  = (string)($_GET['quick'] ?? 'tuan-nay');
if (!isset(NK_LOC_NHANH[$quick])) {
    $quick = 'tuan-nay';
}
switch ($quick) {
    case 'hom-nay':   $tuNgay = $denNgay = $homNay; break;
    case 'hom-qua':   $tuNgay = $denNgay = date('Y-m-d', strtotime('-1 day')); break;
    case 'tuan-nay':  $tuNgay = date('Y-m-d', strtotime('-' . ((int)date('N') - 1) . ' day')); $denNgay = $homNay; break;
    case 'thang-nay': $tuNgay = date('Y-m-01'); $denNgay = $homNay; break;
    case 'quy-nay':   $tuNgay = date('Y-' . str_pad((string)((int)floor(((int)date('n') - 1) / 3) * 3 + 1), 2, '0', STR_PAD_LEFT) . '-01'); $denNgay = $homNay; break;
    case 'nam-nay':   $tuNgay = date('Y-01-01'); $denNgay = $homNay; break;
    default:          // tuy-chon
        $tuNgay  = nkNgayHopLe($_GET['tu_ngay'] ?? null) ?? date('Y-m-d', strtotime('-30 day'));
        $denNgay = nkNgayHopLe($_GET['den_ngay'] ?? null) ?? $homNay;
}
if ($tuNgay > $denNgay) {
    [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
}

$locNguoi = trim((string)($_GET['nguoi_dung'] ?? ''));           // MaTaiKhoan hoặc 'khong'
$locHanhDong = trim((string)($_GET['hanh_dong'] ?? ''));
if ($locHanhDong !== '' && !isset(NK_HANH_DONG[$locHanhDong])) {
    $locHanhDong = '';
}

$dieuKien = ['ThoiGian >= ?', 'ThoiGian < ?'];
$tham = [$tuNgay . ' 00:00:00', date('Y-m-d', strtotime($denNgay . ' +1 day')) . ' 00:00:00'];
if ($locNguoi === 'khong') {
    $dieuKien[] = 'MaTaiKhoan IS NULL';
} elseif ($locNguoi !== '' && ctype_digit($locNguoi)) {
    $dieuKien[] = 'MaTaiKhoan = ?';
    $tham[] = (int)$locNguoi;
} else {
    $locNguoi = '';
}
if ($locHanhDong !== '') {
    $dieuKien[] = 'HanhDong = ?';
    $tham[] = $locHanhDong;
}
$where = ' WHERE ' . implode(' AND ', $dieuKien);

// ==================== LẤY TẤT CẢ DỮ LIỆU ĐỂ XUẤT / IN ====================
$sql_all = 'SELECT ThoiGian, TenDangNhap, TenNguoiDung, HanhDong, DoiTuong, ChiTiet, DiaChiIP, KetQua
            FROM NHAT_KY_TRUY_CAP' . $where . ' ORDER BY ThoiGian DESC, MaNhatKy DESC';
$stmt_all = $pdo->prepare($sql_all);
$stmt_all->execute($tham);
$ds_all = $stmt_all->fetchAll(PDO::FETCH_ASSOC);

// ==================== XUẤT EXCEL (XLS) ====================
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (ob_get_level()) ob_end_clean();

    $filename = 'NhatKyTruyCap_' . $tuNgay . '_' . $denNgay . '.xls';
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
<style>
 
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
  .lv-in  { background: #C6EFCE !important; color: #006100; font-weight: bold; text-align: center; }
  .lv-out { background: #FCE4E4 !important; color: #A8231A; font-weight: bold; text-align: center; }
  .stat-label { background: #DCEAFA; color: #005A9E; font-weight: 600; text-align: left; padding-left: 12px; border: 1px solid #B4C7DD; height: 26px; font-size: 12pt; }
  .stat-val { background: #FFF; color: #1B1B1B; font-weight: bold; text-align: left; padding-left: 12px; border: 1px solid #D0D7E2; height: 26px; font-size: 12.5pt; }
  .footer-note { font-size: 11pt; font-style: italic; color: #777; text-align: right; padding-right: 12px; height: 24px; background: #F5F8FC; }
  .spacer { height: 12px; background: #FFF; }
</style>
</head>
<body>
<table>
  <colgroup>
    <col width="50"><col width="180"><col width="180"><col width="120">
    <col width="200"><col width="250"><col width="120"><col width="120">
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

  <tr><td colspan="8" class="title-main">NHẬT KÝ TRUY CẬP HỆ THỐNG</td></tr>
  <tr><td colspan="8" class="title-sub">
    Từ <?php echo date('d/m/Y', strtotime($tuNgay)); ?> đến <?php echo date('d/m/Y', strtotime($denNgay)); ?>
    · Người dùng: <?php echo $locNguoi ? h($locNguoi) : 'Tất cả'; ?>
    · Hành động: <?php echo $locHanhDong ? h(NK_HANH_DONG[$locHanhDong][0]) : 'Tất cả'; ?>
  </td></tr>
  <tr><td colspan="8" class="title-info">
    Người lập: <b><?php echo h($hoTenToi); ?></b>
    · Xuất lúc: <?php echo date('d/m/Y H:i'); ?>
  </td></tr>
  <tr><td colspan="8" class="spacer"></td></tr>

  <tr>
    <th class="th">STT</th>
    <th class="th">Thời gian</th>
    <th class="th th-left">Người dùng</th>
    <th class="th">Hành động</th>
    <th class="th th-left">Đối tượng</th>
    <th class="th th-left">Chi tiết</th>
    <th class="th">Địa chỉ IP</th>
    <th class="th">Trạng thái</th>
  </tr>
  <?php if (empty($ds_all)): ?>
    <tr><td colspan="8" class="td td-center" style="font-style:italic;">Không có dữ liệu.</td></tr>
  <?php else: $stt = 1; foreach ($ds_all as $log):
      [$nhanHD, $lopHD] = NK_HANH_DONG[$log['HanhDong']] ?? [$log['HanhDong'], ''];
      $thanhCong = $log['KetQua'] === 'THANH_CONG';
      $row_class = ($stt % 2 === 0) ? 'row-even' : '';
      $lv_class = $thanhCong ? 'lv-in' : 'lv-out';
  ?>
  <tr class="<?php echo $row_class; ?>">
    <td class="td td-stt"><?php echo $stt++; ?></td>
    <td class="td td-time"><?php echo date('d/m/Y H:i:s', strtotime($log['ThoiGian'])); ?></td>
    <td class="td td-name"><?php echo h($log['TenNguoiDung']); ?></td>
    <td class="td <?php echo $lv_class; ?>"><?php echo h($nhanHD); ?></td>
    <td class="td"><?php echo h($log['DoiTuong']); ?></td>
    <td class="td"><?php echo h($log['ChiTiet'] ?? ''); ?></td>
    <td class="td td-center"><?php echo h($log['DiaChiIP'] ?? '—'); ?></td>
    <td class="td td-center <?php echo $lv_class; ?>"><?php echo $thanhCong ? 'Thành công' : 'Thất bại'; ?></td>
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

// ==================== XUẤT PDF / IN ====================
if (isset($_GET['export']) && $_GET['export'] === 'print') {
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>In nhật ký truy cập</title>
<style>
  @page { size: A4 landscape; margin: 12mm 10mm; }
  * { box-sizing: border-box; }
  /* 🔧 ĐỔI FONT CHỮ THÀNH TIMES NEW ROMAN */
  body {
    font-family: 'Times New Roman', Times, serif;
    font-size: 13px; color: #000; margin: 0; padding: 10px 15px; background: #fff;
  }
  .header { text-align: center; margin-bottom: 12px; }
  .hospital { font-size: 14px; font-weight: bold; text-transform: uppercase; }
  .hospital-sub { font-size: 13px; font-style: italic; margin-top: 2px; }
  .title { font-size: 20px; font-weight: bold; margin: 14px 0 6px; text-transform: uppercase; text-align: center; color: #005a9e; }
  .subtitle { font-size: 13px; font-style: italic; margin-bottom: 14px; text-align: center; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  th, td { border: 1px solid #333; padding: 5px 6px; font-size: 12.5px; vertical-align: middle; }
  th { background: #d9e8f5; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 12px; }
  td.center { text-align: center; }
  .stt { text-align: center; width: 40px; }
  .time { text-align: center; width: 140px; }
  .user { width: 150px; }
  .action { text-align: center; width: 100px; }
  .ip { text-align: center; width: 100px; }
  .status-ok { color: #107c10; font-weight: bold; text-align: center; }
  .status-fail { color: #a8231a; font-weight: bold; text-align: center; }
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

<div class="title">NHẬT KÝ TRUY CẬP HỆ THỐNG</div>
<div class="subtitle">
  Từ <?php echo date('d/m/Y', strtotime($tuNgay)); ?> đến <?php echo date('d/m/Y', strtotime($denNgay)); ?>
  — Người dùng: <?php echo $locNguoi ? h($locNguoi) : 'Tất cả'; ?>
  — Hành động: <?php echo $locHanhDong ? h(NK_HANH_DONG[$locHanhDong][0]) : 'Tất cả'; ?>
  — Ngày lập: <?php echo date('d/m/Y H:i'); ?>
</div>

<table>
  <thead>
    <tr>
      <th class="stt">STT</th>
      <th class="time">Thời gian</th>
      <th class="user">Người dùng</th>
      <th class="action">Hành động</th>
      <th>Đối tượng</th>
      <th>Chi tiết</th>
      <th class="ip">Địa chỉ IP</th>
      <th style="width:100px;">Trạng thái</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($ds_all)): ?>
      <tr><td colspan="8" class="center" style="font-style:italic;">Không có dữ liệu.</td></tr>
    <?php else: $stt = 1; foreach ($ds_all as $log):
        [$nhanHD, $lopHD] = NK_HANH_DONG[$log['HanhDong']] ?? [$log['HanhDong'], ''];
        $thanhCong = $log['KetQua'] === 'THANH_CONG';
        $status_class = $thanhCong ? 'status-ok' : 'status-fail';
    ?>
    <tr>
      <td class="stt"><?php echo $stt++; ?></td>
      <td class="time"><?php echo date('d/m/Y H:i:s', strtotime($log['ThoiGian'])); ?></td>
      <td><strong><?php echo h($log['TenNguoiDung']); ?></strong></td>
      <td class="center"><?php echo h($nhanHD); ?></td>
      <td><?php echo h($log['DoiTuong']); ?></td>
      <td><?php echo h($log['ChiTiet'] ?? ''); ?></td>
      <td class="ip"><?php echo h($log['DiaChiIP'] ?? '—'); ?></td>
      <td class="<?php echo $status_class; ?>"><?php echo $thanhCong ? 'Thành công' : 'Thất bại'; ?></td>
    </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

<div class="footer">
  <div class="sign-area">
    <div class="role">Người lập báo cáo</div>
    <div class="hint">(Ký, ghi rõ họ tên)</div>
    <div class="space"></div>
    <div>___________________</div>
  </div>
</div>

<script>
  window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 300);
  });
</script>
</body>
</html>
    <?php
    exit;
}

// ==================== THỐNG KÊ + PHÂN TRANG ====================
$st = $pdo->prepare(
    "SELECT COUNT(*) AS tong,
            COALESCE(SUM(HanhDong = 'DANG_NHAP' AND KetQua = 'THANH_CONG'), 0) AS dn_ok,
            COALESCE(SUM(HanhDong = 'DANG_NHAP' AND KetQua = 'THAT_BAI'), 0) AS dn_loi,
            COUNT(DISTINCT MaTaiKhoan) AS nguoi
       FROM NHAT_KY_TRUY_CAP" . $where
);
$st->execute($tham);
$tk = $st->fetch();
$tong = (int)$tk['tong'];

$soTrang = max(1, (int)ceil($tong / NK_SO_DONG_MOI_TRANG));
$trang = min(max(1, (int)($_GET['trang'] ?? 1)), $soTrang);
$batDau = ($trang - 1) * NK_SO_DONG_MOI_TRANG;

$st = $pdo->prepare('SELECT MaNhatKy, ThoiGian, TenNguoiDung, HanhDong, DoiTuong, ChiTiet, DiaChiIP, KetQua
                       FROM NHAT_KY_TRUY_CAP' . $where . '
                      ORDER BY ThoiGian DESC, MaNhatKy DESC LIMIT ' . NK_SO_DONG_MOI_TRANG . ' OFFSET ' . $batDau);
$st->execute($tham);
$logs = $st->fetchAll();

$dsNguoiDung = $pdo->query('SELECT MaTaiKhoan, HoTen FROM TAI_KHOAN ORDER BY HoTen')->fetchAll();
$ghiNhatKyBat = ($pdo->query("SELECT GiaTri FROM CAU_HINH WHERE MaCauHinh = 'ghi_nhat_ky'")->fetchColumn() !== '0');

// Địa chỉ trang hiện tại kèm bộ lọc (dùng cho phân trang, làm mới, xuất file)
$thamUrl = ['quick' => $quick, 'tu_ngay' => $tuNgay, 'den_ngay' => $denNgay, 'nguoi_dung' => $locNguoi, 'hanh_dong' => $locHanhDong];
$taoUrl = function (array $them = []) use ($thamUrl): string {
    return 'nhatkytruycap.php?' . http_build_query(array_merge(array_filter($thamUrl, function($v) { return $v !== ''; }), $them));
};

?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Nhật ký truy cập — Hệ thống</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/nhatkytruycap.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .quick-filters form { display: contents; }
  .page-btn:disabled { opacity: .45; cursor: not-allowed; }
  .nk-alert { border-radius: 6px; padding: 10px 14px; font-size: 13px; margin-bottom: 16px; }
  .nk-alert.success { color: #0b6a0b; background: #e3f4e3; border: 1px solid #c8e6c8; }
  .nk-alert.error { color: #a8231a; background: #fde7e5; border: 1px solid #f5d5d2; }
  .nk-alert.warn { color: #7a5107; background: #fdf3dd; border: 1px solid #f1dfb2; }
  .nk-detail { color: #605e5c; font-size: 11.5px; margin-top: 2px; }
  .nk-empty { text-align: center; color: #605e5c; padding: 22px; }
  .btn-danger { background: #d13438; color: #fff; border: 1px solid #d13438; }
  .btn-danger:hover { background: #a8231a; }
  .nk-dlg { border: 1px solid #d0d7e2; border-radius: 10px; padding: 0; min-width: 360px; box-shadow: 0 8px 30px rgba(0,0,0,.18); }
  .nk-dlg::backdrop { background: rgba(0,0,0,.25); }
  .nk-dlg form { padding: 18px 22px; font-family: 'Segoe UI', Arial, sans-serif; font-size: 13.5px; color: #1a202c; }
  .nk-dlg h4 { font-size: 16px; font-weight: 700; margin: 0 0 12px; color: #005a9e; }
  .nk-dlg select { width: 100%; padding: 7px 9px; border: 1px solid #c8c6c4; border-radius: 4px; font: inherit; margin: 6px 0 4px; }
  .nk-dlg .acts { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
</style>
</head>
<body>

<div class="window">

  <!-- ============ TITLE BAR ============ -->
  <header class="titlebar">
    <div class="tb-left">
      <div class="app-icon">H</div>
      <span class="app-title">Hệ thống Quản lý Giường bệnh</span>
      <span class="app-sub">— <?php echo htmlspecialchars($ten_benh_vien); ?></span>
    </div>
    <div class="tb-right">
      <button class="wc" type="button"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc" type="button"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close" type="button"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <!-- ============ MENU NGANG (tự động chèn từ menu.php) ============ -->
  <div id="menu-placeholder"></div>

  <!-- ============ TOOLBAR ============ -->
  <div class="toolbar">
    <button type="button" class="tbtn" onclick="location.href='<?php echo h($taoUrl(['trang' => $trang])); ?>'">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Làm mới
    </button>
    <button type="button" class="tbtn" onclick="location.href='<?php echo h($taoUrl(['export' => 'excel'])); ?>'">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Xuất Excel
    </button>
    <button type="button" class="tbtn" onclick="window.open('<?php echo h($taoUrl(['export' => 'print'])); ?>', '_blank')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      In
    </button>
    <div class="tsep"></div>
    <button type="button" class="tbtn" id="btn-xoa-cu">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
      Xóa nhật ký cũ
    </button>
  </div>

  <!-- ============ NỘI DUNG ============ -->
  <div class="content">

    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="side-title">Cài đặt hệ thống</div>
      <ul class="tree">
        <li><a href="hethong.php">Cấu hình chung</a></li>
        <li><a href="phanquyennguoidung.php">Phân quyền người dùng</a></li>
        <li class="active"><a href="nhatkytruycap.php">Nhật ký truy cập</a></li>
        <li><a href="saoluuphuchoi.php">Sao lưu &amp; Phục hồi</a></li>
      </ul>
    </aside>

    <!-- MAIN -->
    <main class="main">
      <div class="page-head">
        <div class="page-title">Nhật ký truy cập <span>· Hệ thống</span></div>
      </div>

      <?php if ($thongBao): ?>
        <div class="nk-alert <?php echo $thongBao['loai'] === 'success' ? 'success' : 'error'; ?>"><?php echo h($thongBao['nd']); ?></div>
      <?php endif; ?>
      <?php if (!$ghiNhatKyBat): ?>
        <div class="nk-alert warn">Ghi nhật ký truy cập đang tắt trong Cấu hình chung, các thao tác mới sẽ không được ghi lại.</div>
      <?php endif; ?>

      <!-- Bộ lọc -->
      <form class="filter-bar" method="GET" action="nhatkytruycap.php">
        <input type="hidden" name="quick" value="tuy-chon">
        <div class="filter-group">
          <label>Từ ngày</label>
          <input type="date" name="tu_ngay" value="<?php echo h($tuNgay); ?>">
        </div>
        <div class="filter-group">
          <label>Đến ngày</label>
          <input type="date" name="den_ngay" value="<?php echo h($denNgay); ?>">
        </div>
        <div class="filter-group">
          <label>Người dùng</label>
          <select name="nguoi_dung">
            <option value="">Tất cả người dùng</option>
            <?php foreach ($dsNguoiDung as $u): ?>
              <option value="<?php echo (int)$u['MaTaiKhoan']; ?>" <?php echo $locNguoi === (string)$u['MaTaiKhoan'] ? 'selected' : ''; ?>><?php echo h($u['HoTen']); ?></option>
            <?php endforeach; ?>
            <option value="khong" <?php echo $locNguoi === 'khong' ? 'selected' : ''; ?>>Không xác định</option>
          </select>
        </div>
        <div class="filter-group">
          <label>Hành động</label>
          <select name="hanh_dong">
            <option value="">Tất cả hành động</option>
            <?php foreach (NK_HANH_DONG as $ma => [$nhan]): ?>
              <option value="<?php echo h($ma); ?>" <?php echo $locHanhDong === $ma ? 'selected' : ''; ?>><?php echo h($nhan); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Lọc dữ liệu</button>
      </form>

      <!-- Bộ lọc nhanh -->
      <div class="quick-filters">
        <span class="quick-label">Lọc nhanh:</span>
        <form method="GET" action="nhatkytruycap.php">
          <input type="hidden" name="tu_ngay" value="<?php echo h($tuNgay); ?>">
          <input type="hidden" name="den_ngay" value="<?php echo h($denNgay); ?>">
          <input type="hidden" name="nguoi_dung" value="<?php echo h($locNguoi); ?>">
          <input type="hidden" name="hanh_dong" value="<?php echo h($locHanhDong); ?>">
          <?php foreach (NK_LOC_NHANH as $ma => $nhan): ?>
            <button type="submit" name="quick" value="<?php echo h($ma); ?>" class="quick-chip <?php echo $quick === $ma ? 'active' : ''; ?>"><?php echo h($nhan); ?></button>
          <?php endforeach; ?>
        </form>
      </div>

      <!-- Thống kê nhanh -->
      <div class="stats">
        <div class="stat total"><div class="lbl">Tổng lượt truy cập</div><div class="val"><?php echo number_format($tong); ?></div></div>
        <div class="stat login"><div class="lbl">Đăng nhập thành công</div><div class="val"><?php echo number_format((int)$tk['dn_ok']); ?></div></div>
        <div class="stat fail"><div class="lbl">Đăng nhập thất bại</div><div class="val"><?php echo number_format((int)$tk['dn_loi']); ?></div></div>
        <div class="stat user"><div class="lbl">Người dùng hoạt động</div><div class="val"><?php echo number_format((int)$tk['nguoi']); ?></div></div>
      </div>

      <!-- Bảng nhật ký -->
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:52px">STT</th>
              <th style="width:150px">Thời gian</th>
              <th>Người dùng</th>
              <th>Hành động</th>
              <th>Đối tượng</th>
              <th style="width:140px">Địa chỉ IP</th>
              <th style="width:130px">Trạng thái</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$logs): ?>
              <tr><td colspan="7" class="nk-empty">Không có bản ghi nào trong khoảng thời gian và bộ lọc đã chọn.</td></tr>
            <?php endif; ?>
            <?php $stt = $batDau + 1; foreach ($logs as $log):
              [$nhanHD, $lopHD] = NK_HANH_DONG[$log['HanhDong']] ?? [$log['HanhDong'], ''];
              $thanhCong = $log['KetQua'] === 'THANH_CONG';
            ?>
            <tr>
              <td><?php echo $stt++; ?></td>
              <td><?php echo h(date('d/m/Y H:i:s', strtotime($log['ThoiGian']))); ?></td>
              <td><strong><?php echo h($log['TenNguoiDung']); ?></strong></td>
              <td><span class="action <?php echo h($lopHD); ?>"><?php echo h($nhanHD); ?></span></td>
              <td>
                <?php echo h($log['DoiTuong']); ?>
                <?php if (!empty($log['ChiTiet'])): ?><div class="nk-detail"><?php echo h($log['ChiTiet']); ?></div><?php endif; ?>
              </td>
              <td><?php echo h($log['DiaChiIP'] ?? '—'); ?></td>
              <td><span class="status <?php echo $thanhCong ? 'success' : 'fail'; ?>"><?php echo $thanhCong ? 'Thành công' : 'Thất bại'; ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="pagination">
        <div class="page-info">
          <?php if ($tong > 0): ?>
            Hiển thị <?php echo number_format($batDau + 1); ?>-<?php echo number_format($batDau + count($logs)); ?> trên <?php echo number_format($tong); ?> bản ghi
          <?php else: ?>
            Không có bản ghi
          <?php endif; ?>
        </div>
        <div class="page-controls">
          <?php
            $nut = function (string $nhan, int $den, bool $tat, bool $dangChon = false) use ($taoUrl): string {
                $h = '<button type="button" class="page-btn' . ($dangChon ? ' active' : '') . '"'
                   . ($tat ? ' disabled' : ' onclick="location.href=\'' . h($taoUrl(['trang' => $den])) . '\'"') . '>' . h($nhan) . '</button>';
                return $h;
            };
            echo $nut('« Đầu', 1, $trang <= 1);
            echo $nut('‹ Trước', $trang - 1, $trang <= 1);
            $tu = max(1, $trang - 2);
            $den = min($soTrang, $trang + 2);
            if ($tu > 1) { echo '<button type="button" class="page-btn" disabled>...</button>'; }
            for ($p = $tu; $p <= $den; $p++) { echo $nut((string)$p, $p, false, $p === $trang); }
            if ($den < $soTrang) { echo '<button type="button" class="page-btn" disabled>...</button>'; }
            echo $nut('Sau ›', $trang + 1, $trang >= $soTrang);
            echo $nut('Cuối »', $soTrang, $trang >= $soTrang);
          ?>
        </div>
      </div>
    </main>
  </div>

  <!-- ============ STATUS BAR ============ -->
  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Khoảng thời gian: <?php echo h(date('d/m/Y', strtotime($tuNgay))); ?> - <?php echo h(date('d/m/Y', strtotime($denNgay))); ?></div>
    <div class="spacer"></div>
    <div class="sb-item"><?php echo number_format($tong); ?> bản ghi</div>
    <div class="sb-item">NV: <?php echo h($hoTenToi); ?> — <?php echo h(nhanVaiTro()); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<!-- ============ HỘP THOẠI: XÓA NHẬT KÝ CŨ ============ -->
<dialog id="dlg-xoa-cu" class="nk-dlg">
  <form method="POST" action="nhatkytruycap.php">
    <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
    <input type="hidden" name="action" value="xoa_cu">
    <h4>Xóa nhật ký cũ</h4>
    <div>Xóa vĩnh viễn các bản ghi nhật ký cũ hơn:</div>
    <select name="giu_ngay">
      <option value="365">365 ngày (giữ lại 1 năm gần nhất)</option>
      <option value="180">180 ngày</option>
      <option value="90" selected>90 ngày</option>
      <option value="30">30 ngày</option>
    </select>
    <div style="color:#605e5c;font-size:12.5px">Thao tác này không thể hoàn tác. Nên sao lưu trước nếu cần lưu trữ.</div>
    <div class="acts">
      <button type="button" class="btn btn-secondary" id="btn-huy-xoa-cu">Hủy</button>
      <button type="submit" class="btn btn-danger">Xóa</button>
    </div>
  </form>
</dialog>

<script>
(function () {
  var dlg = document.getElementById('dlg-xoa-cu');
  document.getElementById('btn-xoa-cu').addEventListener('click', function () { dlg.showModal(); });
  document.getElementById('btn-huy-xoa-cu').addEventListener('click', function () { dlg.close(); });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();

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