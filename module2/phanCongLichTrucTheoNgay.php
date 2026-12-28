<?php
session_start();

require_once __DIR__ . '/../config/database.php';

/* ============================================================
   YÊU CẦU SCHEMA:
   - Bảng nhan_vien(MaNhanVien, HoTen, ChucDanh, MaKhoa, TrangThai)
   - dang_ky_ca_truc.MaNhanVien (thay cho MaTaiKhoan)
   ============================================================ */

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv  = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';

// ==================== 🔧 SỬA: XÁC ĐỊNH KHOA CỦA USER ====================
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

$current_user_ma_khoa = null;

if (!$is_admin) {
    // Ưu tiên 1: đọc từ session nếu đã cache
    $current_user_ma_khoa = $_SESSION['ma_khoa'] ?? null;

    // Ưu tiên 2: đọc từ bảng nhan_vien (thông qua MaNhanVien trong tai_khoan)
    if (empty($current_user_ma_khoa)) {
        try {
            $st = $pdo->prepare("
                SELECT nv.MaKhoa 
                FROM tai_khoan tk
                LEFT JOIN nhan_vien nv ON nv.MaNhanVien = tk.MaNhanVien
                WHERE tk.MaTaiKhoan = ?
            ");
            $st->execute([$_SESSION['user_id']]);
            $kq = $st->fetchColumn();
            if ($kq !== false && $kq !== null && $kq !== '') {
                $current_user_ma_khoa = (int)$kq;
                $_SESSION['ma_khoa'] = $current_user_ma_khoa;
            }
        } catch (PDOException $e) { /* Bỏ qua */ }
    }

    // Ưu tiên 3: đọc từ cột MaKhoa của bảng tai_khoan
    if (empty($current_user_ma_khoa)) {
        try {
            $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
            $st->execute([$_SESSION['user_id']]);
            $kq = $st->fetchColumn();
            if ($kq !== false && $kq !== null && $kq !== '') {
                $current_user_ma_khoa = (int)$kq;
                $_SESSION['ma_khoa'] = $current_user_ma_khoa;
            }
        } catch (PDOException $e) { /* Bỏ qua */ }
    }
}

// ==================== XÁC ĐỊNH KHOA ĐANG CHỌN ====================
$selected_khoa = null;
if ($is_admin) {
    $selected_khoa = isset($_GET['khoa']) ? (int)$_GET['khoa'] : null;
} else {
    $selected_khoa = (int)$current_user_ma_khoa;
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
        'LANH_DAO'   => ['text' => 'Lãnh đạo',     'prefix' => 'LĐ. ', 'avatar' => 'avatar-ld'],
        'BAC_SI'     => ['text' => 'Bác sĩ',       'prefix' => 'BS. ', 'avatar' => 'avatar-bs'],
        'DIEU_DUONG' => ['text' => 'Điều dưỡng',   'prefix' => 'ĐĐ. ', 'avatar' => 'avatar-dd'],
        'HO_LY'      => ['text' => 'Hộ lý',        'prefix' => 'HL. ', 'avatar' => 'avatar-hl'],
    ];
    if (isset($map[$chuc_danh])) return $map[$chuc_danh];
    return ['text' => $chuc_danh, 'prefix' => 'NV. ', 'avatar' => 'avatar-khac'];
}

// 🔧 HÀM LẤY TÊN THỨ (THÊM MỚI)
function getThuText($date_str) {
    $thu = (int)date('N', strtotime($date_str));
    return ($thu == 7) ? 'Chủ nhật' : 'Thứ ' . ($thu + 1);
}

// ==================== CHẾ ĐỘ / NGÀY / CA ====================
$mode = (isset($_GET['mode']) && in_array($_GET['mode'], ['day', 'shift'], true)) ? $_GET['mode'] : 'shift';

$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$date_obj = new DateTime($selected_date);
$thu = $date_obj->format('N');
$thu_text = ($thu == 7) ? 'Chủ nhật' : 'Thứ ' . ($thu + 1);
$display_date = $thu_text . ', ' . $date_obj->format('d/m/Y');

$prev_date = clone $date_obj; $prev_date->modify('-1 day');
$next_date = clone $date_obj; $next_date->modify('+1 day');

$TEN_CA = ['SANG' => 'Ca Sáng', 'CHIEU' => 'Ca Chiều', 'DEM' => 'Ca Tối'];
$DS_CA  = ['SANG', 'CHIEU', 'DEM'];

$msg = $_GET['msg'] ?? '';
$msg_type = $_GET['type'] ?? 'info';

// ==================== LẤY DANH SÁCH KHOA ====================
try {
    if ($is_admin) {
        $ds_khoa = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG'")->fetchAll(PDO::FETCH_ASSOC);
        if (!$selected_khoa && !empty($ds_khoa)) {
            $selected_khoa = $ds_khoa[0]['MaKhoa'];
        }
    } else {
        $st_khoa = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $st_khoa->execute([$current_user_ma_khoa]);
        $ds_khoa = $st_khoa->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $current_khoa_name = 'Không xác định';
    foreach ($ds_khoa as $k) {
        if ($k['MaKhoa'] == $selected_khoa) {
            $current_khoa_name = $k['TenKhoa'];
            break;
        }
    }
} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL (Khoa): " . $e->getMessage());
}

// ==================== 🔧 LẤY THÔNG TIN BỆNH VIỆN TỪ CẤU HÌNH ====================
$ten_benh_vien = 'Bệnh viện Đa khoa Trung ương';
$dia_chi_benh_vien = '';
try {
    $st_cfg = $pdo->prepare("SELECT MaCauHinh, GiaTri FROM CAU_HINH WHERE MaCauHinh IN ('ten_benh_vien', 'dia_chi')");
    $st_cfg->execute();
    foreach ($st_cfg->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) {
        if ($k === 'ten_benh_vien' && $v !== '') $ten_benh_vien = $v;
        if ($k === 'dia_chi' && $v !== '')       $dia_chi_benh_vien = $v;
    }
} catch (Throwable $e) { /* Giữ mặc định */ }

// ==================== XỬ LÝ IN LỊCH TRỰC (PDF) ====================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {

    try {
        // Lấy dữ liệu phẳng để in danh sách
        $st_in = $pdo->prepare("
            SELECT lt.NgayTruc, lt.CaTruc, nv.MaNhanVien, nv.HoTen, nv.ChucDanh
            FROM dang_ky_ca_truc lt
            JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
            WHERE lt.NgayTruc = ? AND nv.MaKhoa = ?
            ORDER BY FIELD(lt.CaTruc, 'SANG', 'CHIEU', 'DEM'), nv.HoTen
        ");
        $st_in->execute([$selected_date, $selected_khoa]);
        $ds_lich_in = $st_in->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die('Lỗi xuất lịch trực: ' . $e->getMessage());
    }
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
      <strong>Khoa:</strong> <?php echo htmlspecialchars($current_khoa_name); ?><br>
      <strong>Ngày:</strong> <?php echo $display_date; ?>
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
      if (empty($ds_lich_in)): 
      ?>
      <tr>
        <td colspan="7" class="center" style="padding: 20px;">Không có dữ liệu lịch trực trong ngày.</td>
      </tr>
      <?php else: ?>
        <?php foreach ($ds_lich_in as $row): 
            $r = getRoleInfo($row['ChucDanh']);
            $thu_text_in = getThuText($row['NgayTruc']);
            $date_text_in = date('d/m/Y', strtotime($row['NgayTruc']));
        ?>
        <tr>
          <td class="center"><?php echo $stt++; ?></td>
          <td class="center"><?php echo $date_text_in; ?></td>
          <td class="center"><?php echo $thu_text_in; ?></td>
          <td class="center"><?php echo $TEN_CA[$row['CaTruc']] ?? $row['CaTruc']; ?></td>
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
      <strong>Tổng số lượt trực:</strong> <?php echo count($ds_lich_in); ?> lượt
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

// ==================== AJAX: THÊM NHANH NHÂN VIÊN MỚI ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_new_staff') {
    header('Content-Type: application/json; charset=utf-8');

    $ho_ten = trim($_POST['ho_ten'] ?? '');
    $chuc_danh = trim($_POST['chuc_danh'] ?? 'DIEU_DUONG');
    $ma_khoa_insert = (int)($_POST['ma_khoa'] ?? 0);
    
    // 🔧 BẢO MẬT: user thường chỉ thêm được vào khoa của mình
    if (!$is_admin && $current_user_ma_khoa) {
        $ma_khoa_insert = (int)$current_user_ma_khoa;
    }
    
    if ($chuc_danh === '') $chuc_danh = 'DIEU_DUONG';
    if ($ho_ten === '') { echo json_encode(['ok' => false, 'error' => 'Vui lòng nhập họ tên.']); exit; }
    if (mb_strlen($ho_ten, 'UTF-8') > 100) { echo json_encode(['ok' => false, 'error' => 'Họ tên quá dài.']); exit; }
    if ($ma_khoa_insert <= 0) { echo json_encode(['ok' => false, 'error' => 'Khoa không hợp lệ.']); exit; }

    try {
        $st = $pdo->prepare("INSERT INTO nhan_vien (HoTen, ChucDanh, MaKhoa, TrangThai) VALUES (?, ?, ?, 'HOAT_DONG')");
        $st->execute([$ho_ten, $chuc_danh, $ma_khoa_insert]);
        $id = (int)$pdo->lastInsertId();
        $role_info = getRoleInfo($chuc_danh);

        echo json_encode([
            'ok' => true, 'id' => $id, 'ho_ten' => $ho_ten,
            'chuc_danh_text' => $role_info['text'], 'prefix' => $role_info['prefix'],
            'initials' => getInitials($ho_ten), 'avatar_class' => $role_info['avatar'],
        ]);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
    }
    exit;
}

// ==================== XỬ LÝ POST ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $ngay_truc = $_POST['ngay_truc'] ?? $selected_date;
    $post_khoa = (int)($_POST['ma_khoa'] ?? 0);

    if (!$is_admin) $post_khoa = $current_user_ma_khoa;

    if ($action === 'add_staff') {
        $ds_ma_nv = isset($_POST['ma_nhan_vien']) && is_array($_POST['ma_nhan_vien'])
            ? array_map('intval', $_POST['ma_nhan_vien']) : [];
        $ds_ma_nv = array_filter($ds_ma_nv, function ($v) { return $v > 0; });

        if (empty($ds_ma_nv)) {
            $msg = 'Vui lòng chọn ít nhất một nhân viên.'; $msg_type = 'error';
        } else {
            try {
                $placeholders = implode(',', array_fill(0, count($ds_ma_nv), '?'));
                $check_sql = "SELECT COUNT(*) FROM nhan_vien WHERE MaNhanVien IN ($placeholders) AND MaKhoa = ?";
                $check_params = array_merge($ds_ma_nv, [$post_khoa]);
                $st_check = $pdo->prepare($check_sql);
                $st_check->execute($check_params);
                if ($st_check->fetchColumn() != count($ds_ma_nv)) {
                    throw new Exception('Bạn chỉ được phân công nhân viên thuộc khoa đang chọn.');
                }

                if ($mode === 'day') { $ca_list = ['SANG', 'CHIEU']; } 
                else {
                    $ca = $_POST['ca_truc'] ?? 'SANG';
                    if (!in_array($ca, $DS_CA, true)) $ca = 'SANG';
                    $ca_list = [$ca];
                }

                $st = $pdo->prepare("INSERT IGNORE INTO dang_ky_ca_truc (MaNhanVien, NgayTruc, CaTruc) VALUES (?, ?, ?)");
                $so_them = 0;
                foreach ($ds_ma_nv as $ma_nv) {
                    foreach ($ca_list as $ca) {
                        $st->execute([$ma_nv, $ngay_truc, $ca]);
                        $so_them += $st->rowCount();
                    }
                }
                if ($so_them > 0) {
                    $msg = 'Đã phân công ' . count($ds_ma_nv) . ' nhân viên vào lịch trực.'; $msg_type = 'success';
                } else {
                    $msg = 'Các nhân viên được chọn đã có trong lịch trực với ca này rồi.'; $msg_type = 'info';
                }
            } catch (Exception $e) { $msg = $e->getMessage(); $msg_type = 'error'; }
              catch (PDOException $e) { $msg = 'Lỗi khi phân công: ' . $e->getMessage(); $msg_type = 'error'; }
        }
    } elseif ($action === 'remove_staff') {
        $ma_nv = (int)($_POST['ma_nhan_vien'] ?? 0);
        try {
            $st_check = $pdo->prepare("SELECT COUNT(*) FROM nhan_vien WHERE MaNhanVien = ? AND MaKhoa = ?");
            $st_check->execute([$ma_nv, $post_khoa]);
            if ($st_check->fetchColumn() == 0) {
                throw new Exception('Bạn không có quyền xóa nhân viên của khoa khác.');
            }

            if ($mode === 'day') {
                $pdo->prepare("DELETE FROM dang_ky_ca_truc WHERE MaNhanVien = ? AND NgayTruc = ? AND CaTruc IN ('SANG','CHIEU')")
                    ->execute([$ma_nv, $ngay_truc]);
            } else {
                $ca = $_POST['ca_truc'] ?? '';
                if (in_array($ca, $DS_CA, true)) {
                    $pdo->prepare("DELETE FROM dang_ky_ca_truc WHERE MaNhanVien = ? AND NgayTruc = ? AND CaTruc = ?")
                        ->execute([$ma_nv, $ngay_truc, $ca]);
                }
            }
            $msg = 'Đã xóa nhân viên khỏi lịch trực.'; $msg_type = 'success';
        } catch (Exception $e) { $msg = $e->getMessage(); $msg_type = 'error'; }
          catch (PDOException $e) { $msg = 'Lỗi khi xóa: ' . $e->getMessage(); $msg_type = 'error'; }
    }

    $redirect_url = 'phanCongLichTrucTheoNgay.php?date=' . urlencode($selected_date) . '&mode=' . $mode
        . '&khoa=' . $selected_khoa . '&msg=' . urlencode($msg) . '&type=' . urlencode($msg_type);
    header('Location: ' . $redirect_url);
    exit;
}

// ==================== LẤY DỮ LIỆU THEO KHOA ĐÃ CHỌN ====================
try {
    // 1. Đếm tổng nhân viên trong khoa
    $st_count = $pdo->prepare("SELECT COUNT(*) FROM nhan_vien WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
    $st_count->execute([$selected_khoa]);
    $tong_nhan_vien = (int)$st_count->fetchColumn();

    // 2. Lấy danh sách nhân viên trong khoa
    $st_nv = $pdo->prepare("
        SELECT MaNhanVien, HoTen, ChucDanh, MaKhoa
        FROM nhan_vien
        WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?
        ORDER BY HoTen
    ");
    $st_nv->execute([$selected_khoa]);
    $ds_nv_all = $st_nv->fetchAll(PDO::FETCH_ASSOC);

    // Lấy MAP ca trực của từng nhân viên trong ngày
    $ds_ca_cua_nv = [];
    $st = $pdo->prepare("
        SELECT lt.MaNhanVien, lt.CaTruc 
        FROM dang_ky_ca_truc lt
        JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
        WHERE lt.NgayTruc = ? AND nv.MaKhoa = ?
    ");
    $st->execute([$selected_date, $selected_khoa]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $ds_ca_cua_nv[(int)$row['MaNhanVien']][] = $row['CaTruc'];
    }
    $ds_da_co_lich = array_keys($ds_ca_cua_nv);

    $schedule = ['SANG' => [], 'CHIEU' => [], 'DEM' => []];
    $ds_truc_ngay = [];

    // 4. Lấy lịch trực (thuộc khoa)
    if ($mode === 'day') {
        $st = $pdo->prepare("
            SELECT nv.MaNhanVien, nv.HoTen, nv.ChucDanh, nv.MaKhoa,
                   GROUP_CONCAT(lt.CaTruc ORDER BY FIELD(lt.CaTruc, 'SANG', 'CHIEU', 'DEM')) AS DanhSachCa
            FROM dang_ky_ca_truc lt
            JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
            WHERE lt.NgayTruc = ? AND nv.MaKhoa = ?
            GROUP BY nv.MaNhanVien, nv.HoTen, nv.ChucDanh, nv.MaKhoa
            ORDER BY nv.HoTen
        ");
        $st->execute([$selected_date, $selected_khoa]);
        $ds_truc_ngay = $st->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $st = $pdo->prepare("
            SELECT lt.CaTruc, nv.MaNhanVien, nv.HoTen, nv.ChucDanh, nv.MaKhoa
            FROM dang_ky_ca_truc lt
            JOIN nhan_vien nv ON lt.MaNhanVien = nv.MaNhanVien
            WHERE lt.NgayTruc = ? AND nv.MaKhoa = ?
            ORDER BY FIELD(lt.CaTruc, 'SANG', 'CHIEU', 'DEM'), nv.HoTen
        ");
        $st->execute([$selected_date, $selected_khoa]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $schedule[$row['CaTruc']][] = $row;
        }
    }

    $ca_sang_count  = count($schedule['SANG']);
    $ca_chieu_count = count($schedule['CHIEU']);
    $ca_dem_count   = count($schedule['DEM']);
    $tong_nhan_vien_truc = $ca_sang_count + $ca_chieu_count + $ca_dem_count;

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Phân công lịch trực — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/phanCongLichTrucTheoNgay.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .mode-tabs { display: flex; gap: 8px; padding: 12px 24px; background: #f7f9fc; border-bottom: 1px solid #e5e7eb; }
  .mode-tab {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px;
    border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #374151;
    font-size: 13px; font-weight: 600; text-decoration: none; transition: all .15s;
  }
  .mode-tab:hover { background: #eef4fb; border-color: #b8d4ee; color: #0067c0; }
  .mode-tab.active {
    background: linear-gradient(135deg, #0078d4, #0067c0); color: #fff;
    border-color: transparent; box-shadow: 0 3px 10px rgba(0,120,212,.28);
  }

  .pn-alert {
    margin: 12px 24px; padding: 12px 16px; border-radius: 8px;
    font-size: 13px; font-weight: 500; display: flex; align-items: center; gap: 8px;
  }
  .pn-alert.success { color: #0b6a0b; background: #e3f4e3; border: 1px solid #c8e6c8; }
  .pn-alert.error   { color: #a8231a; background: #fde7e5; border: 1px solid #f5d5d2; }
  .pn-alert.info    { color: #0b4f8a; background: #e6f1fb; border: 1px solid #c5ddf3; }

  .btn-add-staff {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 18px;
    background: linear-gradient(135deg, #0078d4, #0067c0);
    color: #fff; border: 0; border-radius: 8px;
    font-size: 13px; font-weight: 600; font-family: inherit;
    cursor: pointer; box-shadow: 0 3px 10px rgba(0,120,212,.25);
    transition: all .15s; margin-bottom: 12px;
  }
  .btn-add-staff:hover {
    background: linear-gradient(135deg, #0067c0, #005a9e);
    box-shadow: 0 5px 14px rgba(0,120,212,.35);
    transform: translateY(-1px);
  }
  .btn-add-staff svg { width: 16px; height: 16px; }

  .day-mode-wrap { padding: 20px 24px; }
  .day-panel {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,.04); overflow: hidden;
  }
  .day-panel-head {
    display: flex; justify-content: space-between; align-items: center;
    padding: 16px 20px;
    background: linear-gradient(135deg, #e8f3fc, #dceafa);
    border-bottom: 1px solid #cfe0f0;
  }
  .day-panel-head h3 {
    margin: 0; font-size: 15px; font-weight: 700; color: #005a9e;
    display: flex; align-items: center; gap: 8px;
  }
  .day-panel-head .badge {
    padding: 4px 12px; background: #fff; color: #0067c0; border-radius: 12px;
    font-size: 12px; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.06);
  }
  .day-panel-body { padding: 18px 20px; }
  .day-staff-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 10px; margin-top: 10px;
  }

  .staff-card {
    display: flex; align-items: center; gap: 12px; padding: 12px 14px;
    border: 1px solid #e5e7eb; background: #fff; border-radius: 10px;
    transition: all .15s;
  }
  .staff-card:hover {
    border-color: #b8d4ee; background: #f8fbff;
    box-shadow: 0 4px 12px rgba(0,120,212,.08); transform: translateY(-1px);
  }
  .staff-avatar {
    width: 42px; height: 42px; border-radius: 50%;
    display: grid; place-items: center;
    font-size: 13px; font-weight: 800; color: #fff; flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(0,0,0,.15);
  }
  .avatar-bs  { background: linear-gradient(135deg, #0078d4, #00b7c3); }
  .avatar-dd  { background: linear-gradient(135deg, #107c10, #22c55e); }
  .avatar-ld   { background: linear-gradient(135deg, #d97706, #f59e0b); }
  .avatar-hl   { background: linear-gradient(135deg, #6b7280, #9ca3af); }
  .avatar-khac { background: linear-gradient(135deg, #4b5563, #6b7280); }
  
  .staff-info { flex: 1; min-width: 0; }
  .staff-name {
    font-size: 13.5px; font-weight: 700; color: #1b1b1b;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .staff-role { font-size: 11.5px; color: #6b7280; margin-top: 2px; }
  .staff-shifts { display: flex; gap: 4px; margin-top: 4px; flex-wrap: wrap; }
  .shift-pill {
    font-size: 10px; padding: 2px 8px; border-radius: 8px;
    background: #eef4fb; color: #0067c0; font-weight: 600;
  }
  .staff-action {
    width: 30px; height: 30px; border: 0; background: transparent;
    border-radius: 6px; cursor: pointer; color: #9ca3af;
    display: grid; place-items: center; transition: all .12s; flex-shrink: 0;
  }
  .staff-action:hover { background: #fde7e5; color: #a8231a; }
  .staff-action svg { width: 14px; height: 14px; }

  .empty-state {
    padding: 22px; text-align: center; color: #9ca3af; font-size: 12.5px;
    font-style: italic; background: #fafbfc;
    border: 1px dashed #d1d5db; border-radius: 8px;
  }

  .staff-modal {
    border: 0; border-radius: 14px; padding: 0; width: 720px;
    max-width: 94vw; max-height: 88vh;
    box-shadow: 0 20px 60px rgba(0,0,0,.30);
    position: fixed; top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    margin: 0;
  }
  .staff-modal::backdrop { background: rgba(15,23,42,.5); backdrop-filter: blur(3px); }
  .staff-modal-inner { display: flex; flex-direction: column; max-height: 88vh; }
  .staff-modal-head {
    padding: 18px 22px; border-bottom: 1px solid #f0f1f4;
    background: linear-gradient(180deg, #fbfcfe, #f5f7fa);
    display: flex; justify-content: space-between; align-items: flex-start;
  }
  .staff-modal-head h3 { margin: 0 0 4px; font-size: 16px; font-weight: 700; color: #005a9e; }
  .staff-modal-head p { margin: 0; font-size: 12.5px; color: #6b7280; }
  .staff-modal-close {
    width: 32px; height: 32px; border: 0; background: #fff;
    border-radius: 8px; cursor: pointer; color: #6b7280;
    display: grid; place-items: center; transition: all .12s;
    box-shadow: 0 1px 3px rgba(0,0,0,.08);
  }
  .staff-modal-close:hover { background: #fde7e5; color: #a8231a; }

  .staff-modal-body { padding: 16px 22px; overflow-y: auto; flex: 1; }

  .staff-search { position: relative; margin-bottom: 12px; }
  .staff-search input {
    width: 100%; padding: 10px 14px 10px 38px;
    border: 1px solid #d1d5db; border-radius: 8px;
    font-size: 13px; font-family: inherit; transition: all .15s;
  }
  .staff-search input:focus {
    outline: none; border-color: #0078d4;
    box-shadow: 0 0 0 3px rgba(0,120,212,.15);
  }
  .staff-search svg {
    position: absolute; left: 12px; top: 50%;
    transform: translateY(-50%);
    width: 16px; height: 16px; color: #9ca3af;
  }

  .staff-pick-list { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
  @media (max-width: 600px) { .staff-pick-list { grid-template-columns: 1fr; } }

  .staff-pick-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 12px; border: 1.5px solid #e5e7eb; border-radius: 10px;
    background: #fff; cursor: pointer; transition: all .15s; position: relative;
  }
  .staff-pick-item:hover { border-color: #b8d4ee; background: #f8fbff; }
  .staff-pick-item.checked {
    border-color: #0078d4;
    background: linear-gradient(135deg, #e8f3fc, #dceafa);
    box-shadow: 0 0 0 2px rgba(0,120,212,.15);
  }
  .staff-pick-item.disabled { opacity: .55; cursor: not-allowed; background: #fafbfc; }
  .staff-pick-item.disabled:hover { border-color: #e5e7eb; background: #fafbfc; }
  .staff-pick-item input[type=checkbox] { position: absolute; opacity: 0; pointer-events: none; }
  .staff-pick-item .staff-avatar { width: 38px; height: 38px; font-size: 12px; }
  .staff-pick-item .pick-info { flex: 1; min-width: 0; }
  .staff-pick-item .pick-name {
    font-size: 13px; font-weight: 700; color: #1b1b1b;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .staff-pick-item .pick-role { font-size: 11.5px; color: #6b7280; margin-top: 1px; }
  .staff-pick-item .pick-status {
    font-size: 10.5px; padding: 2px 8px; border-radius: 8px;
    background: #eef4fb; color: #0067c0; font-weight: 600; flex-shrink: 0;
    white-space: nowrap;
  }
  .staff-pick-item .pick-status.has-shift {
    background: #fef3d7; color: #b45309;
  }
  .staff-pick-item .pick-status.cannot-pick {
    background: #f3f4f6; color: #6b7280;
  }
  .staff-pick-item.checked .pick-status { background: #0078d4; color: #fff; }

  .staff-modal-foot {
    padding: 14px 22px; border-top: 1px solid #f0f1f4;
    background: #fafbfc;
    display: flex; justify-content: space-between; align-items: center;
  }
  .staff-modal-foot .count { font-size: 13px; color: #6b7280; font-weight: 600; }
  .staff-modal-foot .count strong { color: #0078d4; font-size: 15px; }
  .staff-modal-foot .actions { display: flex; gap: 8px; }
  .btn-cancel {
    padding: 9px 18px; background: #fff; color: #374151;
    border: 1px solid #d1d5db; border-radius: 8px;
    font-family: inherit; font-size: 13px; font-weight: 600;
    cursor: pointer; transition: all .15s;
  }
  .btn-cancel:hover { background: #f3f4f6; }
  .btn-confirm {
    padding: 9px 20px;
    background: linear-gradient(135deg, #0078d4, #0067c0);
    color: #fff; border: 0; border-radius: 8px;
    font-family: inherit; font-size: 13px; font-weight: 600;
    cursor: pointer; transition: all .15s;
    box-shadow: 0 3px 10px rgba(0,120,212,.25);
    display: inline-flex; align-items: center; gap: 6px;
  }
  .btn-confirm:hover {
    background: linear-gradient(135deg, #0067c0, #005a9e);
    box-shadow: 0 5px 14px rgba(0,120,212,.35);
  }
  .btn-confirm:disabled { opacity: .5; cursor: not-allowed; transform: none; box-shadow: none; }

  .btn-add-shift {
    width: 100%; padding: 10px;
    border: 1.5px dashed #cbd5e1;
    background: #fafbfc; color: #0067c0;
    border-radius: 8px; cursor: pointer;
    font-family: inherit; font-size: 12.5px; font-weight: 600;
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    transition: all .15s; margin-bottom: 10px;
  }
  .btn-add-shift:hover { border-color: #0078d4; background: #eef4fb; border-style: solid; }

  .quick-add {
    display: flex; gap: 8px; margin-bottom: 12px;
    padding: 10px; background: #f8fbff;
    border: 1.5px dashed #b8d4ee; border-radius: 10px;
  }
  .quick-add input[type=text] {
    flex: 1; padding: 9px 12px;
    border: 1px solid #d1d5db; border-radius: 8px;
    font-size: 13px; font-family: inherit;
  }
  .quick-add input[type=text]:focus {
    outline: none; border-color: #0078d4;
    box-shadow: 0 0 0 3px rgba(0,120,212,.15);
  }
  .quick-add select {
    padding: 9px 12px; border: 1px solid #d1d5db;
    border-radius: 8px; font-size: 13px;
    font-family: inherit; background: #fff; cursor: pointer;
  }
  .quick-add button {
    padding: 9px 14px; border: 0;
    background: linear-gradient(135deg, #0078d4, #0067c0);
    color: #fff; border-radius: 8px;
    font-family: inherit; font-size: 13px;
    font-weight: 600; cursor: pointer;
    display: inline-flex; align-items: center; gap: 4px;
    white-space: nowrap; transition: all .15s;
  }
  .quick-add button:hover { background: linear-gradient(135deg, #0067c0, #005a9e); }
  .quick-add button:disabled { opacity: .6; cursor: not-allowed; }
  .quick-add-hint {
    font-size: 11.5px; color: #6b7280;
    margin: -6px 0 10px; padding-left: 4px;
  }
  
  .tree li a {
    display: block; padding: 8px 12px; text-decoration: none;
    color: #374151; border-radius: 6px; transition: all .15s;
  }
  .tree li a:hover { background: #eef4fb; color: #0067c0; }
  .tree li.active a { background: #e6f1fb; color: #0067c0; font-weight: 700; }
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
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <div id="menu-placeholder"></div>

  <div class="toolbar">
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Làm mới
    </button>
    <button class="tbtn" onclick="inLichTruc()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      In lịch trực
    </button>
  </div>

  <div class="mode-tabs">
    <a class="mode-tab <?php echo $mode === 'day' ? 'active' : ''; ?>"
       href="?mode=day&date=<?php echo $selected_date; ?>&khoa=<?php echo $selected_khoa; ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      Phân công theo ngày
    </a>
    <a class="mode-tab <?php echo $mode === 'shift' ? 'active' : ''; ?>"
       href="?mode=shift&date=<?php echo $selected_date; ?>&khoa=<?php echo $selected_khoa; ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      Phân công theo ca
    </a>
  </div>

  <?php if ($msg !== ''): ?>
    <div class="pn-alert <?php echo htmlspecialchars($msg_type); ?>">
      <?php if ($msg_type === 'success'): ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:16px;height:16px"><polyline points="20 6 9 17 4 12"/></svg>
      <?php elseif ($msg_type === 'error'): ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:16px;height:16px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?php else: ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:16px;height:16px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
      <?php endif; ?>
      <?php echo htmlspecialchars($msg); ?>
    </div>
  <?php endif; ?>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Chọn Khoa</div>
        <ul class="tree">
          <?php if (empty($ds_khoa)): ?>
            <li class="active" style="color: #a8231a; font-weight: bold;">
              <span>Chưa có khoa nào</span>
            </li>
          <?php else: ?>
            <?php foreach ($ds_khoa as $khoa): ?>
              <li class="<?php echo $khoa['MaKhoa'] == $selected_khoa ? 'active' : ''; ?>">
                <a href="?khoa=<?php echo $khoa['MaKhoa']; ?>&mode=<?php echo $mode; ?>&date=<?php echo $selected_date; ?>">
                  <?php echo htmlspecialchars($khoa['TenKhoa']); ?>
                </a>
              </li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>
      <div class="sidebar-section legend">
        <div class="side-title">Chú thích vai trò</div>
        <div class="legend-item"><span class="role-dot role-bs"></span><span>Bác sĩ</span></div>
        <div class="legend-item"><span class="role-dot role-dd"></span><span>Điều dưỡng</span></div>
        <div class="legend-item"><span class="role-dot" style="background:#f59e0b;"></span><span>Lãnh đạo</span></div>
        <div class="legend-item"><span class="role-dot" style="background:#9ca3af;"></span><span>Hộ lý</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Phân công lịch trực - <?php echo htmlspecialchars($current_khoa_name); ?></div>
          <div class="page-subtitle"><?php echo $display_date; ?>
            · <strong>Chế độ:</strong>
            <?php echo $mode === 'day' ? 'Gán cả ngày (Sáng → Chiều)' : 'Gán riêng từng ca'; ?>
          </div>
        </div>
        <div class="head-tools">
          <a href="?mode=<?php echo $mode; ?>&date=<?php echo $prev_date->format('Y-m-d'); ?>&khoa=<?php echo $selected_khoa; ?>" class="icon-action" title="Ngày trước">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
          </a>
          <button class="date-pill">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?php echo $date_obj->format('d/m/Y'); ?>
          </button>
          <a href="?mode=<?php echo $mode; ?>&date=<?php echo $next_date->format('Y-m-d'); ?>&khoa=<?php echo $selected_khoa; ?>" class="icon-action" title="Ngày sau">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </a>
          <a href="?mode=<?php echo $mode; ?>&date=<?php echo date('Y-m-d'); ?>&khoa=<?php echo $selected_khoa; ?>" class="icon-action" title="Hôm nay">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </a>
        </div>
      </div>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng nhân viên trực</div>
            <div class="val"><?php echo $tong_nhan_vien_truc; ?></div>
            <div class="sub">Trên tổng số <?php echo $tong_nhan_vien; ?> NV</div>
          </div>
        </div>
        <div class="stat morning">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="M4.93 4.93l1.41 1.41"/><path d="M17.66 17.66l1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Ca Sáng</div>
            <div class="val"><?php echo $ca_sang_count; ?></div>
            <div class="sub">Buổi sáng</div>
          </div>
        </div>
        <div class="stat afternoon">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 6v2"/><path d="M6 12h2"/><path d="M16 12h2"/><path d="M12 16v2"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Ca Chiều</div>
            <div class="val"><?php echo $ca_chieu_count; ?></div>
            <div class="sub">Buổi chiều</div>
          </div>
        </div>
        <div class="stat night">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Ca Tối</div>
            <div class="val"><?php echo $ca_dem_count; ?></div>
            <div class="sub">Buổi tối</div>
          </div>
        </div>
      </div>

      <?php if ($mode === 'day'): ?>
      <div class="day-mode-wrap">
        <div class="day-panel">
          <div class="day-panel-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              Nhân viên trực cả ngày (Sáng → Chiều)
            </h3>
            <span class="badge"><?php echo count($ds_truc_ngay); ?> người</span>
          </div>
          <div class="day-panel-body">

            <button type="button" class="btn-add-staff btn-open-modal"
                    data-mode="day" data-ca="">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              Phân công nhân viên trực cả ngày
            </button>

            <?php if (empty($ds_truc_ngay)): ?>
              <div class="empty-state">Chưa có nhân viên nào được phân công trực cả ngày trong khoa này.</div>
            <?php else: ?>
              <div class="day-staff-grid">
                <?php foreach ($ds_truc_ngay as $nv):
                    $role_info    = getRoleInfo($nv['ChucDanh']);
                    $avatar_class = $role_info['avatar'];
                    $initials     = getInitials($nv['HoTen']);
                    $prefix       = $role_info['prefix'];
                    $short_role   = $role_info['text'];
                    $ca_list      = explode(',', (string)$nv['DanhSachCa']);
                ?>
                  <div class="staff-card">
                    <div class="staff-avatar <?php echo $avatar_class; ?>"><?php echo $initials; ?></div>
                    <div class="staff-info">
                      <div class="staff-name"><?php echo $prefix . htmlspecialchars($nv['HoTen']); ?></div>
                      <div class="staff-role"><?php echo $short_role; ?></div>
                      <div class="staff-shifts">
                        <?php foreach ($ca_list as $ca):
                            if (!isset($TEN_CA[$ca])) continue;
                        ?>
                          <span class="shift-pill"><?php echo htmlspecialchars($TEN_CA[$ca]); ?></span>
                        <?php endforeach; ?>
                      </div>
                    </div>
                    <form method="POST" style="margin:0">
                      <input type="hidden" name="action" value="remove_staff">
                      <input type="hidden" name="ngay_truc" value="<?php echo htmlspecialchars($selected_date); ?>">
                      <input type="hidden" name="ma_nhan_vien" value="<?php echo (int)$nv['MaNhanVien']; ?>">
                      <input type="hidden" name="ma_khoa" value="<?php echo $selected_khoa; ?>">
                      <button type="submit" class="staff-action" title="Xóa khỏi lịch"
                              onclick="return confirm('Xóa nhân viên này khỏi lịch trực?');">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

          </div>
        </div>
      </div>

      <?php else: ?>
      <div class="schedule-grid" style="padding: 16px 24px;">

        <?php foreach ($DS_CA as $ca_key):
            $ca_label = $TEN_CA[$ca_key];
            $ca_class = 'shift-' . strtolower($ca_key === 'DEM' ? 'night' : ($ca_key === 'SANG' ? 'morning' : 'afternoon'));
            $staff_list = $schedule[$ca_key];
        ?>
          <div class="shift-column <?php echo $ca_class; ?>">
            <div class="shift-header">
              <div class="shift-title">
                <span class="shift-dot"></span>
                <span><?php echo htmlspecialchars($ca_label); ?></span>
              </div>
              <span class="shift-count"><?php echo count($staff_list); ?> người</span>
            </div>
            <div class="shift-body">

              <button type="button" class="btn-add-shift btn-open-modal"
                      data-mode="shift" data-ca="<?php echo htmlspecialchars($ca_key); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Thêm nhân viên vào <?php echo htmlspecialchars($ca_label); ?>
              </button>

              <?php if (empty($staff_list)): ?>
                <div class="empty-state">Chưa có nhân viên trong ca này.</div>
              <?php else: ?>
                <?php foreach ($staff_list as $staff):
                    $role_info    = getRoleInfo($staff['ChucDanh']);
                    $avatar_class = $role_info['avatar'];
                    $initials     = getInitials($staff['HoTen']);
                    $prefix       = $role_info['prefix'];
                    $short_role   = $role_info['text'];
                ?>
                  <div class="staff-card">
                    <div class="staff-avatar <?php echo $avatar_class; ?>"><?php echo $initials; ?></div>
                    <div class="staff-info">
                      <div class="staff-name"><?php echo $prefix . htmlspecialchars($staff['HoTen']); ?></div>
                      <div class="staff-role"><?php echo $short_role; ?></div>
                    </div>
                    <form method="POST" style="margin:0">
                      <input type="hidden" name="action" value="remove_staff">
                      <input type="hidden" name="ngay_truc" value="<?php echo htmlspecialchars($selected_date); ?>">
                      <input type="hidden" name="ma_nhan_vien" value="<?php echo (int)$staff['MaNhanVien']; ?>">
                      <input type="hidden" name="ca_truc" value="<?php echo htmlspecialchars($ca_key); ?>">
                      <input type="hidden" name="ma_khoa" value="<?php echo $selected_khoa; ?>">
                      <button type="submit" class="staff-action" title="Xóa khỏi ca"
                              onclick="return confirm('Xóa nhân viên khỏi <?php echo htmlspecialchars($ca_label); ?>?');">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>

            </div>
          </div>
        <?php endforeach; ?>

      </div>
      <?php endif; ?>

    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Ngày: <strong><?php echo $date_obj->format('d/m/Y'); ?></strong>
      · Chế độ: <strong><?php echo $mode === 'day' ? 'Theo ngày' : 'Theo ca'; ?></strong>
      · NV trực: <strong><?php echo $tong_nhan_vien_truc; ?></strong>
      · Khoa: <strong><?php echo htmlspecialchars($current_khoa_name); ?></strong>
    </div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>

</div>

<dialog id="staffModal" class="staff-modal">
  <form method="POST" class="staff-modal-inner" id="staffForm">
    <input type="hidden" name="action" value="add_staff">
    <input type="hidden" name="ngay_truc" value="<?php echo htmlspecialchars($selected_date); ?>">
    <input type="hidden" name="ca_truc" id="modal-ca-truc" value="">
    <input type="hidden" name="ma_khoa" value="<?php echo $selected_khoa; ?>">

    <div class="staff-modal-head">
      <div>
        <h3 id="modal-title">Chọn nhân viên phân công</h3>
        <p id="modal-subtitle">Tick chọn một hoặc nhiều nhân viên để thêm vào lịch.</p>
      </div>
      <button type="button" class="staff-modal-close" id="modal-close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>

    <div class="staff-modal-body">

      <div class="quick-add">
        <input type="text" id="quick-name" placeholder="Họ tên nhân viên mới..." maxlength="100">
        <select id="quick-role">
          <option value="LANH_DAO">Lãnh đạo trực</option>
          <option value="BAC_SI">Bác sĩ trực</option>
          <option value="DIEU_DUONG" selected>Điều dưỡng trực</option>
          <option value="HO_LY">Hộ lý trực</option>
          <option value="KHAC">Khác...</option>
        </select>
        <input type="text" id="quick-role-custom" placeholder="Nhập chức danh..." style="display: none; flex: 1; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; font-family: inherit;">
        <button type="button" id="quick-add-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Thêm
        </button>
      </div>
      <div class="quick-add-hint">
        Dùng khi nhân viên chưa có trong danh sách — không cần tạo tài khoản đăng nhập.
        Nhân viên mới sẽ tự động thuộc <strong><?php echo htmlspecialchars($current_khoa_name); ?></strong>.
      </div>

      <div class="staff-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="modal-search" placeholder="Tìm theo tên nhân viên...">
      </div>

      <div class="staff-pick-list" id="modal-list">
        <?php if (empty($ds_nv_all)): ?>
          <div style="grid-column: 1/-1; text-align: center; color: #9ca3af; padding: 20px;">
            Không có nhân viên nào trong khoa này.
          </div>
        <?php else: ?>
          <?php foreach ($ds_nv_all as $nv):
              $role_info    = getRoleInfo($nv['ChucDanh']);
              $avatar_class = $role_info['avatar'];
              $initials     = getInitials($nv['HoTen']);
              $prefix       = $role_info['prefix'];
              $short_role   = $role_info['text'];
              $search_key   = mb_strtolower($nv['HoTen'], 'UTF-8');

              $ca_da_co = $ds_ca_cua_nv[(int)$nv['MaNhanVien']] ?? [];
              $ca_da_co_str = implode(',', $ca_da_co);
              $ca_hien_thi = [];
              foreach ($ca_da_co as $c) {
                  if (isset($TEN_CA[$c])) $ca_hien_thi[] = $TEN_CA[$c];
              }
          ?>
            <label class="staff-pick-item"
                   data-name="<?php echo htmlspecialchars($search_key); ?>"
                   data-id="<?php echo (int)$nv['MaNhanVien']; ?>"
                   data-shifts="<?php echo htmlspecialchars($ca_da_co_str); ?>">
              <input type="checkbox" name="ma_nhan_vien[]"
                     value="<?php echo (int)$nv['MaNhanVien']; ?>">
              <div class="staff-avatar <?php echo $avatar_class; ?>"><?php echo $initials; ?></div>
              <div class="pick-info">
                <div class="pick-name"><?php echo $prefix . htmlspecialchars($nv['HoTen']); ?></div>
                <div class="pick-role"><?php echo $short_role; ?></div>
              </div>
              <?php if (!empty($ca_hien_thi)): ?>
                <span class="pick-status has-shift" data-original-status="1">
                  Đã có: <?php echo htmlspecialchars(implode(', ', $ca_hien_thi)); ?>
                </span>
              <?php else: ?>
                <span class="pick-status" data-original-status="0" style="display:none;">Đã có ca</span>
              <?php endif; ?>
            </label>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="staff-modal-foot">
      <div class="count">Đã chọn: <strong id="modal-count">0</strong> nhân viên</div>
      <div class="actions">
        <button type="button" class="btn-cancel" id="modal-cancel">Hủy</button>
        <button type="submit" class="btn-confirm" id="modal-confirm" disabled>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" style="width:14px;height:14px"><polyline points="20 6 9 17 4 12"/></svg>
          Xác nhận phân công
        </button>
      </div>
    </div>
  </form>
</dialog>

<script>
(function () {
  var modal       = document.getElementById('staffModal');
  var form        = document.getElementById('staffForm');
  var caInput     = document.getElementById('modal-ca-truc');
  var titleEl     = document.getElementById('modal-title');
  var subtitleEl  = document.getElementById('modal-subtitle');
  var listEl      = document.getElementById('modal-list');
  var searchEl    = document.getElementById('modal-search');
  var countEl     = document.getElementById('modal-count');
  var confirmBtn  = document.getElementById('modal-confirm');
  var quickName   = document.getElementById('quick-name');
  var quickRole   = document.getElementById('quick-role');
  var quickRoleCustom = document.getElementById('quick-role-custom');
  var quickBtn    = document.getElementById('quick-add-btn');
  
  var maKhoaInput = document.querySelector('input[name="ma_khoa"]');

  var TEN_CA = { SANG: 'Ca Sáng', CHIEU: 'Ca Chiều', DEM: 'Ca Tối' };

  function capNhatDem() {
    var dem = listEl.querySelectorAll('input[type=checkbox]:checked').length;
    countEl.textContent = dem;
    confirmBtn.disabled = dem === 0;
  }

  function attachPickHandler(item) {
    item.addEventListener('click', function (e) {
      if (this.classList.contains('disabled')) { e.preventDefault(); return; }
      var cb = this.querySelector('input[type=checkbox]');
      setTimeout(function () {
        item.classList.toggle('checked', cb.checked);
        capNhatDem();
      }, 0);
    });
  }

  function createPickItem(data, checked) {
    var label = document.createElement('label');
    label.className = 'staff-pick-item' + (checked ? ' checked' : '');
    label.setAttribute('data-name', (data.ho_ten || '').toLowerCase());
    label.setAttribute('data-id', data.id);
    label.setAttribute('data-shifts', '');

    var cb = document.createElement('input');
    cb.type = 'checkbox';
    cb.name = 'ma_nhan_vien[]';
    cb.value = data.id;
    cb.checked = !!checked;
    label.appendChild(cb);

    var av = document.createElement('div');
    av.className = 'staff-avatar ' + data.avatar_class;
    av.textContent = data.initials;
    label.appendChild(av);

    var info = document.createElement('div');
    info.className = 'pick-info';
    var nm = document.createElement('div');
    nm.className = 'pick-name';
    nm.textContent = data.prefix + data.ho_ten;
    info.appendChild(nm);
    var rl = document.createElement('div');
    rl.className = 'pick-role';
    rl.textContent = data.chuc_danh_text;
    info.appendChild(rl);
    label.appendChild(info);

    var statusEl = document.createElement('span');
    statusEl.className = 'pick-status';
    statusEl.setAttribute('data-original-status', '0');
    statusEl.style.display = 'none';
    statusEl.textContent = 'Đã có ca';
    label.appendChild(statusEl);

    attachPickHandler(label);
    return label;
  }

  function capNhatDisabled(mode, ca) {
    listEl.querySelectorAll('.staff-pick-item').forEach(function (item) {
      var shiftsAttr = item.getAttribute('data-shifts') || '';
      var shifts = shiftsAttr ? shiftsAttr.split(',').filter(Boolean) : [];
      var shouldDisable = false;

      if (mode === 'day') {
        shouldDisable = shifts.indexOf('SANG') !== -1 && shifts.indexOf('CHIEU') !== -1;
      } else {
        shouldDisable = shifts.indexOf(ca) !== -1;
      }

      item.classList.toggle('disabled', shouldDisable);
      var cb = item.querySelector('input[type=checkbox]');
      if (cb) {
        cb.disabled = shouldDisable;
        if (shouldDisable) cb.checked = false;
      }
      if (shouldDisable) item.classList.remove('checked');

      var statusEl = item.querySelector('.pick-status');
      if (statusEl) {
        if (shouldDisable) {
          statusEl.className = 'pick-status cannot-pick';
          if (mode === 'day') {
            statusEl.textContent = 'Đã có cả ngày';
          } else {
            statusEl.textContent = 'Đã có ' + (TEN_CA[ca] || ca);
          }
          statusEl.style.display = '';
        } else if (shifts.length > 0) {
          var hienThi = shifts.map(function (c) { return TEN_CA[c] || c; }).join(', ');
          statusEl.className = 'pick-status has-shift';
          statusEl.textContent = 'Đã có: ' + hienThi;
          statusEl.style.display = '';
        } else {
          statusEl.className = 'pick-status';
          statusEl.textContent = 'Đã có ca';
          statusEl.style.display = 'none';
        }
      }
    });
  }

  function moModal(mode, ca) {
    caInput.value = ca || '';
    if (mode === 'day') {
      titleEl.textContent = 'Chọn nhân viên trực cả ngày';
      subtitleEl.textContent = 'Nhân viên được chọn sẽ trực cả Ca Sáng và Ca Chiều.';
    } else {
      titleEl.textContent = 'Chọn nhân viên cho ' + (TEN_CA[ca] || ca);
      subtitleEl.textContent = 'Nhân viên được chọn sẽ chỉ trực ' + (TEN_CA[ca] || ca) + '.';
    }

    listEl.querySelectorAll('input[type=checkbox]').forEach(function (cb) {
      cb.checked = false;
      cb.closest('.staff-pick-item').classList.remove('checked');
    });

    capNhatDisabled(mode, ca);

    capNhatDem();
    searchEl.value = '';
    quickName.value = '';
    locDanhSach('');
    modal.showModal();
  }

  function locDanhSach(kw) {
    kw = kw.toLowerCase().trim();
    listEl.querySelectorAll('.staff-pick-item').forEach(function (item) {
      var name = item.getAttribute('data-name') || '';
      item.style.display = (kw === '' || name.indexOf(kw) !== -1) ? '' : 'none';
    });
  }

  document.querySelectorAll('.btn-open-modal').forEach(function (btn) {
    btn.addEventListener('click', function () {
      moModal(this.getAttribute('data-mode'), this.getAttribute('data-ca'));
    });
  });
  // 🔧 ĐÃ XÓA NÚT "Phân công mới" — event listener cho nút này cũng được bỏ.
  //    Không còn nút #btn-open-modal-day trên giao diện.

  searchEl.addEventListener('input', function () { locDanhSach(this.value); });

  function dongModal() { modal.close(); }
  document.getElementById('modal-close').addEventListener('click', dongModal);
  document.getElementById('modal-cancel').addEventListener('click', dongModal);
  modal.addEventListener('click', function (e) { if (e.target === modal) modal.close(); });
  modal.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.close(); });

  quickRole.addEventListener('change', function() {
    if (this.value === 'KHAC') {
      quickRoleCustom.style.display = 'block';
      quickRoleCustom.focus();
      quickRole.style.display = 'none'; 
    }
  });

  function resetQuickAdd() {
    quickRole.style.display = 'block';
    quickRole.value = 'DIEU_DUONG';
    quickRoleCustom.style.display = 'none';
    quickRoleCustom.value = '';
  }

  function themNhanVienMoi() {
    var name = quickName.value.trim();
    if (!name) { quickName.focus(); return; }

    var roleValue = quickRole.value;
    if (roleValue === 'KHAC') {
      roleValue = quickRoleCustom.value.trim();
      if (!roleValue) { 
        alert('Vui lòng nhập chức danh khác.'); 
        quickRoleCustom.focus(); 
        return; 
      }
    }

    quickBtn.disabled = true;
    var oldHtml = quickBtn.innerHTML;
    quickBtn.textContent = 'Đang thêm...';

    var fd = new FormData();
    fd.append('action', 'add_new_staff');
    fd.append('ho_ten', name);
    fd.append('chuc_danh', roleValue);
    fd.append('ma_khoa', maKhoaInput.value);

    fetch(window.location.pathname + window.location.search, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) { alert(res.error || 'Không thêm được nhân viên.'); return; }

        var item = createPickItem(res, true);
        listEl.prepend(item);
        capNhatDem();
        quickName.value = '';
        quickName.focus();
        resetQuickAdd();
      })
      .catch(function () { alert('Lỗi kết nối máy chủ.'); })
      .finally(function () {
        quickBtn.disabled = false;
        quickBtn.innerHTML = oldHtml;
      });
  }

  quickBtn.addEventListener('click', themNhanVienMoi);
  quickName.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); themNhanVienMoi(); }
  });

  listEl.querySelectorAll('.staff-pick-item').forEach(attachPickHandler);
})();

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

function inLichTruc() {
  var params = new URLSearchParams();
  params.set('export', 'pdf');
  params.set('mode', '<?php echo $mode; ?>');
  params.set('date', '<?php echo $selected_date; ?>');
  params.set('khoa', '<?php echo $selected_khoa; ?>');
  window.open('phanCongLichTrucTheoNgay.php?' + params.toString(), '_blank');
}
</script>

</body>
</html>