<?php
/**
 * LỊCH SỬ SỬ DỤNG GIƯỜNG
 * 🔧 SỬA: Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 *        (đồng bộ với trang Cấu hình hệ thống)
 * 🔧 SỬA LẦN 2: Thêm chức năng tính toán ngày cho các nút "Lọc nhanh"
 * 🔧 SỬA LẦN 3: Đổi font chữ xuất Excel và In/PDF thành Times New Roman
 */
session_start();

// ==================== KẾT NỐI CSDL ====================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

// Kiểm tra đăng nhập (bảo vệ trang)
if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

// Lấy thông tin nhân viên đang đăng nhập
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

// ==================== XÁC ĐỊNH KHOA CỦA USER ĐANG ĐĂNG NHẬP ====================
$vai_tro_lower = mb_strtolower($vai_tro_nv, 'UTF-8');
$is_admin = (strpos($vai_tro_lower, 'admin') !== false || strpos($vai_tro_lower, 'quản trị') !== false);

$user_ma_khoa = null;
$user_ten_khoa = '';

if (!$is_admin) {
    // 1. Ưu tiên session
    $user_ma_khoa = isset($_SESSION['ma_khoa']) ? (int)$_SESSION['ma_khoa'] : null;

    // 2. Truy vấn từ bảng tai_khoan
    if (empty($user_ma_khoa) && !empty($_SESSION['user_id'])) {
        try {
            $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
            $st->execute([$_SESSION['user_id']]);
            $kq = $st->fetchColumn();
            if ($kq !== false && $kq !== null && $kq !== '') {
                $user_ma_khoa = (int)$kq;
                $_SESSION['ma_khoa'] = $user_ma_khoa;
            }
        } catch (PDOException $e) {
            error_log('[lichsu] Không lấy được MaKhoa của user: ' . $e->getMessage());
        }
    }

    // 3. Lấy tên khoa
    if ($user_ma_khoa) {
        try {
            $st = $pdo->prepare("SELECT TenKhoa FROM khoa WHERE MaKhoa = ?");
            $st->execute([$user_ma_khoa]);
            $user_ten_khoa = (string)$st->fetchColumn();
        } catch (PDOException $e) { /* ignore */ }
    }
}

// ==================== XỬ LÝ PHÂN TRANG & LỌC ====================
$limit = 9;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Các tham số lọc
$filter_khoa = $_GET['khoa'] ?? '';
$filter_phong = $_GET['phong'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_tu_ngay = $_GET['tu_ngay'] ?? '2026-09-01';
$filter_den_ngay = $_GET['den_ngay'] ?? date('Y-m-d');

// 🔧 Nếu là user thường (không phải admin): ép filter_khoa = khoa của user
if (!$is_admin && $user_ma_khoa) {
    $filter_khoa = $user_ma_khoa;
}

$where_clauses = ["1=1"];
$params = [];

// 🔧 BẢO MẬT: User thường chỉ được xem dữ liệu thuộc khoa của mình
if (!$is_admin && $user_ma_khoa) {
    $where_clauses[] = "k.MaKhoa = ?";
    $params[] = $user_ma_khoa;
} elseif ($is_admin && !empty($filter_khoa)) {
    // Admin có thể lọc theo khoa bất kỳ
    $where_clauses[] = "k.MaKhoa = ?";
    $params[] = $filter_khoa;
}

if (!empty($filter_phong)) {
    $where_clauses[] = "p.MaPhong = ?";
    $params[] = $filter_phong;
}
if (!empty($filter_status)) {
    $where_clauses[] = "tn.TrangThai = ?";
    $params[] = $filter_status;
}
if (!empty($filter_tu_ngay)) {
    $where_clauses[] = "DATE(tn.NgayGioTiepNhan) >= ?";
    $params[] = $filter_tu_ngay;
}
if (!empty($filter_den_ngay)) {
    $where_clauses[] = "DATE(tn.NgayGioTiepNhan) <= ?";
    $params[] = $filter_den_ngay;
}

$where_sql = implode(" AND ", $where_clauses);

// ==================== LẤY DỮ LIỆU TỪ DATABASE ====================
try {
    // 1. Sidebar - Khoa (Admin: tất cả; User: chỉ khoa của mình)
    if ($is_admin) {
        $stmt = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG'");
        $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $stmt->execute([$user_ma_khoa ?: 0]);
        $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Sidebar - Buồng (chỉ buồng thuộc khoa được phép)
    if ($is_admin) {
        $stmt = $pdo->query("SELECT MaPhong, TenPhong FROM phong WHERE TrangThai = 'HOAT_DONG'");
        $ds_phong = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($user_ma_khoa) {
        $stmt = $pdo->prepare("SELECT MaPhong, TenPhong FROM phong WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $stmt->execute([$user_ma_khoa]);
        $ds_phong = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $ds_phong = [];
    }

    // 3. Thống kê tổng quan (đã lọc theo khoa)
    if (!$is_admin && $user_ma_khoa) {
        // Tổng lượt sử dụng của khoa user
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM tiep_nhan_noi_tru tn
            JOIN khoa k ON tn.MaKhoa = k.MaKhoa
            WHERE k.MaKhoa = ?
        ");
        $stmt->execute([$user_ma_khoa]);
        $tong_luot_su_dung = (int)$stmt->fetchColumn();

        // Đang sử dụng của khoa user
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM giuong g
            JOIN phong p ON g.MaPhong = p.MaPhong
            WHERE g.TrangThai = 'DANG_DIEU_TRI' AND p.MaKhoa = ?
        ");
        $stmt->execute([$user_ma_khoa]);
        $dang_su_dung = (int)$stmt->fetchColumn();
    } else {
        $tong_luot_su_dung = (int)$pdo->query("SELECT COUNT(*) FROM tiep_nhan_noi_tru")->fetchColumn();
        $dang_su_dung = (int)$pdo->query("SELECT COUNT(*) FROM giuong WHERE TrangThai = 'DANG_DIEU_TRI'")->fetchColumn();
    }

    $cong_suat = $tong_luot_su_dung > 0 ? round(($dang_su_dung / $tong_luot_su_dung) * 100, 1) : 0;
    $thoi_gian_nam_tb = 5.4;
    $tan_suat_luan_chuyen = 6.8;

    // 4. Đếm tổng records
    $sql_count = "SELECT COUNT(*) 
                  FROM tiep_nhan_noi_tru tn
                  JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
                  LEFT JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
                  LEFT JOIN phong p ON g.MaPhong = p.MaPhong
                  LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa
                  WHERE $where_sql";
    $stmt = $pdo->prepare($sql_count);
    $stmt->execute($params);
    $total_records = (int)$stmt->fetchColumn();
    $total_pages = max(1, (int)ceil($total_records / $limit));

    // 5. Lấy dữ liệu bảng lịch sử
    $sql = "SELECT tn.MaTiepNhan, tn.NgayGioTiepNhan, tn.TrangThai, tn.NgayRa,
                   bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.MaHoSo,
                   g.MaGiuong, k.TenKhoa, p.TenPhong
            FROM tiep_nhan_noi_tru tn
            JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
            LEFT JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
            LEFT JOIN phong p ON g.MaPhong = p.MaPhong
            LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa
            WHERE $where_sql
            ORDER BY tn.NgayGioTiepNhan DESC
            LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ds_lich_su = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// ==================== CÁC HÀM HỖ TRỢ ====================
function tinhTuoi($ngay_sinh) {
    if (empty($ngay_sinh) || $ngay_sinh === '0000-00-00') return 'N/A';
    $birthDate = new DateTime($ngay_sinh);
    $today = new DateTime('today');
    return $birthDate->diff($today)->y;
}

function tinhThoiGianNam($ngay_vao, $ngay_ra) {
    if (empty($ngay_ra)) return 'Đang sử dụng';
    $start = new DateTime($ngay_vao);
    $end = new DateTime($ngay_ra);
    return $start->diff($end)->days . ' ngày';
}

function getStatusInfo($status) {
    switch ($status) {
        case 'DANG_DIEU_TRI':
            return ['class' => 'status-current', 'text' => 'Đang sử dụng'];
        case 'DA_XUAT_VIEN':
            return ['class' => 'status-finished', 'text' => 'Đã xuất viện'];
        case 'CHUYEN_KHOA':
        case 'CHUYEN_GIUONG':
            return ['class' => 'status-transfer', 'text' => 'Chuyển giường'];
        default:
            return ['class' => 'status-finished', 'text' => $status];
    }
}

// ==================== XỬ LÝ XUẤT EXCEL / IN ====================
if (isset($_GET['export']) && in_array($_GET['export'], ['excel', 'pdf'], true)) {

    // Lấy TOÀN BỘ dữ liệu theo bộ lọc hiện tại (không phân trang)
    try {
        $sql_all = "SELECT tn.MaTiepNhan, tn.NgayGioTiepNhan, tn.TrangThai, tn.NgayRa,
                           bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.MaHoSo,
                           g.MaGiuong, k.TenKhoa, p.TenPhong
                    FROM tiep_nhan_noi_tru tn
                    JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
                    LEFT JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
                    LEFT JOIN phong p ON g.MaPhong = p.MaPhong
                    LEFT JOIN khoa k ON p.MaKhoa = k.MaKhoa
                    WHERE $where_sql
                    ORDER BY tn.NgayGioTiepNhan DESC";
        $stmt = $pdo->prepare($sql_all);
        $stmt->execute($params);
        $rows_all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die('Lỗi xuất dữ liệu: ' . $e->getMessage());
    }

    $ten_khoa_xuat = $is_admin ? 'Tất cả khoa' : ($user_ten_khoa ?: 'Khoa');
    $khoang_thoi_gian = date('d/m/Y', strtotime($filter_tu_ngay)) . ' – ' . date('d/m/Y', strtotime($filter_den_ngay));
    $status_map = [
        'DANG_DIEU_TRI' => 'Đang sử dụng',
        'DA_XUAT_VIEN'  => 'Đã xuất viện',
        'CHUYEN_KHOA'   => 'Chuyển khoa',
        'CHUYEN_GIUONG' => 'Chuyển giường',
    ];

    // ---------- XUẤT EXCEL ----------
    if ($_GET['export'] === 'excel') {
        $filename = 'LichSuSuDungGiuong_' . date('Ymd_His') . '.xls';

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        // BOM UTF-8 để Excel đọc đúng tiếng Việt
        echo "\xEF\xBB\xBF";
        ?>
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
<meta charset="UTF-8">
<style>
  /* 🔧 ĐỔI FONT CHỮ THÀNH TIMES NEW ROMAN */
  table { border-collapse: collapse; font-family: 'Times New Roman', Times, serif; font-size: 12pt; }
  th, td { border: 1px solid #999; padding: 6px 10px; vertical-align: middle; }
  th { background: #0078d4; color: #ffffff; font-weight: bold; text-align: center; }
  .hospital { font-size: 13pt; font-weight: bold; color: #005a9e; text-align: center; background: #f5f8fc; height: 30px; }
  .hospital-sub { font-size: 11.5pt; font-style: italic; color: #555; text-align: center; background: #f8fbff; height: 24px; }
  .title { font-size: 16pt; font-weight: bold; text-align: center; color: #005a9e; }
  .sub { text-align: center; font-style: italic; color: #555; font-size: 12pt; }
  .col-stt { width: 40px; text-align: center; }
  .col-center { text-align: center; }
</style>
</head>
<body>
  <table>
    <!-- 🔧 HEADER ĐỘNG: TÊN + ĐỊA CHỈ BỆNH VIỆN TỪ CAU_HINH -->
    <tr><td colspan="11" class="hospital"><?php echo htmlspecialchars($ten_benh_vien); ?></td></tr>
    <?php if ($dia_chi_bv !== ''): ?>
    <tr><td colspan="11" class="hospital-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></td></tr>
    <?php endif; ?>
    <tr><td colspan="11" class="title">LỊCH SỬ SỬ DỤNG GIƯỜNG</td></tr>
    <tr><td colspan="11" class="sub">Khoa: <?php echo htmlspecialchars($ten_khoa_xuat); ?> · Khoảng thời gian: <?php echo $khoang_thoi_gian; ?></td></tr>
    <tr><td colspan="11" class="sub">Xuất lúc: <?php echo date('d/m/Y H:i'); ?> · Tổng: <?php echo count($rows_all); ?> bản ghi</td></tr>
    <tr><td colspan="11"></td></tr>
  </table>
  <table>
    <thead>
      <tr>
        <th class="col-stt">STT</th>
        <th>Mã giường</th>
        <th>Bệnh nhân</th>
        <th>Tuổi</th>
        <th>Giới tính</th>
        <th>Mã hồ sơ</th>
        <th>Khoa</th>
        <th>Buồng</th>
        <th>Ngày vào</th>
        <th>Ngày ra</th>
        <th>Trạng thái</th>
      </tr>
    </thead>
    <tbody>
      <?php $stt = 1; foreach ($rows_all as $r): ?>
      <tr>
        <td class="col-center"><?php echo $stt++; ?></td>
        <td class="col-center"><?php echo htmlspecialchars($r['MaGiuong'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($r['HoTen']); ?></td>
        <td class="col-center"><?php echo tinhTuoi($r['NgaySinh']); ?></td>
        <td class="col-center"><?php echo htmlspecialchars($r['GioiTinh']); ?></td>
        <td class="col-center"><?php echo htmlspecialchars($r['MaHoSo']); ?></td>
        <td><?php echo htmlspecialchars($r['TenKhoa'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($r['TenPhong'] ?? ''); ?></td>
        <td class="col-center"><?php echo date('d/m/Y', strtotime($r['NgayGioTiepNhan'])); ?></td>
        <td class="col-center"><?php echo $r['NgayRa'] ? date('d/m/Y', strtotime($r['NgayRa'])) : '—'; ?></td>
        <td><?php echo $status_map[$r['TrangThai']] ?? $r['TrangThai']; ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
        <?php
        exit;
    }

    // ---------- IN / LƯU PDF (trang in tối ưu) ----------
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Lịch sử sử dụng giường — In/PDF</title>
<style>
  @page { size: A4 landscape; margin: 12mm 10mm; }
  * { box-sizing: border-box; }
  /* 🔧 ĐỔI FONT CHỮ THÀNH TIMES NEW ROMAN */
  body {
    font-family: 'Times New Roman', Times, serif;
    color: #1b1b1b; margin: 0; padding: 20px 24px;
    background: #fff; font-size: 13px;
  }
  .print-header {
    text-align: center; border-bottom: 2px solid #0078d4;
    padding-bottom: 12px; margin-bottom: 16px;
  }
  .print-header .bv { font-size: 16px; font-weight: 700; color: #005a9e; text-transform: uppercase; }
  .print-header .bv-sub { font-size: 13px; color: #555; font-style: italic; margin-top: 2px; }
  .print-header h1 { font-size: 22px; margin: 8px 0 4px; color: #1b1b1b; }
  .print-header .meta { font-size: 13px; color: #555; }
  .print-header .meta strong { color: #005a9e; }
  table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: middle; }
  th {
    background: #0078d4; color: #fff; font-weight: 600;
    text-align: center; font-size: 12px; text-transform: uppercase;
  }
  tbody tr:nth-child(even) { background: #f8fbff; }
  .center { text-align: center; }
  .status-badge { display: inline-block; padding: 2px 8px; border-radius: 8px; font-size: 11px; font-weight: 600; }
  .st-current { background: #e1effa; color: #0067c0; }
  .st-finished { background: #e3f4e3; color: #0b6a0b; }
  .st-transfer { background: #fdf3dd; color: #91620a; }
  .print-actions { text-align: center; margin: 20px 0 4px; font-family: Arial, sans-serif; }
  .print-actions button {
    padding: 10px 22px; font-size: 13px; font-weight: 600; cursor: pointer;
    border: 0; border-radius: 8px; background: linear-gradient(135deg,#0078d4,#0067c0);
    color: #fff; box-shadow: 0 3px 10px rgba(0,120,212,.28);
    margin: 0 4px;
  }
  .print-actions .btn-close {
    background: #fff; color: #374151; border: 1px solid #d1d5db;
    box-shadow: none;
  }
  @media print {
    .print-actions { display: none; }
    body { padding: 0; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
  }
</style>
</head>
<body>
  <div class="print-header">
    <!-- 🔧 ĐỌC TỪ CAU_HINH -->
    <div class="bv"><?php echo htmlspecialchars($ten_benh_vien); ?></div>
    <?php if ($dia_chi_bv !== ''): ?>
      <div class="bv-sub"><?php echo htmlspecialchars($dia_chi_bv); ?></div>
    <?php endif; ?>
    <h1>LỊCH SỬ SỬ DỤNG GIƯỜNG</h1>
    <div class="meta">
      <strong>Khoa:</strong> <?php echo htmlspecialchars($ten_khoa_xuat); ?>
      · <strong>Khoảng thời gian:</strong> <?php echo $khoang_thoi_gian; ?>
      · <strong>Tổng:</strong> <?php echo count($rows_all); ?> bản ghi
    </div>
    <div class="meta">
      Người lập: <strong><?php echo htmlspecialchars($ho_ten_nv); ?></strong>
      · In lúc: <?php echo date('d/m/Y H:i'); ?>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th style="width:36px">STT</th>
        <th style="width:80px">Mã giường</th>
        <th>Bệnh nhân</th>
        <th style="width:50px">Tuổi</th>
        <th style="width:70px">Giới tính</th>
        <th style="width:90px">Mã hồ sơ</th>
        <th>Khoa</th>
        <th>Buồng</th>
        <th style="width:90px">Ngày vào</th>
        <th style="width:90px">Ngày ra</th>
        <th style="width:110px">Trạng thái</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows_all)): ?>
        <tr><td colspan="11" class="center" style="padding:20px;font-style:italic;color:#8a8886;">Không có dữ liệu.</td></tr>
      <?php else: ?>
        <?php $stt = 1; foreach ($rows_all as $r):
          $cls = 'st-finished';
          if ($r['TrangThai'] === 'DANG_DIEU_TRI') $cls = 'st-current';
          elseif (in_array($r['TrangThai'], ['CHUYEN_KHOA','CHUYEN_GIUONG'], true)) $cls = 'st-transfer';
        ?>
        <tr>
          <td class="center"><?php echo $stt++; ?></td>
          <td class="center"><strong><?php echo htmlspecialchars($r['MaGiuong'] ?? ''); ?></strong></td>
          <td><?php echo htmlspecialchars($r['HoTen']); ?></td>
          <td class="center"><?php echo tinhTuoi($r['NgaySinh']); ?></td>
          <td class="center"><?php echo htmlspecialchars($r['GioiTinh']); ?></td>
          <td class="center"><?php echo htmlspecialchars($r['MaHoSo']); ?></td>
          <td><?php echo htmlspecialchars($r['TenKhoa'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($r['TenPhong'] ?? ''); ?></td>
          <td class="center"><?php echo date('d/m/Y', strtotime($r['NgayGioTiepNhan'])); ?></td>
          <td class="center"><?php echo $r['NgayRa'] ? date('d/m/Y', strtotime($r['NgayRa'])) : '—'; ?></td>
          <td class="center"><span class="status-badge <?php echo $cls; ?>"><?php echo $status_map[$r['TrangThai']] ?? $r['TrangThai']; ?></span></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="print-actions">
    <button onclick="window.print()">🖨️ In / Lưu PDF</button>
    <button class="btn-close" onclick="window.close()">Đóng</button>
  </div>

  <script>
    // Tự động mở hộp thoại in sau khi load xong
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
<title>Lịch sử sử dụng giường — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/lichsusudunggiuong.css">
<script src="../js/menu-loader.js" defer></script>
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
      <button class="wc" title="Thu nhỏ">
        <svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg>
      </button>
      <button class="wc" title="Phóng to">
        <svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg>
      </button>
      <button class="wc close" title="Đóng">
        <svg width="10" height="10" viewBox="0 0 10 10">
          <line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/>
          <line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/>
        </svg>
      </button>
    </div>
  </header>

  <!-- ============ MENU NGANG ============ -->
  <div id="menu-placeholder"></div>

  <!-- ============ TOOLBAR ============ -->
  <div class="toolbar">
    <button class="tbtn" onclick="xuatFile('excel')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
        <polyline points="7 10 12 15 17 10"/>
        <line x1="12" y1="15" x2="12" y2="3"/>
      </svg>
      Xuất Excel
    </button>
    <button class="tbtn" onclick="xuatFile('pdf')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="6 9 6 2 18 2 18 9"/>
        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
        <rect x="6" y="14" width="12" height="8"/>
      </svg>
      In
    </button>
    <div class="tsep"></div>
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/>
        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
      </svg>
      Làm mới
    </button>
  </div>

  <!-- ============ NỘI DUNG ============ -->
  <div class="content">

    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div>
        <div class="side-title">Khoa</div>
        <ul class="tree" style="margin-top:8px">
          <?php if ($is_admin): ?>
            <li class="<?php echo empty($filter_khoa) ? 'active' : ''; ?>">
              <a href="lichsusudunggiuong.php" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;">
                <span>Tất cả khoa</span>
                <span class="count"><?php echo $total_records; ?></span>
              </a>
            </li>
            <?php foreach ($ds_khoa as $khoa): ?>
              <li class="<?php echo ($filter_khoa == $khoa['MaKhoa']) ? 'active' : ''; ?>">
                <a href="?khoa=<?php echo $khoa['MaKhoa']; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;">
                  <span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <?php foreach ($ds_khoa as $khoa): ?>
              <li class="active">
                <span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span>
                <span class="count"><?php echo $total_records; ?></span>
              </li>
            <?php endforeach; ?>
            <?php if (empty($ds_khoa)): ?>
              <li style="color:#a8231a;font-style:italic;">Chưa được gán khoa</li>
            <?php endif; ?>
          <?php endif; ?>
        </ul>
      </div>

      <div>
        <div class="side-title">Buồng</div>
        <ul class="tree" style="margin-top:8px">
          <?php if (empty($ds_phong)): ?>
            <li style="color:#999;font-style:italic;">Không có buồng</li>
          <?php else: ?>
            <?php foreach ($ds_phong as $phong): ?>
              <li><?php echo htmlspecialchars($phong['TenPhong']); ?></li>
            <?php endforeach; ?>
          <?php endif; ?>
        </ul>
      </div>

      <div class="legend">
        <div class="side-title" style="margin-bottom:4px">Chú thích</div>
        <div class="legend-item"><span class="swatch sw-current"></span> Đang sử dụng</div>
        <div class="legend-item"><span class="swatch sw-finished"></span> Đã xuất viện</div>
        <div class="legend-item"><span class="swatch sw-transfer"></span> Chuyển giường</div>
      </div>
    </aside>

    <!-- MAIN -->
    <main class="main">

      <div class="page-head">
        <div class="page-title">
          Lịch sử sử dụng giường
          <span>
            ·
            <?php if ($is_admin): ?>
              Báo cáo chi tiết
            <?php else: ?>
              Khoa <?php echo htmlspecialchars($user_ten_khoa ?: 'của bạn'); ?>
            <?php endif; ?>
          </span>
        </div>
      </div>

      <!-- Thẻ thống kê tổng quan -->
      <div class="stats">
        <div class="stat total">
          <div class="lbl">Tổng lượt sử dụng</div>
          <div class="val"><?php echo number_format($tong_luot_su_dung, 0, ',', '.'); ?></div>
          <div class="sub">
            <?php echo $is_admin ? 'Toàn viện' : 'Khoa ' . htmlspecialchars($user_ten_khoa); ?>
          </div>
        </div>
        <div class="stat active">
          <div class="lbl">Đang sử dụng</div>
          <div class="val"><?php echo $dang_su_dung; ?></div>
          <div class="sub"><?php echo $cong_suat; ?>% công suất</div>
        </div>
        <div class="stat avg">
          <div class="lbl">Thời gian nằm TB</div>
          <div class="val"><?php echo $thoi_gian_nam_tb; ?> ngày</div>
          <div class="sub">+ 0,3 so với tháng trước</div>
        </div>
        <div class="stat turnover">
          <div class="lbl">Tần suất luân chuyển</div>
          <div class="val"><?php echo $tan_suat_luan_chuyen; ?> lần</div>
          <div class="sub">Mỗi giường/tháng</div>
        </div>
      </div>

      <!-- Bộ lọc chi tiết -->
      <form class="filter-bar" method="GET" action="lichsusudunggiuong.php" id="form-filter">
        <div class="filter-group">
          <label>Từ ngày</label>
          <input type="date" name="tu_ngay" id="input-tu-ngay" value="<?php echo htmlspecialchars($filter_tu_ngay); ?>">
        </div>
        <div class="filter-group">
          <label>Đến ngày</label>
          <input type="date" name="den_ngay" id="input-den-ngay" value="<?php echo htmlspecialchars($filter_den_ngay); ?>">
        </div>

        <?php if ($is_admin): ?>
        <div class="filter-group">
          <label>Khoa</label>
          <select name="khoa">
            <option value="">Tất cả khoa</option>
            <?php foreach ($ds_khoa as $khoa): ?>
              <option value="<?php echo $khoa['MaKhoa']; ?>" <?php echo ($filter_khoa == $khoa['MaKhoa']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($khoa['TenKhoa']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php else: ?>
          <input type="hidden" name="khoa" value="<?php echo htmlspecialchars($user_ma_khoa); ?>">
          <div class="filter-group">
            <label>Khoa</label>
            <input type="text" value="<?php echo htmlspecialchars($user_ten_khoa); ?>" disabled>
          </div>
        <?php endif; ?>

        <div class="filter-group">
          <label>Buồng</label>
          <select name="phong">
            <option value="">Tất cả buồng</option>
            <?php foreach ($ds_phong as $phong): ?>
              <option value="<?php echo $phong['MaPhong']; ?>" <?php echo ($filter_phong == $phong['MaPhong']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($phong['TenPhong']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label>Trạng thái</label>
          <select name="status">
            <option value="">Tất cả</option>
            <option value="DANG_DIEU_TRI" <?php echo ($filter_status == 'DANG_DIEU_TRI') ? 'selected' : ''; ?>>Đang sử dụng</option>
            <option value="DA_XUAT_VIEN" <?php echo ($filter_status == 'DA_XUAT_VIEN') ? 'selected' : ''; ?>>Đã xuất viện</option>
            <option value="CHUYEN_KHOA" <?php echo ($filter_status == 'CHUYEN_KHOA') ? 'selected' : ''; ?>>Chuyển giường</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
          Tìm kiếm
        </button>
      </form>

      <!-- Bộ lọc nhanh -->
      <div class="quick-filters">
        <span class="quick-label">Lọc nhanh:</span>
        <button type="button" class="quick-chip" data-range="today">Hôm nay</button>
        <button type="button" class="quick-chip" data-range="this_week">Tuần này</button>
        <button type="button" class="quick-chip" data-range="this_month">Tháng này</button>
        <button type="button" class="quick-chip" data-range="this_quarter">Quý này</button>
        <button type="button" class="quick-chip" data-range="this_year">Năm nay</button>
        <button type="button" class="quick-chip" data-range="custom">Tùy chọn</button>
      </div>

      <!-- Bảng lịch sử -->
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:44px"><input type="checkbox"></th>
              <th style="width:110px">Mã giường</th>
              <th>Bệnh nhân</th>
              <th style="width:140px">Khoa / Buồng</th>
              <th style="width:120px">Ngày vào</th>
              <th style="width:120px">Ngày ra</th>
              <th style="width:110px">Thời gian nằm</th>
              <th style="width:130px">Trạng thái</th>
              <th style="width:80px"></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($ds_lich_su)): ?>
                <tr><td colspan="9" style="text-align: center; padding: 20px;">
                  <?php if (!$is_admin && empty($user_ma_khoa)): ?>
                    ⚠️ Tài khoản của bạn chưa được gán Khoa.
                  <?php else: ?>
                    Không có dữ liệu lịch sử.
                  <?php endif; ?>
                </td></tr>
            <?php else: ?>
                <?php foreach ($ds_lich_su as $row): 
                    $tuoi = tinhTuoi($row['NgaySinh']);
                    $ngay_vao = date('d/m/Y', strtotime($row['NgayGioTiepNhan']));
                    $ngay_ra = $row['NgayRa'] ? date('d/m/Y', strtotime($row['NgayRa'])) : '—';
                    $thoi_gian_nam = tinhThoiGianNam($row['NgayGioTiepNhan'], $row['NgayRa']);
                    $status_info = getStatusInfo($row['TrangThai']);
                    $duration_class = ($row['TrangThai'] == 'DANG_DIEU_TRI') ? 'current' : '';
                ?>
                <tr>
                  <td><input type="checkbox"></td>
                  <td><span class="bed-code"><?php echo htmlspecialchars($row['MaGiuong'] ?? 'N/A'); ?></span></td>
                  <td>
                    <div class="patient-info">
                      <span class="patient-name"><?php echo htmlspecialchars($row['HoTen']); ?></span>
                      <span class="patient-meta"><?php echo htmlspecialchars($row['GioiTinh']); ?> · <?php echo $tuoi; ?> tuổi · HS <?php echo htmlspecialchars($row['MaHoSo']); ?></span>
                    </div>
                  </td>
                  <td>
                    <div class="dept-info">
                      <span class="dept-name"><?php echo htmlspecialchars($row['TenKhoa'] ?? 'N/A'); ?></span>
                      <span class="room-name"><?php echo htmlspecialchars($row['TenPhong'] ?? 'N/A'); ?></span>
                    </div>
                  </td>
                  <td><?php echo $ngay_vao; ?></td>
                  <td class="muted"><?php echo $ngay_ra; ?></td>
                  <td><span class="duration <?php echo $duration_class; ?>"><?php echo $thoi_gian_nam; ?></span></td>
                  <td><span class="status <?php echo $status_info['class']; ?>"><?php echo $status_info['text']; ?></span></td>
                  <td>
                    <button class="icon-btn" title="Xem chi tiết">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/></svg>
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="pagination">
        <div class="page-info">Hiển thị <strong><?php echo $total_records > 0 ? $offset + 1 : 0; ?>-<?php echo min($offset + $limit, $total_records); ?></strong> trên <strong><?php echo number_format($total_records, 0, ',', '.'); ?></strong> bản ghi</div>
        <div class="page-controls">
          <?php if ($page > 1): ?>
              <a href="?page=1&khoa=<?php echo urlencode($filter_khoa); ?>&phong=<?php echo urlencode($filter_phong); ?>&status=<?php echo urlencode($filter_status); ?>&tu_ngay=<?php echo urlencode($filter_tu_ngay); ?>&den_ngay=<?php echo urlencode($filter_den_ngay); ?>" class="page-btn">« Đầu</a>
              <a href="?page=<?php echo $page - 1; ?>&khoa=<?php echo urlencode($filter_khoa); ?>&phong=<?php echo urlencode($filter_phong); ?>&status=<?php echo urlencode($filter_status); ?>&tu_ngay=<?php echo urlencode($filter_tu_ngay); ?>&den_ngay=<?php echo urlencode($filter_den_ngay); ?>" class="page-btn">‹ Trước</a>
          <?php endif; ?>

          <?php 
          $start_page = max(1, $page - 2);
          $end_page = min($total_pages, $page + 2);
          
          if ($start_page > 1) echo '<span class="page-btn">...</span>';
          
          for ($i = $start_page; $i <= $end_page; $i++): 
          ?>
              <a href="?page=<?php echo $i; ?>&khoa=<?php echo urlencode($filter_khoa); ?>&phong=<?php echo urlencode($filter_phong); ?>&status=<?php echo urlencode($filter_status); ?>&tu_ngay=<?php echo urlencode($filter_tu_ngay); ?>&den_ngay=<?php echo urlencode($filter_den_ngay); ?>" class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
          <?php endfor; ?>

          <?php if ($end_page < $total_pages): ?>
              <span class="page-btn">...</span>
              <a href="?page=<?php echo $total_pages; ?>&khoa=<?php echo urlencode($filter_khoa); ?>&phong=<?php echo urlencode($filter_phong); ?>&status=<?php echo urlencode($filter_status); ?>&tu_ngay=<?php echo urlencode($filter_tu_ngay); ?>&den_ngay=<?php echo urlencode($filter_den_ngay); ?>" class="page-btn">Cuối »</a>
          <?php endif; ?>

          <?php if ($page < $total_pages): ?>
              <a href="?page=<?php echo $page + 1; ?>&khoa=<?php echo urlencode($filter_khoa); ?>&phong=<?php echo urlencode($filter_phong); ?>&status=<?php echo urlencode($filter_status); ?>&tu_ngay=<?php echo urlencode($filter_tu_ngay); ?>&den_ngay=<?php echo urlencode($filter_den_ngay); ?>" class="page-btn">Sau ›</a>
          <?php endif; ?>
        </div>
      </div>

    </main>
  </div>

  <!-- ============ STATUS BAR ============ -->
  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">
      Khoảng thời gian: <?php echo date('d/m/Y', strtotime($filter_tu_ngay)); ?> – <?php echo date('d/m/Y', strtotime($filter_den_ngay)); ?>
      <?php if (!$is_admin && $user_ten_khoa): ?>
        · Khoa: <strong><?php echo htmlspecialchars($user_ten_khoa); ?></strong>
      <?php endif; ?>
    </div>
    <div class="spacer"></div>
    <div class="sb-item"><?php echo number_format($total_records, 0, ',', '.'); ?> bản ghi</div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item"><?php echo date('d/m/Y H:i'); ?></div>
  </footer>

</div>

<script>
/**
 * Mở trang xuất file với tất cả tham số lọc hiện tại
 * @param {string} loai  'excel' | 'pdf' (pdf = mở trang In/Lưu PDF)
 */
function xuatFile(loai) {
  var params = new URLSearchParams();

  // Gắn bộ lọc hiện tại từ form
  var form = document.getElementById('form-filter');
  if (form) {
    var fd = new FormData(form);
    fd.forEach(function (value, key) {
      if (value !== '' && value !== null) params.set(key, value);
    });
  }

  params.set('export', loai);

  var url = 'lichsusudunggiuong.php?' + params.toString();

  if (loai === 'pdf') {
    // Mở tab mới để in/lưu PDF
    window.open(url, '_blank');
  } else {
    // Excel: tải trực tiếp
    window.location.href = url;
  }
}

// ==================== 🔧 XỬ LÝ LỌC NHANH ====================
document.addEventListener('DOMContentLoaded', function() {
    const formFilter = document.getElementById('form-filter');
    const inputTuNgay = document.getElementById('input-tu-ngay');
    const inputDenNgay = document.getElementById('input-den-ngay');
    const quickChips = document.querySelectorAll('.quick-chip');

    // Hàm format ngày sang YYYY-MM-DD
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    // Hàm xóa trạng thái active của tất cả các nút
    function removeActiveChips() {
        quickChips.forEach(chip => chip.classList.remove('active'));
    }

    // Xử lý sự kiện click cho từng nút
    quickChips.forEach(chip => {
        chip.addEventListener('click', function(e) {
            e.preventDefault();
            
            const range = this.getAttribute('data-range');
            if (range === 'custom') {
                // Nếu chọn Tùy chọn, chỉ cần focus vào ô Từ ngày, không submit
                removeActiveChips();
                this.classList.add('active');
                inputTuNgay.focus();
                return;
            }

            const today = new Date();
            today.setHours(0, 0, 0, 0); // Đưa về 00:00:00
            let startDate = new Date(today);
            let endDate = new Date(today);

            switch (range) {
                case 'today':
                    // Hôm nay: Từ hôm nay đến hôm nay
                    break;
                case 'this_week':
                    // Tuần này: Thứ 2 đến Chủ nhật
                    const dayOfWeek = today.getDay() || 7; // Lấy 1-7 (T2 -> CN)
                    startDate.setDate(today.getDate() - dayOfWeek + 1); // Thứ 2
                    endDate.setDate(startDate.getDate() + 6); // Chủ nhật
                    break;
                case 'this_month':
                    // Tháng này: Ngày 1 đến ngày cuối tháng
                    startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                    endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                    break;
                case 'this_quarter':
                    // Quý này
                    const currentQuarter = Math.floor(today.getMonth() / 3);
                    startDate = new Date(today.getFullYear(), currentQuarter * 3, 1);
                    endDate = new Date(today.getFullYear(), (currentQuarter + 1) * 3, 0);
                    break;
                case 'this_year':
                    // Năm nay
                    startDate = new Date(today.getFullYear(), 0, 1);
                    endDate = new Date(today.getFullYear(), 11, 31);
                    break;
            }

            // Cập nhật giá trị vào ô input
            inputTuNgay.value = formatDate(startDate);
            inputDenNgay.value = formatDate(endDate);

            // Đánh dấu nút active
            removeActiveChips();
            this.classList.add('active');

            // Submit form để tải lại trang với bộ lọc mới
            formFilter.submit();
        });
    });

    // Tự động highlight nút Lọc nhanh tương ứng khi tải trang (dựa vào ngày hiện tại)
    // (Chỉ mang tính chất giao diện, nếu ngày sửa thủ công thì sẽ không có nút nào active)
    const currentTuNgay = inputTuNgay.value;
    const currentDenNgay = inputDenNgay.value;
    const todayStr = formatDate(new Date());

    if (currentTuNgay === todayStr && currentDenNgay === todayStr) {
        document.querySelector('.quick-chip[data-range="today"]')?.classList.add('active');
    }
    // Bạn có thể mở rộng logic check này cho Tuần/Tháng/Quý/Năm nếu muốn
});
</script>

</body>
</html>