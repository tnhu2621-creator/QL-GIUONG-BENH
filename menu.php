<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(0, '/web/', '', false, true);
    session_start();
}

// ============================================================
// 🔧 DÒ TÌM PATH FILE database.php + check_quyen.php
// ============================================================
function findFile($candidates) {
    foreach ($candidates as $f) {
        if (file_exists($f)) return $f;
    }
    return null;
}

$db_file = findFile([
    __DIR__ . '/../config/database.php',
    __DIR__ . '/config/database.php',
    __DIR__ . '/../../config/database.php'
]);
if (!$db_file) {
    die('❌ Không tìm thấy config/database.php');
}
require_once $db_file;

$cq_file = findFile([
    __DIR__ . '/check_quyen.php',
    __DIR__ . '/module1/check_quyen.php',
    __DIR__ . '/../module1/check_quyen.php'
]);
if (!$cq_file) {
    die('❌ Không tìm thấy check_quyen.php');
}
require_once $cq_file;

// ============================================================
// XÁC ĐỊNH VAI TRÒ
// ============================================================
$vai_tro_hien_tai = $_SESSION['vai_tro'] ?? '';
$ho_ten_hien_tai  = $_SESSION['ho_ten']  ?? '';
$vai_tro_lower    = mb_strtolower($vai_tro_hien_tai, 'UTF-8');
$la_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

$current_file = basename($_SERVER['PHP_SELF'] ?? '');

function isMenuActive($files, $current_file) {
    if (!is_array($files)) $files = [$files];
    foreach ($files as $f) {
        if (strcasecmp($f, $current_file) === 0) return true;
    }
    return false;
}

function hienThiMenu($chucNang) {
    return coQuyen($chucNang, 'xem');
}

$active_hethong    = isMenuActive(['hethong.php', 'phanquyennguoidung.php', 'nhatkytruycap.php', 'saoluuphuchoi.php'], $current_file);
$active_danhmuc    = isMenuActive(['quanlydanhmuc.php'], $current_file);
$active_giuongbenh = isMenuActive(['quanlygiuongbenh.php', 'capnhattrangthaigiuong.php', 'them_suaxoa_giuong.php', 'lichsusudunggiuong.php'], $current_file);
$active_tiepnhan   = isMenuActive(['tiepnhanbenhnhan.php', 'chuyengiuong.php', 'danhsachbenhnhanchogiuong.php', 'xuatvien.php'], $current_file);
$active_lichtruc   = isMenuActive(['phanCongLichTrucTheoNgay.php', 'lapLichTrucTheoTuan.php', 'dangKyCaTruc.php', 'xemLichTrucKhoa.php'], $current_file);

// ✅ Bổ sung các file báo cáo mới vào nhóm active
$active_baocao     = isMenuActive([
    'baoCaoCongSuatSuDungGiuong.php',
    'bienDongGiuongBenh.php',
    'bienDongKhoa.php',
    'canhBaoQuaTaiGiuong.php',
    'lichSuBienDong.php'
], $current_file);

$active_trogip     = isMenuActive(['huongdansudung.php', 'videohuongdan.php'], $current_file);

$base = '/web';
?>
<nav class="menubar" id="main-menubar">

  <!-- 1. Hệ thống — 🔧 CHỈ ADMIN MỚI THẤY -->
  <?php if ($la_admin): ?>
  <div class="menu <?php echo $active_hethong ? 'active' : ''; ?>" data-menu="hethong">
    <span class="menu-label">Hệ thống</span>
    <ul class="menu-dropdown">
      <li class="sep"></li>
      <li><a href="<?php echo $base; ?>/module1/hethong.php">Cấu hình hệ thống</a></li>
      <li><a href="<?php echo $base; ?>/module1/phanquyennguoidung.php">Phân quyền người dùng</a></li>
      <li><a href="<?php echo $base; ?>/module1/nhatkytruycap.php">Nhật ký truy cập</a></li>
      <li class="sep"></li>
      <li><a href="<?php echo $base; ?>/module1/saoluuphuchoi.php">Sao lưu dữ liệu <span class="shortcut">Ctrl+B</span></a></li>
    </ul>
  </div>
  <?php endif; ?>

  <!-- 2. Quản lý danh mục -->
  <?php if ($la_admin || hienThiMenu('Quản lý danh mục')): ?>
  <div class="menu <?php echo $active_danhmuc ? 'active' : ''; ?>" data-menu="danhmuc">
    <span class="menu-label">Quản lý danh mục</span>
    <ul class="menu-dropdown">
      <li><a href="<?php echo $base; ?>/module1/quanlydanhmuc.php">Tầng / Khoa / Phòng / Giường</a></li>
    </ul>
  </div>
  <?php endif; ?>

  <!-- 3. Quản lý giường bệnh -->
  <?php if ($la_admin || hienThiMenu('Sơ đồ giường bệnh')): ?>
  <div class="menu <?php echo $active_giuongbenh ? 'active' : ''; ?>" data-menu="giuongbenh">
    <span class="menu-label">Quản lý giường bệnh</span>
    <ul class="menu-dropdown">
      <li><a href="<?php echo $base; ?>/module2/quanlygiuongbenh.php">Sơ đồ giường bệnh </a></li>
      <li><a href="<?php echo $base; ?>/module2/capnhattrangthaigiuong.php">Cập nhật trạng thái giường</a></li>
      <li class="sep"></li>
      <li><a href="<?php echo $base; ?>/module2/lichsusudunggiuong.php">Lịch sử sử dụng giường</a></li>
    </ul>
  </div>
  <?php endif; ?>

  <!-- 4. Tiếp nhận và chuyển giường -->
  <?php if ($la_admin || hienThiMenu('Tiếp nhận & chuyển giường')): ?>
  <div class="menu <?php echo $active_tiepnhan ? 'active' : ''; ?>" data-menu="tiepnhan">
    <span class="menu-label">Tiếp nhận và chuyển giường</span>
    <ul class="menu-dropdown">
      <li><a href="<?php echo $base; ?>/module1/tiepnhanbenhnhan.php">Tiếp nhận bệnh nhân vào giường</a></li>
      <li><a href="<?php echo $base; ?>/module2/chuyengiuong.php">Chuyển giường</a></li>
      <li><a href="<?php echo $base; ?>/module2/danhsachbenhnhanchogiuong.php">Danh sách bệnh nhân chờ giường</a></li>
      <li><a href="<?php echo $base; ?>/module2/xuatvien.php">Xuất viện</a></li>
    </ul>
  </div>
  <?php endif; ?>

  <!-- 5. Phân công lịch trực -->
  <?php if ($la_admin || hienThiMenu('Phân công lịch trực')): ?>
  <div class="menu <?php echo $active_lichtruc ? 'active' : ''; ?>" data-menu="lichtruc">
    <span class="menu-label">Phân công lịch trực</span>
    <ul class="menu-dropdown">
      <li><a href="<?php echo $base; ?>/module2/phanCongLichTrucTheoNgay.php">Lập lịch trực theo ngày</a></li>
      <li><a href="<?php echo $base; ?>/module2/lapLichTrucTheoTuan.php">Lập lịch trực theo tuần</a></li>
      <li><a href="<?php echo $base; ?>/module2/dangKyCaTruc.php">Đăng ký ca trực</a></li>
      <li class="sep"></li>
      <li><a href="<?php echo $base; ?>/module2/xemLichTrucKhoa.php">Xem lịch trực khoa</a></li>
    </ul>
  </div>
  <?php endif; ?>

  <!-- 6. Báo cáo thống kê — 🔧 BỔ SUNG 4 MỤC MỚI -->
  <?php if ($la_admin || hienThiMenu('Báo cáo thống kê')): ?>
  <div class="menu <?php echo $active_baocao ? 'active' : ''; ?>" data-menu="baocao">
    <span class="menu-label">Thống kê</span>
    <ul class="menu-dropdown">
      <li><a href="<?php echo $base; ?>/module3/baoCaoCongSuatSuDungGiuong.php">Báo cáo công suất sử dụng giường</a></li>
      <li><a href="<?php echo $base; ?>/module3/bienDongGiuongBenh.php">Biến động giường bệnh</a></li>
      <li><a href="<?php echo $base; ?>/module3/bienDongKhoa.php">Biến động khoa</a></li>
      <li><a href="<?php echo $base; ?>/module3/canhBaoQuaTaiGiuong.php">Cảnh báo quá tải giường</a></li>
      <li><a href="<?php echo $base; ?>/module3/lichSuBienDong.php">Lịch sử biến động</a></li>
      <li class="sep"></li>
    </ul>
  </div>
  <?php endif; ?>

  <!-- 7. Trợ giúp (ai cũng thấy) -->
<div class="menu <?php echo $active_trogip ? 'active' : ''; ?>" data-menu="trogip">
  <span class="menu-label">Trợ giúp</span>
  <ul class="menu-dropdown">
    <li>
      <a href="<?php echo $base; ?>/huongdansudung.php">
        Hướng dẫn sử dụng <span class="shortcut">F1</span>
      </a>
    </li>
  </ul>
</div>

  <!-- 8. Khu vực người dùng + Đăng xuất -->
  <div class="user-area" style="margin-left: auto; display: flex; align-items: center; height: 40px;">

    <?php if (!empty($ho_ten_hien_tai)): ?>
    <div class="user-info" style="display: flex; align-items: center; gap: 6px; padding: 0 14px; color: #555; font-size: 13px; border-right: 1px solid #e0e0e0;">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
      <span><?php echo htmlspecialchars($ho_ten_hien_tai); ?></span>
      <?php if ($la_admin): ?>
        <span style="font-size:10px;background:#e1effa;color:#0078d4;padding:1px 6px;border-radius:8px;font-weight:600;">ADMIN</span>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <a href="<?php echo $base; ?>/module1/dangxuat.php"
       class="logout-btn"
       style="display: inline-flex; align-items: center; gap: 6px; padding: 0 16px; height: 40px; color: #c42b1c; font-weight: 600; font-size: 13px; text-decoration: none; transition: background 0.15s;"
       onmouseover="this.style.background='#fde7e5';"
       onmouseout="this.style.background='transparent';"
       onclick="return confirm('Bạn có chắc chắn muốn đăng xuất khỏi hệ thống?');">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Đăng xuất
    </a>
  </div>
</nav>