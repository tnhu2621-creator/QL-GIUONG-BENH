<?php
session_start();

// ==================== KẾT NỐI CSDL ====================
require_once __DIR__ . '/../config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';

// ==================== 🔧 XÁC ĐỊNH NHÂN VIÊN GẮN VỚI TÀI KHOẢN ĐĂNG NHẬP ====================
// Không cho phép chọn "Tôi là ai" — mặc định lấy nhân viên của tài khoản đang đăng nhập.
$current_ma_nv = 0;
$current_nv_info = null;
$current_ma_khoa = 0;
$ten_khoa_hien_tai = '';

// Bước 1: Ưu tiên lấy từ session nếu đã có
if (!empty($_SESSION['ma_nhan_vien'])) {
    $current_ma_nv = (int)$_SESSION['ma_nhan_vien'];
}

// Bước 2: Nếu chưa có, truy vấn từ bảng tai_khoan (giả định có cột MaNhanVien)
if ($current_ma_nv <= 0 && !empty($_SESSION['user_id'])) {
    try {
        $st = $pdo->prepare("SELECT MaNhanVien FROM tai_khoan WHERE MaTaiKhoan = ?");
        $st->execute([$_SESSION['user_id']]);
        $kq = $st->fetchColumn();
        if ($kq !== false && $kq !== null && $kq !== '') {
            $current_ma_nv = (int)$kq;
            $_SESSION['ma_nhan_vien'] = $current_ma_nv;
        }
    } catch (PDOException $e) {
        error_log('[dangKyCaTruc] Không lấy được MaNhanVien từ tai_khoan: ' . $e->getMessage());
    }
}

// Bước 3: Fallback — tìm theo HoTen + MaKhoa (nếu tài khoản không có MaNhanVien)
if ($current_ma_nv <= 0 && !empty($_SESSION['ho_ten'])) {
    try {
        $ma_khoa = $_SESSION['ma_khoa'] ?? null;
        if ($ma_khoa) {
            $st = $pdo->prepare("SELECT MaNhanVien FROM nhan_vien WHERE HoTen = ? AND MaKhoa = ? AND TrangThai = 'HOAT_DONG' LIMIT 1");
            $st->execute([$_SESSION['ho_ten'], $ma_khoa]);
        } else {
            $st = $pdo->prepare("SELECT MaNhanVien FROM nhan_vien WHERE HoTen = ? AND TrangThai = 'HOAT_DONG' LIMIT 1");
            $st->execute([$_SESSION['ho_ten']]);
        }
        $kq = $st->fetchColumn();
        if ($kq !== false && $kq !== null && $kq !== '') {
            $current_ma_nv = (int)$kq;
            $_SESSION['ma_nhan_vien'] = $current_ma_nv;
        }
    } catch (PDOException $e) {
        error_log('[dangKyCaTruc] Fallback tìm nhân viên thất bại: ' . $e->getMessage());
    }
}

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
        'DIEU_DUONG' => ['text' => 'Điều dưỡng', 'prefix' => 'ĐĐ. ', 'avatar' => 'avatar-dd'],
        'HO_LY'      => ['text' => 'Hộ lý',      'prefix' => 'HL. ', 'avatar' => 'avatar-hl'],
    ];
    if (isset($map[$chuc_danh])) return $map[$chuc_danh];
    return ['text' => $chuc_danh ?: 'Khác', 'prefix' => 'NV. ', 'avatar' => 'avatar-khac'];
}

// ==================== TÍNH TUẦN ĐANG XEM ====================
$today = new DateTime('today');
$selected_date_str = $_GET['week'] ?? $_POST['week'] ?? '';
$base_date = clone $today;

if (!empty($selected_date_str) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date_str)) {
    $parsed = DateTime::createFromFormat('Y-m-d', $selected_date_str);
    if ($parsed && $parsed->format('Y-m-d') === $selected_date_str) {
        $base_date = $parsed;
    }
}

// Đưa về Thứ 2 của tuần chứa $base_date (ISO day of week: 1 = Thứ 2 .. 7 = Chủ nhật)
$days_from_monday = (int)$base_date->format('N') - 1;
$week_start = clone $base_date;
$week_start->modify("-{$days_from_monday} days");

$week_end = clone $week_start;
$week_end->modify('+6 days');

$prev_week_start = clone $week_start;
$prev_week_start->modify('-7 days');

$next_week_start = clone $week_start;
$next_week_start->modify('+7 days');

$current_week_start = clone $today;
$current_week_start->modify('-' . ((int)$today->format('N') - 1) . ' days');

$start_date_str = $week_start->format('Y-m-d');
$end_date_str = $week_end->format('Y-m-d');
$prev_week_str = $prev_week_start->format('Y-m-d');
$next_week_str = $next_week_start->format('Y-m-d');
$current_week_str = $current_week_start->format('Y-m-d');
$is_current_week = ($start_date_str === $current_week_str);

$week_number = $week_start->format('W');
$year = $week_start->format('o');
$display_week_range = $week_start->format('d/m') . ' – ' . $week_end->format('d/m/Y');
$redirect_url = "dangKyCaTruc.php?week=" . urlencode($start_date_str);

// ==================== XỬ LÝ ĐĂNG KÝ / HỦY CA TRỰC (POST) ====================
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 🔧 BẢO MẬT: Luôn dùng $current_ma_nv, KHÔNG nhận từ POST
    $ma_nv = $current_ma_nv;

    if ($ma_nv <= 0) {
        $error_message = "Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản trị viên.";
    }
    // ---- Đăng ký ----
    elseif (isset($_POST['btn_dang_ky'])) {
        $ngay_truc = $_POST['ngay_truc'] ?? '';
        $ca_truc = $_POST['ca_truc'] ?? '';
        $CA_HOP_LE = ['SANG', 'CHIEU', 'DEM'];

        if (empty($ngay_truc) || !in_array($ca_truc, $CA_HOP_LE, true)) {
            $error_message = "Vui lòng chọn đầy đủ thông tin ca trực.";
        } else {
            try {
                // Kiểm tra đã đăng ký ca này chưa
                $st_check = $pdo->prepare("SELECT COUNT(*) FROM dang_ky_ca_truc WHERE MaNhanVien = ? AND NgayTruc = ? AND CaTruc = ?");
                $st_check->execute([$ma_nv, $ngay_truc, $ca_truc]);
                
                if ($st_check->fetchColumn() > 0) {
                    $error_message = "Bạn đã đăng ký ca này rồi.";
                } else {
                    $st = $pdo->prepare("INSERT INTO dang_ky_ca_truc (MaNhanVien, NgayTruc, CaTruc) VALUES (?, ?, ?)");
                    $st->execute([$ma_nv, $ngay_truc, $ca_truc]);
                    $_SESSION['flash_message'] = "Đăng ký ca trực thành công!";
                    header("Location: " . $redirect_url);
                    exit;
                }
            } catch (PDOException $e) {
                $error_message = "Lỗi khi đăng ký: " . $e->getMessage();
            }
        }
    }
    // ---- Hủy đăng ký ----
    elseif (isset($_POST['btn_huy_dang_ky'])) {
        $ngay_truc = $_POST['ngay_truc'] ?? '';
        $ca_truc = $_POST['ca_truc'] ?? '';
        try {
            // 🔧 BẢO MẬT: Chỉ xóa khi MaNhanVien = current_ma_nv
            $st = $pdo->prepare("DELETE FROM dang_ky_ca_truc WHERE MaNhanVien = ? AND NgayTruc = ? AND CaTruc = ?");
            $st->execute([$ma_nv, $ngay_truc, $ca_truc]);
            $_SESSION['flash_message'] = "Đã hủy đăng ký ca trực.";
            header("Location: " . $redirect_url);
            exit;
        } catch (PDOException $e) {
            $error_message = "Lỗi khi hủy: " . $e->getMessage();
        }
    }
}

$flash_message = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

// ==================== LẤY DỮ LIỆU ====================
try {
    // 1. Lấy thông tin nhân viên hiện tại & xác định MaKhoa của tài khoản
    if ($current_ma_nv > 0) {
        $st = $pdo->prepare("SELECT MaNhanVien, HoTen, ChucDanh, MaKhoa FROM nhan_vien WHERE MaNhanVien = ? AND TrangThai = 'HOAT_DONG'");
        $st->execute([$current_ma_nv]);
        $current_nv_info = $st->fetch(PDO::FETCH_ASSOC);
        
        if (!$current_nv_info) {
            $current_ma_nv = 0;
            unset($_SESSION['ma_nhan_vien']);
        } else {
            $current_ma_khoa = (int)$current_nv_info['MaKhoa'];
            if ($current_ma_khoa > 0) {
                $_SESSION['ma_khoa'] = $current_ma_khoa;
            }
        }
    }

    // Fallback nếu chưa lấy được MaKhoa từ nhan_vien nhưng có trong session
    if ($current_ma_khoa <= 0 && !empty($_SESSION['ma_khoa'])) {
        $current_ma_khoa = (int)$_SESSION['ma_khoa'];
    } elseif ($current_ma_khoa <= 0 && !empty($_SESSION['MaKhoa'])) {
        $current_ma_khoa = (int)$_SESSION['MaKhoa'];
    }

    // 2. Khoa (chỉ lấy đúng khoa của tài khoản đang đăng nhập)
    $ds_khoa = [];
    if ($current_ma_khoa > 0) {
        $st_khoa = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $st_khoa->execute([$current_ma_khoa]);
        $ds_khoa = $st_khoa->fetchAll(PDO::FETCH_ASSOC);
        $ten_khoa_hien_tai = !empty($ds_khoa) ? $ds_khoa[0]['TenKhoa'] : ('Khoa #' . $current_ma_khoa);
    }

    // 3. Đếm nhân viên theo chức danh (chỉ tính trong khoa của tài khoản đăng nhập)
    $ds_chuc_danh = [];
    $tong_nv = 0;
    if ($current_ma_khoa > 0) {
        $st_cd = $pdo->prepare("SELECT ChucDanh, COUNT(*) AS SoLuong FROM nhan_vien WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ? GROUP BY ChucDanh");
        $st_cd->execute([$current_ma_khoa]);
        $ds_chuc_danh_raw = $st_cd->fetchAll(PDO::FETCH_ASSOC);
        foreach ($ds_chuc_danh_raw as $vt) {
            $ds_chuc_danh[$vt['ChucDanh']] = (int)$vt['SoLuong'];
            $tong_nv += (int)$vt['SoLuong'];
        }
    }

    // 4. Lịch trực trong tuần (chỉ lấy lịch trực của khoa đang đăng nhập)
    $ds_lich_truc = [];
    if ($current_ma_khoa > 0) {
        $sql_lich_truc = "SELECT lt.NgayTruc, lt.CaTruc, nv.HoTen, nv.ChucDanh, nv.MaNhanVien
                          FROM dang_ky_ca_truc lt
                          JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
                          WHERE lt.NgayTruc BETWEEN ? AND ? AND nv.MaKhoa = ?
                          ORDER BY lt.NgayTruc, FIELD(lt.CaTruc, 'SANG', 'CHIEU', 'DEM')";
        $stmt = $pdo->prepare($sql_lich_truc);
        $stmt->execute([$start_date_str, $end_date_str, $current_ma_khoa]);
        $ds_lich_truc = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 5. Tổ chức dữ liệu
    $schedule = [];
    $so_ca_co_nguoi = 0;
    $so_ca_cua_ban = 0;
    $ds_ma_nv_tham_gia = [];

    foreach ($ds_lich_truc as $row) {
        $schedule[$row['NgayTruc']][$row['CaTruc']][] = $row;
        if ($row['MaNhanVien'] == $current_ma_nv) $so_ca_cua_ban++;
        $ds_ma_nv_tham_gia[$row['MaNhanVien']] = true;
    }

    for ($i = 0; $i < 7; $i++) {
        $date = date('Y-m-d', strtotime($start_date_str . " +$i days"));
        foreach (['SANG', 'CHIEU', 'DEM'] as $s) {
            if (!empty($schedule[$date][$s])) $so_ca_co_nguoi++;
        }
    }
    $so_nhan_vien_tham_gia = count($ds_ma_nv_tham_gia);
    $tong_luot_dang_ky_tuan = count($ds_lich_truc);

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Đăng ký ca trực — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/dangKyCaTruc.css?v=<?php echo time(); ?>">
<script src="../js/menu-loader.js" defer></script>
<style>
  .avatar-ld { background: linear-gradient(135deg, #d97706, #f59e0b); }
  .avatar-hl { background: linear-gradient(135deg, #6b7280, #9ca3af); }
  .avatar-khac { background: linear-gradient(135deg, #4b5563, #6b7280); }

  /* Popover chọn ngày cho nút ngày tháng */
  .date-picker-wrap { position: relative; display: inline-flex; align-items: center; }
  .date-pill { cursor: pointer; }
  .date-popover {
    display: none;
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    z-index: 40;
    width: 268px;
    padding: 14px;
    background: #fff;
    border: 1px solid #d1d5db;
    border-radius: 10px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.16);
  }
  .date-popover.open { display: block; }
  .date-popover label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 6px;
  }
  .date-popover input[type="date"] {
    width: 100%;
    padding: 7px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-family: inherit;
    font-size: 13px;
    color: #111827;
    margin-bottom: 10px;
  }
  .date-popover-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
  }
  .btn-today-week {
    padding: 6px 10px;
    background: #f0f7ff;
    color: #005a9e;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }
  .btn-today-week:hover { background: #e0f0fe; }
  .btn-go-week {
    padding: 6px 12px;
    background: #0078d4;
    color: #fff;
    border: 0;
    border-radius: 6px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }
  .btn-go-week:hover { background: #005a9e; }

  /* Banner hiển thị nhân viên hiện tại */
  .who-am-i {
    margin: 12px 24px;
    padding: 14px 18px;
    background: linear-gradient(135deg, #e8f3fc, #dceafa);
    border: 1px solid #cfe0f0;
    border-radius: 10px;
    display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
  }
  .who-am-i .who-avatar {
    width: 44px; height: 44px; border-radius: 50%;
    display: grid; place-items: center;
    font-size: 14px; font-weight: 800; color: #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,.15);
    flex-shrink: 0;
  }
  .who-am-i .who-text { display: flex; flex-direction: column; gap: 2px; }
  .who-am-i .who-name {
    font-size: 14px; font-weight: 700; color: #005a9e;
  }
  .who-am-i .who-role { font-size: 12px; color: #6b7280; }
  .who-am-i .who-info {
    margin-left: auto; font-size: 12.5px; color: #6b7280; font-style: italic;
    padding: 6px 12px; background: #fff; border-radius: 6px;
    border: 1px solid #cfe0f0;
  }
  .who-am-i .who-info strong { color: #107c10; }

  /* Banner cảnh báo khi tài khoản chưa liên kết nhân viên */
  .no-employee-warning {
    margin: 12px 24px; padding: 16px 20px; border-radius: 8px;
    background: #fef4e5; border: 1px solid #f5d9a5; color: #a86b00;
    font-size: 13px; display: flex; align-items: center; gap: 10px;
  }
  .no-employee-warning svg { width: 20px; height: 20px; flex-shrink: 0; }

  /* Banner flash message */
  .flash-msg {
    margin: 12px 24px; padding: 12px 16px; border-radius: 8px;
    font-size: 13px; font-weight: 600;
    background: #e3f4e3; color: #0b6a0b; border: 1px solid #c8e6c8;
  }
  .err-msg {
    margin: 12px 24px; padding: 12px 16px; border-radius: 8px;
    font-size: 13px; font-weight: 600;
    background: #fde7e5; color: #a8231a; border: 1px solid #f5d5d2;
  }

  /* Modal xác nhận */
  .confirm-modal {
    border: 0; border-radius: 14px; padding: 0; width: 460px;
    max-width: 94vw; box-shadow: 0 20px 60px rgba(0,0,0,.30);
  }
  .confirm-modal::backdrop { background: rgba(15,23,42,.5); backdrop-filter: blur(3px); }
  .confirm-inner { display: flex; flex-direction: column; }
  .confirm-head { padding: 18px 22px; border-bottom: 1px solid #f0f1f4; background: linear-gradient(180deg, #fbfcfe, #f5f7fa); }
  .confirm-head h3 { margin: 0 0 4px; font-size: 16px; font-weight: 700; color: #005a9e; }
  .confirm-head p { margin: 0; font-size: 12.5px; color: #6b7280; }
  .confirm-body { padding: 18px 22px; }
  .confirm-body .info-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 13.5px; border-bottom: 1px dashed #e5e7eb; }
  .confirm-body .info-row:last-child { border-bottom: 0; }
  .confirm-body .info-row .lbl { color: #6b7280; font-weight: 600; }
  .confirm-body .info-row .val { color: #1b1b1b; font-weight: 700; text-align: right; }
  .confirm-foot { padding: 14px 22px; background: #fafbfc; border-top: 1px solid #f0f1f4; display: flex; justify-content: flex-end; gap: 8px; }
  .btn-cancel { padding: 9px 18px; background: #fff; color: #374151; border: 1px solid #d1d5db; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
  .btn-cancel:hover { background: #f3f4f6; }
  .btn-confirm { padding: 9px 20px; background: linear-gradient(135deg, #0078d4, #0067c0); color: #fff; border: 0; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
  .btn-confirm:hover { background: linear-gradient(135deg, #0067c0, #005a9e); }
  .btn-danger { background: linear-gradient(135deg, #dc2626, #b91c1c); }
  .btn-danger:hover { background: linear-gradient(135deg, #b91c1c, #991b1b); }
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
      <button class="wc" title="Thu nhỏ"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc" title="Phóng to"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close" title="Đóng"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <div id="menu-placeholder"></div>

  <!-- TOOLBAR -->
  <div class="toolbar">
    <button class="tbtn tbtn-primary" id="btn-dangky">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Đăng ký ca trực
    </button>
    <button class="tbtn" id="btn-huy">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      Hủy đăng ký
    </button>
    <div class="tsep"></div>
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Làm mới
    </button>
  </div>

  <!-- 🔧 BANNER: HIỂN THỊ NHÂN VIÊN HIỆN TẠI (KHÔNG CHO CHỌN) -->
  <?php if ($current_nv_info): 
      $r = getRoleInfo($current_nv_info['ChucDanh']);
      $initials = getInitials($current_nv_info['HoTen']);
  ?>
    <div class="who-am-i">
      <div class="who-avatar <?php echo $r['avatar']; ?>"><?php echo $initials; ?></div>
      <div class="who-text">
        <div class="who-name"><?php echo $r['prefix'] . htmlspecialchars($current_nv_info['HoTen']); ?></div>
        <div class="who-role"><?php echo $r['text']; ?><?php echo $ten_khoa_hien_tai !== '' ? ' · ' . htmlspecialchars($ten_khoa_hien_tai) : ''; ?></div>
      </div>
      <div class="who-info">
        📌 Đây là tài khoản của bạn. Bạn chỉ có thể đăng ký ca trực cho chính mình.
        Đã đăng ký <strong><?php echo $so_ca_cua_ban; ?></strong> ca trong tuần này.
      </div>
    </div>
  <?php else: ?>
    <div class="no-employee-warning">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
      </svg>
      <div>
        <strong>Tài khoản của bạn chưa được liên kết với nhân viên.</strong><br>
        Vui lòng liên hệ quản trị viên để được gán vào danh sách nhân viên trước khi đăng ký ca trực.
      </div>
    </div>
  <?php endif; ?>

  <!-- FLASH MESSAGE -->
  <?php if ($flash_message): ?>
    <div class="flash-msg">✅ <?php echo htmlspecialchars($flash_message); ?></div>
  <?php endif; ?>
  <?php if ($error_message): ?>
    <div class="err-msg">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="content">
    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa của bạn</div>
        <ul class="tree">
          <?php if (!empty($ds_khoa)): ?>
            <li class="active">
              <span><?php echo htmlspecialchars($ten_khoa_hien_tai); ?></span>
              <span class="count"><?php echo $tong_nv; ?></span>
            </li>
          <?php else: ?>
            <li><span>Chưa gán khoa</span></li>
          <?php endif; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Chức danh</div>
        <ul class="tree role-tree">
          <li class="active">
            <span class="role-dot role-all"></span>
            <span>Tất cả</span>
            <span class="count"><?php echo $tong_nv; ?></span>
          </li>
          <?php foreach ($ds_chuc_danh as $cd => $so_luong): 
              $r = getRoleInfo($cd);
              $role_class = 'role-all';
              if ($cd === 'BAC_SI') $role_class = 'role-bs';
              elseif ($cd === 'DIEU_DUONG') $role_class = 'role-dd';
              elseif ($cd === 'LANH_DAO') $role_class = 'role-hs';
              elseif ($cd === 'HO_LY') $role_class = 'role-kty';
          ?>
            <li>
              <span class="role-dot <?php echo $role_class; ?>"></span>
              <span><?php echo htmlspecialchars($r['text']); ?></span>
              <span class="count"><?php echo $so_luong; ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích ca</div>
        <div class="legend-item"><span class="shift-dot dot-morning"></span><span>Ca Sáng</span></div>
        <div class="legend-item"><span class="shift-dot dot-afternoon"></span><span>Ca Chiều</span></div>
        <div class="legend-item"><span class="shift-dot dot-night"></span><span>Ca Đêm</span></div>
      </div>
    </aside>

    <main class="main">
      <div class="page-head">
        <div>
          <div class="page-title">Đăng ký ca trực</div>
          <div class="page-subtitle"><?php echo $ten_khoa_hien_tai !== '' ? htmlspecialchars($ten_khoa_hien_tai) . ' · ' : ''; ?>Tuần <?php echo $week_number; ?>/<?php echo $year; ?> · Ghi nhận lịch trực</div>
        </div>
        <div class="head-tools">
          <button type="button" class="icon-action" id="btn-prev-week" title="Tuần trước">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
          </button>
          <div class="date-picker-wrap">
            <button type="button" class="date-pill" id="btn-date-pill" title="Chọn ngày hoặc chuyển tuần">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              <?php echo $display_week_range; ?>
            </button>
            <div class="date-popover" id="datePopover">
              <label for="weekDatePicker">Chọn một ngày để mở tuần tương ứng:</label>
              <input type="date" id="weekDatePicker" value="<?php echo htmlspecialchars($start_date_str); ?>">
              <div class="date-popover-actions">
                <button type="button" class="btn-today-week" id="btnCurrentWeek" <?php echo $is_current_week ? 'disabled style="opacity:.6;cursor:default;"' : ''; ?>>Tuần này</button>
                <button type="button" class="btn-go-week" id="btnGoWeek">Xem tuần</button>
              </div>
            </div>
          </div>
          <button type="button" class="icon-action" id="btn-next-week" title="Tuần sau">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </button>
        </div>
      </div>

      <div class="notice-banner">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        <div class="notice-content">
          Đăng ký ca trực để <strong>ghi nhận ngày bạn sẽ trực</strong>. Mỗi ca có thể có nhiều người cùng trực.
        </div>
      </div>

      <div class="stats">
        <div class="stat registered">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Ca đã có người trực</div>
            <div class="val"><?php echo $so_ca_co_nguoi; ?></div>
            <div class="sub">Trên tổng số 21 ca</div>
          </div>
        </div>
        <div class="stat myregistrations">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Bạn đã đăng ký</div>
            <div class="val"><?php echo $so_ca_cua_ban; ?></div>
            <div class="sub">Trong tuần này</div>
          </div>
        </div>
        <div class="stat staff">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Nhân viên tham gia</div>
            <div class="val"><?php echo $so_nhan_vien_tham_gia; ?></div>
            <div class="sub">Trên tổng số <?php echo $tong_nv; ?> NV</div>
          </div>
        </div>
        <div class="stat remaining">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng lượt đăng ký</div>
            <div class="val"><?php echo $tong_luot_dang_ky_tuan; ?></div>
            <div class="sub">Trong tuần này</div>
          </div>
        </div>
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

              $da_dang_ky_chua = false;
              foreach ($staff_list as $st) {
                  if ($st['MaNhanVien'] == $current_ma_nv) { $da_dang_ky_chua = true; break; }
              }
          ?>
          <div class="shift-cell <?php echo empty($staff_list) ? 'empty-cell' : ''; ?> <?php echo $is_weekend ? 'weekend' : ''; ?>"
               data-date="<?php echo $current_date; ?>" data-shift="<?php echo $shift_key; ?>">
            <?php if (empty($staff_list)): ?>
                <div class="empty-state">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  <span>Chưa có ai trực</span>
                </div>
                <?php if ($current_ma_nv > 0): ?>
                <button class="cell-add-btn add-urgent btn-register" title="Đăng ký ngay">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </button>
                <?php endif; ?>
            <?php else: ?>
                <div class="cell-staff-list">
                  <?php foreach ($staff_list as $staff): 
                      $is_me = ($staff['MaNhanVien'] == $current_ma_nv);
                      $r = getRoleInfo($staff['ChucDanh']);
                  ?>
                  <div class="cell-staff <?php echo $is_me ? 'mine' : ''; ?>"
                       data-ma-nv="<?php echo (int)$staff['MaNhanVien']; ?>">
                    <div class="mini-avatar <?php echo $r['avatar']; ?>"><?php echo getInitials($staff['HoTen']); ?></div>
                    <span class="mini-name"><?php echo $r['prefix'] . htmlspecialchars($staff['HoTen']); ?></span>
                    <?php if ($is_me): ?><span class="mine-mark">Bạn</span><?php endif; ?>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php if ($da_dang_ky_chua): ?>
                  <button class="cell-add-btn cell-cancel-btn btn-cancel-reg"
                          data-ngay="<?php echo $current_date; ?>"
                          data-ca="<?php echo $shift_key; ?>"
                          data-name="<?php echo htmlspecialchars($current_nv_info ? (getRoleInfo($current_nv_info['ChucDanh'])['prefix'] . $current_nv_info['HoTen']) : ''); ?>"
                          title="Hủy đăng ký ca này">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                      <line x1="18" y1="6" x2="6" y2="18"/>
                      <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Hủy đăng ký
                  </button>
                <?php elseif ($current_ma_nv > 0): ?>
                  <button class="cell-add-btn btn-register" title="Đăng ký thêm">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                  </button>
                <?php endif; ?>
            <?php endif; ?>
          </div>
          <?php endfor; ?>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="info-panels">
        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              Danh sách đăng ký ca trực — Tuần <?php echo $week_number; ?>/<?php echo $year; ?>
            </h3>
          </div>
          <div class="info-body no-pad">
            <table class="registration-table">
              <thead>
                <tr>
                  <th style="width:90px">Ngày</th>
                  <th style="width:110px">Ca</th>
                  <th>Nhân viên trực</th>
                  <th style="width:120px">Chức danh</th>
                  <th style="width:70px"></th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($ds_lich_truc)): ?>
                    <tr><td colspan="5" style="text-align:center; padding: 20px;">Chưa có đăng ký nào trong tuần này.</td></tr>
                <?php else: ?>
                    <?php foreach ($ds_lich_truc as $row): 
                        $ngay_truc = $row['NgayTruc'];
                        $thu = date('N', strtotime($ngay_truc));
                        $thu_text = ($thu == 7) ? 'Chủ nhật' : 'Thứ ' . ($thu + 1);
                        $ngay_text = date('d/m', strtotime($ngay_truc));
                        
                        $ca_map = [
                            'SANG'  => ['text' => 'Ca Sáng',  'class' => 'ca-sang',  'dot' => 'dot-morning'],
                            'CHIEU' => ['text' => 'Ca Chiều', 'class' => 'ca-chieu', 'dot' => 'dot-afternoon'],
                            'DEM'   => ['text' => 'Ca Đêm',   'class' => 'ca-dem',   'dot' => 'dot-night']
                        ];
                        $ca_info = $ca_map[$row['CaTruc']] ?? $ca_map['SANG'];

                        $r = getRoleInfo($row['ChucDanh']);
                        $is_me = ($row['MaNhanVien'] == $current_ma_nv);
                    ?>
                    <tr>
                      <td>
                        <div class="date-cell">
                          <strong><?php echo $thu_text; ?></strong>
                          <span><?php echo $ngay_text; ?></span>
                        </div>
                      </td>
                      <td><span class="ca-tag <?php echo $ca_info['class']; ?>"><span class="shift-dot <?php echo $ca_info['dot']; ?>"></span><?php echo $ca_info['text']; ?></span></td>
                      <td>
                        <div class="staff-list-cell">
                          <div class="staff-pill <?php echo $is_me ? 'mine' : ''; ?>">
                            <div class="mini-avatar <?php echo $r['avatar']; ?>"><?php echo getInitials($row['HoTen']); ?></div>
                            <span><?php echo $r['prefix'] . htmlspecialchars($row['HoTen']); ?></span>
                            <?php if ($is_me): ?><span class="mine-mark">Bạn</span><?php endif; ?>
                          </div>
                        </div>
                      </td>
                      <td><span class="role-tag"><?php echo $r['text']; ?></span></td>
                      <td>
                        <?php if ($is_me): ?>
                        <button class="row-action btn-cancel-reg"
                                data-ngay="<?php echo $row['NgayTruc']; ?>"
                                data-ca="<?php echo $row['CaTruc']; ?>"
                                data-name="<?php echo htmlspecialchars($r['prefix'] . $row['HoTen']); ?>"
                                title="Hủy đăng ký">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
              Lưu ý khi đăng ký
            </h3>
          </div>
          <div class="info-body">
            <div class="alert-item info"><strong>Chỉ đăng ký cho chính mình:</strong> Bạn chỉ có thể đăng ký ca trực cho tài khoản đang đăng nhập.</div>
            <div class="alert-item success"><strong>Nhiều người/ca:</strong> Mỗi ca có thể có nhiều nhân viên cùng trực.</div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item"><?php echo $ten_khoa_hien_tai !== '' ? 'Khoa: <strong>' . htmlspecialchars($ten_khoa_hien_tai) . '</strong> · ' : ''; ?>Tuần: <strong><?php echo $week_number; ?>/<?php echo $year; ?></strong> · Ca có người trực: <strong><?php echo $so_ca_co_nguoi; ?>/21</strong> · Bạn đã đăng ký: <strong><?php echo $so_ca_cua_ban; ?></strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<!-- MODAL XÁC NHẬN ĐĂNG KÝ -->
<dialog id="confirmModal" class="confirm-modal">
  <form method="POST" action="<?php echo htmlspecialchars($redirect_url); ?>" class="confirm-inner" id="confirmForm">
    <input type="hidden" name="btn_dang_ky" value="1">
    <input type="hidden" name="week" value="<?php echo htmlspecialchars($start_date_str); ?>">
    <input type="hidden" name="ngay_truc" id="cf-ngay" value="">
    <input type="hidden" name="ca_truc" id="cf-ca" value="">

    <div class="confirm-head">
      <h3 id="cf-title">Xác nhận đăng ký ca trực</h3>
      <p id="cf-subtitle">Vui lòng kiểm tra thông tin trước khi xác nhận.</p>
    </div>
    <div class="confirm-body">
      <div class="info-row"><span class="lbl">Nhân viên</span><span class="val" id="cf-name">—</span></div>
      <div class="info-row"><span class="lbl">Ngày trực</span><span class="val" id="cf-date">—</span></div>
      <div class="info-row"><span class="lbl">Ca trực</span><span class="val" id="cf-shift">—</span></div>
    </div>
    <div class="confirm-foot">
      <button type="button" class="btn-cancel" id="cf-cancel">Hủy</button>
      <button type="submit" class="btn-confirm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><polyline points="20 6 9 17 4 12"/></svg>
        Xác nhận đăng ký
      </button>
    </div>
  </form>
</dialog>

<!-- MODAL XÁC NHẬN HỦY -->
<dialog id="cancelModal" class="confirm-modal">
  <form method="POST" action="<?php echo htmlspecialchars($redirect_url); ?>" class="confirm-inner" id="cancelForm">
    <input type="hidden" name="btn_huy_dang_ky" value="1">
    <input type="hidden" name="week" value="<?php echo htmlspecialchars($start_date_str); ?>">
    <input type="hidden" name="ngay_truc" id="cx-ngay" value="">
    <input type="hidden" name="ca_truc" id="cx-ca" value="">

    <div class="confirm-head">
      <h3>Xác nhận hủy đăng ký</h3>
      <p>Bạn có chắc muốn hủy ca trực này không?</p>
    </div>
    <div class="confirm-body">
      <div class="info-row"><span class="lbl">Nhân viên</span><span class="val" id="cx-name">—</span></div>
      <div class="info-row"><span class="lbl">Ngày trực</span><span class="val" id="cx-date">—</span></div>
      <div class="info-row"><span class="lbl">Ca trực</span><span class="val" id="cx-shift">—</span></div>
    </div>
    <div class="confirm-foot">
      <button type="button" class="btn-cancel" id="cx-cancel">Không</button>
      <button type="submit" class="btn-confirm btn-danger">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        Hủy ca trực
      </button>
    </div>
  </form>
</dialog>

<script>
(function () {
  var TEN_CA = { SANG: 'Ca Sáng', CHIEU: 'Ca Chiều', DEM: 'Ca Đêm' };
  var CURRENT_MA_NV = <?php echo (int)$current_ma_nv; ?>;
  var CURRENT_NAME = <?php echo json_encode($current_nv_info ? (getRoleInfo($current_nv_info['ChucDanh'])['prefix'] . $current_nv_info['HoTen']) : ''); ?>;
  var PREV_WEEK_URL = 'dangKyCaTruc.php?week=' + <?php echo json_encode($prev_week_str); ?>;
  var NEXT_WEEK_URL = 'dangKyCaTruc.php?week=' + <?php echo json_encode($next_week_str); ?>;
  var CURRENT_WEEK_URL = 'dangKyCaTruc.php?week=' + <?php echo json_encode($current_week_str); ?>;

  // ============ MODAL ĐĂNG KÝ ============
  var cfModal = document.getElementById('confirmModal');
  var cfNgay = document.getElementById('cf-ngay');
  var cfCa = document.getElementById('cf-ca');
  var cfName = document.getElementById('cf-name');
  var cfDate = document.getElementById('cf-date');
  var cfShift = document.getElementById('cf-shift');

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-register');
    if (!btn) return;
    e.stopPropagation();

    if (CURRENT_MA_NV <= 0) {
      alert('Tài khoản của bạn chưa được liên kết với nhân viên. Vui lòng liên hệ quản trị viên.');
      return;
    }

    var cell = btn.closest('.shift-cell');
    var ngay = cell.getAttribute('data-date');
    var ca = cell.getAttribute('data-shift');

    cfNgay.value = ngay;
    cfCa.value = ca;
    cfName.textContent = CURRENT_NAME;
    cfDate.textContent = ngay.split('-').reverse().join('/');
    cfShift.textContent = TEN_CA[ca] || ca;

    cfModal.showModal();
  });

  document.getElementById('cf-cancel').addEventListener('click', function () { cfModal.close(); });
  cfModal.addEventListener('click', function (e) { if (e.target === cfModal) cfModal.close(); });

  // ============ MODAL HỦY ============
  var cxModal = document.getElementById('cancelModal');
  var cxNgay = document.getElementById('cx-ngay');
  var cxCa = document.getElementById('cx-ca');
  var cxName = document.getElementById('cx-name');
  var cxDate = document.getElementById('cx-date');
  var cxShift = document.getElementById('cx-shift');

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-cancel-reg');
    if (!btn) return;
    e.stopPropagation();

    cxNgay.value = btn.getAttribute('data-ngay');
    cxCa.value = btn.getAttribute('data-ca');
    cxName.textContent = btn.getAttribute('data-name');
    cxDate.textContent = btn.getAttribute('data-ngay').split('-').reverse().join('/');
    cxShift.textContent = TEN_CA[btn.getAttribute('data-ca')] || btn.getAttribute('data-ca');

    cxModal.showModal();
  });

  document.getElementById('cx-cancel').addEventListener('click', function () { cxModal.close(); });
  cxModal.addEventListener('click', function (e) { if (e.target === cxModal) cxModal.close(); });

  // ============ TOOLBAR ============
  document.getElementById('btn-dangky').addEventListener('click', function () {
    alert('Chọn ô ca trực trên lịch và bấm nút "+" để đăng ký.');
  });
  document.getElementById('btn-huy').addEventListener('click', function () {
    alert('Các ca bạn đã đăng ký có nút × màu đỏ trong bảng "Danh sách đăng ký ca trực".');
  });

  // ============ SIDEBAR CLICK ============
  document.querySelectorAll('.role-tree li').forEach(function (item) {
    item.addEventListener('click', function () {
      document.querySelectorAll('.role-tree li').forEach(function (i) { i.classList.remove('active'); });
      this.classList.add('active');
    });
  });

  // ============ ĐIỀU HƯỚNG TUẦN & NÚT NGÀY THÁNG ============
  document.getElementById('btn-prev-week').addEventListener('click', function () {
    window.location.href = PREV_WEEK_URL;
  });
  document.getElementById('btn-next-week').addEventListener('click', function () {
    window.location.href = NEXT_WEEK_URL;
  });

  var datePillBtn = document.getElementById('btn-date-pill');
  var datePopover = document.getElementById('datePopover');
  var weekDatePicker = document.getElementById('weekDatePicker');
  var btnGoWeek = document.getElementById('btnGoWeek');
  var btnCurrentWeek = document.getElementById('btnCurrentWeek');

  if (datePillBtn && datePopover) {
    datePillBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var isOpen = datePopover.classList.toggle('open');
      if (isOpen && weekDatePicker) {
        weekDatePicker.focus();
      }
    });

    datePopover.addEventListener('click', function (e) {
      e.stopPropagation();
    });

    document.addEventListener('click', function () {
      datePopover.classList.remove('open');
    });

    function navigateToDate(dateStr) {
      if (!dateStr) return;
      window.location.href = 'dangKyCaTruc.php?week=' + encodeURIComponent(dateStr);
    }

    if (btnGoWeek && weekDatePicker) {
      btnGoWeek.addEventListener('click', function () {
        navigateToDate(weekDatePicker.value);
      });
      weekDatePicker.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          navigateToDate(weekDatePicker.value);
        }
      });
    }

    if (btnCurrentWeek) {
      btnCurrentWeek.addEventListener('click', function () {
        if (this.disabled) return;
        window.location.href = CURRENT_WEEK_URL;
      });
    }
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
})();
</script>

</body>
</html>