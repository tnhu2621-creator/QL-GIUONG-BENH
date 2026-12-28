<?php
session_start();

// ==================== KẾT NỐI CSDL ====================
require_once __DIR__ . '/../config/database.php';
if (file_exists(__DIR__ . '/../config/auth.php')) {
    require_once __DIR__ . '/../config/auth.php';
}

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? ($_SESSION['role'] ?? 'Nhân viên');

// Nhận diện vai trò Admin (hỗ trợ cả hàm laAdmin() nếu có và các cách lưu vai trò phổ biến)
$is_admin = (
    (function_exists('laAdmin') && laAdmin()) ||
    strtoupper(trim((string)$vai_tro_nv)) === 'ADMIN' ||
    mb_strtolower(trim((string)$vai_tro_nv), 'UTF-8') === 'quản trị viên' ||
    (isset($_SESSION['ma_quyen']) && (int)$_SESSION['ma_quyen'] === 1)
);

// ==================== XÁC ĐỊNH KHOA CỦA TÀI KHOẢN ĐĂNG NHẬP ====================
$ma_khoa_dang_nhap = 0;

if (isset($_SESSION['ma_khoa']) && intval($_SESSION['ma_khoa']) > 0) {
    $ma_khoa_dang_nhap = intval($_SESSION['ma_khoa']);
} elseif (isset($_SESSION['MaKhoa']) && intval($_SESSION['MaKhoa']) > 0) {
    $ma_khoa_dang_nhap = intval($_SESSION['MaKhoa']);
} else {
    // Dự phòng: Nếu lúc đăng nhập chưa lưu ma_khoa vào SESSION thì truy vấn từ bảng nhan_vien
    try {
        $ma_nv_lookup = $_SESSION['ma_nhan_vien'] ?? $_SESSION['MaNhanVien'] ?? $_SESSION['user_id'];
        $stmt_khoa_nv = $pdo->prepare("SELECT MaKhoa FROM nhan_vien WHERE MaNhanVien = ? LIMIT 1");
        $stmt_khoa_nv->execute([$ma_nv_lookup]);
        $row_khoa_nv = $stmt_khoa_nv->fetch(PDO::FETCH_ASSOC);
        if ($row_khoa_nv && intval($row_khoa_nv['MaKhoa']) > 0) {
            $ma_khoa_dang_nhap = intval($row_khoa_nv['MaKhoa']);
            $_SESSION['ma_khoa'] = $ma_khoa_dang_nhap;
        }
    } catch (PDOException $e) {
        $ma_khoa_dang_nhap = 0;
    }
}

if (!$is_admin && $ma_khoa_dang_nhap <= 0) {
    die('Tài khoản của bạn chưa được gán khoa trực thuộc nên không thể xem lịch trực khoa.');
}

// ==================== XỬ LÝ THAM SỐ LỌC ====================
$filter_chuc_danh = $_GET['chuc_danh'] ?? '';
$filter_ca = $_GET['ca'] ?? '';
$filter_nhan_vien = $_GET['nhan_vien'] ?? '';
$view_mode = $_GET['view'] ?? 'tuan';

if ($is_admin) {
    // Admin được phép chọn khoa qua ?MaKhoa=...; nếu chưa truyền sẽ lấy khoa hoạt động đầu tiên
    $filter_khoa = isset($_GET['MaKhoa']) ? intval($_GET['MaKhoa']) : 0;
} else {
    // Nhân viên thường khóa cứng theo khoa của tài khoản
    $filter_khoa = $ma_khoa_dang_nhap;
}

// ==================== TÍNH TOÁN TUẦN HIỆN TẠI ====================
$today = new DateTime();
$week_start = clone $today;
$week_start->modify('monday this week');
$week_end = clone $week_start;
$week_end->modify('sunday this week');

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
        'LANH_DAO'   => ['text' => 'Lãnh đạo',   'prefix' => 'LĐ. ', 'avatar' => 'avatar-ld',  'key' => 'lanh_dao'],
        'BAC_SI'     => ['text' => 'Bác sĩ',     'prefix' => 'BS. ', 'avatar' => 'avatar-bs',  'key' => 'bac_si'],
        'DIEU_DUONG' => ['text' => 'Điều dưỡng', 'prefix' => 'ĐĐ. ', 'avatar' => 'avatar-dd',  'key' => 'dieu_duong'],
        'HO_LY'      => ['text' => 'Hộ lý',      'prefix' => 'HL. ', 'avatar' => 'avatar-hl',  'key' => 'ho_ly'],
    ];
    if (isset($map[$chuc_danh])) return $map[$chuc_danh];
    return ['text' => $chuc_danh ?: 'Khác', 'prefix' => 'NV. ', 'avatar' => 'avatar-khac', 'key' => 'khac'];
}

// ==================== HÀM LẤY TÊN THỨ ====================
function getThuText($date_str) {
    $thu = (int)date('N', strtotime($date_str));
    return ($thu == 7) ? 'Chủ nhật' : 'Thứ ' . ($thu + 1);
}

// ==================== LẤY DỮ LIỆU TỪ DATABASE ====================
try {
    // --- LẤY THÔNG TIN BỆNH VIỆN TỪ CẤU HÌNH (ĐỒNG BỘ VỚI FILE BÁO CÁO) ---
    $ten_benh_vien = 'Bệnh viện Đa khoa Trung ương';
    $dia_chi_benh_vien = '';

    try {
        $st = $pdo->prepare("SELECT MaCauHinh, GiaTri FROM CAU_HINH WHERE MaCauHinh IN ('ten_benh_vien', 'dia_chi')");
        $st->execute();
        foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) {
            if ($k === 'ten_benh_vien' && $v !== '') $ten_benh_vien = $v;
            if ($k === 'dia_chi' && $v !== '')       $dia_chi_benh_vien = $v;
        }
    } catch (Throwable $e) {
        // Giữ mặc định nếu có lỗi kết nối hoặc sai tên bảng
    }

    // 1. Lấy danh sách khoa (Admin xem được toàn bộ khoa hoạt động; nhân viên thường chỉ xem khoa của mình)
    if ($is_admin) {
        $stmt_ds_khoa = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY MaKhoa");
        $ds_khoa = $stmt_ds_khoa->fetchAll(PDO::FETCH_ASSOC);
        if ($filter_khoa <= 0 && !empty($ds_khoa)) {
            $filter_khoa = intval($ds_khoa[0]['MaKhoa']);
        }
    } else {
        $stmt_ds_khoa = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $stmt_ds_khoa->execute([$filter_khoa]);
        $ds_khoa = $stmt_ds_khoa->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Lấy tên khoa hiện tại
    $ten_khoa_hien_tai = 'Khoa #' . $filter_khoa;
    foreach ($ds_khoa as $k_item) {
        if (intval($k_item['MaKhoa']) === $filter_khoa) {
            $ten_khoa_hien_tai = $k_item['TenKhoa'];
            break;
        }
    }

    // 3. Xây dựng điều kiện WHERE dùng chung
    $where = ["lt.NgayTruc BETWEEN ? AND ?"];
    $params = [$start_date_str, $end_date_str];

    if ($filter_khoa > 0) {
        $where[] = "nv.MaKhoa = ?";
        $params[] = $filter_khoa;
    }
    if (!empty($filter_chuc_danh)) {
        $where[] = "nv.ChucDanh = ?";
        $params[] = $filter_chuc_danh;
    }
    if (!empty($filter_ca)) {
        $where[] = "lt.CaTruc = ?";
        $params[] = $filter_ca;
    }
    if (!empty($filter_nhan_vien)) {
        $where[] = "nv.HoTen LIKE ?";
        $params[] = '%' . $filter_nhan_vien . '%';
    }

    $where_sql = implode(" AND ", $where);
    $sql_lich = "SELECT lt.NgayTruc, lt.CaTruc, nv.MaNhanVien, nv.HoTen, nv.ChucDanh, nv.MaKhoa
                 FROM dang_ky_ca_truc lt
                 JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
                 WHERE $where_sql
                 ORDER BY lt.NgayTruc, FIELD(lt.CaTruc, 'SANG', 'CHIEU', 'DEM'), nv.HoTen";
    $stmt = $pdo->prepare($sql_lich);
    $stmt->execute($params);
    $ds_lich = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ==================== XỬ LÝ IN LỊCH (PDF) ====================
    if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
        $TEN_CA_IN = ['SANG' => 'Ca Sáng', 'CHIEU' => 'Ca Chiều', 'DEM' => 'Ca Tối'];
        ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Danh sách lịch trực khoa — In/PDF</title>
<style>
  @page { size: A4 portrait; margin: 15mm; }
  body {
    font-family: 'Times New Roman', Times, serif;
    font-size: 13px; color: #000; margin: 0; padding: 0;
  }
  .header { text-align: center; margin-bottom: 20px; }
  .header h1 { font-size: 18px; margin: 0 0 5px 0; text-transform: uppercase; }
  .header h2 { font-size: 22px; margin: 10px 0 5px 0; text-transform: uppercase; }
  .meta-info { margin-bottom: 15px; display: flex; justify-content: space-between; font-size: 13px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  th, td { border: 1px solid #000; padding: 6px 8px; }
  th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
  .center { text-align: center; }
  .footer { margin-top: 30px; display: flex; justify-content: space-between; }
  .footer-left { width: 50%; }
  .signature { text-align: center; width: 250px; }
  .signature p { margin: 0; }
  .signature .space { height: 60px; }
  .print-actions { text-align: center; margin-top: 30px; }
  .print-actions button {
    padding: 10px 20px; font-size: 14px; cursor: pointer;
    border: 0; border-radius: 4px; background: #0078d4; color: #fff;
    margin: 0 5px;
  }
  .print-actions .btn-close { background: #fff; color: #333; border: 1px solid #ccc; }

  @media print {
    .print-actions { display: none; }
    body { padding: 0; }
  }
</style>
</head>
<body>
  <div class="header">
    <h1><?php echo htmlspecialchars($ten_benh_vien); ?></h1>
    <?php if (!empty($dia_chi_benh_vien)): ?>
        <p style="margin: 0 0 5px 0; font-size: 13px;"><?php echo htmlspecialchars($dia_chi_benh_vien); ?></p>
    <?php endif; ?>
    <h2>Danh sách lịch trực khoa</h2>
  </div>

  <div class="meta-info">
    <div>
      <strong>Khoa:</strong> <?php echo htmlspecialchars($ten_khoa_hien_tai); ?><br>
      <strong>Tuần:</strong> <?php echo $week_number; ?>/<?php echo $year; ?> (<?php echo $display_week_range; ?>)
    </div>
    <div style="text-align: right;">
      <strong>Người lập:</strong> <?php echo htmlspecialchars($ho_ten_nv); ?><br>
      <strong>Ngày in:</strong> <?php echo date('d/m/Y H:i'); ?>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th style="width: 40px;">STT</th>
        <th style="width: 90px;">Ngày trực</th>
        <th style="width: 80px;">Thứ</th>
        <th style="width: 100px;">Ca trực</th>
        <th style="width: 80px;">Mã NV</th>
        <th>Họ và tên</th>
        <th style="width: 120px;">Chức danh</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $stt = 1;
      if (empty($ds_lich)):
      ?>
      <tr>
        <td colspan="7" class="center" style="padding: 20px;">Không có dữ liệu lịch trực.</td>
      </tr>
      <?php else: ?>
        <?php foreach ($ds_lich as $row):
            $r = getRoleInfo($row['ChucDanh']);
            $thu_text = getThuText($row['NgayTruc']);
            $date_text = date('d/m/Y', strtotime($row['NgayTruc']));
        ?>
        <tr>
          <td class="center"><?php echo $stt++; ?></td>
          <td class="center"><?php echo $date_text; ?></td>
          <td class="center"><?php echo $thu_text; ?></td>
          <td class="center"><?php echo $TEN_CA_IN[$row['CaTruc']] ?? $row['CaTruc']; ?></td>
          <td class="center"><?php echo (int)$row['MaNhanVien']; ?></td>
          <td><?php echo htmlspecialchars($r['prefix'] . $row['HoTen']); ?></td>
          <td><?php echo $r['text']; ?></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="footer">
    <div class="footer-left">
      <strong>Tổng số lượt trực:</strong> <?php echo count($ds_lich); ?> lượt
    </div>
    <div class="signature">
      <p><strong>Người lập biểu</strong></p>
      <p><i>(Ký, ghi rõ họ tên)</i></p>
      <div class="space"></div>
      <p><strong><?php echo htmlspecialchars($ho_ten_nv); ?></strong></p>
    </div>
  </div>

  <div class="print-actions">
    <button onclick="window.print()">🖨️ In / Lưu PDF</button>
    <button class="btn-close" onclick="window.close()">Đóng</button>
  </div>

  <script>
    window.addEventListener('load', function () {
      setTimeout(function () { window.print(); }, 500);
    });
  </script>
</body>
</html>
        <?php
        exit;
    }
    // ==================== HẾT KHỐI XỬ LÝ IN ====================

    // Tổ chức dữ liệu cho giao diện
    $schedule = [];
    $thong_ke_nhan_vien = [];
    $ca_list = ['SANG', 'CHIEU', 'DEM'];

    for ($i = 0; $i < 7; $i++) {
        $date = date('Y-m-d', strtotime($start_date_str . " +$i days"));
        foreach ($ca_list as $ca) $schedule[$date][$ca] = [];
    }

    foreach ($ds_lich as $row) {
        $schedule[$row['NgayTruc']][$row['CaTruc']][] = $row;

        $ma = $row['MaNhanVien'];
        if (!isset($thong_ke_nhan_vien[$ma])) {
            $thong_ke_nhan_vien[$ma] = [
                'HoTen' => $row['HoTen'],
                'ChucDanh' => $row['ChucDanh'],
                'SoCa' => 0
            ];
        }
        $thong_ke_nhan_vien[$ma]['SoCa']++;
    }

    // 4. Thống kê
    $tong_ca_truc = 21;
    $so_ca_co_nguoi = 0;
    $so_ca_trong = 0;
    $so_bac_si = 0;
    $so_dieu_duong = 0;

    foreach ($ds_lich as $row) {
        $cd = $row['ChucDanh'];
        if ($cd === 'BAC_SI') $so_bac_si++;
        elseif ($cd === 'DIEU_DUONG') $so_dieu_duong++;
    }

    for ($i = 0; $i < 7; $i++) {
        $date = date('Y-m-d', strtotime($start_date_str . " +$i days"));
        foreach ($ca_list as $ca) {
            if (!empty($schedule[$date][$ca])) $so_ca_co_nguoi++;
            else $so_ca_trong++;
        }
    }

    $so_nhan_vien_tham_gia = count($thong_ke_nhan_vien);

    usort($thong_ke_nhan_vien, function($a, $b) { return $b['SoCa'] - $a['SoCa']; });
    $top_nhan_vien = array_slice($thong_ke_nhan_vien, 0, 5);

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Xem lịch trực khoa — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/xemLichTrucKhoa.css?v=<?php echo time(); ?>">
<script src="../js/menu-loader.js" defer></script>
<style>
  .avatar-ld { background: linear-gradient(135deg, #d97706, #f59e0b); }
  .avatar-hl { background: linear-gradient(135deg, #6b7280, #9ca3af); }
  .avatar-khac { background: linear-gradient(135deg, #4b5563, #6b7280); }
  .tree li a { text-decoration: none; color: inherit; display: flex; justify-content: space-between; width: 100%; }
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
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
      </svg>
      Làm mới
    </button>
    <button class="tbtn" onclick="inLich()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="6 9 6 2 18 2 18 9"/>
        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
        <rect x="6" y="14" width="12" height="8"/>
      </svg>
      In lịch
    </button>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title"><?php echo $is_admin ? 'Danh sách khoa' : 'Khoa của bạn'; ?></div>
        <ul class="tree">
          <?php if ($is_admin): ?>
            <?php foreach ($ds_khoa as $k_item):
                $k_id = intval($k_item['MaKhoa']);
                $is_k_active = ($k_id === $filter_khoa);
            ?>
            <li class="<?php echo $is_k_active ? 'active' : ''; ?>">
              <a href="xemLichTrucKhoa.php?MaKhoa=<?php echo $k_id; ?>&view=<?php echo urlencode($view_mode); ?>">
                <span><?php echo htmlspecialchars($k_item['TenKhoa']); ?></span>
              </a>
            </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li class="active">
              <a href="xemLichTrucKhoa.php">
                <span><?php echo htmlspecialchars($ten_khoa_hien_tai); ?></span>
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Chế độ xem</div>
        <ul class="tree view-tree">
          <li data-view="ngay" class="<?php echo ($view_mode == 'ngay') ? 'active' : ''; ?>"><span>📅</span><span>Theo ngày</span></li>
          <li data-view="tuan" class="<?php echo ($view_mode == 'tuan') ? 'active' : ''; ?>"><span>📆</span><span>Theo tuần</span></li>
          <li data-view="thang" class="<?php echo ($view_mode == 'thang') ? 'active' : ''; ?>"><span>🗓️</span><span>Theo tháng</span></li>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích ca</div>
        <div class="legend-item"><span class="shift-dot dot-morning"></span><span>Ca Sáng</span></div>
        <div class="legend-item"><span class="shift-dot dot-afternoon"></span><span>Ca Chiều</span></div>
        <div class="legend-item"><span class="shift-dot dot-night"></span><span>Ca Đêm</span></div>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chức danh</div>
        <div class="legend-item"><span class="role-dot role-bs"></span><span>Bác sĩ</span></div>
        <div class="legend-item"><span class="role-dot role-dd"></span><span>Điều dưỡng</span></div>
        <div class="legend-item"><span class="role-dot" style="background:#f59e0b;"></span><span>Lãnh đạo</span></div>
        <div class="legend-item"><span class="role-dot" style="background:#9ca3af;"></span><span>Hộ lý</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Xem lịch trực khoa</div>
          <div class="page-subtitle"><?php echo htmlspecialchars($ten_khoa_hien_tai); ?> · Tuần <?php echo $week_number; ?>/<?php echo $year; ?> · <?php echo $display_week_range; ?></div>
        </div>
        <div class="head-tools">
          <button class="icon-action" id="btn-prev" title="Trước">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
          </button>
          <button class="date-pill">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?php echo $display_week_range; ?>
          </button>
          <button class="icon-action" id="btn-next" title="Sau">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </button>
          <button class="btn-today" id="btn-today">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Hôm nay
          </button>
        </div>
      </div>

      <!-- Filter bar -->
      <form class="filter-bar" method="GET" action="xemLichTrucKhoa.php" id="filterForm">
        <?php if ($is_admin && $filter_khoa > 0): ?>
          <input type="hidden" name="MaKhoa" value="<?php echo (int)$filter_khoa; ?>">
        <?php endif; ?>
        <div class="filter-group">
          <label>Chức danh</label>
          <select name="chuc_danh">
            <option value="">Tất cả chức danh</option>
            <option value="LANH_DAO" <?php echo ($filter_chuc_danh == 'LANH_DAO') ? 'selected' : ''; ?>>Lãnh đạo</option>
            <option value="BAC_SI" <?php echo ($filter_chuc_danh == 'BAC_SI') ? 'selected' : ''; ?>>Bác sĩ</option>
            <option value="DIEU_DUONG" <?php echo ($filter_chuc_danh == 'DIEU_DUONG') ? 'selected' : ''; ?>>Điều dưỡng</option>
            <option value="HO_LY" <?php echo ($filter_chuc_danh == 'HO_LY') ? 'selected' : ''; ?>>Hộ lý</option>
          </select>
        </div>
        <div class="filter-group">
          <label>Ca trực</label>
          <select name="ca">
            <option value="">Tất cả ca</option>
            <option value="SANG" <?php echo ($filter_ca == 'SANG') ? 'selected' : ''; ?>>Ca Sáng (06:00 - 14:00)</option>
            <option value="CHIEU" <?php echo ($filter_ca == 'CHIEU') ? 'selected' : ''; ?>>Ca Chiều (14:00 - 22:00)</option>
            <option value="DEM" <?php echo ($filter_ca == 'DEM') ? 'selected' : ''; ?>>Ca Đêm (22:00 - 06:00)</option>
          </select>
        </div>
        <div class="filter-group">
          <label>Nhân viên</label>
          <div class="search-input">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" name="nhan_vien" placeholder="Tìm theo tên..." value="<?php echo htmlspecialchars($filter_nhan_vien); ?>">
          </div>
        </div>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
          </svg>
          Lọc
        </button>
        <a href="xemLichTrucKhoa.php<?php echo ($is_admin && $filter_khoa > 0) ? ('?MaKhoa=' . (int)$filter_khoa) : ''; ?>" class="btn btn-secondary" style="text-decoration:none;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
          Xóa lọc
        </a>
      </form>

      <div class="view-tabs">
        <button class="view-tab <?php echo ($view_mode == 'ngay') ? 'active' : ''; ?>" data-view="ngay">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          Theo ngày
        </button>
        <button class="view-tab <?php echo ($view_mode == 'tuan') ? 'active' : ''; ?>" data-view="tuan">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="9" y1="14" x2="9" y2="20"/><line x1="15" y1="14" x2="15" y2="20"/></svg>
          Theo tuần
        </button>
        <button class="view-tab <?php echo ($view_mode == 'thang') ? 'active' : ''; ?>" data-view="thang">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><circle cx="8" cy="14" r="1"/><circle cx="12" cy="14" r="1"/><circle cx="16" cy="14" r="1"/><circle cx="8" cy="18" r="1"/><circle cx="12" cy="18" r="1"/><circle cx="16" cy="18" r="1"/></svg>
          Theo tháng
        </button>
      </div>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng ca trực</div>
            <div class="val">21</div>
            <div class="sub">7 ngày × 3 ca</div>
          </div>
        </div>
        <div class="stat doctors">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Bác sĩ trực</div>
            <div class="val"><?php echo $so_bac_si; ?></div>
            <div class="sub">Lượt trực trong tuần</div>
          </div>
        </div>
        <div class="stat nurses">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Điều dưỡng trực</div>
            <div class="val"><?php echo $so_dieu_duong; ?></div>
            <div class="sub">Lượt trực trong tuần</div>
          </div>
        </div>
        <div class="stat staff">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng nhân viên</div>
            <div class="val"><?php echo $so_nhan_vien_tham_gia; ?></div>
            <div class="sub">Tham gia trực</div>
          </div>
        </div>
      </div>

      <!-- VIEW 1: TUẦN -->
      <div class="view-content <?php echo ($view_mode == 'tuan') ? 'active' : ''; ?>" id="view-tuan">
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
              'SANG' => ['name' => 'Ca Sáng', 'class' => 'shift-morning-label', 'dot' => 'dot-morning', 'time' => '06:00 - 14:00'],
              'CHIEU' => ['name' => 'Ca Chiều', 'class' => 'shift-afternoon-label', 'dot' => 'dot-afternoon', 'time' => '14:00 - 22:00'],
              'DEM' => ['name' => 'Ca Đêm', 'class' => 'shift-night-label', 'dot' => 'dot-night', 'time' => '22:00 - 06:00']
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
            <div class="shift-cell <?php echo empty($staff_list) ? 'empty-cell' : ''; ?> <?php echo $is_weekend ? 'weekend' : ''; ?>">
              <?php if (empty($staff_list)): ?>
                  <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Chưa phân công</span>
                  </div>
              <?php else: ?>
                  <div class="cell-staff-list">
                    <?php foreach ($staff_list as $staff):
                        $r = getRoleInfo($staff['ChucDanh']);
                    ?>
                    <div class="cell-staff">
                      <div class="mini-avatar <?php echo $r['avatar']; ?>"><?php echo getInitials($staff['HoTen']); ?></div>
                      <span class="mini-name"><?php echo $r['prefix'] . htmlspecialchars($staff['HoTen']); ?></span>
                    </div>
                    <?php endforeach; ?>
                  </div>
              <?php endif; ?>
            </div>
            <?php endfor; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- VIEW 2: NGÀY -->
      <div class="view-content <?php echo ($view_mode == 'ngay') ? 'active' : ''; ?>" id="view-ngay">
        <div class="day-view">
          <?php
          $today_date = date('Y-m-d');
          $day_shifts = [
              'SANG' => ['name' => 'Ca Sáng', 'class' => 'shift-morning', 'dot' => 'dot-morning', 'time' => '06:00 - 14:00'],
              'CHIEU' => ['name' => 'Ca Chiều', 'class' => 'shift-afternoon', 'dot' => 'dot-afternoon', 'time' => '14:00 - 22:00'],
              'DEM' => ['name' => 'Ca Đêm', 'class' => 'shift-night', 'dot' => 'dot-night', 'time' => '22:00 - 06:00']
          ];
          foreach ($day_shifts as $key => $info):
              $staff_list = $schedule[$today_date][$key] ?? [];
          ?>
          <div class="day-shift-card <?php echo $info['class']; ?>">
            <div class="day-shift-header">
              <div class="day-shift-title">
                <span class="shift-dot <?php echo $info['dot']; ?>"></span>
                <?php echo $info['name']; ?>
                <span class="day-shift-time"><?php echo $info['time']; ?></span>
              </div>
              <div class="day-shift-count"><?php echo count($staff_list); ?> người</div>
            </div>
            <div class="day-shift-body">
              <?php if (empty($staff_list)): ?>
                  <p style="padding: 20px; text-align: center; color: #666;">Chưa có nhân viên trực.</p>
              <?php else: ?>
                  <?php foreach ($staff_list as $staff):
                      $r = getRoleInfo($staff['ChucDanh']);
                  ?>
                  <div class="staff-card-lg">
                    <div class="staff-avatar-lg <?php echo $r['avatar']; ?>"><?php echo getInitials($staff['HoTen']); ?></div>
                    <div class="staff-info-lg">
                      <div class="staff-name-lg"><?php echo $r['prefix'] . htmlspecialchars($staff['HoTen']); ?></div>
                      <div class="staff-role-lg"><?php echo $r['text']; ?></div>
                    </div>
                  </div>
                  <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- VIEW 3: THÁNG -->
      <div class="view-content <?php echo ($view_mode == 'thang') ? 'active' : ''; ?>" id="view-thang">
        <div class="month-grid-wrapper">
          <div class="month-weekdays">
            <div class="weekday">Thứ 2</div>
            <div class="weekday">Thứ 3</div>
            <div class="weekday">Thứ 4</div>
            <div class="weekday">Thứ 5</div>
            <div class="weekday">Thứ 6</div>
            <div class="weekday weekend">Thứ 7</div>
            <div class="weekday weekend">Chủ nhật</div>
          </div>
          <div class="month-grid">
            <?php
            $first_day = new DateTime(date('Y-m-01'));
            $last_day = new DateTime(date('Y-m-t'));
            $start_calendar = clone $first_day;
            $start_calendar->modify('monday this week');
            $end_calendar = clone $last_day;
            $end_calendar->modify('sunday this week');

            $cursor = clone $start_calendar;
            while ($cursor <= $end_calendar):
                $is_other_month = ($cursor->format('m') !== date('m'));
                $is_today = ($cursor->format('Y-m-d') === date('Y-m-d'));
                $is_weekend = (in_array($cursor->format('N'), [6, 7]));
                $date_str = $cursor->format('Y-m-d');

                $ca_sang = isset($schedule[$date_str]['SANG']) ? count($schedule[$date_str]['SANG']) : 0;
                $ca_chieu = isset($schedule[$date_str]['CHIEU']) ? count($schedule[$date_str]['CHIEU']) : 0;
                $ca_dem = isset($schedule[$date_str]['DEM']) ? count($schedule[$date_str]['DEM']) : 0;
            ?>
            <div class="month-cell <?php echo $is_other_month ? 'other-month' : ''; ?> <?php echo $is_today ? 'today' : ''; ?> <?php echo $is_weekend ? 'weekend' : ''; ?>">
              <div class="cell-header">
                <div class="cell-date"><?php echo $cursor->format('d/m'); ?></div>
                <?php if ($is_today): ?><div class="cell-badge">Hôm nay</div><?php endif; ?>
              </div>
              <div class="cell-summary">
                <span class="sum-item <?php echo $ca_sang == 0 ? 'missing' : ''; ?>"><span class="sum-dot dot-morning"></span><?php echo $ca_sang; ?></span>
                <span class="sum-item <?php echo $ca_chieu == 0 ? 'missing' : ''; ?>"><span class="sum-dot dot-afternoon"></span><?php echo $ca_chieu; ?></span>
                <span class="sum-item <?php echo $ca_dem == 0 ? 'missing' : ''; ?>"><span class="sum-dot dot-night"></span><?php echo $ca_dem; ?></span>
              </div>
            </div>
            <?php
                $cursor->modify('+1 day');
            endwhile;
            ?>
          </div>
        </div>
      </div>

      <div class="info-panels">
        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
              Tải trực của nhân viên
            </h3>
          </div>
          <div class="info-body">
            <div class="workload-list">
              <?php if (empty($top_nhan_vien)): ?>
                  <p style="padding: 10px; color: #666;">Chưa có dữ liệu.</p>
              <?php else: ?>
                  <?php foreach ($top_nhan_vien as $nv):
                      $r = getRoleInfo($nv['ChucDanh']);
                      $percent = min(100, ($nv['SoCa'] / 5) * 100);
                  ?>
                  <div class="workload-item">
                    <div class="staff-avatar sm <?php echo $r['avatar']; ?>"><?php echo getInitials($nv['HoTen']); ?></div>
                    <div class="workload-info">
                      <div class="workload-name"><?php echo $r['prefix'] . htmlspecialchars($nv['HoTen']); ?></div>
                      <div class="workload-dept"><?php echo $r['text']; ?></div>
                    </div>
                    <div class="workload-bar">
                      <div class="bar-track">
                        <div class="bar-fill" style="width: <?php echo $percent; ?>%"></div>
                      </div>
                      <span class="workload-num"><?php echo $nv['SoCa']; ?>/5 ca</span>
                    </div>
                  </div>
                  <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
              Cảnh báo & gợi ý
            </h3>
          </div>
          <div class="info-body">
            <?php if ($so_ca_trong > 0): ?>
                <div class="alert-item warning">
                  <strong><?php echo $so_ca_trong; ?> ca chưa phân công:</strong> Cần bổ sung nhân viên cho các ca còn trống trong tuần.
                </div>
            <?php endif; ?>
            <div class="alert-item info">
              Kiểm tra tải trực của nhân viên để đảm bảo không vượt quá 5 ca/tuần.
            </div>
            <div class="alert-item success">
              <strong>Tuần <?php echo $week_number; ?>:</strong> <?php echo $so_ca_co_nguoi; ?>/21 ca đã có người trực. Còn <?php echo $so_ca_trong; ?> ca cần bổ sung.
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Khoa: <strong><?php echo htmlspecialchars($ten_khoa_hien_tai); ?></strong> · Tuần: <strong><?php echo $week_number; ?>/<?php echo $year; ?></strong> · Ca trực: <strong>21</strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>

</div>

<script>
function switchView(viewName) {
  document.querySelectorAll('.view-tab').forEach(function (t) {
    t.classList.toggle('active', t.dataset.view === viewName);
  });
  document.querySelectorAll('.view-tree li').forEach(function (li) {
    li.classList.toggle('active', li.dataset.view === viewName);
  });
  document.querySelectorAll('.view-content').forEach(function (c) {
    c.classList.remove('active');
  });
  var target = document.getElementById('view-' + viewName);
  if (target) target.classList.add('active');

  var sub = document.querySelector('.page-subtitle');
  if (sub) {
    var range = {
      ngay: 'Ngày <?php echo date("d/m/Y"); ?>',
      tuan: 'Tuần <?php echo $week_number; ?>/<?php echo $year; ?> · <?php echo $display_week_range; ?>',
      thang: 'Tháng <?php echo date("m/Y"); ?>'
    }[viewName];
    sub.textContent = '<?php echo htmlspecialchars($ten_khoa_hien_tai); ?> · ' + range;
  }

  var url = new URL(window.location.href);
  url.searchParams.set('view', viewName);
  <?php if ($is_admin && $filter_khoa > 0): ?>
    url.searchParams.set('MaKhoa', '<?php echo (int)$filter_khoa; ?>');
  <?php else: ?>
    url.searchParams.delete('MaKhoa');
  <?php endif; ?>
  window.history.replaceState({}, '', url);
}

document.querySelectorAll('.view-tab').forEach(function (tab) {
  tab.addEventListener('click', function () { switchView(this.dataset.view); });
});
document.querySelectorAll('.view-tree li').forEach(function (li) {
  li.addEventListener('click', function () { switchView(this.dataset.view); });
});

document.querySelectorAll('.cell-staff').forEach(function (staff) {
  staff.addEventListener('click', function () {
    document.querySelectorAll('.cell-staff').forEach(function (s) { s.classList.remove('selected'); });
    this.classList.add('selected');
  });
});

document.getElementById('btn-prev').addEventListener('click', function () {
  var kParam = '<?php echo ($is_admin && $filter_khoa > 0) ? ("&MaKhoa=" . (int)$filter_khoa) : ""; ?>';
  window.location.href = '?view=<?php echo $view_mode; ?>&week=<?php echo $week_number - 1; ?>' + kParam;
});
document.getElementById('btn-next').addEventListener('click', function () {
  var kParam = '<?php echo ($is_admin && $filter_khoa > 0) ? ("&MaKhoa=" . (int)$filter_khoa) : ""; ?>';
  window.location.href = '?view=<?php echo $view_mode; ?>&week=<?php echo $week_number + 1; ?>' + kParam;
});
document.getElementById('btn-today').addEventListener('click', function () {
  var kParam = '<?php echo ($is_admin && $filter_khoa > 0) ? ("?MaKhoa=" . (int)$filter_khoa) : ""; ?>';
  window.location.href = 'xemLichTrucKhoa.php' + kParam;
});

function inLich() {
  var params = new URLSearchParams();

  <?php if ($is_admin && $filter_khoa > 0): ?>
    params.set('MaKhoa', '<?php echo (int)$filter_khoa; ?>');
  <?php endif; ?>

  var form = document.getElementById('filterForm');
  if (form) {
    var chucDanh = form.querySelector('select[name="chuc_danh"]');
    var ca       = form.querySelector('select[name="ca"]');
    var nhanVien = form.querySelector('input[name="nhan_vien"]');
    if (chucDanh && chucDanh.value) params.set('chuc_danh', chucDanh.value);
    if (ca && ca.value)             params.set('ca', ca.value);
    if (nhanVien && nhanVien.value) params.set('nhan_vien', nhanVien.value);
  }

  params.set('view', '<?php echo $view_mode; ?>');
  params.set('export', 'pdf');

  window.open('xemLichTrucKhoa.php?' + params.toString(), '_blank');
}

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