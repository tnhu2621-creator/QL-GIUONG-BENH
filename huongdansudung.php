<?php
/**
 * ============================================================
 * TRANG HƯỚNG DẪN SỬ DỤNG HỆ THỐNG
 * Hệ thống Quản lý Giường bệnh — Bệnh viện Đa khoa Trung ương
 * ------------------------------------------------------------
 * File nằm cùng cấp với menu.php: /web/huongdansudung.php
 * Nhúng trực tiếp menu.php (không dùng menu-loader.js) để tránh
 * lỗi đường dẫn tương đối ../menu.php
 * ============================================================
 */
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv  = $_SESSION['ho_ten']  ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';

// Vai trò hiển thị để gợi ý nội dung phù hợp
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin  = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);
$is_doctor = (strpos($vai_tro_lower, 'bác sĩ') !== false || strpos($vai_tro_lower, 'bac_si') !== false);
$is_nurse  = (strpos($vai_tro_lower, 'điều dưỡng') !== false || strpos($vai_tro_lower, 'dieu_duong') !== false);

// Nhúng menu.php — file cùng cấp
$menu_file = __DIR__ . '/menu.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hướng dẫn sử dụng — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="css/hethong.css">
<link rel="stylesheet" href="css/menu.css">
<style>
  /* ============================================================
     TRANG HƯỚNG DẪN SỬ DỤNG — STYLE RIÊNG
     ============================================================ */

  .hd-content {
    display: flex;
    flex: 1;
    min-height: 0;
    background: #fff;
  }

  /* Sidebar điều hướng bên trái */
  .hd-sidebar {
    flex: 0 0 260px;
    background: #fafafa;
    border-right: 1px solid #e5e5e5;
    overflow-y: auto;
    padding: 16px 10px;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .hd-sidebar .side-title {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .6px;
    color: #8a8886;
    padding: 0 8px;
  }
  .hd-nav { list-style: none; display: flex; flex-direction: column; gap: 2px; padding: 0; margin: 0; }
  .hd-nav li {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 6px;
    font-size: 12.5px;
    color: #333;
    cursor: pointer;
    transition: background .12s;
    text-decoration: none;
    border-left: 3px solid transparent;
  }
  .hd-nav li:hover { background: #eaeaea; }
  .hd-nav li.active {
    background: #e1effa;
    color: #0067c0;
    font-weight: 600;
    border-left-color: #0078d4;
  }
  .hd-nav li .nav-icon {
    width: 16px; height: 16px;
    flex-shrink: 0;
    color: #0078d4;
  }
  .hd-nav li.active .nav-icon { color: #0067c0; }
  .hd-nav li .nav-num {
    margin-left: auto;
    font-size: 10px;
    background: #e5e7eb;
    color: #4b5563;
    padding: 1px 6px;
    border-radius: 8px;
    font-weight: 600;
  }
  .hd-nav li.active .nav-num { background: #0078d4; color: #fff; }

  /* Main nội dung */
  .hd-main {
    flex: 1;
    overflow-y: auto;
    padding: 24px 32px 40px;
    background: #f7f8fa;
  }
  .hd-page-head { margin-bottom: 20px; }
  .hd-page-title {
    font-size: 22px;
    font-weight: 700;
    color: #1b1b1b;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .hd-page-title .icon-badge {
    width: 40px; height: 40px;
    background: linear-gradient(135deg, #0078d4, #00b7c3);
    border-radius: 10px;
    display: grid; place-items: center;
    color: #fff;
    box-shadow: 0 4px 12px rgba(0,120,212,.28);
  }
  .hd-page-title .icon-badge svg { width: 22px; height: 22px; }
  .hd-page-sub {
    font-size: 13px;
    color: #605e5c;
    margin-top: 6px;
  }

  /* Welcome banner */
  .hd-welcome {
    background: linear-gradient(135deg, #e8f3fc, #dceafa);
    border: 1px solid #cfe0f0;
    border-radius: 10px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 20px;
  }
  .hd-welcome .avt {
    width: 44px; height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0078d4, #0067c0);
    display: grid; place-items: center;
    color: #fff; font-size: 15px; font-weight: 800;
    flex-shrink: 0;
    box-shadow: 0 3px 10px rgba(0,120,212,.3);
  }
  .hd-welcome .info { flex: 1; min-width: 0; }
  .hd-welcome .info h4 { margin: 0 0 3px; font-size: 14.5px; color: #005a9e; font-weight: 700; }
  .hd-welcome .info p { margin: 0; font-size: 12.5px; color: #555; line-height: 1.5; }
  .hd-welcome .role-tag {
    background: #fff;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 11.5px;
    color: #0078d4;
    font-weight: 700;
    border: 1px solid #cfe0f0;
    flex-shrink: 0;
  }

  /* Accordion section */
  .hd-section {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    margin-bottom: 14px;
    overflow: hidden;
    scroll-margin-top: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,.04);
    transition: box-shadow .15s;
  }
  .hd-section:hover { box-shadow: 0 2px 8px rgba(0,0,0,.07); }

  .hd-section summary {
    list-style: none;
    padding: 14px 20px;
    background: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14.5px;
    font-weight: 700;
    color: #1b1b1b;
    border-bottom: 1px solid transparent;
    transition: background .12s;
    user-select: none;
  }
  .hd-section summary::-webkit-details-marker { display: none; }
  .hd-section summary:hover { background: #f5f8fb; }
  .hd-section[open] > summary {
    background: linear-gradient(90deg, #e8f3fc, #f5f8fb);
    color: #005a9e;
    border-bottom-color: #cfe0f0;
  }
  .hd-section .sec-num {
    width: 30px; height: 30px;
    border-radius: 8px;
    background: #e1effa;
    color: #0078d4;
    display: grid; place-items: center;
    font-size: 13px; font-weight: 800;
    flex-shrink: 0;
  }
  .hd-section[open] .sec-num {
    background: #0078d4;
    color: #fff;
  }
  .hd-section .sec-title { flex: 1; }
  .hd-section .sec-sub {
    font-size: 11.5px;
    color: #8a8886;
    font-weight: 400;
    display: block;
    margin-top: 2px;
  }
  .hd-section .sec-caret {
    width: 20px; height: 20px;
    color: #8a8886;
    transition: transform .2s;
    flex-shrink: 0;
  }
  .hd-section[open] .sec-caret { transform: rotate(90deg); color: #0078d4; }

  .hd-body {
    padding: 18px 22px 22px 62px;
    font-size: 13px;
    line-height: 1.65;
    color: #374151;
  }
  .hd-body p { margin: 0 0 10px; }
  .hd-body ul, .hd-body ol { padding-left: 20px; margin: 8px 0 12px; }
  .hd-body li { margin-bottom: 6px; }
  .hd-body li strong { color: #005a9e; }
  .hd-body code {
    background: #f3f4f6;
    padding: 1px 6px;
    border-radius: 4px;
    font-family: Consolas, monospace;
    font-size: 12px;
    color: #c42b1c;
  }
  .hd-body .kbd {
    display: inline-block;
    padding: 1px 7px;
    background: #f3f4f6;
    border: 1px solid #d1d5db;
    border-bottom-width: 2px;
    border-radius: 4px;
    font-family: Consolas, monospace;
    font-size: 11.5px;
    color: #374151;
    font-weight: 600;
  }

  /* Callout boxes */
  .callout {
    display: flex;
    gap: 10px;
    padding: 10px 14px;
    border-radius: 8px;
    margin: 12px 0;
    font-size: 12.5px;
    line-height: 1.55;
  }
  .callout svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 1px; }
  .callout.info    { background: #e6f1fb; border: 1px solid #c5ddf3; color: #0b4f8a; }
  .callout.success { background: #e3f4e3; border: 1px solid #c8e6c8; color: #0b6a0b; }
  .callout.warning { background: #fef4e5; border: 1px solid #f5d9a5; color: #a86b00; }
  .callout.danger  { background: #fde7e5; border: 1px solid #f5d5d2; color: #a8231a; }
  .callout strong { font-weight: 700; }

  /* Bảng bước thao tác */
  .steps-table {
    width: 100%;
    border-collapse: collapse;
    margin: 12px 0;
    font-size: 12.5px;
  }
  .steps-table th, .steps-table td {
    border: 1px solid #e5e7eb;
    padding: 8px 12px;
    text-align: left;
    vertical-align: top;
  }
  .steps-table th {
    background: #f5f8fb;
    color: #005a9e;
    font-weight: 700;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }
  .steps-table td.step-num {
    width: 40px;
    text-align: center;
    background: #f9fbfd;
    font-weight: 700;
    color: #0078d4;
  }
  .steps-table tr:nth-child(even) td:not(.step-num) { background: #fafbfc; }

  /* Role hint */
  .role-hint {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 700;
    margin-left: 8px;
    vertical-align: middle;
  }
  .role-hint.admin  { background: #fde7e5; color: #a8231a; }
  .role-hint.doctor { background: #e1effa; color: #0067c0; }
  .role-hint.nurse  { background: #e3f4e3; color: #0b6a0b; }
  .role-hint.all    { background: #f3f4f6; color: #4b5563; }

  /* FAQ */
  .faq-item {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 12px 16px;
    margin-bottom: 10px;
  }
  .faq-item .faq-q {
    font-weight: 700;
    color: #005a9e;
    font-size: 13px;
    margin-bottom: 6px;
    display: flex;
    gap: 8px;
    align-items: flex-start;
  }
  .faq-item .faq-q::before {
    content: 'Q';
    width: 20px; height: 20px;
    background: #0078d4;
    color: #fff;
    border-radius: 4px;
    display: grid; place-items: center;
    font-size: 11px; font-weight: 800;
    flex-shrink: 0;
  }
  .faq-item .faq-a {
    font-size: 12.5px;
    color: #374151;
    padding-left: 28px;
    line-height: 1.6;
  }

  /* Quick nav top */
  .hd-quicknav {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 16px;
  }
  .hd-quicknav a {
    padding: 6px 14px;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 20px;
    font-size: 12px;
    color: #374151;
    text-decoration: none;
    font-weight: 600;
    transition: all .12s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }
  .hd-quicknav a:hover {
    background: #e1effa;
    border-color: #b8d4ee;
    color: #0067c0;
  }

  /* Back to top */
  .btn-top {
    position: fixed;
    right: 30px;
    bottom: 60px;
    width: 44px; height: 44px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0078d4, #0067c0);
    color: #fff;
    border: 0;
    cursor: pointer;
    box-shadow: 0 6px 20px rgba(0,120,212,.4);
    display: none;
    place-items: center;
    z-index: 999;
    transition: transform .15s;
  }
  .btn-top.show { display: grid; }
  .btn-top:hover { transform: translateY(-3px); }

  @media (max-width: 900px) {
    .hd-content { flex-direction: column; }
    .hd-sidebar { flex: 0 0 auto; max-height: 200px; }
    .hd-main { padding: 16px; }
    .hd-body { padding-left: 22px; }
  }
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
      <button class="wc" type="button" title="Thu nhỏ"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc" type="button" title="Phóng to"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close" type="button" title="Đóng"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <!-- ============ MENU: NHÚNG TRỰC TIẾP menu.php ============ -->
  <?php
  if (is_file($menu_file)) {
      include $menu_file;
  } else {
      echo '<nav class="menubar" style="padding:8px 14px;color:#a8231a;font-size:12.5px;">⚠️ Không tìm thấy file menu.php tại: ' . htmlspecialchars($menu_file) . '</nav>';
  }
  ?>

  <div class="hd-content">

    <!-- SIDEBAR ĐIỀU HƯỚNG -->
    <aside class="hd-sidebar">
      <div class="side-title">Mục lục hướng dẫn</div>
      <ul class="hd-nav" id="hd-nav">
        <li class="active" data-target="sec-1">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          <span>Đăng nhập / Đăng xuất</span>
          <span class="nav-num">1</span>
        </li>
        <li data-target="sec-2">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
          <span>Quản lý danh mục</span>
          <span class="nav-num">2</span>
        </li>
        <li data-target="sec-3">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/></svg>
          <span>Sơ đồ giường bệnh</span>
          <span class="nav-num">3</span>
        </li>
        <li data-target="sec-4">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
          <span>Tiếp nhận bệnh nhân</span>
          <span class="nav-num">4</span>
        </li>
        <li data-target="sec-5">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
          <span>Chuyển giường / khoa</span>
          <span class="nav-num">5</span>
        </li>
        <li data-target="sec-6">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span>Xuất viện</span>
          <span class="nav-num">6</span>
        </li>
        <li data-target="sec-7">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          <span>Lịch trực</span>
          <span class="nav-num">7</span>
        </li>
        <li data-target="sec-8">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
          <span>Báo cáo thống kê</span>
          <span class="nav-num">8</span>
        </li>
        <li data-target="sec-9">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          <span>Quản trị hệ thống</span>
          <span class="nav-num">9</span>
        </li>
        <li data-target="sec-10">
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          <span>Câu hỏi thường gặp</span>
          <span class="nav-num">10</span>
        </li>
      </ul>
    </aside>

    <!-- NỘI DUNG -->
    <main class="hd-main" id="hd-main">

      <div class="hd-page-head">
        <div class="hd-page-title">
          <div class="icon-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
          </div>
          <span>Hướng dẫn sử dụng hệ thống</span>
        </div>
        <div class="hd-page-sub">
          Tài liệu hướng dẫn dành cho tất cả nhân viên sử dụng Hệ thống Quản lý Giường bệnh Nội trú.
          Nhấn vào tiêu đề mỗi mục để mở/đóng chi tiết.
        </div>
      </div>

      <div class="hd-welcome">
        <div class="avt"><?php
          $tu = preg_split('/\s+/', trim($ho_ten_nv));
          if (count($tu) >= 2) {
            echo htmlspecialchars(mb_substr($tu[0],0,1,'UTF-8') . mb_substr(end($tu),0,1,'UTF-8'));
          } else {
            echo htmlspecialchars(mb_substr($ho_ten_nv,0,2,'UTF-8'));
          }
        ?></div>
        <div class="info">
          <h4>Xin chào, <?php echo htmlspecialchars($ho_ten_nv); ?> 👋</h4>
          <p>
            Tài liệu dưới đây mô tả chi tiết từng chức năng trong hệ thống.
            Bạn có thể dùng <span class="kbd">Ctrl</span> + <span class="kbd">F</span> để tìm nhanh từ khóa,
            hoặc bấm vào mục lục bên trái để nhảy tới nội dung tương ứng.
          </p>
        </div>
        <span class="role-tag"><?php echo htmlspecialchars($vai_tro_nv); ?></span>
      </div>

      <!-- Quick nav chips -->
      <div class="hd-quicknav">
        <a href="#sec-2">📋 Danh mục</a>
        <a href="#sec-4">🏥 Tiếp nhận</a>
        <a href="#sec-5">🔄 Chuyển giường</a>
        <a href="#sec-6">📤 Xuất viện</a>
        <a href="#sec-7">📅 Lịch trực</a>
        <a href="#sec-8">📊 Báo cáo</a>
        <a href="#sec-10">❓ FAQ</a>
      </div>

      <!-- ============ 1. ĐĂNG NHẬP ============ -->
      <details class="hd-section" id="sec-1" open>
        <summary>
          <span class="sec-num">1</span>
          <span class="sec-title">
            Đăng nhập / Đăng xuất
            <span class="sec-sub">Bắt đầu và kết thúc phiên làm việc</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p><strong>Đăng nhập:</strong></p>
          <table class="steps-table">
            <tr><th style="width:44px">Bước</th><th>Thao tác</th></tr>
            <tr><td class="step-num">1</td><td>Mở trình duyệt và truy cập đường dẫn hệ thống do Phòng CNTT cung cấp.</td></tr>
            <tr><td class="step-num">2</td><td>Nhập <strong>tên đăng nhập</strong> và <strong>mật khẩu</strong> được cấp.</td></tr>
            <tr><td class="step-num">3</td><td>Tuỳ chọn: tích <strong>Ghi nhớ đăng nhập</strong> để trình duyệt tự điền tên đăng nhập lần sau (mật khẩu KHÔNG lưu).</td></tr>
            <tr><td class="step-num">4</td><td>Nhấn nút <strong>Đăng nhập hệ thống</strong>. Hệ thống tự chuyển tới Sơ đồ giường bệnh.</td></tr>
          </table>

          <p><strong>Đăng xuất:</strong> Nhấn nút <strong>Đăng xuất</strong> ở góc phải thanh menu và xác nhận.</p>

          <div class="callout danger">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div><strong>Bảo mật:</strong> Không chia sẻ tài khoản cho người khác. Sau khi kết thúc ca trực, hãy đăng xuất để đảm bảo an toàn dữ liệu bệnh nhân.</div>
          </div>

          <div class="callout info">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <div>Quên mật khẩu? Vui lòng liên hệ <strong>Phòng CNTT</strong> để được cấp lại.</div>
          </div>
        </div>
      </details>

      <!-- ============ 2. QUẢN LÝ DANH MỤC ============ -->
      <details class="hd-section" id="sec-2">
        <summary>
          <span class="sec-num">2</span>
          <span class="sec-title">
            Quản lý danh mục (Tầng / Khoa / Phòng / Giường)
            <span class="sec-sub">Cấu hình cơ sở hạ tầng bệnh viện</span>
            <span class="role-hint admin">Quản trị viên</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p>Trang này hiển thị cây phân cấp: <strong>Tầng → Khoa → Phòng → Giường</strong>. Bấm vào mũi tên tam giác để mở/đóng từng nhánh, hoặc bấm vào biểu tượng <strong>→</strong> ở cuối mỗi dòng để xem chi tiết.</p>

          <p><strong>Thêm mới</strong> (chỉ Quản trị viên):</p>
          <ol>
            <li>Nhấn nút <strong>Thêm mới</strong> trên thanh công cụ.</li>
            <li>Chọn <strong>Loại danh mục</strong> (Tầng / Khoa / Phòng / Giường).</li>
            <li>Điền các thông tin tương ứng:
              <ul>
                <li><em>Tầng:</em> Tên tầng.</li>
                <li><em>Khoa:</em> Tên khoa + chọn Tầng chứa khoa.</li>
                <li><em>Phòng:</em> Mã phòng (VD: <code>101</code>) + Tên + chọn Khoa.</li>
                <li><em>Giường:</em> Số giường + Vị trí + chọn Phòng.</li>
              </ul>
            </li>
            <li>Nhấn <strong>Thêm mới</strong> để lưu.</li>
          </ol>

          <p><strong>Sửa thông tin:</strong> Chọn mục → nhấn <strong>Sửa</strong> → điều chỉnh → <strong>Lưu thay đổi</strong>. Có thể đổi trạng thái <em>Hoạt động / Bảo trì / Ngừng hoạt động</em>.</p>

          <p><strong>Xóa:</strong> Nhấn <strong>Xóa</strong> → tick xác nhận. Lưu ý khi xóa Tầng/Khoa/Phòng sẽ xóa luôn các mục con bên trong.</p>

          <div class="callout warning">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div>Mục đang có bệnh nhân nằm (giường, phòng, khoa) sẽ không thể xóa hoặc đổi sang trạng thái <em>Ngừng hoạt động</em>. Cần chuyển hoặc xuất viện bệnh nhân trước.</div>
          </div>
        </div>
      </details>

      <!-- ============ 3. SƠ ĐỒ GIƯỜNG ============ -->
      <details class="hd-section" id="sec-3">
        <summary>
          <span class="sec-num">3</span>
          <span class="sec-title">
            Sơ đồ giường bệnh
            <span class="sec-sub">Theo dõi tình trạng giường theo màu sắc</span>
            <span class="role-hint all">Mọi vai trò</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p>Trang <strong>Sơ đồ giường bệnh</strong> là màn hình mặc định sau khi đăng nhập. Mỗi giường là một ô vuông với màu sắc thể hiện trạng thái:</p>
          <ul>
            <li><strong style="color:#107c10">■ Xanh lá</strong> — Giường trống, sẵn sàng tiếp nhận bệnh nhân.</li>
            <li><strong style="color:#005a9e">■ Xanh dương</strong> — Giường đang có bệnh nhân nằm.</li>
            <li><strong style="color:#b45309">■ Vàng cam</strong> — Giường đang vệ sinh (chờ dọn).</li>
            <li><strong style="color:#a8231a">■ Đỏ</strong> — Giường đang bảo trì / hỏng.</li>
          </ul>

          <p><strong>Thao tác trên sơ đồ:</strong></p>
          <ul>
            <li>Dùng ô <strong>Tìm kiếm</strong> để lọc theo mã giường hoặc tên bệnh nhân.</li>
            <li>Dùng dropdown <strong>Trạng thái</strong> hoặc các nút chip (<em>Tất cả / Trống / Có BN / Vệ sinh / Bảo trì</em>) để lọc nhanh.</li>
            <li>Bấm vào ô giường để xem chi tiết (ở chế độ có quyền Sửa, bạn có thể mở trang cập nhật trạng thái).</li>
          </ul>

          <div class="callout info">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <div>Nhân viên không phải Quản trị viên chỉ thấy giường thuộc <strong>khoa mình phụ trách</strong> để đảm bảo bảo mật.</div>
          </div>
        </div>
      </details>

      <!-- ============ 4. TIẾP NHẬN ============ -->
      <details class="hd-section" id="sec-4">
        <summary>
          <span class="sec-num">4</span>
          <span class="sec-title">
            Tiếp nhận bệnh nhân vào giường
            <span class="sec-sub">Đăng ký nội trú cho bệnh nhân mới</span>
            <span class="role-hint doctor">Bác sĩ</span>
            <span class="role-hint nurse">Điều dưỡng</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p><strong>Tiếp nhận bệnh nhân có hồ sơ sẵn:</strong></p>
          <ol>
            <li>Ở danh sách chờ bên trái, bấm chọn bệnh nhân (hoặc dùng ô tìm kiếm theo tên / mã hồ sơ / CCCD / SĐT).</li>
            <li>Ở khung bên phải, chọn <strong>Khoa → Buồng → Giường trống</strong>.</li>
            <li>Điền <strong>Chẩn đoán ban đầu</strong>, chọn <strong>Bác sĩ điều trị</strong>, <strong>Mức độ ưu tiên</strong> (Bình thường / Ưu tiên cao / Cấp cứu).</li>
            <li>Kiểm tra thời gian vào viện → Nhấn <strong>Xác nhận tiếp nhận</strong>.</li>
          </ol>

          <p><strong>Tiếp nhận bệnh nhân mới (chưa có hồ sơ):</strong></p>
          <ol>
            <li>Nhấn nút <strong>Tiếp nhận mới</strong> trên thanh công cụ.</li>
            <li>Nếu bệnh nhân đã từng nhập viện, tìm theo tên/CCCD/SĐT ở ô <em>Tìm hồ sơ đã có</em> và chọn hồ sơ cũ.</li>
            <li>Nếu chưa có, điền thông tin: Họ tên, Ngày sinh, Giới tính, CCCD, SĐT, BHYT, Địa chỉ, Người liên hệ.</li>
            <li>Chọn Khoa tiếp nhận, Bác sĩ, Chẩn đoán sơ bộ.</li>
            <li>Nhấn <strong>Tiếp nhận</strong> → hệ thống chuyển về danh sách chờ để chọn giường.</li>
          </ol>

          <p><strong>In phiếu tiếp nhận:</strong> Sau khi đã chọn một bệnh nhân (ở danh sách chờ hoặc lịch sử), nhấn <strong>In phiếu tiếp nhận</strong>. Hệ thống mở tab mới với phiếu in khổ A4 sẵn sàng in hoặc lưu PDF.</p>

          <div class="callout warning">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div>Với tài khoản không phải Quản trị viên, hệ thống tự <strong>khóa khoa theo khoa của bạn</strong>. Bạn chỉ được tiếp nhận bệnh nhân vào khoa mình phụ trách.</div>
          </div>
        </div>
      </details>

      <!-- ============ 5. CHUYỂN GIƯỜNG ============ -->
      <details class="hd-section" id="sec-5">
        <summary>
          <span class="sec-num">5</span>
          <span class="sec-title">
            Chuyển giường / Chuyển khoa
            <span class="sec-sub">Di chuyển bệnh nhân giữa các giường, buồng, khoa</span>
            <span class="role-hint doctor">Bác sĩ</span>
            <span class="role-hint nurse">Điều dưỡng</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p>Hệ thống hỗ trợ <strong>2 chế độ chuyển</strong>:</p>
          <ul>
            <li><strong>Chuyển giường nội khoa:</strong> Chuyển trong cùng khoa, không đổi bác sĩ.</li>
            <li><strong>Chuyển khoa / Chuyển buồng:</strong> Chuyển sang khoa khác, cần bàn giao chuyên môn.</li>
          </ul>

          <p><strong>Thao tác:</strong></p>
          <ol>
            <li>Chọn bệnh nhân nội trú ở khung bên trái.</li>
            <li>Chọn chế độ <em>Chuyển giường nội khoa</em> hoặc <em>Chuyển khoa / Chuyển buồng</em>.</li>
            <li>Chọn <strong>Khoa đích</strong>.</li>
            <li>Điền <strong>Lý do chuyển</strong>, <strong>Ghi chú</strong>, chọn <strong>Thời gian chuyển</strong>.</li>
            <li>Kiểm tra cảnh báo ở khung cuối → Nhấn <strong>Xác nhận chuyển giường</strong>.</li>
          </ol>

          <p><strong>Hệ thống sẽ tự động:</strong></p>
          <ul>
            <li>Đóng bản ghi phân giường cũ → chuyển giường cũ sang trạng thái <em>Vệ sinh</em>.</li>
            <li>Tạo bản ghi phân giường mới danh sách bệnh nhân chờ giường.</li>
            <li>Nếu chuyển khoa: cập nhật lại <strong>khoa điều trị</strong> của bệnh nhân trong hồ sơ tiếp nhận.</li>
            <li>Ghi nhật ký truy cập.</li>
          </ul>

          <p><strong>In danh sách:</strong> Nhấn nút <strong>In danh sách</strong> trên thanh công cụ để in danh sách bệnh nhân nội trú của khoa hiện tại (khổ A4 ngang).</p>

          <div class="callout info">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <div>Không thể chuyển bệnh nhân sang giường đang có bệnh nhân khác. Hệ thống chỉ cho phép chọn giường có trạng thái <strong>Trống</strong>.</div>
          </div>
        </div>
      </details>

      <!-- ============ 6. XUẤT VIỆN ============ -->
      <details class="hd-section" id="sec-6">
        <summary>
          <span class="sec-num">6</span>
          <span class="sec-title">
            Xuất viện — Giải phóng giường
            <span class="sec-sub">Hoàn tất thủ tục ra viện cho bệnh nhân</span>
            <span class="role-hint doctor">Bác sĩ</span>
            <span class="role-hint nurse">Điều dưỡng</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p><strong>Thao tác:</strong></p>
          <ol>
            <li>Chọn bệnh nhân đang nằm viện ở danh sách bên trái.</li>
            <li>Ở khung bên phải, chọn <strong>Loại xuất viện</strong> (Ra viện / Chuyển viện / Trốn viện / Tử vong...).</li>
            <li>Nhập <strong>Chẩn đoán cuối cùng</strong>, <strong>Kết quả điều trị</strong>, <strong>Lời dặn của bác sĩ</strong>.</li>
            <li>Kiểm tra thời gian xuất viện → Nhấn <strong>Xác nhận xuất viện</strong>.</li>
          </ol>

          <p><strong>Hệ thống sẽ tự động:</strong></p>
          <ul>
            <li>Đánh dấu hồ sơ là <strong>Đã xuất viện</strong>, ghi lại ngày ra viện.</li>
            <li>Chuyển giường sang trạng thái <strong>Vệ sinh</strong>.</li>
            <li>Ghi chú vào hồ sơ tiếp nhận.</li>
          </ul>

          <p><strong>In danh sách:</strong> Nút <strong>In danh sách</strong> cho phép in danh sách bệnh nhân đang nằm viện của khoa (khổ A4 dọc).</p>

          <div class="callout success">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <div>Sau khi xuất viện, nhân viên vệ sinh cần dọn dẹp giường trong vòng 30 phút để sẵn sàng tiếp nhận bệnh nhân mới.</div>
          </div>
        </div>
      </details>

      <!-- ============ 7. LỊCH TRỰC ============ -->
      <details class="hd-section" id="sec-7">
        <summary>
          <span class="sec-num">7</span>
          <span class="sec-title">
            Phân công lịch trực
            <span class="sec-sub">Đăng ký và xem lịch trực theo tuần / tháng</span>
            <span class="role-hint all">Mọi vai trò</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p>Menu <strong>Phân công lịch trực</strong> có 4 chức năng:</p>
          <table class="steps-table">
            <tr>
              <th style="width:240px">Chức năng</th>
              <th>Mô tả</th>
            </tr>
            <tr>
              <td><strong>Lập lịch trực theo ngày</strong></td>
              <td>Xem và phân công nhân viên trực theo từng ca trong 1 ngày.</td>
            </tr>
            <tr>
              <td><strong>Lập lịch trực theo tuần</strong></td>
              <td>Bảng lưới 7 ngày × 3 ca. Cho phép thêm/sửa/xóa phân công. Xuất Excel được.</td>
            </tr>
            <tr>
              <td><strong>Đăng ký ca trực</strong></td>
              <td>Nhân viên tự đăng ký ca trực cho chính mình.</td>
            </tr>
            <tr>
              <td><strong>Xem lịch trực khoa</strong></td>
              <td>Xem toàn cảnh lịch trực của khoa theo tuần / ngày / tháng. Xuất Excel, PDF được.</td>
            </tr>
          </table>

          <p><strong>Ca trực mặc định:</strong></p>
          <ul>
            <li><strong>Ca Sáng:</strong> 06:00 – 14:00 (● Vàng)</li>
            <li><strong>Ca Chiều:</strong> 14:00 – 22:00 (● Xanh dương)</li>
            <li><strong>Ca Đêm:</strong> 22:00 – 06:00 hôm sau (● Tím)</li>
          </ul>

          <p><strong>Đăng ký ca trực:</strong> Nhấn nút <strong>+</strong> ở ô ca còn trống → xác nhận. Để hủy, nhấn nút <strong>×</strong> đỏ trong ô ca đã đăng ký.</p>

          <div class="callout warning">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div><strong>Không giới hạn số lần đăng ký ca trực.</strong></div>
          </div>
        </div>
      </details>

      <!-- ============ 8. BÁO CÁO ============ -->
      <details class="hd-section" id="sec-8">
        <summary>
          <span class="sec-num">8</span>
          <span class="sec-title">
            Báo cáo thống kê
            <span class="sec-sub">Công suất, biến động, cảnh báo quá tải</span>
            <span class="role-hint all">Mọi vai trò</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p>Menu <strong>Thống kê</strong> gồm 5 báo cáo chính:</p>

          <table class="steps-table">
            <tr>
              <th style="width:240px">Báo cáo</th>
              <th>Mô tả</th>
            </tr>
            <tr>
              <td><strong>Báo cáo công suất sử dụng giường</strong></td>
              <td>Biểu đồ công suất theo ngày/tuần/tháng. Xem xếp hạng khoa theo % công suất. Xuất Excel, PDF.</td>
            </tr>
            <tr>
              <td><strong>Biến động giường bệnh</strong></td>
              <td>Thống kê nhập viện / xuất viện theo ngày, timeline biến động trong ngày.</td>
            </tr>
            <tr>
              <td><strong>Biến động khoa</strong></td>
              <td>So sánh công suất giữa các khoa trong tuần. Có xếp hạng và cảnh báo.</td>
            </tr>
            <tr>
              <td><strong>Cảnh báo quá tải giường</strong></td>
              <td>Danh sách khoa vượt ngưỡng cảnh báo. Tùy chỉnh ngưỡng Nguy hiểm / Cảnh báo / Chú ý.</td>
            </tr>
            <tr>
              <td><strong>Lịch sử biến động</strong></td>
              <td>Tra cứu chi tiết tất cả biến động: ai làm, khi nào, giường nào, chẩn đoán gì.</td>
            </tr>
          </table>

          <p><strong>Mẹo sử dụng:</strong></p>
          <ul>
            <li>Dùng các nút <strong>chip lọc nhanh</strong> (Hôm nay / Tuần này / Tháng này...) để đổi khoảng thời gian chỉ bằng 1 click.</li>
            <li>Dùng nút <strong>Xuất Excel</strong> để tải báo cáo về dưới dạng .xls mở được bằng Excel / Google Sheets / LibreOffice.</li>
            <li>Dùng nút <strong>Xuất PDF</strong> hoặc <strong>In báo cáo</strong> để mở trang in khổ A4 chuẩn với tiêu đề, chữ ký.</li>
          </ul>

          <div class="callout info">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <div>Nếu tài khoản không có quyền <em>Xuất báo cáo</em>, các nút Excel / PDF sẽ bị ẩn. Liên hệ Quản trị viên để cấp quyền.</div>
          </div>
        </div>
      </details>

      <!-- ============ 9. QUẢN TRỊ ============ -->
      <details class="hd-section" id="sec-9">
        <summary>
          <span class="sec-num">9</span>
          <span class="sec-title">
            Quản trị hệ thống
            <span class="sec-sub">Phân quyền, cấu hình, nhật ký, sao lưu</span>
            <span class="role-hint admin">Quản trị viên</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">
          <p>Menu <strong>Hệ thống</strong> chỉ hiển thị cho Quản trị viên, bao gồm:</p>

          <p><strong>1. Cấu hình chung</strong></p>
          <ul>
            <li>Thông tin bệnh viện: Tên, Mã BYT, Địa chỉ.</li>
            <li>Múi giờ, định dạng ngày tháng.</li>
            <li>Bật/tắt: Tự động sao lưu, Ghi nhật ký, Cảnh báo quá tải.</li>
          </ul>

          <p><strong>2. Phân quyền người dùng</strong></p>
          <ul>
            <li>Quản lý tài khoản: Thêm / Sửa / Xóa / Đặt lại mật khẩu.</li>
            <li>Ma trận phân quyền chức năng: Tick chọn Xem / Thêm / Sửa / Xóa / Xuất báo cáo cho từng chức năng.</li>
            <li>Phân quyền theo khoa: Gán tài khoản cho một hoặc nhiều khoa. Khoa đầu tiên được chọn sẽ trở thành <strong>khoa chính</strong> của tài khoản.</li>
            <li>Áp dụng nhanh mẫu quyền theo vai trò (Admin / Giám đốc / Bác sĩ / Điều dưỡng / KTV / Thu ngân).</li>
          </ul>

          <p><strong>3. Nhật ký truy cập</strong></p>
          <ul>
            <li>Xem tất cả hoạt động: đăng nhập, đăng xuất, thêm, sửa, xóa.</li>
            <li>Lọc theo khoảng thời gian, người dùng, hành động.</li>
            <li>Xuất Excel, in báo cáo.</li>
            <li>Dọn dẹp nhật ký cũ (giữ lại 30 / 90 / 180 / 365 ngày).</li>
          </ul>

          <p><strong>4. Sao lưu &amp; Phục hồi</strong></p>
          <ul>
            <li>Chọn phạm vi sao lưu: Cơ sở dữ liệu, Danh mục, Người dùng, Nhật ký, Cấu hình.</li>
            <li>Tải file <code>.sql</code> về máy hoặc lưu trên server.</li>
            <li>Phục hồi từ bản sao lưu có sẵn hoặc tải file .sql lên. Có tùy chọn <em>Tự động sao lưu trước khi phục hồi</em> để bảo toàn dữ liệu.</li>
            <li>Cấu hình lịch sao lưu tự động (mỗi ngày / 12 giờ / tuần).</li>
          </ul>

          <div class="callout danger">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div><strong>Chú ý:</strong> Phục hồi dữ liệu sẽ <strong>GHI ĐÈ</strong> toàn bộ dữ liệu hiện tại. Chỉ thực hiện khi thực sự cần thiết và luôn bật tùy chọn <em>Tự động sao lưu trước</em>.</div>
          </div>
        </div>
      </details>

      <!-- ============ 10. FAQ ============ -->
      <details class="hd-section" id="sec-10">
        <summary>
          <span class="sec-num">10</span>
          <span class="sec-title">
            Câu hỏi thường gặp &amp; Phím tắt
            <span class="sec-sub">Giải đáp nhanh các tình huống phổ biến</span>
          </span>
          <svg class="sec-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg>
        </summary>
        <div class="hd-body">

          <div class="faq-item">
            <div class="faq-q">Tôi không thấy một số menu mà đồng nghiệp vẫn thấy?</div>
            <div class="faq-a">Menu hiển thị theo <strong>quyền</strong> của tài khoản bạn. Hãy liên hệ Quản trị viên để kiểm tra ma trận phân quyền chức năng của mình.</div>
          </div>

          <div class="faq-item">
            <div class="faq-q">Tại sao tôi không thấy giường của khoa khác?</div>
            <div class="faq-a">Tài khoản không phải Admin chỉ được xem/ thao tác với dữ liệu thuộc <strong>khoa mình phụ trách</strong>. Điều này để đảm bảo quyền riêng tư và an toàn thông tin bệnh nhân.</div>
          </div>

          <div class="faq-item">
            <div class="faq-q">Giường báo "Vệ sinh" nhưng đã dọn xong, làm sao để dùng lại?</div>
            <div class="faq-a">Vào menu <strong>Quản lý giường bệnh → Cập nhật trạng thái giường</strong>, tìm giường đó và đổi trạng thái sang <strong>Trống</strong>. Hoặc Quản trị viên có thể đổi trực tiếp trong trang Quản lý danh mục.</div>
          </div>

          <div class="faq-item">
            <div class="faq-q">Tôi lỡ chuyển giường sai, có hoàn tác được không?</div>
            <div class="faq-a">Hệ thống không có nút "Undo" trực tiếp, nhưng bạn có thể <strong>chuyển ngược lại</strong> bằng thao tác chuyển giường bình thường. Toàn bộ lịch sử chuyển đều được ghi lại trong <em>Lịch sử sử dụng giường</em>.</div>
          </div>

          <div class="faq-item">
            <div class="faq-q">Tại sao không in được phiếu? Nút In bị mờ?</div>
            <div class="faq-a">Có thể do (1) bạn chưa chọn bệnh nhân, (2) trình duyệt chặn popup, hoặc (3) tài khoản thiếu quyền in. Hãy kiểm tra lại theo thứ tự trên.</div>
          </div>

          <div class="faq-item">
            <div class="faq-q">Làm sao xuất báo cáo ra Excel để gửi cho Ban giám đốc?</div>
            <div class="faq-a">Vào báo cáo cần xuất → bấm nút <strong>Xuất Excel</strong> trên thanh công cụ. File <code>.xls</code> sẽ tự tải về máy. Nếu nút không hiển thị, tài khoản của bạn chưa có quyền <em>Xuất báo cáo</em>.</div>
          </div>

          <div class="faq-item">
            <div class="faq-q">Hệ thống có tự động làm mới dữ liệu không?</div>
            <div class="faq-a">Một số trang như <em>Cảnh báo quá tải giường</em> tự động làm mới mỗi 5 phút. Với các trang khác, bạn có thể nhấn nút <strong>Làm mới</strong> hoặc phím tắt <span class="kbd">F5</span>.</div>
          </div>

          <h4 style="margin-top:20px;color:#005a9e;">⌨️ Phím tắt hữu ích</h4>
          <table class="steps-table">
            <tr>
              <th style="width:180px">Phím tắt</th>
              <th>Chức năng</th>
            </tr>
            <tr><td><span class="kbd">F1</span></td><td>Mở trang Hướng dẫn sử dụng (trang này).</td></tr>
            <tr><td><span class="kbd">F5</span></td><td>Làm mới trang hiện tại.</td></tr>
            <tr><td><span class="kbd">Ctrl</span> + <span class="kbd">F</span></td><td>Tìm kiếm từ khóa trong trang.</td></tr>
            <tr><td><span class="kbd">Ctrl</span> + <span class="kbd">P</span></td><td>In trang hiện tại (hoặc lưu PDF).</td></tr>
            <tr><td><span class="kbd">Esc</span></td><td>Đóng hộp thoại / modal đang mở.</td></tr>
            <tr><td><span class="kbd">Ctrl</span> + <span class="kbd">+</span> / <span class="kbd">-</span></td><td>Phóng to / thu nhỏ chữ trên trình duyệt.</td></tr>
          </table>

          <div class="callout success">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <div>Nếu còn thắc mắc chưa được giải đáp, vui lòng liên hệ <strong>Phòng CNTT</strong> qua số nội bộ <strong>123</strong>.</div>
          </div>

        </div>
      </details>

    </main>
  </div>

  <!-- Nút về đầu trang -->
  <button class="btn-top" id="btn-top" title="Về đầu trang">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="20" height="20"><polyline points="18 15 12 9 6 15"/></svg>
  </button>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Hướng dẫn sử dụng hệ thống · Phiên bản 2.4.1</div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<script>
(function () {
  /* ============================================================
     1. ĐIỀU HƯỚNG BẰNG SIDEBAR — CLICK ĐỂ CUỘN TỚI MỤC
     ============================================================ */
  document.querySelectorAll('#hd-nav li').forEach(function (li) {
    li.addEventListener('click', function () {
      var targetId = this.getAttribute('data-target');
      var target = document.getElementById(targetId);
      if (!target) return;

      document.querySelectorAll('#hd-nav li').forEach(function (x) { x.classList.remove('active'); });
      this.classList.add('active');

      if (target.tagName === 'DETAILS') {
        target.open = true;
      }

      setTimeout(function () {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 80);
    });
  });

  /* ============================================================
     2. KHI NGƯỜI DÙNG CLICK MỞ ACCORDION THÌ CẬP NHẬT SIDEBAR
     ============================================================ */
  document.querySelectorAll('.hd-section').forEach(function (sec) {
    sec.addEventListener('toggle', function () {
      if (!sec.open) return;
      var id = sec.id;
      document.querySelectorAll('#hd-nav li').forEach(function (li) {
        li.classList.toggle('active', li.getAttribute('data-target') === id);
      });
    });
  });

  /* ============================================================
     3. NÚT "VỀ ĐẦU TRANG"
     ============================================================ */
  var main = document.getElementById('hd-main');
  var btnTop = document.getElementById('btn-top');

  main.addEventListener('scroll', function () {
    btnTop.classList.toggle('show', main.scrollTop > 300);
  });
  btnTop.addEventListener('click', function () {
    main.scrollTo({ top: 0, behavior: 'smooth' });
  });

  /* ============================================================
     4. ĐỒNG HỒ THỜI GIAN THỰC (#realtime-clock)
     ============================================================ */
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
})();
</script>

</body>
</html>