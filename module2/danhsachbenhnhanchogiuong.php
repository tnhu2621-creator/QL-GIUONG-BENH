<?php
session_start();

// ==================== KẾT NỐI CSDL ====================
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';

// ==================== 🔧 XÁC ĐỊNH KHOA CỦA USER ĐANG ĐĂNG NHẬP ====================
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

$khoa_tai_khoan = 0;
$user_ten_khoa = '';

if (!$is_admin) {
    $khoa_tai_khoan = isset($_SESSION['ma_khoa']) ? (int)$_SESSION['ma_khoa'] : 0;

    if (empty($khoa_tai_khoan) && !empty($_SESSION['user_id'])) {
        try {
            $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
            $st->execute([$_SESSION['user_id']]);
            $kq = $st->fetchColumn();
            if ($kq !== false && $kq !== null && $kq !== '') {
                $khoa_tai_khoan = (int)$kq;
                $_SESSION['ma_khoa'] = $khoa_tai_khoan;
            }
        } catch (PDOException $e) {
            error_log('[danhsachchogiuong] Không lấy được MaKhoa: ' . $e->getMessage());
        }
    }

    if ($khoa_tai_khoan) {
        try {
            $st = $pdo->prepare("SELECT TenKhoa FROM khoa WHERE MaKhoa = ?");
            $st->execute([$khoa_tai_khoan]);
            $user_ten_khoa = (string)$st->fetchColumn();
        } catch (PDOException $e) { /* ignore */ }
    }
}

// ==================== HÀM HỖ TRỢ PRIORITY ====================
function getPriority($ly_do, $chan_doan) {
    $text = mb_strtolower($ly_do . ' ' . $chan_doan, 'UTF-8');
    if (strpos($text, 'cấp cứu') !== false || strpos($text, 'nguy kịch') !== false) return 'emergency';
    if (strpos($text, 'nặng') !== false || strpos($text, 'theo dõi sát') !== false) return 'high';
    return 'normal';
}

// ==================== XỬ LÝ GÁN GIƯỜNG (POST) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_gan_giuong'])) {
    $ma_tiep_nhan = intval($_POST['ma_tiep_nhan'] ?? 0);
    $ma_giuong = intval($_POST['bed'] ?? 0);
    $ngay_vao_vien = $_POST['ngay_vao_vien'] ?? date('Y-m-d H:i:s');

    if ($ma_tiep_nhan <= 0 || $ma_giuong <= 0) {
        $error_message = "Vui lòng chọn bệnh nhân và giường.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE giuong SET TrangThai = 'DANG_DIEU_TRI' WHERE MaGiuong = ?");
            $stmt->execute([$ma_giuong]);

            $sql_update = "UPDATE tiep_nhan_noi_tru 
                           SET BenhNhanDangNoiTru = ?, 
                               TrangThai = 'DANG_DIEU_TRI',
                               NgayGioTiepNhan = ?
                           WHERE MaTiepNhan = ?";
            $stmt = $pdo->prepare($sql_update);
            $stmt->execute([$ma_giuong, $ngay_vao_vien, $ma_tiep_nhan]);

            $pdo->commit();
            $_SESSION['flash_message'] = "Đã gán giường thành công!";
            header("Location: danhsachbenhnhanchogiuong.php");
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_message = "Lỗi khi gán giường: " . $e->getMessage();
        }
    }
}

// ==================== LẤY DỮ LIỆU ====================
try {
    // 🔧 Xây dựng điều kiện lọc khoa CHO CÁC TRUY VẤN ĐƠN BẢNG (tiep_nhan_noi_tru)
    $where_khoa_single = "";
    $params_khoa_single = [];
    if (!$is_admin && $khoa_tai_khoan > 0) {
        $where_khoa_single = " AND MaKhoa = ? ";
        $params_khoa_single[] = $khoa_tai_khoan;
    }

    // 🔧 Xây dựng điều kiện lọc khoa CHO TRUY VẤN CÓ JOIN (prefix tn.)
    $where_khoa_join = "";
    $params_khoa_join = [];
    if (!$is_admin && $khoa_tai_khoan > 0) {
        $where_khoa_join = " AND tn.MaKhoa = ? ";
        $params_khoa_join[] = $khoa_tai_khoan;
    }

    // 1. Đếm tổng số chờ (truy vấn đơn bảng)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE TrangThai = 'CHO_PHAN_GIUONG' $where_khoa_single");
    $stmt->execute($params_khoa_single);
    $tong_cho = $stmt->fetchColumn();

    // 2. Lấy tất cả bệnh nhân chờ để tính mức độ ưu tiên (truy vấn đơn bảng)
    $stmt = $pdo->prepare("SELECT LyDoNhapVien, ChanDoanSoBo FROM tiep_nhan_noi_tru WHERE TrangThai = 'CHO_PHAN_GIUONG' $where_khoa_single");
    $stmt->execute($params_khoa_single);
    $all_waiting = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cap_cuu = 0; $uu_tien_cao = 0; $binh_thuong = 0;

    foreach ($all_waiting as $w) {
        $p = getPriority($w['LyDoNhapVien'], $w['ChanDoanSoBo']);
        if ($p == 'emergency') $cap_cuu++;
        elseif ($p == 'high') $uu_tien_cao++;
        else $binh_thuong++;
    }

    // 3. Lấy danh sách khoa (chỉ lấy khoa của tài khoản nếu không phải admin)
    if (!$is_admin && $khoa_tai_khoan > 0) {
        $stmt = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $stmt->execute([$khoa_tai_khoan]);
        $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG'");
        $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 4. Lấy danh sách bệnh nhân chờ (đã lọc theo khoa) — DÙNG $where_khoa_join vì có JOIN
    $sql_cho = "SELECT tn.MaTiepNhan, tn.MaBenhNhan, tn.MaKhoa, tn.NgayGioTiepNhan, 
                       tn.LyDoNhapVien, tn.ChanDoanSoBo, tn.BacSiTiepNhan,
                       bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.MaHoSo, bn.CCCD, bn.SoDienThoai,
                       k.TenKhoa
                FROM tiep_nhan_noi_tru tn
                JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
                LEFT JOIN khoa k ON tn.MaKhoa = k.MaKhoa
                WHERE tn.TrangThai = 'CHO_PHAN_GIUONG' $where_khoa_join
                ORDER BY tn.NgayGioTiepNhan ASC";
    $stmt = $pdo->prepare($sql_cho);
    $stmt->execute($params_khoa_join);
    $ds_cho = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Lấy danh sách giường trống (đã lọc theo khoa)
    $where_giuong = "";
    $params_giuong = [];
    if (!$is_admin && $khoa_tai_khoan > 0) {
        $where_giuong = " AND k.MaKhoa = ? ";
        $params_giuong[] = $khoa_tai_khoan;
    }
    $sql_giuong = "SELECT g.MaGiuong, g.TrangThai, p.TenPhong, p.MaPhong, k.TenKhoa, k.MaKhoa
                   FROM giuong g
                   JOIN phong p ON g.MaPhong = p.MaPhong
                   JOIN khoa k ON p.MaKhoa = k.MaKhoa
                   WHERE g.TrangThai = 'TRONG' $where_giuong
                   ORDER BY k.TenKhoa, p.TenPhong, g.MaGiuong";
    $stmt = $pdo->prepare($sql_giuong);
    $stmt->execute($params_giuong);
    $ds_giuong_trong = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

function tinhTuoi($ngay_sinh) {
    if (empty($ngay_sinh) || $ngay_sinh === '0000-00-00') return 'N/A';
    return (new DateTime($ngay_sinh))->diff(new DateTime('today'))->y;
}

function tinhThoiGianCho($ngay_tiep_nhan) {
    $now = new DateTime();
    $wait = new DateTime($ngay_tiep_nhan);
    $diff = $now->diff($wait);
    $hours = $diff->h + ($diff->days * 24);
    return $hours . 'h' . $diff->i . 'p';
}

function getInitials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr(end($words), 0, 1, 'UTF-8');
    }
    return mb_substr($name, 0, 2, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Danh sách bệnh nhân chờ giường — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/danhsachbenhnhanchogiuong.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .bed-option.hidden-by-filter { display: none; }
  .locked-khoa-note {
    margin-top: 6px; padding: 8px 12px; font-size: 12px;
    background: #e8f3ff; border: 1px solid #bcd9f5; border-radius: 6px;
    color: #005a9e;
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
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <div id="menu-placeholder"></div>

  <div class="toolbar">
    <button class="tbtn tbtn-primary" id="btn-gan">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/>
      </svg>
      Gán giường
    </button>
    <button class="tbtn" id="btn-xoa">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
      </svg>
      Xóa khỏi danh sách
    </button>
    <div class="tsep"></div>
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
      </svg>
      Làm mới
    </button>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Mức độ ưu tiên</div>
        <ul class="tree priority-tree">
          <li class="active" data-priority="all"><span class="priority-dot priority-all"></span><span>Tất cả</span><span class="count"><?php echo $tong_cho; ?></span></li>
          <li data-priority="emergency"><span class="priority-dot priority-emergency"></span><span>Cấp cứu</span><span class="count"><?php echo $cap_cuu; ?></span></li>
          <li data-priority="high"><span class="priority-dot priority-high"></span><span>Ưu tiên cao</span><span class="count"><?php echo $uu_tien_cao; ?></span></li>
          <li data-priority="normal"><span class="priority-dot priority-normal"></span><span>Bình thường</span><span class="count"><?php echo $binh_thuong; ?></span></li>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Khoa yêu cầu</div>
        <ul class="tree">
          <?php if (!$is_admin && $khoa_tai_khoan > 0): ?>
              <?php 
              $count_khoa = 0;
              foreach ($ds_cho as $bn) {
                  if ($bn['MaKhoa'] == $khoa_tai_khoan) $count_khoa++;
              }
              ?>
              <li class="active" style="pointer-events: none;">
                  <span><?php echo htmlspecialchars($user_ten_khoa); ?></span>
                  <span class="count"><?php echo $count_khoa; ?></span>
              </li>
          <?php else: ?>
              <?php foreach ($ds_khoa as $khoa): 
                  $count_khoa = 0;
                  foreach ($ds_cho as $bn) {
                      if ($bn['MaKhoa'] == $khoa['MaKhoa']) $count_khoa++;
                  }
              ?>
                <li><span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span><span class="count"><?php echo $count_khoa; ?></span></li>
              <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích</div>
        <div class="legend-item"><span class="priority-dot priority-emergency"></span><span>Cấp cứu (≤ 2h)</span></div>
        <div class="legend-item"><span class="priority-dot priority-high"></span><span>Ưu tiên cao (≤ 6h)</span></div>
        <div class="legend-item"><span class="priority-dot priority-normal"></span><span>Bình thường</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Danh sách bệnh nhân chờ giường</div>
          <div class="page-subtitle">
            <?php if ($is_admin): ?>
                Bệnh nhân đã nhập viện nhưng chưa được gán giường
            <?php else: ?>
                Khoa <?php echo htmlspecialchars($user_ten_khoa); ?> · Bệnh nhân đã nhập viện nhưng chưa được gán giường
            <?php endif; ?>
            · Cập nhật lúc <strong><?php echo date('H:i, d/m/Y'); ?></strong>
          </div>
        </div>
        <div class="head-tools">
          <button class="icon-action" title="Xem hướng dẫn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </button>
        </div>
      </div>

      <?php if ($cap_cuu > 0): ?>
      <div class="alert-banner">
        <div class="banner-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
          </svg>
        </div>
        <div class="banner-content">
          <div class="banner-title">⚠️ <?php echo $cap_cuu; ?> bệnh nhân cấp cứu đang chờ quá lâu</div>
          <div class="banner-desc">Vui lòng ưu tiên xử lý các trường hợp cấp cứu để đảm bảo an toàn cho người bệnh.</div>
        </div>
        <button class="banner-action" onclick="document.getElementById('btn-gan').click()">Xử lý ngay</button>
      </div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Đang chờ giường</div>
            <div class="val"><?php echo $tong_cho; ?></div>
            <div class="sub">Bệnh nhân chưa có giường</div>
          </div>
        </div>
        <div class="stat emergency">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Cấp cứu</div>
            <div class="val"><?php echo $cap_cuu; ?></div>
            <div class="sub">Cần xử lý trong 2h</div>
          </div>
        </div>
        <div class="stat high">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Ưu tiên cao</div>
            <div class="val"><?php echo $uu_tien_cao; ?></div>
            <div class="sub">Cần xử lý trong 6h</div>
          </div>
        </div>
        <div class="stat avg">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Thời gian chờ TB</div>
            <div class="val" id="stat-avg-time">--</div>
            <div class="sub">Trung bình toàn viện</div>
          </div>
        </div>
      </div>

      <div class="filter-bar">
        <div class="filter-group">
          <label>Khoa yêu cầu</label>
          <?php if (!$is_admin && $khoa_tai_khoan > 0): ?>
              <input type="text" value="<?php echo htmlspecialchars($user_ten_khoa); ?>" disabled style="background:#f3f3f3;color:#444;">
          <?php else: ?>
              <select>
                <option>Tất cả khoa</option>
                <?php foreach ($ds_khoa as $khoa): ?>
                    <option><?php echo htmlspecialchars($khoa['TenKhoa']); ?></option>
                <?php endforeach; ?>
              </select>
          <?php endif; ?>
        </div>
        <div class="filter-group">
          <label>Mức độ ưu tiên</label>
          <select>
            <option>Tất cả mức độ</option>
            <option>Cấp cứu</option>
            <option>Ưu tiên cao</option>
            <option>Bình thường</option>
          </select>
        </div>
        <div class="filter-group">
          <label>Sắp xếp theo</label>
          <select>
            <option selected>Ưu tiên & thời gian chờ</option>
            <option>Thời gian chờ (giảm dần)</option>
            <option>Mức độ ưu tiên</option>
            <option>Tên bệnh nhân (A-Z)</option>
          </select>
        </div>
        <div class="filter-group">
          <label>Tìm kiếm</label>
          <div class="search-input">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="search-input" placeholder="Tên, mã BN, BHYT...">
          </div>
        </div>
      </div>

      <div class="split-layout">

        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3>Danh sách chờ</h3>
              <span class="badge-count" id="badge-count"><?php echo $tong_cho; ?></span>
            </div>
          </div>

          <div class="patient-waiting-list" id="ds-cho">
            <?php if (empty($ds_cho)): ?>
                <p style="padding: 20px; text-align: center; color: #666;">Không có bệnh nhân nào đang chờ giường.</p>
            <?php else: ?>
                <?php $first = true; foreach ($ds_cho as $bn): 
                    $tuoi = tinhTuoi($bn['NgaySinh']);
                    $thoi_gian_cho = tinhThoiGianCho($bn['NgayGioTiepNhan']);
                    $priority = getPriority($bn['LyDoNhapVien'], $bn['ChanDoanSoBo']);
                    $initials = getInitials($bn['HoTen']);
                    $timestamp = strtotime($bn['NgayGioTiepNhan']);
                    
                    $priority_label = '';
                    $priority_svg = '';
                    if ($priority == 'emergency') {
                        $priority_label = 'CẤP CỨU';
                        $priority_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="10" height="10"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>';
                    } elseif ($priority == 'high') {
                        $priority_label = 'ƯU TIÊN CAO';
                        $priority_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="10" height="10"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
                    } else {
                        $priority_label = 'BÌNH THƯỜNG';
                    }
                ?>
                <div class="waiting-item <?php echo $priority; ?> <?php echo $first ? 'selected' : ''; ?>" 
                     data-priority="<?php echo $priority; ?>"
                     data-thoi-gian-tiep-nhan="<?php echo $timestamp; ?>"
                     data-ma-tiep-nhan="<?php echo $bn['MaTiepNhan']; ?>"
                     data-ma-benh-nhan="<?php echo $bn['MaBenhNhan']; ?>"
                     data-ho-ten="<?php echo htmlspecialchars($bn['HoTen']); ?>"
                     data-ma-ho-so="<?php echo htmlspecialchars($bn['MaHoSo']); ?>"
                     data-ngay-sinh="<?php echo $bn['NgaySinh']; ?>"
                     data-gioi-tinh="<?php echo $bn['GioiTinh']; ?>"
                     data-cccd="<?php echo htmlspecialchars($bn['CCCD'] ?? ''); ?>"
                     data-sdt="<?php echo htmlspecialchars($bn['SoDienThoai'] ?? ''); ?>"
                     data-ma-khoa="<?php echo $bn['MaKhoa']; ?>"
                     data-khoa="<?php echo htmlspecialchars($bn['TenKhoa']); ?>"
                     data-bac-si="<?php echo htmlspecialchars($bn['BacSiTiepNhan']); ?>"
                     data-chan-doan="<?php echo htmlspecialchars($bn['ChanDoanSoBo']); ?>"
                     data-ly-do="<?php echo htmlspecialchars($bn['LyDoNhapVien']); ?>">
                  <div class="waiting-avatar <?php echo $priority; ?>"><?php echo $initials; ?></div>
                  <div class="waiting-info">
                    <div class="waiting-name-row">
                      <div class="waiting-name"><?php echo htmlspecialchars($bn['HoTen']); ?></div>
                      <span class="priority-badge <?php echo $priority; ?>"><?php echo $priority_svg; ?> <?php echo $priority_label; ?></span>
                    </div>
                    <div class="waiting-meta"><?php echo htmlspecialchars($bn['GioiTinh']); ?> · <?php echo $tuoi; ?> tuổi · HS <?php echo htmlspecialchars($bn['MaHoSo']); ?></div>
                    <div class="waiting-tags">
                      <span class="tag-dept"><?php echo htmlspecialchars($bn['TenKhoa'] ?? 'Chưa xác định'); ?></span>
                      <span class="tag-diagnosis"><?php echo htmlspecialchars($bn['ChanDoanSoBo']); ?></span>
                    </div>
                  </div>
                  <div class="waiting-time-box <?php echo $priority; ?>">
                    <div class="waiting-time-value js-thoi-gian-cho"><?php echo $thoi_gian_cho; ?></div>
                    <div class="waiting-time-label">Đang chờ</div>
                  </div>
                </div>
                <?php $first = false; endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel" id="form-gan-giuong">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3>Thông tin bệnh nhân & gán giường</h3>
            </div>
            <span class="panel-badge" id="badge-ma-bn">Chưa chọn</span>
          </div>

          <form class="panel-body" method="POST" action="danhsachbenhnhanchogiuong.php">
            <input type="hidden" name="ma_tiep_nhan" id="input-ma-tiep-nhan" value="">
            
            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              Thông tin bệnh nhân
            </div>

            <div class="form-row">
              <div class="form-group"><label>Mã bệnh nhân</label><input type="text" id="input-ma-bn" value="" disabled></div>
              <div class="form-group"><label>Họ và tên</label><input type="text" id="input-ho-ten" value="" disabled></div>
            </div>

            <div class="form-row">
              <div class="form-group"><label>Ngày sinh</label><input type="text" id="input-ngay-sinh" value="" disabled></div>
              <div class="form-group"><label>Giới tính</label><input type="text" id="input-gioi-tinh" value="" disabled></div>
            </div>

            <div class="form-row">
              <div class="form-group"><label>CCCD</label><input type="text" id="input-cccd" value="" disabled></div>
              <div class="form-group"><label>Số điện thoại</label><input type="text" id="input-sdt" value="" disabled></div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              Tình trạng chờ giường
            </div>

            <div class="waiting-status-card normal" id="waiting-status-card">
              <div class="ws-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg></div>
              <div class="ws-info">
                <div class="ws-title" id="ws-title">Đang chờ giường</div>
                <div class="ws-meta" id="ws-meta">Vui lòng chọn bệnh nhân</div>
              </div>
              <div class="ws-timer">
                <div class="ws-timer-value js-thoi-gian-cho" id="ws-timer-value">--:--:--</div>
                <div class="ws-timer-label">Thời gian chờ</div>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group"><label>Khoa yêu cầu <span class="req">*</span></label><input type="text" id="input-khoa" value="" disabled></div>
              <div class="form-group"><label>Bác sĩ chỉ định</label><input type="text" id="input-bac-si" value="" disabled></div>
            </div>

            <div class="form-group"><label>Chẩn đoán ban đầu</label><textarea rows="2" id="input-chan-doan" disabled></textarea></div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/></svg>
              Gán giường
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Khoa <span class="req">*</span></label>
                <?php if (!$is_admin && $khoa_tai_khoan > 0): ?>
                    <input type="text" value="<?php echo htmlspecialchars($user_ten_khoa); ?>" disabled>
                    <input type="hidden" name="khoa" id="select-dept" value="<?php echo $khoa_tai_khoan; ?>">
                    <div class="locked-khoa-note">🔒 Bạn chỉ được gán giường thuộc khoa của mình</div>
                <?php else: ?>
                    <select name="khoa" id="select-dept" onchange="filterByKhoa(this.value)">
                      <?php foreach ($ds_khoa as $khoa): ?>
                        <option value="<?php echo $khoa['MaKhoa']; ?>"><?php echo htmlspecialchars($khoa['TenKhoa']); ?></option>
                      <?php endforeach; ?>
                    </select>
                <?php endif; ?>
              </div>
              <div class="form-group">
                <label>Buồng <span class="req">*</span></label>
                <select name="buong" id="select-room" onchange="filterByRoom(this.value)">
                  <option value="0">-- Tất cả buồng --</option>
                  <?php 
                  $ds_phong_unique = [];
                  foreach ($ds_giuong_trong as $g) {
                      if (!isset($ds_phong_unique[$g['MaPhong']])) {
                          $ds_phong_unique[$g['MaPhong']] = [
                              'MaPhong' => $g['MaPhong'],
                              'TenPhong' => $g['TenPhong'],
                              'MaKhoa' => $g['MaKhoa'],
                              'TenKhoa' => $g['TenKhoa']
                          ];
                      }
                  }
                  foreach ($ds_phong_unique as $p): ?>
                    <option value="<?php echo $p['MaPhong']; ?>" data-ma-khoa="<?php echo $p['MaKhoa']; ?>">
                      <?php echo htmlspecialchars($p['TenPhong']); ?> (<?php echo htmlspecialchars($p['TenKhoa']); ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label>Chọn giường trống <span class="req">*</span></label>
              <div class="bed-picker" id="bed-picker">
                <?php if (empty($ds_giuong_trong)): ?>
                    <p style="padding: 10px; color: #666;">Hiện tại không có giường trống.</p>
                <?php else: ?>
                    <?php foreach ($ds_giuong_trong as $index => $g): ?>
                    <label class="bed-option available <?php echo $index === 0 ? 'selected' : ''; ?>"
                           data-ma-khoa="<?php echo $g['MaKhoa']; ?>"
                           data-ma-phong="<?php echo $g['MaPhong']; ?>">
                      <input type="radio" name="bed" value="<?php echo $g['MaGiuong']; ?>" <?php echo $index === 0 ? 'checked' : ''; ?>>
                      <span class="bed-code"><?php echo htmlspecialchars($g['MaGiuong']); ?></span>
                      <span class="bed-status"><?php echo htmlspecialchars($g['TenPhong']); ?></span>
                    </label>
                    <?php endforeach; ?>
                <?php endif; ?>
              </div>
              <p id="bed-empty-msg" style="display:none; padding:10px; color:#a8231a; font-size:12.5px; font-style:italic;">
                ⚠️ Khoa / buồng này hiện không có giường trống.
              </p>
            </div>

            <div class="form-row">
              <div class="form-group"><label>Loại giường</label><input type="text" value="Giường thường · 1 người" disabled></div>
              <div class="form-group"><label>Ngày vào viện <span class="req">*</span></label><input type="datetime-local" name="ngay_vao_vien" value="<?php echo date('Y-m-d\TH:i'); ?>"></div>
            </div>

            <div class="transfer-warning">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <div>Khi xác nhận gán giường:
                <ul>
                  <li>Bệnh nhân sẽ được gán vào giường đã chọn</li>
                  <li>Đổi trạng thái giường sang "Đang sử dụng"</li>
                  <li><strong>Xóa</strong> bệnh nhân khỏi danh sách chờ giường</li>
                  <li>Ghi nhận vào lịch sử biến động</li>
                </ul>
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-secondary" onclick="window.location.reload();">Hủy</button>
              <button type="submit" name="btn_gan_giuong" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14"><polyline points="20 6 9 17 4 12"/></svg>
                Xác nhận gán giường
              </button>
            </div>

          </form>
        </div>

      </div>

    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">
      Đang chờ: <strong><?php echo $tong_cho; ?></strong> · Cấp cứu: <strong><?php echo $cap_cuu; ?></strong> · Ưu tiên cao: <strong><?php echo $uu_tien_cao; ?></strong>
      <?php if (!$is_admin && $user_ten_khoa): ?>
        · Khoa: <strong><?php echo htmlspecialchars($user_ten_khoa); ?></strong>
      <?php endif; ?>
    </div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<script>
/* ============================================================
   LỌC GIƯỜNG THEO KHOA / BUỒNG
   ============================================================ */
function filterByKhoa(maKhoa) {
  // 1. Lọc buồng: chỉ hiện buồng thuộc khoa đã chọn
  var selPhong = document.getElementById('select-room');
  var phongHienTai = selPhong.value;
  var conPhongTrongKhoa = false;
  selPhong.querySelectorAll('option').forEach(function (opt) {
    var maK = opt.getAttribute('data-ma-khoa');
    if (opt.value === '0') return; // Giữ option "Tất cả"
    var hien = (maK === String(maKhoa));
    opt.style.display = hien ? '' : 'none';
    opt.disabled = !hien;
    if (hien) conPhongTrongKhoa = true;
  });
  // Nếu buồng đang chọn không thuộc khoa mới → reset về "Tất cả"
  var optDangChon = selPhong.querySelector('option[value="' + phongHienTai + '"]');
  if (optDangChon && optDangChon.disabled) {
    selPhong.value = '0';
  }

  // 2. Lọc giường: chỉ hiện giường thuộc khoa đã chọn
  var demHien = 0;
  document.querySelectorAll('#bed-picker .bed-option').forEach(function (bed) {
    var maK = bed.getAttribute('data-ma-khoa');
    var hien = (maK === String(maKhoa));
    bed.classList.toggle('hidden-by-filter', !hien);
    if (hien) demHien++;
  });

  // 3. Thông báo nếu không có giường nào
  var emptyMsg = document.getElementById('bed-empty-msg');
  if (emptyMsg) emptyMsg.style.display = (demHien === 0) ? '' : 'none';

  // 4. Tự động chọn giường đầu tiên còn hiển thị
  autoSelectFirstBed();
}

function filterByRoom(maPhong) {
  var selDept = document.getElementById('select-dept');
  var maKhoa = selDept ? (selDept.value || selDept.getAttribute('value') || 0) : 0;
  var demHien = 0;

  document.querySelectorAll('#bed-picker .bed-option').forEach(function (bed) {
    var maK = bed.getAttribute('data-ma-khoa');
    var maP = bed.getAttribute('data-ma-phong');
    var thuocKhoa = (!maKhoa || maK === String(maKhoa));
    var thuocPhong = (maPhong === '0' || maP === String(maPhong));
    var hien = thuocKhoa && thuocPhong;
    bed.classList.toggle('hidden-by-filter', !hien);
    if (hien) demHien++;
  });

  var emptyMsg = document.getElementById('bed-empty-msg');
  if (emptyMsg) emptyMsg.style.display = (demHien === 0) ? '' : 'none';

  autoSelectFirstBed();
}

function autoSelectFirstBed() {
  // Bỏ chọn tất cả
  document.querySelectorAll('#bed-picker .bed-option').forEach(function (b) {
    b.classList.remove('selected');
  });
  // Chọn giường đầu tiên đang hiển thị
  var firstVisible = null;
  document.querySelectorAll('#bed-picker .bed-option').forEach(function (b) {
    if (firstVisible === null && !b.classList.contains('hidden-by-filter')) {
      firstVisible = b;
    }
  });
  if (firstVisible) {
    firstVisible.classList.add('selected');
    var radio = firstVisible.querySelector('input[type=radio]');
    if (radio) radio.checked = true;
  }
}

/* ============================================================
   THỜI GIAN CHỜ — ĐẾM THỜI GIAN THỰC
   ============================================================ */
(function () {
  function tinhThoiGianCho(tuGiay) {
    var phut = Math.max(0, Math.floor((Date.now() / 1000 - tuGiay) / 60));
    if (phut >= 1440) return Math.floor(phut / 1440) + ' ngày ' + Math.floor((phut % 1440) / 60) + 'h';
    var gio = phut >= 60 ? Math.floor(phut / 60) + 'h' : '';
    return gio + (phut % 60) + 'p';
  }

  function capNhatTatCa() {
    document.querySelectorAll('.js-thoi-gian-cho').forEach(function (el) {
      var cha = el.closest('[data-thoi-gian-tiep-nhan]');
      if (!cha) return;
      var ts = parseInt(cha.getAttribute('data-thoi-gian-tiep-nhan'), 10);
      if (isNaN(ts) || ts <= 0) return;
      el.textContent = tinhThoiGianCho(ts);
    });

    // Cập nhật thời gian chờ TB
    var items = document.querySelectorAll('.waiting-item');
    if (items.length > 0) {
      var tongPhut = 0, dem = 0;
      items.forEach(function (it) {
        var ts = parseInt(it.getAttribute('data-thoi-gian-tiep-nhan'), 10);
        if (!isNaN(ts)) { tongPhut += Math.floor((Date.now() / 1000 - ts) / 60); dem++; }
      });
      if (dem > 0) {
        var tb = Math.floor(tongPhut / dem);
        var gio = Math.floor(tb / 60), phut = tb % 60;
        var el = document.getElementById('stat-avg-time');
        if (el) el.textContent = (gio > 0 ? gio + 'h' : '') + phut + 'p';
      }
    }
  }

  document.addEventListener('DOMContentLoaded', capNhatTatCa);
  setInterval(capNhatTatCa, 30000);
})();

/* ============================================================
   TƯƠNG TÁC
   ============================================================ */
document.querySelectorAll('.waiting-item').forEach(function (item) {
  item.addEventListener('click', function () {
    document.querySelectorAll('.waiting-item').forEach(function (i) { i.classList.remove('selected'); });
    this.classList.add('selected');

    var maTiepNhan = this.getAttribute('data-ma-tiep-nhan');
    var hoTen = this.getAttribute('data-ho-ten');
    var maHoSo = this.getAttribute('data-ma-ho-so');
    var ngaySinh = this.getAttribute('data-ngay-sinh');
    var gioiTinh = this.getAttribute('data-gioi-tinh');
    var cccd = this.getAttribute('data-cccd');
    var sdt = this.getAttribute('data-sdt');
    var maKhoa = this.getAttribute('data-ma-khoa');
    var khoa = this.getAttribute('data-khoa');
    var bacSi = this.getAttribute('data-bac-si');
    var chanDoan = this.getAttribute('data-chan-doan');
    var lyDo = this.getAttribute('data-ly-do');
    var priority = this.getAttribute('data-priority');
    var waitingTime = this.querySelector('.waiting-time-value').textContent;
    var timestamp = this.getAttribute('data-thoi-gian-tiep-nhan');

    document.getElementById('badge-ma-bn').textContent = maHoSo;
    document.getElementById('input-ma-tiep-nhan').value = maTiepNhan;
    document.getElementById('input-ma-bn').value = maHoSo;
    document.getElementById('input-ho-ten').value = hoTen;
    document.getElementById('input-ngay-sinh').value = ngaySinh;
    document.getElementById('input-gioi-tinh').value = gioiTinh;
    document.getElementById('input-cccd').value = cccd;
    document.getElementById('input-sdt').value = sdt;
    document.getElementById('input-khoa').value = khoa;
    document.getElementById('input-bac-si').value = bacSi;
    document.getElementById('input-chan-doan').value = chanDoan + (lyDo ? '. Lý do: ' + lyDo : '');

    // Tự động chọn khoa trong dropdown theo khoa của bệnh nhân
    var selDept = document.getElementById('select-dept');
    if (selDept && maKhoa) {
      if (selDept.tagName === 'SELECT') {
        selDept.value = maKhoa;
        filterByKhoa(maKhoa);
      } else {
        // Nếu là input hidden (tài khoản thường), khoa đã bị khóa, chỉ cần lọc
        filterByKhoa(maKhoa);
      }
    }

    var statusCard = document.getElementById('waiting-status-card');
    statusCard.className = 'waiting-status-card ' + priority;

    var priorityLabels = {
      'emergency': 'Bệnh nhân cấp cứu — Cần gán giường ngay',
      'high': 'Bệnh nhân ưu tiên cao — Nên gán giường sớm',
      'normal': 'Bệnh nhân bình thường — Chờ theo thứ tự'
    };
    document.getElementById('ws-title').textContent = priorityLabels[priority] || 'Đang chờ giường';

    var maxTime = { 'emergency': '2h', 'high': '6h', 'normal': 'Không giới hạn' }[priority];
    document.getElementById('ws-meta').innerHTML = 'Đã chờ <strong>' + waitingTime + '</strong> · Thời gian cho phép: ' + maxTime;

    // Gán timestamp cho panel phải
    var timerBox = statusCard.querySelector('.ws-timer');
    if (timerBox) timerBox.setAttribute('data-thoi-gian-tiep-nhan', timestamp);

    showToast('Đã chọn: ' + hoTen);
  });
});

document.querySelectorAll('.bed-option.available').forEach(function (opt) {
  opt.addEventListener('click', function () {
    if (this.classList.contains('hidden-by-filter')) return;
    document.querySelectorAll('.bed-option.available').forEach(function (o) { o.classList.remove('selected'); });
    this.classList.add('selected');
  });
});

document.querySelectorAll('.priority-tree li').forEach(function (item) {
  item.addEventListener('click', function () {
    document.querySelectorAll('.priority-tree li').forEach(function (i) { i.classList.remove('active'); });
    this.classList.add('active');
    var priority = this.dataset.priority;
    document.querySelectorAll('.waiting-item').forEach(function (w) {
      w.style.display = (priority === 'all' || w.dataset.priority === priority) ? '' : 'none';
    });
  });
});

document.getElementById('btn-gan').addEventListener('click', function () {
  var form = document.querySelector('form');
  if (form) form.submit();
});

document.getElementById('btn-xoa').addEventListener('click', function () {
  var selected = document.querySelector('.waiting-item.selected');
  if (!selected) { alert('Vui lòng chọn một bệnh nhân để xóa khỏi danh sách.'); return; }
  var name = selected.querySelector('.waiting-name').textContent;
  if (confirm('Xóa bệnh nhân ' + name + ' khỏi danh sách chờ giường?')) {
    selected.style.opacity = '0';
    setTimeout(function () { selected.remove(); showToast('Đã xóa ' + name + ' khỏi danh sách'); }, 300);
  }
});

function showToast(message) {
  var existing = document.querySelector('.toast-notification');
  if (existing) existing.remove();
  var toast = document.createElement('div');
  toast.className = 'toast-notification';
  toast.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg><span>' + message + '</span>';
  document.body.appendChild(toast);
  setTimeout(function () { toast.classList.add('show'); }, 10);
  setTimeout(function () { toast.classList.remove('show'); setTimeout(function () { toast.remove(); }, 300); }, 2200);
}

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

// Tự động chọn bệnh nhân đầu tiên khi tải trang
document.addEventListener('DOMContentLoaded', function() {
    var firstItem = document.querySelector('.waiting-item.selected');
    if (firstItem) firstItem.click();
});
</script>

</body>
</html>