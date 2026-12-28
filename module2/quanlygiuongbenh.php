<?php
/**
 * QUẢN LÝ GIƯỜNG BỆNH (SƠ ĐỒ GIƯỜNG BỆNH)
 * 🔧 Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 * 🔧 Sửa thứ tự load CSS: menu.css được load sau cùng để ghi đè
 * 🔧 CẬP NHẬT: Bỏ xuất viện, thêm ô Ghi chú duy nhất cho bệnh nhân (Thêm/Sửa/Xóa)
 * 🔧 ĐỒNG BỘ: Hiển thị mã giường thay vì ID (MaGiuong) trên sơ đồ và bản in
 * 🔧 CẬP NHẬT LỌC: Kết hợp lọc đồng thời hoặc độc lập giữa Từ khóa tìm kiếm và Trạng thái giường
 */
require_once __DIR__ . '/../config/auth.php';
yeuCauDangNhap();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

function formatBedCode($so_phong, $so_giuong): string {
    return 'TTG' . trim((string)$so_phong) . trim((string)$so_giuong);
}

function qgLayMapMaHienThiGiuong(PDO $pdo): array {
    $map = [];
    try {
        $st = $pdo->query("SELECT MaCauHinh, GiaTri FROM CAU_HINH WHERE MaCauHinh LIKE 'BED_DISPLAY_CODE_%'");
        foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $key => $val) {
            $id = (int)str_replace('BED_DISPLAY_CODE_', '', (string)$key);
            if ($id > 0 && trim((string)$val) !== '') {
                $map[$id] = trim((string)$val);
            }
        }
    } catch (Throwable $e) { /* bỏ qua nếu bảng chưa có */ }
    return $map;
}

function qgTenGiuongHienThi(int $maGiuong, $soPhong, $soGiuong, array $mapMaHienThi = []): string {
    if (!empty($mapMaHienThi[$maGiuong])) {
        return $mapMaHienThi[$maGiuong];
    }
    return formatBedCode($soPhong, $soGiuong);
}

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
$user_id = $_SESSION['user_id'] ?? 0;

// Lấy danh sách khoa mà user được phép xem
$dsKhoaDuocXem = coreDanhSachKhoaCuaToi($pdo);
$biGioiHan = !empty($dsKhoaDuocXem);

// Biến phân quyền cho giao diện
$coQuyenThemTN = coreCoQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'them');
$coQuyenSuaCG = coreCoQuyen($pdo, 'tiep_nhan_chuyen_giuong', 'sua');
$coQuyenLichTruc = coreCoQuyen($pdo, 'lich_truc', 'xem');
$coQuyenBaoCao = coreCoQuyen($pdo, 'bao_cao', 'xem');
$coQuyenSuaGiuong = coreCoQuyen($pdo, 'cap_nhat_trang_thai_giuong', 'sua');

$coQuyenSuaBN = coreCoQuyen($pdo, 'so_do_giuong', 'sua');
$coQuyenXoaBN = coreCoQuyen($pdo, 'so_do_giuong', 'xoa');

// ==================== 🔧 XỬ LÝ AJAX CHO GHI CHÚ & BỆNH NHÂN ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['ajax_action'];

    // 1. Cập nhật thông tin bệnh nhân
    if ($action === 'update_patient') {
        if (!$coQuyenSuaBN) { echo json_encode(['ok' => false, 'error' => 'Bạn không có quyền sửa thông tin.']); exit; }
        $ma_bn = intval($_POST['ma_benh_nhan'] ?? 0);
        $ho_ten = trim($_POST['ho_ten'] ?? '');
        $gioi_tinh = trim($_POST['gioi_tinh'] ?? '');
        $ngay_sinh = trim($_POST['ngay_sinh'] ?? '');
        $ma_ho_so = trim($_POST['ma_ho_so'] ?? '');

        if ($ma_bn <= 0 || empty($ho_ten)) { echo json_encode(['ok' => false, 'error' => 'Dữ liệu không hợp lệ.']); exit; }

        try {
            $st = $pdo->prepare("UPDATE benh_nhan SET HoTen = ?, GioiTinh = ?, NgaySinh = ?, MaHoSo = ? WHERE MaBenhNhan = ?");
            $st->execute([$ho_ten, $gioi_tinh, $ngay_sinh, $ma_ho_so, $ma_bn]);
            echo json_encode(['ok' => true, 'message' => 'Cập nhật thông tin bệnh nhân thành công.']);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }

    // 2. Lấy ghi chú hiện tại (chỉ lấy 1 cái mới nhất)
    if ($action === 'get_note') {
        $ma_bn = intval($_POST['ma_benh_nhan'] ?? 0);
        if ($ma_bn <= 0) { echo json_encode(['ok' => false, 'error' => 'Mã BN không hợp lệ.']); exit; }
        
        try {
            $st = $pdo->prepare("SELECT * FROM ghi_chu_benh_nhan WHERE MaBenhNhan = ? ORDER BY NgayTao DESC LIMIT 1");
            $st->execute([$ma_bn]);
            $note = $st->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['ok' => true, 'data' => $note]);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }

    // 3. Thêm / Sửa ghi chú
    if ($action === 'save_note') {
        if (!$coQuyenSuaBN) { echo json_encode(['ok' => false, 'error' => 'Bạn không có quyền thêm/sửa ghi chú.']); exit; }
        $ma_ghi_chu = intval($_POST['ma_ghi_chu'] ?? 0);
        $ma_bn = intval($_POST['ma_benh_nhan'] ?? 0);
        $noi_dung = trim($_POST['noi_dung'] ?? '');

        if (empty($noi_dung) || ($ma_ghi_chu <= 0 && $ma_bn <= 0)) { echo json_encode(['ok' => false, 'error' => 'Nội dung không hợp lệ.']); exit; }

        try {
            if ($ma_ghi_chu > 0) {
                $st = $pdo->prepare("UPDATE ghi_chu_benh_nhan SET NoiDung = ? WHERE MaGhiChu = ?");
                $st->execute([$noi_dung, $ma_ghi_chu]);
                echo json_encode(['ok' => true, 'message' => 'Đã cập nhật ghi chú.']);
            } else {
                $st = $pdo->prepare("INSERT INTO ghi_chu_benh_nhan (MaBenhNhan, NoiDung, MaNhanVien) VALUES (?, ?, ?)");
                $st->execute([$ma_bn, $noi_dung, $user_id]);
                echo json_encode(['ok' => true, 'message' => 'Đã thêm ghi chú mới.']);
            }
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }

    // 4. Xóa ghi chú
    if ($action === 'delete_note') {
        if (!$coQuyenXoaBN) { echo json_encode(['ok' => false, 'error' => 'Bạn không có quyền xóa ghi chú.']); exit; }
        $ma_ghi_chu = intval($_POST['ma_ghi_chu'] ?? 0);

        if ($ma_ghi_chu <= 0) { echo json_encode(['ok' => false, 'error' => 'Mã ghi chú không hợp lệ.']); exit; }

        try {
            $st = $pdo->prepare("DELETE FROM ghi_chu_benh_nhan WHERE MaGhiChu = ?");
            $st->execute([$ma_ghi_chu]);
            echo json_encode(['ok' => true, 'message' => 'Đã xóa ghi chú.']);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Lỗi CSDL: ' . $e->getMessage()]);
        }
        exit;
    }
}
// ==================== KẾT THÚC AJAX ====================

// ==================== LẤY THAM SỐ LỌC ====================
$filter_khoa = isset($_GET['MaKhoa']) ? intval($_GET['MaKhoa']) : 0;

if ($biGioiHan && $filter_khoa > 0 && !in_array($filter_khoa, $dsKhoaDuocXem, true)) {
    $filter_khoa = 0;
}

// ==================== LẤY DỮ LIỆU TỪ DATABASE ====================
try {
    $mapMaHienThiGiuong = qgLayMapMaHienThiGiuong($pdo);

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
        $sql_giuong = "SELECT g.MaGiuong, g.SoGiuong, g.TrangThai as TenTrangThai, g.ViTri,
                              bn.MaBenhNhan, bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.MaHoSo
                       FROM giuong g
                       LEFT JOIN tiep_nhan_noi_tru tn ON g.MaGiuong = tn.BenhNhanDangNoiTru AND tn.TrangThai = 'DANG_DIEU_TRI'
                       LEFT JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
                       WHERE g.MaPhong = ?
                       ORDER BY g.SoGiuong, g.MaGiuong";
        $stmt_giuong = $pdo->prepare($sql_giuong);
        $stmt_giuong->execute([$phong['MaPhong']]);
        $ds_giuong = $stmt_giuong->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ds_giuong as &$itemGiuong) {
            $itemGiuong['MaGiuongHienThi'] = qgTenGiuongHienThi(
                (int)$itemGiuong['MaGiuong'],
                $phong['SoPhong'] ?? '',
                $itemGiuong['SoGiuong'] ?? '',
                $mapMaHienThiGiuong
            );
        }
        unset($itemGiuong);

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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">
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
      <th style="width:110px;">Mã giường</th>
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
      <td class="center"><strong><?php echo htmlspecialchars($giuong['MaGiuongHienThi']); ?></strong></td>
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
<link rel="stylesheet" href="../css/quanlygiuongbenh.css">
<link rel="stylesheet" href="../css/menu.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  /* CSS cho Modal cập nhật thông tin bệnh nhân & Ghi chú */
  .modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 9999; }
  .modal-box { background: #fff; border-radius: 8px; width: 500px; max-width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.2); overflow: hidden; display: flex; flex-direction: column; max-height: 90vh; }
  .modal-header { background: #0078d4; color: #fff; padding: 12px 16px; font-weight: bold; display: flex; justify-content: space-between; align-items: center; }
  .modal-close { background: none; border: none; color: #fff; font-size: 20px; cursor: pointer; }
  .modal-body { padding: 16px; overflow-y: auto; flex: 1; }
  .form-group { margin-bottom: 12px; }
  .form-group label { display: block; font-size: 13px; margin-bottom: 4px; color: #333; font-weight: 600; }
  .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; font-family: inherit; }
  .form-group textarea { resize: vertical; }
  .modal-footer { padding: 12px 16px; background: #f4f4f4; text-align: right; border-top: 1px solid #ddd; }
  .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 600; }
  .btn-primary { background: #0078d4; color: #fff; margin-left: 8px; }
  .btn-secondary { background: #e1dfdd; color: #333; }
  .btn-sm { padding: 4px 8px; font-size: 12px; border-radius: 4px; }
  .btn:hover { opacity: 0.9; }
  
  /* CSS cho phần ghi chú */
  .note-section { margin-top: 20px; border-top: 1px dashed #ccc; padding-top: 15px; }
  .note-actions { display: flex; gap: 8px; margin-top: 8px; }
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
    <button class="tbtn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
        <rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>
      </svg>
      Sơ đồ giường
    </button>
    
    <div class="tsep"></div>
    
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
                  $ma_giuong_hien_thi = $giuong['MaGiuongHienThi'];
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
                   data-bedid="<?php echo htmlspecialchars($giuong['MaGiuong']); ?>"
                   data-code="<?php echo htmlspecialchars($ma_giuong_hien_thi); ?>"
                   data-name="<?php echo htmlspecialchars($giuong['HoTen'] ?? ''); ?>"
                   data-mabn="<?php echo htmlspecialchars($giuong['MaBenhNhan'] ?? ''); ?>"
                   data-gioitinh="<?php echo htmlspecialchars($giuong['GioiTinh'] ?? ''); ?>"
                   data-ngaysinh="<?php echo htmlspecialchars($giuong['NgaySinh'] ?? ''); ?>"
                   data-mahs="<?php echo htmlspecialchars($giuong['MaHoSo'] ?? ''); ?>"
                   data-tentrangthai="<?php echo htmlspecialchars($giuong['TenTrangThai']); ?>">
                <div class="bed-head">
                  <span class="bed-code"><?php echo htmlspecialchars($ma_giuong_hien_thi); ?></span>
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

  <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Tổng: <?php echo $tong_giuong; ?> giường · Trống: <?php echo $giuong_trong; ?> · Đang dùng: <?php echo $dang_su_dung; ?> · Không khả dụng: <?php echo $khong_kha_dung; ?></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
    <div class="sb-item">CAPS</div>
  </footer>

</div>

<!-- MODAL CẬP NHẬT THÔNG TIN BỆNH NHÂN & GHI CHÚ -->
<div class="modal-overlay" id="patientModal">
  <div class="modal-box">
    <div class="modal-header">
      <span id="modal-title">Thông tin bệnh nhân - Giường <span id="modal-bed-code"></span></span>
      <button class="modal-close" onclick="closeModal()">×</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="modal-ma-bn">
      
      <div class="form-group">
        <label>Họ và tên</label>
        <input type="text" id="modal-ho-ten" placeholder="Nhập họ tên...">
      </div>
      <div class="form-group" style="display:flex; gap:10px;">
        <div style="flex:1;">
            <label>Giới tính</label>
            <select id="modal-gioi-tinh">
                <option value="Nam">Nam</option>
                <option value="Nữ">Nữ</option>
                <option value="Khác">Khác</option>
            </select>
        </div>
        <div style="flex:1;">
            <label>Ngày sinh</label>
            <input type="date" id="modal-ngay-sinh">
        </div>
      </div>
      <div class="form-group">
        <label>Mã hồ sơ</label>
        <input type="text" id="modal-ma-hs" placeholder="Nhập mã hồ sơ...">
      </div>
      
      <!-- PHẦN GHI CHÚ -->
      <div class="note-section">
        <label style="font-size: 14px; color: #0078d4; margin-bottom: 8px;">Ghi chú bệnh nhân</label>
        
        <div class="form-group" style="margin-bottom: 0;">
            <input type="hidden" id="edit-note-id" value="">
            <textarea id="note-content" rows="3" placeholder="Nhập ghi chú cho bệnh nhân..."></textarea>
            
            <div class="note-actions">
                <button type="button" class="btn btn-primary btn-sm" id="btn-save-note" onclick="saveNote()" style="flex: 1;">Lưu ghi chú</button>
                <button type="button" class="btn btn-danger btn-sm" id="btn-delete-note" onclick="deleteNote()" style="flex: 1; display: none; background:#d13438; color:#fff;">Xóa ghi chú</button>
            </div>
        </div>
      </div>
      
      <div id="modal-alert" style="color: #d13438; font-size: 13px; margin-top: 10px; display: none;"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal()">Đóng</button>
      <button class="btn btn-primary" id="btn-save" onclick="savePatientInfo()">Lưu thông tin</button>
    </div>
  </div>
</div>

<script>
var CO_QUYEN_SUA_BN = <?php echo $coQuyenSuaBN ? 'true' : 'false'; ?>;
var CO_QUYEN_XOA_BN = <?php echo $coQuyenXoaBN ? 'true' : 'false'; ?>;

var currentStatusFilter = '';
var currentKeywordFilter = '';

function boDauTiengViet(str) {
  return (str || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd');
}

function applyBedFilters() {
  var status = currentStatusFilter;
  var kw = boDauTiengViet(currentKeywordFilter.trim());

  document.querySelectorAll('.room').forEach(function (room) {
    var visibleCount = 0;

    room.querySelectorAll('.bed').forEach(function (bed) {
      var matchStatus = (status === '' || bed.dataset.status === status);

      var code = boDauTiengViet(bed.dataset.code || '');
      var name = boDauTiengViet(bed.dataset.name || '');
      var mahs = boDauTiengViet(bed.dataset.mahs || '');
      var matchKeyword = (
        kw === '' ||
        code.includes(kw) ||
        name.includes(kw) ||
        mahs.includes(kw)
      );

      if (matchStatus && matchKeyword) {
        bed.style.display = '';
        visibleCount++;
      } else {
        bed.style.display = 'none';
      }
    });

    room.style.display = (visibleCount > 0) ? '' : 'none';
  });
}

document.querySelectorAll('.chip').forEach(function (chip) {
  chip.addEventListener('click', function () {
    currentStatusFilter = this.dataset.filter || '';
    document.querySelectorAll('.chip').forEach(function (c) {
      c.classList.toggle('active', c === chip);
    });
    document.getElementById('status-select').value = currentStatusFilter;
    applyBedFilters();
  });
});

document.getElementById('status-select').addEventListener('change', function () {
  currentStatusFilter = this.value || '';
  document.querySelectorAll('.chip').forEach(function (c) {
    c.classList.toggle('active', (c.dataset.filter || '') === currentStatusFilter);
  });
  applyBedFilters();
});

document.getElementById('search-input').addEventListener('input', function () {
  currentKeywordFilter = this.value || '';
  applyBedFilters();
});

// XỬ LÝ CLICK VÀO GIƯỜNG ĐỂ MỞ MODAL
document.querySelectorAll('.bed').forEach(function (bed) {
  bed.addEventListener('click', function () {
    var status = this.dataset.status;
    var maBn = this.dataset.mabn;
    
    if (status === 'occupied' && !CO_QUYEN_SUA_BN && !CO_QUYEN_XOA_BN) {
        var bedCode = this.dataset.code;
        var bedName = this.dataset.name;
        alert('Chi tiết giường: ' + bedCode + '\nBệnh nhân: ' + bedName + '\n\n(Bạn chỉ có quyền xem)');
        return;
    }

    if (status === 'occupied' && maBn) {
        openPatientModal(this);
    } else if (status !== 'occupied') {
        alert('Giường ' + this.dataset.code + ' đang ở trạng thái: ' + this.dataset.tentrangthai);
    }
  });
});

// HÀM MỞ MODAL
function openPatientModal(bedElement) {
    document.getElementById('modal-bed-code').textContent = bedElement.dataset.code;
    document.getElementById('modal-ma-bn').value = bedElement.dataset.mabn;
    document.getElementById('modal-ho-ten').value = bedElement.dataset.name;
    
    var gioiTinh = bedElement.dataset.gioitinh;
    if (gioiTinh === 'Nam' || gioiTinh === 'Nữ') {
        document.getElementById('modal-gioi-tinh').value = gioiTinh;
    } else {
        document.getElementById('modal-gioi-tinh').value = 'Khác';
    }
    
    document.getElementById('modal-ngay-sinh').value = bedElement.dataset.ngaysinh || '';
    document.getElementById('modal-ma-hs').value = bedElement.dataset.mahs || '';
    
    if (!CO_QUYEN_SUA_BN) {
        document.getElementById('btn-save').style.display = 'none';
        document.getElementById('modal-ho-ten').disabled = true;
        document.getElementById('modal-gioi-tinh').disabled = true;
        document.getElementById('modal-ngay-sinh').disabled = true;
        document.getElementById('modal-ma-hs').disabled = true;
    } else {
        document.getElementById('btn-save').style.display = 'inline-block';
        document.getElementById('modal-ho-ten').disabled = false;
        document.getElementById('modal-gioi-tinh').disabled = false;
        document.getElementById('modal-ngay-sinh').disabled = false;
        document.getElementById('modal-ma-hs').disabled = false;
    }
    
    if (!CO_QUYEN_SUA_BN) {
        document.getElementById('note-content').disabled = true;
        document.getElementById('btn-save-note').style.display = 'none';
        document.getElementById('btn-delete-note').style.display = 'none';
    } else {
        document.getElementById('note-content').disabled = false;
        document.getElementById('btn-save-note').style.display = 'inline-block';
    }

    document.getElementById('modal-alert').style.display = 'none';
    document.getElementById('patientModal').style.display = 'flex';
    
    loadNote(bedElement.dataset.mabn);
}

function closeModal() {
    document.getElementById('patientModal').style.display = 'none';
}

// HÀM LƯU THÔNG TIN BỆNH NHÂN
function savePatientInfo() {
    var maBn = document.getElementById('modal-ma-bn').value;
    var hoTen = document.getElementById('modal-ho-ten').value;
    var gioiTinh = document.getElementById('modal-gioi-tinh').value;
    var ngaySinh = document.getElementById('modal-ngay-sinh').value;
    var maHs = document.getElementById('modal-ma-hs').value;
    var alertBox = document.getElementById('modal-alert');

    if (!hoTen.trim()) {
        alertBox.textContent = 'Vui lòng nhập họ tên bệnh nhân.';
        alertBox.style.display = 'block';
        return;
    }

    var btn = document.getElementById('btn-save');
    btn.disabled = true;
    btn.textContent = 'Đang lưu...';

    var fd = new FormData();
    fd.append('ajax_action', 'update_patient');
    fd.append('ma_benh_nhan', maBn);
    fd.append('ho_ten', hoTen);
    fd.append('gioi_tinh', gioiTinh);
    fd.append('ngay_sinh', ngaySinh);
    fd.append('ma_ho_so', maHs);

    fetch('quanlygiuongbenh.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.ok) {
                window.location.reload();
            } else {
                alertBox.textContent = res.error || 'Có lỗi xảy ra.';
                alertBox.style.display = 'block';
                btn.disabled = false;
                btn.textContent = 'Lưu thông tin';
            }
        })
        .catch(() => {
            alertBox.textContent = 'Lỗi kết nối máy chủ.';
            alertBox.style.display = 'block';
            btn.disabled = false;
            btn.textContent = 'Lưu thông tin';
        });
}

// ==================== LOGIC XỬ LÝ GHI CHÚ ====================

function loadNote(maBn) {
    document.getElementById('note-content').value = '';
    document.getElementById('edit-note-id').value = '';
    document.getElementById('btn-delete-note').style.display = 'none';
    
    var fd = new FormData();
    fd.append('ajax_action', 'get_note');
    fd.append('ma_benh_nhan', maBn);

    fetch('quanlygiuongbenh.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.ok && res.data) {
                document.getElementById('edit-note-id').value = res.data.MaGhiChu;
                document.getElementById('note-content').value = res.data.NoiDung;
                if (CO_QUYEN_XOA_BN) {
                    document.getElementById('btn-delete-note').style.display = 'inline-block';
                }
            }
        })
        .catch(() => console.error('Lỗi tải ghi chú.'));
}

function saveNote() {
    var maBn = document.getElementById('modal-ma-bn').value;
    var maGhiChu = document.getElementById('edit-note-id').value;
    var noiDung = document.getElementById('note-content').value.trim();

    if (!noiDung) {
        alert('Vui lòng nhập nội dung ghi chú.');
        return;
    }

    var btn = document.getElementById('btn-save-note');
    btn.disabled = true;
    btn.textContent = 'Đang lưu...';

    var fd = new FormData();
    fd.append('ajax_action', 'save_note');
    fd.append('ma_benh_nhan', maBn);
    fd.append('ma_ghi_chu', maGhiChu);
    fd.append('noi_dung', noiDung);

    fetch('quanlygiuongbenh.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.ok) {
                alert('Đã lưu ghi chú!');
                loadNote(maBn);
            } else {
                alert(res.error || 'Có lỗi xảy ra.');
            }
        })
        .catch(() => alert('Lỗi kết nối.'))
        .finally(() => {
            btn.disabled = false;
            btn.textContent = 'Lưu ghi chú';
        });
}

function deleteNote() {
    var maGhiChu = document.getElementById('edit-note-id').value;
    var maBn = document.getElementById('modal-ma-bn').value;
    
    if (!maGhiChu) return;
    if (!confirm('Bạn có chắc chắn muốn xóa ghi chú này?')) return;
    
    var fd = new FormData();
    fd.append('ajax_action', 'delete_note');
    fd.append('ma_ghi_chu', maGhiChu);

    fetch('quanlygiuongbenh.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.ok) {
                alert('Đã xóa ghi chú!');
                document.getElementById('note-content').value = '';
                document.getElementById('edit-note-id').value = '';
                document.getElementById('btn-delete-note').style.display = 'none';
            } else {
                alert(res.error || 'Không thể xóa.');
            }
        })
        .catch(() => alert('Lỗi kết nối.'));
}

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