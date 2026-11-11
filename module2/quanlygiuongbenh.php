<?php
/**
 * QUẢN LÝ GIƯỜNG BỆNH (SƠ ĐỒ GIƯỜNG BỆNH)
 * 🔧 Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 * 🔧 Sửa thứ tự load CSS: menu.css được load sau cùng để ghi đè
 */
require_once __DIR__ . '/../config/auth.php';
yeuCauDangNhap();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

// ==================== ĐỌC THÔNG TIN BỆNH VIỆN TỪ CAU_HINH ====================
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

// Kiểm tra quyền truy cập chức năng
if (!coreCoQuyen($pdo, 'so_do_giuong', 'xem')) {
    http_response_code(403);
    echo 'Bạn không có quyền truy cập chức năng này.';
    exit;
}

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = nhanVaiTro();

// Lấy danh sách khoa mà user được phép xem
$dsKhoaDuocXem = coreDanhSachKhoaCuaToi($pdo);
$biGioiHan = !empty($dsKhoaDuocXem);

// Biến phân quyền cho giao diện
$coQuyenThemTN = coreCoQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'them');
$coQuyenSuaCG = coreCoQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'sua');
$coQuyenLichTruc = coreCoQuyen($pdo, 'lich_truc', 'xem');
$coQuyenBaoCao = coreCoQuyen($pdo, 'bao_cao', 'xem');
$coQuyenSuaGiuong = coreCoQuyen($pdo, 'cap_nhat_trang_thai_giuong', 'sua');

// ==================== LẤY THAM SỐ LỌC ====================
$filter_khoa = isset($_GET['MaKhoa']) ? intval($_GET['MaKhoa']) : 0;

if ($biGioiHan && $filter_khoa > 0 && !in_array($filter_khoa, $dsKhoaDuocXem, true)) {
    $filter_khoa = 0;
}

// ==================== LẤY DỮ LIỆU TỪ DATABASE ====================
try {
    $sql_khoa = "SELECT k.MaKhoa, k.TenKhoa, COUNT(g.MaGiuong) as SoLuongGiuong
                 FROM khoa k
                 LEFT JOIN phong p ON k.MaKhoa = p.MaKhoa
                 LEFT JOIN giuong g ON p.MaPhong = g.MaPhong
                 WHERE k.TrangThai = 'HOAT_DONG'";
    $params_khoa = [];
    if ($biGioiHan) {
        $ph = implode(',', array_fill(0, count($dsKhoaDuocXem), '?'));
        $sql_khoa .= " AND k.MaKhoa IN ($ph)";
        $params_khoa = $dsKhoaDuocXem;
    }
    $sql_khoa .= " GROUP BY k.MaKhoa, k.TenKhoa ORDER BY k.MaKhoa";
    $stmt_khoa = $pdo->prepare($sql_khoa);
    $stmt_khoa->execute($params_khoa);
    $danh_sach_khoa = $stmt_khoa->fetchAll(PDO::FETCH_ASSOC);

    $tong_giuong_toan_vien = 0;
    foreach ($danh_sach_khoa as $k) {
        $tong_giuong_toan_vien += intval($k['SoLuongGiuong']);
    }

    $ten_khoa_hien_tai = $biGioiHan ? 'Các khoa được phân quyền' : 'Toàn viện';
    if ($filter_khoa > 0) {
        foreach ($danh_sach_khoa as $k) {
            if ($k['MaKhoa'] == $filter_khoa) {
                $ten_khoa_hien_tai = $k['TenKhoa'];
                break;
            }
        }
    }

    $sql_phong = "SELECT p.MaPhong, p.TenPhong, p.SoPhong, k.TenKhoa, k.MaKhoa, t.TenTang 
                  FROM phong p 
                  LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa 
                  LEFT JOIN tang t ON p.MaTang = t.MaTang 
                  WHERE p.TrangThai = 'HOAT_DONG'";
    $params_phong = [];
    if ($filter_khoa > 0) {
        $sql_phong .= " AND p.MaKhoa = ?";
        $params_phong[] = $filter_khoa;
    } elseif ($biGioiHan) {
        $ph = implode(',', array_fill(0, count($dsKhoaDuocXem), '?'));
        $sql_phong .= " AND p.MaKhoa IN ($ph)";
        $params_phong = $dsKhoaDuocXem;
    }
    $sql_phong .= " ORDER BY p.MaPhong";
    $stmt_phong = $pdo->prepare($sql_phong);
    $stmt_phong->execute($params_phong);
    $ds_phong = $stmt_phong->fetchAll(PDO::FETCH_ASSOC);

    $du_lieu_buong = [];
    foreach ($ds_phong as $phong) {
        $sql_giuong = "SELECT g.MaGiuong, g.TrangThai as TenTrangThai, g.ViTri,
                              bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.MaHoSo, bn.MaBenhNhan
                       FROM giuong g
                       LEFT JOIN tiep_nhan_noi_tru tn ON g.MaGiuong = tn.BenhNhanDangNoiTru AND tn.TrangThai = 'DANG_DIEU_TRI'
                       LEFT JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
                       WHERE g.MaPhong = ?
                       ORDER BY g.MaGiuong";
        $stmt_giuong = $pdo->prepare($sql_giuong);
        $stmt_giuong->execute([$phong['MaPhong']]);
        $ds_giuong = $stmt_giuong->fetchAll(PDO::FETCH_ASSOC);

        $phong['danh_sach_giuong'] = $ds_giuong;
        $phong['so_giuong'] = count($ds_giuong);
        $du_lieu_buong[] = $phong;
    }

    $sql_stats = "SELECT 
        COUNT(*) as Tong,
        SUM(CASE WHEN g.TrangThai = 'TRONG' THEN 1 ELSE 0 END) as Trong,
        SUM(CASE WHEN g.TrangThai = 'DANG_DIEU_TRI' THEN 1 ELSE 0 END) as DangDung,
        SUM(CASE WHEN g.TrangThai IN ('VỆ SINH', 'BAO_TRI', 'HONG', 'CHO_VE_SINH') THEN 1 ELSE 0 END) as KhongKhaDung
        FROM giuong g
        LEFT JOIN phong p ON g.MaPhong = p.MaPhong
        WHERE 1=1";
    $params_stats = [];
    if ($filter_khoa > 0) {
        $sql_stats .= " AND p.MaKhoa = ?";
        $params_stats[] = $filter_khoa;
    } elseif ($biGioiHan) {
        $ph = implode(',', array_fill(0, count($dsKhoaDuocXem), '?'));
        $sql_stats .= " AND p.MaKhoa IN ($ph)";
        $params_stats = $dsKhoaDuocXem;
    }
    $stmt_stats = $pdo->prepare($sql_stats);
    $stmt_stats->execute($params_stats);
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

    $tong_giuong = $stats['Tong'] ?? 0;
    $dang_su_dung = $stats['DangDung'] ?? 0;
    $giuong_trong = $stats['Trong'] ?? 0;
    $khong_kha_dung = $stats['KhongKhaDung'] ?? 0;

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

function getBedCssClass($trang_thai) {
    $trang_thai = mb_strtolower(trim($trang_thai), 'UTF-8');
    if (strpos($trang_thai, 'trống') !== false || $trang_thai === 'trong') return 'empty';
    if (strpos($trang_thai, 'điều trị') !== false || strpos($trang_thai, 'bệnh nhân') !== false || $trang_thai === 'dang_dieu_tri') return 'occupied';
    if (strpos($trang_thai, 'vệ sinh') !== false || $trang_thai === 've_sinh' || $trang_thai === 'cho_ve_sinh') return 'cleaning';
    if (strpos($trang_thai, 'bảo trì') !== false || strpos($trang_thai, 'hỏng') !== false || $trang_thai === 'bao_tri' || $trang_thai === 'hong') return 'maintenance';
    return 'empty';
}
function tinhTuoi($ngay_sinh) {
    if (empty($ngay_sinh) || $ngay_sinh === '0000-00-00') return 'N/A';
    $birthDate = new DateTime($ngay_sinh);
    $today = new DateTime('today');
    return $birthDate->diff($today)->y;
}

// ==================== XỬ LÝ IN DANH SÁCH (PRINT VIEW) ====================
if (isset($_GET['export']) && $_GET['export'] === 'print') {
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>In danh sách giường bệnh</title>
<style>
  @page { size: A4 landscape; margin: 12mm 10mm; }
  * { box-sizing: border-box; }
  body {
    font-family: 'Times New Roman', Times, serif;
    font-size: 11.5pt; color: #000; margin: 0; padding: 10px 15px; background: #fff;
  }
  .header { text-align: center; margin-bottom: 12px; }
  .hospital { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
  .hospital-sub { font-size: 11pt; font-style: italic; margin-top: 2px; }
  .title { font-size: 18pt; font-weight: bold; margin: 14px 0 6px; text-transform: uppercase; text-align: center; color: #005a9e; }
  .subtitle { font-size: 11pt; font-style: italic; margin-bottom: 14px; text-align: center; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  th, td { border: 1px solid #333; padding: 5px 6px; font-size: 10.5pt; vertical-align: middle; }
  th { background: #d9e8f5; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 10pt; }
  td.center { text-align: center; }
  .status-empty { color: #107c10; font-weight: bold; }
  .status-occupied { color: #005a9e; font-weight: bold; }
  .status-cleaning { color: #b45309; font-weight: bold; }
  .status-maintenance { color: #a8231a; font-weight: bold; }
  .footer { margin-top: 24px; display: flex; justify-content: space-between; font-size: 11pt; }
  .sign-area { text-align: center; min-width: 220px; }
  .sign-area .role { font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }
  .sign-area .hint { font-style: italic; color: #666; font-size: 10pt; }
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
  <div class="hospital"><?php echo htmlspecialchars($ten_benh_vien); ?></div>
  <?php if ($dia_chi_bv !== ''): ?>
    <div class="hospital-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></div>
  <?php endif; ?>
  <div class="hospital-sub">Hệ thống Quản lý Giường bệnh</div>
</div>

<div class="title">DANH SÁCH GIƯỜNG BỆNH</div>
<div class="subtitle">
  Khoa: <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
  — Tổng số: <?php echo $tong_giuong; ?> giường
  — Ngày lập: <?php echo date('d/m/Y H:i'); ?>
</div>

<table>
  <thead>
    <tr>
      <th style="width:40px;">STT</th>
      <th style="width:80px;">Mã giường</th>
      <th>Khoa</th>
      <th>Buồng</th>
      <th style="width:100px;">Trạng thái</th>
      <th>Bệnh nhân</th>
      <th style="width:90px;">Mã HS</th>
      <th style="width:60px;">Giới tính</th>
      <th style="width:60px;">Tuổi</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($du_lieu_buong)): ?>
      <tr><td colspan="9" class="center" style="font-style:italic;">Không có dữ liệu giường bệnh.</td></tr>
    <?php else: $stt = 1; foreach ($du_lieu_buong as $buong): 
        foreach ($buong['danh_sach_giuong'] as $giuong): 
            $css_class = getBedCssClass($giuong['TenTrangThai'] ?? '');
            $status_class = 'status-' . $css_class;
            $ho_ten = !empty($giuong['HoTen']) ? htmlspecialchars($giuong['HoTen']) : '—';
            $ma_hs = !empty($giuong['MaHoSo']) ? htmlspecialchars($giuong['MaHoSo']) : '—';
            $gioi_tinh = !empty($giuong['GioiTinh']) ? htmlspecialchars($giuong['GioiTinh']) : '—';
            $tuoi = !empty($giuong['NgaySinh']) ? tinhTuoi($giuong['NgaySinh']) : '—';
    ?>
    <tr>
      <td class="center"><?php echo $stt++; ?></td>
      <td class="center"><strong><?php echo htmlspecialchars($giuong['MaGiuong']); ?></strong></td>
      <td><?php echo htmlspecialchars($buong['TenKhoa']); ?></td>
      <td><?php echo htmlspecialchars($buong['TenPhong']); ?></td>
      <td class="center <?php echo $status_class; ?>"><?php echo htmlspecialchars($giuong['TenTrangThai']); ?></td>
      <td><?php echo $ho_ten; ?></td>
      <td class="center"><?php echo $ma_hs; ?></td>
      <td class="center"><?php echo $gioi_tinh; ?></td>
      <td class="center"><?php echo $tuoi; ?></td>
    </tr>
    <?php endforeach; endforeach; endif; ?>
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
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sơ đồ giường bệnh — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<!-- 🔧 SỬA: Đưa file CSS riêng của trang lên trước -->
<link rel="stylesheet" href="../css/quanlygiuongbenh.css">
<!-- 🔧 SỬA: Đưa menu.css xuống cuối cùng để nó ghi đè các style menu bị trùng lặp -->
<link rel="stylesheet" href="../css/menu.css">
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

  <!-- 🔧 Vị trí menu được load từ menu.php thông qua menu-loader.js -->
  <div id="menu-placeholder"></div>

  <!-- TOOLBAR -->
  <div class="toolbar">
    <button class="tbtn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
        <rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>
      </svg>
      Sơ đồ giường
    </button>

    <?php if ($coQuyenSuaCG): ?>
    <button class="tbtn" onclick="window.location.href='chuyengiuong.php'">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/>
        <polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>
      </svg>
      Chuyển giường
    </button>
    <?php endif; ?>
    
    <div class="tsep"></div>
    
    <?php if ($coQuyenLichTruc): ?>
    <button class="tbtn" onclick="window.location.href='lapLichTrucTheoTuan.php'">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="4" width="18" height="18" rx="2"/>
        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
        <line x1="3" y1="10" x2="21" y2="10"/>
      </svg>
      Lịch trực
    </button>
    <?php endif; ?>

    <?php if ($coQuyenBaoCao): ?>
    <button class="tbtn" onclick="window.location.href='../module3/baoCaoCongSuatSuDungGiuong.php'">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
        <line x1="6" y1="20" x2="6" y2="14"/>
      </svg>
      Báo cáo
    </button>
    <?php endif; ?>
    
    <div class="tsep"></div>
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/>
        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
      </svg>
      Làm mới
    </button>
    <button class="tbtn" onclick="window.open('quanlygiuongbenh.php?export=print', '_blank')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="6 9 6 2 18 2 18 9"/>
        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
        <rect x="6" y="14" width="12" height="8"/>
      </svg>
      In danh sách
    </button>
  </div>

  <div class="content">

    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa / Buồng</div>
        <ul class="tree">
          <?php if (!$biGioiHan || count($dsKhoaDuocXem) > 1): ?>
          <li class="<?php echo ($filter_khoa == 0) ? 'active' : ''; ?>"
              onclick="window.location.href='quanlygiuongbenh.php'"
              style="cursor:pointer;">
            <span><?php echo $biGioiHan ? 'Tất cả khoa được phân quyền' : 'Tất cả khoa'; ?></span>
            <span class="count"><?php echo $tong_giuong_toan_vien; ?></span>
          </li>
          <?php endif; ?>

          <?php foreach ($danh_sach_khoa as $khoa): ?>
            <li class="<?php echo ($filter_khoa == $khoa['MaKhoa']) ? 'active' : ''; ?>"
                onclick="window.location.href='quanlygiuongbenh.php?MaKhoa=<?php echo $khoa['MaKhoa']; ?>'"
                style="cursor:pointer;">
              <span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span>
              <span class="count"><?php echo htmlspecialchars($khoa['SoLuongGiuong']); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Buồng bệnh</div>
        <ul class="tree">
          <?php if (empty($du_lieu_buong)): ?>
            <li style="cursor:default;"><span style="color:#999;font-style:italic;">Không có buồng</span></li>
          <?php else: ?>
            <?php foreach ($du_lieu_buong as $buong): ?>
              <li style="cursor:default;">
                <span><?php echo htmlspecialchars($buong['TenPhong']); ?></span>
                <span class="count"><?php echo $buong['so_giuong']; ?></span>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích trạng thái</div>
        <div class="legend-item"><span class="swatch sw-empty"></span><span>Giường trống</span></div>
        <div class="legend-item"><span class="swatch sw-occupied"></span><span>Đang có bệnh nhân</span></div>
        <div class="legend-item"><span class="swatch sw-cleaning"></span><span>Đang vệ sinh</span></div>
        <div class="legend-item"><span class="swatch sw-maintenance"></span><span>Bảo trì / Hỏng</span></div>
      </div>
    </aside>

    <!-- MAIN -->
    <main class="main">

      <div class="page-head">
        <div class="page-title">
          Sơ đồ giường bệnh <span>· <?php echo htmlspecialchars($ten_khoa_hien_tai); ?></span>
        </div>
        <div class="head-tools">
          <div class="search-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="search-input" placeholder="Tìm mã giường, tên bệnh nhân...">
          </div>
          <select class="select" id="status-select">
            <option value="">Tất cả trạng thái</option>
            <option value="empty">Giường trống</option>
            <option value="occupied">Đang có bệnh nhân</option>
            <option value="cleaning">Đang vệ sinh</option>
            <option value="maintenance">Bảo trì</option>
          </select>
        </div>
      </div>

      <div class="stats">
        <div class="stat total">
          <div class="lbl">Tổng số giường</div>
          <div class="val"><?php echo $tong_giuong; ?></div>
        </div>
        <div class="stat occupied">
          <div class="lbl">Đang sử dụng</div>
          <div class="val"><?php echo $dang_su_dung; ?></div>
        </div>
        <div class="stat empty">
          <div class="lbl">Giường trống</div>
          <div class="val"><?php echo $giuong_trong; ?></div>
        </div>
        <div class="stat unavailable">
          <div class="lbl">Vệ sinh / Bảo trì</div>
          <div class="val"><?php echo $khong_kha_dung; ?></div>
        </div>
      </div>

      <div class="chips">
        <button class="chip active" data-filter="">Tất cả</button>
        <button class="chip" data-filter="empty">Giường trống</button>
        <button class="chip" data-filter="occupied">Đang có bệnh nhân</button>
        <button class="chip" data-filter="cleaning">Đang vệ sinh</button>
        <button class="chip" data-filter="maintenance">Bảo trì</button>
      </div>

      <?php if (empty($du_lieu_buong)): ?>
        <p style="padding: 20px; color: #666;">Không có dữ liệu buồng bệnh<?php echo $filter_khoa > 0 ? ' trong khoa đã chọn' : ''; ?>.</p>
      <?php else: ?>
        <?php foreach ($du_lieu_buong as $buong): ?>
        <section class="room" data-room="<?php echo htmlspecialchars($buong['MaPhong']); ?>">
          <div class="room-head">
            <span class="name"><?php echo htmlspecialchars($buong['TenPhong']); ?></span>
            <span class="sub"><?php echo htmlspecialchars($buong['TenKhoa'] . ' · ' . $buong['TenTang']); ?></span>
            <span class="badge"><?php echo htmlspecialchars($buong['so_giuong']); ?> giường</span>
          </div>
          <div class="bed-grid">
            <?php if (empty($buong['danh_sach_giuong'])): ?>
              <p style="padding: 10px; color: #666;">Buồng này chưa có giường.</p>
            <?php else: ?>
              <?php foreach ($buong['danh_sach_giuong'] as $giuong): 
                  $css_class = getBedCssClass($giuong['TenTrangThai'] ?? '');
                  $ten_hien_thi = !empty($giuong['HoTen']) ? htmlspecialchars($giuong['HoTen']) : htmlspecialchars($giuong['TenTrangThai']);
                  if (!empty($giuong['HoTen'])) {
                      $tuoi = tinhTuoi($giuong['NgaySinh']);
                      $meta_hien_thi = htmlspecialchars($giuong['GioiTinh'] . ' · ' . $tuoi . ' tuổi · HS ' . $giuong['MaHoSo']);
                  } else {
                      $meta_hien_thi = 'Giường thường · 1 người';
                  }
              ?>
              <div class="bed <?php echo $css_class; ?>" 
                   data-status="<?php echo $css_class; ?>"
                   data-code="<?php echo htmlspecialchars($giuong['MaGiuong']); ?>"
                   data-name="<?php echo htmlspecialchars($giuong['HoTen'] ?? ''); ?>">
                <div class="bed-head">
                  <span class="bed-code"><?php echo htmlspecialchars($giuong['MaGiuong']); ?></span>
                  <span class="dot"></span>
                </div>
                <div class="bed-name"><?php echo $ten_hien_thi; ?></div>
                <div class="bed-meta"><?php echo $meta_hien_thi; ?></div>
                <div class="tag"><?php echo htmlspecialchars($giuong['TenTrangThai']); ?></div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
        <?php endforeach; ?>
      <?php endif; ?>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Tổng: <?php echo $tong_giuong; ?> giường · Trống: <?php echo $giuong_trong; ?> · Đang dùng: <?php echo $dang_su_dung; ?> · Không khả dụng: <?php echo $khong_kha_dung; ?></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item"><?php echo date('d/m/Y H:i'); ?></div>
    <div class="sb-item">CAPS</div>
  </footer>

</div>

<script>
var CO_QUYEN_SUA_GIUONG = <?php echo $coQuyenSuaGiuong ? 'true' : 'false'; ?>;

document.querySelectorAll('.chip').forEach(function (chip) {
  chip.addEventListener('click', function () {
    document.querySelectorAll('.chip').forEach(function (c) { c.classList.remove('active'); });
    this.classList.add('active');
    filterBedsByStatus(this.dataset.filter);
  });
});

function filterBedsByStatus(status) {
  document.querySelectorAll('.room').forEach(function (room) {
    var visibleCount = 0;
    room.querySelectorAll('.bed').forEach(function (bed) {
      if (status === '' || bed.dataset.status === status) { bed.style.display = ''; visibleCount++; }
      else { bed.style.display = 'none'; }
    });
    room.style.display = (visibleCount > 0) ? '' : 'none';
  });
}

document.getElementById('status-select').addEventListener('change', function () {
  var val = this.value;
  document.querySelectorAll('.chip').forEach(function (c) { c.classList.toggle('active', c.dataset.filter === val); });
  filterBedsByStatus(val);
});

document.getElementById('search-input').addEventListener('input', function () {
  var kw = this.value.toLowerCase().trim();
  document.querySelectorAll('.room').forEach(function (room) {
    var visibleCount = 0;
    room.querySelectorAll('.bed').forEach(function (bed) {
      var code = (bed.dataset.code || '').toLowerCase();
      var name = (bed.dataset.name || '').toLowerCase();
      var text = bed.textContent.toLowerCase();
      if (kw === '' || code.includes(kw) || name.includes(kw) || text.includes(kw)) { bed.style.display = ''; visibleCount++; }
      else { bed.style.display = 'none'; }
    });
    room.style.display = (visibleCount > 0) ? '' : 'none';
  });
});

document.querySelectorAll('.bed').forEach(function (bed) {
  bed.addEventListener('click', function () {
    var bedCode = this.querySelector('.bed-code').textContent;
    var bedName = this.querySelector('.bed-name').textContent;
    var status = this.querySelector('.tag').textContent;
    if (!CO_QUYEN_SUA_GIUONG) {
        alert('Chi tiết giường: ' + bedCode + '\nTrạng thái: ' + status + '\nBệnh nhân: ' + bedName + '\n\n(Bạn chỉ có quyền xem)');
        return;
    }
    alert('Chi tiết giường: ' + bedCode + '\nTrạng thái: ' + status + '\nBệnh nhân: ' + bedName);
  });
});
</script>

</body>
</html>