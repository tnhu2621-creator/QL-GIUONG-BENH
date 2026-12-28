<?php
/**
 * XUẤT VIỆN — GIẢI PHÓNG GIƯỜNG
 * 🔧 SỬA: Giữ BenhNhanDangNoiTru trỏ về giường vừa trả sau khi đóng phan_giuong
 *        và chuyển giường sang VỆ SINH để trang lịch sử hiện tại vẫn lấy được khoa/buồng/giường.
 */
session_start();

// ==================== KẾT NỐI CSDL ====================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';

try {
    date_default_timezone_set(coreCauHinh($pdo, 'mui_gio', 'Asia/Ho_Chi_Minh') ?: 'Asia/Ho_Chi_Minh');
} catch (Throwable $e) {
    date_default_timezone_set('Asia/Ho_Chi_Minh');
}

// ==================== 🔧 ĐỌC THÔNG TIN BỆNH VIỆN TỪ CAU_HINH ====================
$ten_benh_vien = 'Bệnh viện Đa khoa Tâm Trí Cao Lãnh';
$dia_chi_bv    = '';
try {
    $st = $pdo->prepare("SELECT MaCauHinh, GiaTri FROM CAU_HINH WHERE MaCauHinh IN ('ten_benh_vien', 'dia_chi')");
    $st->execute();
    foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) {
        if ($k === 'ten_benh_vien' && $v !== '') $ten_benh_vien = $v;
        if ($k === 'dia_chi' && $v !== '')       $dia_chi_bv    = $v;
    }
} catch (Throwable $e) { /* giữ mặc định */ }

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
            error_log('[xuatvien] Không lấy được MaKhoa: ' . $e->getMessage());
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

$error_message = '';
$flash_message = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

// ==================== XỬ LÝ XUẤT VIỆN (POST) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_xuat_vien'])) {
    $ma_tiep_nhan       = (int)($_POST['ma_tiep_nhan'] ?? 0);
    $ma_giuong          = (int)($_POST['ma_giuong'] ?? 0);
    $ngay_xuat_vien_raw = trim((string)($_POST['ngay_xuat_vien'] ?? ''));
    $chan_doan_cuoi     = trim((string)($_POST['chan_doan_cuoi'] ?? ''));
    $ket_qua_dieu_tri   = trim((string)($_POST['ket_qua_dieu_tri'] ?? ''));
    $loi_dan            = trim((string)($_POST['loi_dan'] ?? ''));
    $loai_xuat_vien     = trim((string)($_POST['discharge_type'] ?? ''));

    $ngay_xuat_vien = date('Y-m-d H:i:s');
    if ($ngay_xuat_vien_raw !== '') {
        $ts = strtotime(str_replace('T', ' ', $ngay_xuat_vien_raw));
        if ($ts === false) {
            $error_message = "Thời gian xuất viện không hợp lệ.";
        } else {
            $ngay_xuat_vien = date('Y-m-d H:i:s', $ts);
        }
    }

    if ($error_message === '' && $loai_xuat_vien !== '') {
        try {
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM LOAI_XUAT_VIEN WHERE MaLoaiXuatVien = ? AND TrangThai = 'HOAT_DONG'");
            $stmt_check->execute([$loai_xuat_vien]);
            if ((int)$stmt_check->fetchColumn() === 0) {
                $loai_xuat_vien = '';
            }
        } catch (Throwable $e) {
            $loai_xuat_vien = '';
        }
    }

    if ($error_message === '' && ($ma_tiep_nhan <= 0 || $ma_giuong <= 0)) {
        $error_message = "Vui lòng chọn bệnh nhân và giường cần xuất viện trước khi xác nhận.";
    }

    if ($error_message === '') {
        try {
            $nguoiThucHien = coreNguoiThucHien($pdo, isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);

            coreTrongGiaoDich($pdo, function () use (
                $pdo, $ma_tiep_nhan, $ma_giuong, $ngay_xuat_vien, $nguoiThucHien,
                $loai_xuat_vien, $chan_doan_cuoi, $ket_qua_dieu_tri, $loi_dan
            ) {
                $tn = coreLayTiepNhan($pdo, $ma_tiep_nhan, true);
                if (!in_array($tn['TrangThai'], ['DANG_DIEU_TRI', 'CHO_XUAT_VIEN'], true)) {
                    coreLoi('Lượt tiếp nhận này đã xuất viện hoặc không ở trạng thái đang nằm viện.');
                }

                $g = coreLayGiuong($pdo, $ma_giuong, true);
                $now = coreBayGio($pdo);
                $thoiGianRa = $ngay_xuat_vien > $now ? $now : $ngay_xuat_vien;
                if ($thoiGianRa < $tn['NgayGioTiepNhan']) {
                    $thoiGianRa = $tn['NgayGioTiepNhan'];
                }

                // 1. Đóng phiếu phân giường đang sử dụng và lấy đúng mã giường vừa trả
                $maGiuongDong = coreDongLuotGiuong($pdo, $ma_tiep_nhan, $nguoiThucHien, $thoiGianRa, 'DA_TRA', null);
                $giuongCanVeSinh = $maGiuongDong ?? (int)$g['MaGiuong'];

                // 2. Giải phóng giường sang trạng thái VỆ SINH
                $pdo->prepare("UPDATE GIUONG SET TrangThai = 'VỆ SINH' WHERE MaGiuong = ?")
                    ->execute([$giuongCanVeSinh]);

                // 3. Cập nhật trạng thái xuất viện & giữ BenhNhanDangNoiTru trỏ tới giường vừa trả
                $ghiChuXuat = 'Chẩn đoán cuối: ' . ($chan_doan_cuoi !== '' ? $chan_doan_cuoi : ($tn['ChanDoanSoBo'] ?? '—'))
                            . ($ket_qua_dieu_tri !== '' ? ' | Kết quả: ' . $ket_qua_dieu_tri : '')
                            . ($loi_dan !== '' ? ' | Lời dặn: ' . $loi_dan : '');

                $stmt = $pdo->prepare("
                    UPDATE TIEP_NHAN_NOI_TRU
                    SET TrangThai = 'DA_XUAT_VIEN',
                        NgayRa = ?,
                        LoaiXuatVien = COALESCE(?, LoaiXuatVien),
                        BenhNhanDangNoiTru = ?,
                        GhiChu = CONCAT(COALESCE(GhiChu, ''), '\n[Xuất viện] ', ?)
                    WHERE MaTiepNhan = ?
                ");
                $stmt->execute([
                    $thoiGianRa,
                    $loai_xuat_vien !== '' ? $loai_xuat_vien : null,
                    $giuongCanVeSinh,
                    $ghiChuXuat,
                    $ma_tiep_nhan
                ]);

                coreGhiNhatKy(
                    $pdo,
                    'SUA',
                    'Giường ' . coreMaGiuongHienThi($g),
                    'Xuất viện tiếp nhận #' . $ma_tiep_nhan . ' lúc ' . $thoiGianRa
                );
            });

            $_SESSION['flash_message'] = "Đã xuất viện thành công và chuyển giường sang trạng thái Vệ sinh.";
            header("Location: xuatvien.php");
            exit;

        } catch (NghiepVuException $e) {
            $error_message = $e->getMessage();
        } catch (Throwable $e) {
            error_log('[xuatvien] Lỗi khi xuất viện: ' . $e->getMessage());
            $error_message = "Lỗi khi xuất viện: " . $e->getMessage();
        }
    }
}

// ==================== LẤY DỮ LIỆU TỪ DATABASE ====================
try {
    $where_khoa_tn = "";
    $params_khoa_tn = [];
    if (!$is_admin && $khoa_tai_khoan > 0) {
        $where_khoa_tn = " AND MaKhoa = ? ";
        $params_khoa_tn[] = $khoa_tai_khoan;
    }

    $where_khoa_join = "";
    $params_khoa_join = [];
    if (!$is_admin && $khoa_tai_khoan > 0) {
        $where_khoa_join = " AND k.MaKhoa = ? ";
        $params_khoa_join[] = $khoa_tai_khoan;
    }

    $where_khoa_giuong = "";
    $params_khoa_giuong = [];
    if (!$is_admin && $khoa_tai_khoan > 0) {
        $where_khoa_giuong = " AND p.MaKhoa = ? ";
        $params_khoa_giuong[] = $khoa_tai_khoan;
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT tn.MaBenhNhan)
        FROM giuong g
        JOIN phong p ON g.MaPhong = p.MaPhong
        JOIN khoa k ON p.MaKhoa = k.MaKhoa
        JOIN tiep_nhan_noi_tru tn
            ON tn.BenhNhanDangNoiTru = g.MaGiuong
           AND tn.TrangThai IN ('DANG_DIEU_TRI', 'CHO_XUAT_VIEN')
        JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
        WHERE g.TrangThai = 'DANG_DIEU_TRI' $where_khoa_join
    ");
    $stmt->execute($params_khoa_join);
    $tong_san_sang = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE TrangThai = 'DA_XUAT_VIEN' AND DATE(NgayRa) = CURDATE() $where_khoa_tn");
    $stmt->execute($params_khoa_tn);
    $xuat_vien_hom_nay = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM giuong g
        JOIN phong p ON g.MaPhong = p.MaPhong
        WHERE g.TrangThai = 'VỆ SINH' $where_khoa_giuong
    ");
    $stmt->execute($params_khoa_giuong);
    $giuong_ve_sinh = (int)$stmt->fetchColumn();

    if (!$is_admin && $khoa_tai_khoan > 0) {
        $stmt = $pdo->prepare("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' AND MaKhoa = ?");
        $stmt->execute([$khoa_tai_khoan]);
        $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG'");
        $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $ds_loai_xv = $pdo->query("
        SELECT MaLoaiXuatVien, TenLoaiXuatVien, MauSac
        FROM LOAI_XUAT_VIEN
        WHERE TrangThai = 'HOAT_DONG'
        ORDER BY ThuTu, TenLoaiXuatVien
    ")->fetchAll(PDO::FETCH_ASSOC);

    $dem_loai = [];
    $stmt = $pdo->prepare("
        SELECT LoaiXuatVien, COUNT(*) AS SoLuong
        FROM tiep_nhan_noi_tru
        WHERE TrangThai = 'DA_XUAT_VIEN'
          AND DATE(NgayRa) = CURDATE()
          AND LoaiXuatVien IS NOT NULL
          $where_khoa_tn
        GROUP BY LoaiXuatVien
    ");
    $stmt->execute($params_khoa_tn);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $dem_loai[$r['LoaiXuatVien']] = (int)$r['SoLuong'];
    }

    $sql_ds = "SELECT tn.MaTiepNhan, tn.MaBenhNhan, tn.NgayGioTiepNhan, tn.ChanDoanSoBo,
                      tn.BacSiTiepNhan, tn.MaKhoa, tn.TrangThai,
                      bn.HoTen, bn.GioiTinh, bn.NgaySinh, bn.MaHoSo, bn.CCCD, bn.SoDienThoai,
                      g.MaGiuong, p.SoPhong, p.TenPhong, k.TenKhoa,
                      CONCAT(p.SoPhong, '-', LPAD(g.SoGiuong, 2, '0')) AS MaGiuongHienThi,
                      COALESCE(pg.ThoiGianNhanGiuong, tn.NgayGioTiepNhan) AS ThoiGianNhanGiuong
               FROM giuong g
               JOIN phong p ON g.MaPhong = p.MaPhong
               JOIN khoa k ON p.MaKhoa = k.MaKhoa
               JOIN tiep_nhan_noi_tru tn
                   ON tn.BenhNhanDangNoiTru = g.MaGiuong
                  AND tn.TrangThai IN ('DANG_DIEU_TRI', 'CHO_XUAT_VIEN')
               JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
               LEFT JOIN phan_giuong pg
                   ON pg.MaGiuong = g.MaGiuong
                  AND pg.MaTiepNhan = tn.MaTiepNhan
                  AND pg.TrangThai = 'DANG_SU_DUNG'
               WHERE g.TrangThai = 'DANG_DIEU_TRI'
               $where_khoa_join
               ORDER BY ThoiGianNhanGiuong DESC";
    $stmt = $pdo->prepare($sql_ds);
    $stmt->execute($params_khoa_join);
    $ds_benh_nhan = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $bn_mac_dinh = !empty($ds_benh_nhan) ? $ds_benh_nhan[0] : null;

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

function tinhTuoi($ngay_sinh) {
    if (empty($ngay_sinh) || $ngay_sinh === '0000-00-00') return 'N/A';
    return (new DateTime($ngay_sinh))->diff(new DateTime('today'))->y;
}
function tinhSoNgay($ngay_vao) {
    if (empty($ngay_vao)) return 0;
    return (new DateTime($ngay_vao))->diff(new DateTime('today'))->days;
}
function getInitials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr(end($words), 0, 1, 'UTF-8');
    }
    return mb_substr($name, 0, 2, 'UTF-8');
}

if (isset($_GET['export']) && $_GET['export'] === 'print') {
    $ten_khoa_in = $is_admin ? 'Tất cả khoa' : ($user_ten_khoa ?: 'Khoa');
    ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>In danh sách bệnh nhân đang nằm viện</title>
<style>
  @page { size: A4 portrait; margin: 12mm 10mm; }
  * { box-sizing: border-box; }
  body { font-family: 'Times New Roman', Times, serif; font-size: 11.5pt; color: #000; margin: 0; padding: 10px 15px; background: #fff; }
  .header { text-align: center; margin-bottom: 12px; }
  .hospital { font-size: 12pt; font-weight: bold; text-transform: uppercase; }
  .hospital-sub { font-size: 11pt; font-style: italic; margin-top: 2px; }
  .title { font-size: 18pt; font-weight: bold; margin: 14px 0 6px; text-transform: uppercase; text-align: center; color: #005a9e; }
  .subtitle { font-size: 11pt; font-style: italic; margin-bottom: 14px; text-align: center; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  th, td { border: 1px solid #333; padding: 5px 6px; font-size: 10.5pt; vertical-align: middle; }
  th { background: #d9e8f5; font-weight: bold; text-align: center; text-transform: uppercase; font-size: 10pt; }
  td.center { text-align: center; }
  .footer { margin-top: 24px; display: flex; justify-content: space-between; font-size: 11pt; }
  .sign-area { text-align: center; min-width: 220px; }
  .sign-area .role { font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }
  .sign-area .hint { font-style: italic; color: #666; font-size: 10pt; }
  .sign-area .space { height: 70px; }
  .toolbar-print { position: fixed; top: 16px; right: 16px; background: #fff; border: 1px solid #ccc; border-radius: 8px; padding: 10px 14px; box-shadow: 0 4px 16px rgba(0,0,0,.15); z-index: 9999; font-family: Arial, sans-serif; }
  .toolbar-print button { padding: 8px 14px; margin-right: 6px; border: 0; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; color: #fff; background: #0078d4; }
  .toolbar-print button.secondary { background: #6b7280; }
  .toolbar-print .hint-text { display: block; margin-top: 6px; font-size: 11.5px; color: #555; font-style: italic; }
  @media print { .toolbar-print { display: none !important; } body { padding: 0; } table { page-break-inside: auto; } tr { page-break-inside: avoid; } }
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

<div class="title">DANH SÁCH BỆNH NHÂN ĐANG NẰM VIỆN</div>
<div class="subtitle">
  Khoa: <?php echo htmlspecialchars($ten_khoa_in); ?>
  — Tổng số: <?php echo count($ds_benh_nhan); ?> bệnh nhân
  — Ngày lập: <?php echo date('d/m/Y H:i'); ?>
</div>

<table>
  <thead>
    <tr>
      <th style="width:40px;">STT</th>
      <th style="width:90px;">Mã HS</th>
      <th>Họ và tên</th>
      <th style="width:50px;">Tuổi</th>
      <th style="width:70px;">Giới tính</th>
      <th style="width:100px;">Giường</th>
      <th>Khoa</th>
      <th style="width:100px;">Ngày vào</th>
      <th style="width:70px;">Số ngày</th>
      <th style="width:150px;">Bác sĩ điều trị</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($ds_benh_nhan)): ?>
      <tr><td colspan="10" class="center" style="font-style:italic;">Không có bệnh nhân nào đang nằm viện.</td></tr>
    <?php else: $stt = 1; foreach ($ds_benh_nhan as $bn):
        $tuoi = tinhTuoi($bn['NgaySinh']);
        $so_ngay = tinhSoNgay($bn['ThoiGianNhanGiuong'] ?? $bn['NgayGioTiepNhan']);
    ?>
    <tr>
      <td class="center"><?php echo $stt++; ?></td>
      <td class="center"><?php echo htmlspecialchars($bn['MaHoSo']); ?></td>
      <td><strong><?php echo htmlspecialchars($bn['HoTen']); ?></strong></td>
      <td class="center"><?php echo $tuoi; ?></td>
      <td class="center"><?php echo htmlspecialchars($bn['GioiTinh']); ?></td>
      <td class="center"><?php echo htmlspecialchars($bn['MaGiuongHienThi'] ?? $bn['MaGiuong'] ?? '—'); ?></td>
      <td><?php echo htmlspecialchars($bn['TenKhoa'] ?? '—'); ?></td>
      <td class="center"><?php echo date('d/m/Y', strtotime($bn['ThoiGianNhanGiuong'] ?? $bn['NgayGioTiepNhan'])); ?></td>
      <td class="center"><?php echo $so_ngay; ?></td>
      <td><?php echo htmlspecialchars($bn['BacSiTiepNhan'] ?? '—'); ?></td>
    </tr>
    <?php endforeach; endif; ?>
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
<title>Xuất viện — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/xuatvien.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .sidebar .tree li.filter-item { cursor: pointer; }
  .sidebar .tree li.filter-item.static { cursor: default; pointer-events: none; }
  .xv-alert { padding: 10px 14px; border-radius: 6px; margin-bottom: 12px; font-size: 13px; font-weight: 500; }
  .xv-alert.error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
  .xv-alert.success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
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
    <button type="button" class="tbtn tbtn-primary" id="btn-xac-nhan">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Xác nhận xuất viện
    </button>
    <button type="button" class="tbtn" id="btn-huy">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
      </svg>
      Hủy
    </button>
    <div class="tsep"></div>
    <button type="button" class="tbtn" onclick="window.location.href='lichsusudunggiuong.php'">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
      </svg>
      Lịch sử xuất viện
    </button>
    <button type="button" class="tbtn" onclick="window.open('xuatvien.php?export=print', '_blank')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="6 9 6 2 18 2 18 9"/>
        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
        <rect x="6" y="14" width="12" height="8"/>
      </svg>
      In danh sách
    </button>
    <div class="tsep"></div>
    <button type="button" class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="23 4 23 10 17 10"/>
        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
      </svg>
      Làm mới
    </button>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree" id="sidebar-khoa-list">
          <?php if ($is_admin): ?>
            <li class="filter-item active" data-khoa=""><span>Tất cả khoa</span><span class="count"><?php echo $tong_san_sang; ?></span></li>
          <?php endif; ?>

          <?php foreach ($ds_khoa as $khoa):
              $count = 0;
              foreach ($ds_benh_nhan as $bn) {
                  if (($bn['TenKhoa'] ?? '') === $khoa['TenKhoa']) $count++;
              }
          ?>
            <li class="filter-item <?php echo !$is_admin ? 'active static' : ''; ?>" data-khoa="<?php echo htmlspecialchars($khoa['TenKhoa']); ?>">
              <span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span>
              <span class="count"><?php echo $count; ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Loại xuất viện (hôm nay)</div>
        <ul class="tree type-tree">
          <li class="active">
            <span class="type-dot" style="background:#0078d4;"></span>
            <span>Tất cả</span>
            <span class="count"><?php echo $xuat_vien_hom_nay; ?></span>
          </li>
          <?php foreach ($ds_loai_xv as $loai):
              $soLuong = $dem_loai[$loai['MaLoaiXuatVien']] ?? 0;
          ?>
            <li>
              <span class="type-dot" style="background:<?php echo htmlspecialchars($loai['MauSac']); ?>;"></span>
              <span><?php echo htmlspecialchars($loai['TenLoaiXuatVien']); ?></span>
              <span class="count"><?php echo $soLuong; ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Trạng thái</div>
        <div class="legend-item"><span class="status-dot dot-ready"></span><span>Đang nằm viện</span></div>
        <div class="legend-item"><span class="status-dot dot-blocked"></span><span>Chờ xuất viện</span></div>
        <div class="legend-item"><span class="status-dot" style="background:#f59e0b;"></span><span>Giường đang vệ sinh</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Xuất viện — Giải phóng giường</div>
          <div class="page-subtitle">
            <?php if ($is_admin): ?>
                Chọn bệnh nhân đang nằm viện để xuất viện
            <?php else: ?>
                Khoa <?php echo htmlspecialchars($user_ten_khoa); ?> · Chọn bệnh nhân đang nằm viện để xuất viện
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

      <?php if ($error_message !== ''): ?>
        <div class="xv-alert error"><?php echo htmlspecialchars($error_message); ?></div>
      <?php endif; ?>
      <?php if ($flash_message !== ''): ?>
        <div class="xv-alert success"><?php echo htmlspecialchars($flash_message); ?></div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Bệnh nhân đang nằm viện</div>
            <div class="val"><?php echo $tong_san_sang; ?></div>
            <div class="sub">Có thể xuất viện</div>
          </div>
        </div>
        <div class="stat today">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Xuất viện hôm nay</div>
            <div class="val"><?php echo $xuat_vien_hom_nay; ?></div>
            <div class="sub">Đã hoàn tất thủ tục</div>
          </div>
        </div>
        <div class="stat duration">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Ngày nằm TB</div>
            <div class="val">5,4 <small>ngày</small></div>
            <div class="sub"><span class="down">↓ 0,3</span> so với tháng trước</div>
          </div>
        </div>
        <div class="stat bed-wait">
          <div class="stat-icon" style="background:#fef3d7; color:#b45309;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21l9-9"/><path d="M12.22 9.78L14.5 7.5a2.121 2.121 0 0 1 3 3L15.22 12.78"/><path d="M19 15l-3 3"/></svg>
          </div>
          <div class="stat-content">
            <div class="lbl">Giường đang vệ sinh</div>
            <div class="val"><?php echo $giuong_ve_sinh; ?></div>
            <div class="sub">Cần vệ sinh trước khi dùng</div>
          </div>
        </div>
      </div>

      <div class="filter-bar">
        <div class="filter-group">
          <label>Ngày xuất viện</label>
          <input type="date" id="filter-ngay" value="<?php echo date('Y-m-d'); ?>">
        </div>
        <div class="filter-group">
          <label>Khoa</label>
          <?php if (!$is_admin && $khoa_tai_khoan > 0): ?>
              <input type="text" id="filter-khoa" value="<?php echo htmlspecialchars($user_ten_khoa); ?>" disabled style="background:#f3f3f3;color:#444;">
          <?php else: ?>
              <select id="filter-khoa">
                <option value="">Tất cả khoa</option>
                <?php foreach ($ds_khoa as $khoa): ?>
                  <option value="<?php echo htmlspecialchars($khoa['TenKhoa']); ?>"><?php echo htmlspecialchars($khoa['TenKhoa']); ?></option>
                <?php endforeach; ?>
              </select>
          <?php endif; ?>
        </div>
        <div class="filter-group">
          <label>Tìm kiếm</label>
          <div class="search-input">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="search-input" placeholder="Tên, mã BN, giường...">
          </div>
        </div>
        <button type="button" class="btn btn-primary" id="btn-loc">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
          Lọc
        </button>
      </div>

      <div class="split-layout">

        <div class="panel">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3>Bệnh nhân đang nằm viện</h3>
              <span class="badge-count" id="ds-count"><?php echo count($ds_benh_nhan); ?></span>
            </div>
          </div>

          <div class="patient-list" id="patient-list">
            <?php if (empty($ds_benh_nhan)): ?>
                <p style="padding: 20px; text-align: center; color: #666;">Không có bệnh nhân nào đang nằm viện.</p>
            <?php else: ?>
                <?php $first = true; foreach ($ds_benh_nhan as $bn):
                    $tuoi = tinhTuoi($bn['NgaySinh']);
                    $so_ngay = tinhSoNgay($bn['ThoiGianNhanGiuong'] ?? $bn['NgayGioTiepNhan']);
                    $initials = getInitials($bn['HoTen']);
                    $is_ready = ($bn['TrangThai'] === 'CHO_XUAT_VIEN');
                    $ma_giuong_ht = $bn['MaGiuongHienThi'] ?? $bn['MaGiuong'];
                ?>
                <div class="patient-item ready <?php echo $first ? 'selected' : ''; ?>"
                     data-khoa="<?php echo htmlspecialchars($bn['TenKhoa'] ?? ''); ?>"
                     data-ma-tiep-nhan="<?php echo (int)$bn['MaTiepNhan']; ?>"
                     data-ma-benh-nhan="<?php echo (int)$bn['MaBenhNhan']; ?>"
                     data-ho-ten="<?php echo htmlspecialchars($bn['HoTen']); ?>"
                     data-ma-ho-so="<?php echo htmlspecialchars($bn['MaHoSo']); ?>"
                     data-ngay-sinh="<?php echo htmlspecialchars($bn['NgaySinh']); ?>"
                     data-gioi-tinh="<?php echo htmlspecialchars($bn['GioiTinh']); ?>"
                     data-ma-giuong="<?php echo (int)$bn['MaGiuong']; ?>"
                     data-ma-giuong-ht="<?php echo htmlspecialchars($ma_giuong_ht); ?>"
                     data-ten-phong="<?php echo htmlspecialchars($bn['TenPhong'] ?? '—'); ?>"
                     data-ten-khoa="<?php echo htmlspecialchars($bn['TenKhoa'] ?? '—'); ?>"
                     data-ngay-vao="<?php echo htmlspecialchars($bn['ThoiGianNhanGiuong'] ?? $bn['NgayGioTiepNhan']); ?>"
                     data-bac-si="<?php echo htmlspecialchars($bn['BacSiTiepNhan'] ?? '—'); ?>"
                     data-chan-doan="<?php echo htmlspecialchars($bn['ChanDoanSoBo'] ?? '—'); ?>"
                     data-so-ngay="<?php echo (int)$so_ngay; ?>">
                  <div class="patient-avatar ready"><?php echo $initials; ?></div>
                  <div class="patient-info">
                    <div class="patient-name-row">
                      <div class="patient-name"><?php echo htmlspecialchars($bn['HoTen']); ?></div>
                      <?php if ($is_ready): ?>
                        <span class="status-badge ready" style="background:#fef3c7; color:#92400e;">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="10" height="10"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                          Chờ X.V
                        </span>
                      <?php else: ?>
                        <span class="status-badge ready">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="10" height="10"><polyline points="20 6 9 17 4 12"/></svg>
                          Đang nằm
                        </span>
                      <?php endif; ?>
                    </div>
                    <div class="patient-meta"><?php echo htmlspecialchars($bn['GioiTinh']); ?> · <?php echo $tuoi; ?> tuổi · HS <?php echo htmlspecialchars($bn['MaHoSo']); ?></div>
                    <div class="patient-tags">
                      <span class="tag-bed">
                        <?php echo htmlspecialchars($ma_giuong_ht); ?> · <?php echo htmlspecialchars($bn['TenPhong'] ?? '—'); ?>
                      </span>
                      <span class="tag-dept-sm"><?php echo htmlspecialchars($bn['TenKhoa'] ?? '—'); ?></span>
                    </div>
                  </div>
                  <div class="patient-days">
                    <div class="days-value"><?php echo $so_ngay; ?></div>
                    <div class="days-label">ngày</div>
                  </div>
                </div>
                <?php $first = false; endforeach; ?>
            <?php endif; ?>
            <p id="empty-filter-msg" style="display:none; padding: 20px; text-align: center; color: #666;">Không tìm thấy bệnh nhân phù hợp với điều kiện lọc.</p>
          </div>
        </div>

        <div class="panel" id="form-xuatvien">
          <div class="panel-head">
            <div class="panel-head-left">
              <h3>Thông tin xuất viện</h3>
            </div>
            <span class="panel-badge" id="badge-ma-bn"><?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['MaHoSo']) : 'Chưa chọn'; ?></span>
          </div>

          <form class="panel-body" id="form-xuatvien-submit" method="POST" action="xuatvien.php">
            <input type="hidden" name="btn_xuat_vien" value="1">
            <input type="hidden" name="ma_tiep_nhan" id="input-ma-tiep-nhan" value="<?php echo $bn_mac_dinh['MaTiepNhan'] ?? ''; ?>">
            <input type="hidden" name="ma_giuong" id="input-ma-giuong" value="<?php echo $bn_mac_dinh['MaGiuong'] ?? ''; ?>">

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              Thông tin bệnh nhân
            </div>

            <div class="form-row">
              <div class="form-group"><label>Mã bệnh nhân</label><input type="text" id="input-ma-bn" value="<?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['MaHoSo']) : ''; ?>" disabled></div>
              <div class="form-group"><label>Họ và tên</label><input type="text" id="input-ho-ten" value="<?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['HoTen']) : ''; ?>" disabled></div>
            </div>

            <div class="form-row">
              <div class="form-group"><label>Ngày sinh</label><input type="text" id="input-ngay-sinh" value="<?php echo $bn_mac_dinh ? date('d/m/Y', strtotime($bn_mac_dinh['NgaySinh'])) . ' (' . tinhTuoi($bn_mac_dinh['NgaySinh']) . ' tuổi)' : ''; ?>" disabled></div>
              <div class="form-group"><label>Giới tính</label><input type="text" id="input-gioi-tinh" value="<?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['GioiTinh']) : ''; ?>" disabled></div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
              Thông tin điều trị
            </div>

            <div class="treatment-info-card">
              <div class="treatment-grid">
                <div class="treatment-item">
                  <div class="treatment-label">Khoa điều trị</div>
                  <div class="treatment-value" id="tv-khoa"><?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['TenKhoa'] ?? '—') : ''; ?></div>
                </div>
                <div class="treatment-item">
                  <div class="treatment-label">Buồng / Giường</div>
                  <div class="treatment-value" id="tv-buong-giuong"><?php echo $bn_mac_dinh ? htmlspecialchars(($bn_mac_dinh['TenPhong'] ?? '—') . ' · ' . ($bn_mac_dinh['MaGiuongHienThi'] ?? $bn_mac_dinh['MaGiuong'])) : ''; ?></div>
                </div>
                <div class="treatment-item">
                  <div class="treatment-label">Ngày vào viện</div>
                  <div class="treatment-value" id="tv-ngay-vao"><?php echo $bn_mac_dinh ? date('d/m/Y', strtotime($bn_mac_dinh['ThoiGianNhanGiuong'] ?? $bn_mac_dinh['NgayGioTiepNhan'])) : ''; ?></div>
                </div>
                <div class="treatment-item">
                  <div class="treatment-label">Ngày xuất viện</div>
                  <div class="treatment-value"><?php echo date('d/m/Y'); ?></div>
                </div>
                <div class="treatment-item">
                  <div class="treatment-label">Số ngày điều trị</div>
                  <div class="treatment-value highlight" id="tv-so-ngay"><?php echo $bn_mac_dinh ? tinhSoNgay($bn_mac_dinh['ThoiGianNhanGiuong'] ?? $bn_mac_dinh['NgayGioTiepNhan']) . ' ngày' : '0 ngày'; ?></div>
                </div>
                <div class="treatment-item">
                  <div class="treatment-label">Bác sĩ điều trị</div>
                  <div class="treatment-value" id="tv-bac-si"><?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['BacSiTiepNhan'] ?? '—') : ''; ?></div>
                </div>
              </div>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
              Loại xuất viện
            </div>

            <div class="radio-group">
              <?php $firstLoai = true; foreach ($ds_loai_xv as $loai): ?>
                <label class="radio-opt <?php echo $firstLoai ? 'active' : ''; ?>" data-type="<?php echo htmlspecialchars($loai['MaLoaiXuatVien']); ?>">
                  <input type="radio" name="discharge_type" value="<?php echo htmlspecialchars($loai['MaLoaiXuatVien']); ?>" <?php echo $firstLoai ? 'checked' : ''; ?>>
                  <span class="radio-dot" style="background:<?php echo htmlspecialchars($loai['MauSac']); ?>;"></span>
                  <div>
                    <strong><?php echo htmlspecialchars($loai['TenLoaiXuatVien']); ?></strong>
                  </div>
                </label>
              <?php $firstLoai = false; endforeach; ?>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
              Thông tin xuất viện
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Thời gian xuất viện <span class="req">*</span></label>
                <input type="datetime-local" name="ngay_xuat_vien" value="<?php echo date('Y-m-d\TH:i:s'); ?>" step="1" required>
              </div>
              <div class="form-group">
                <label>Người xác nhận</label>
                <input type="text" value="<?php echo htmlspecialchars($ho_ten_nv); ?>" disabled>
              </div>
            </div>

            <div class="form-group">
              <label>Chẩn đoán cuối cùng <span class="req">*</span></label>
              <textarea rows="2" name="chan_doan_cuoi" placeholder="Nhập chẩn đoán cuối cùng..."><?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['ChanDoanSoBo'] ?? '') : ''; ?></textarea>
            </div>

            <div class="form-group">
              <label>Kết quả điều trị <span class="req">*</span></label>
              <select name="ket_qua_dieu_tri">
                <option>Khỏi bệnh</option>
                <option selected>Đỡ, giảm bệnh</option>
                <option>Không thay đổi</option>
                <option>Nặng hơn</option>
              </select>
            </div>

            <div class="form-group">
              <label>Lời dặn của bác sĩ</label>
              <textarea rows="3" name="loi_dan" placeholder="Nhập lời dặn cho bệnh nhân...">Tái khám sau 1 tuần. Uống thuốc đầy đủ theo đơn. Hạn chế vận động mạnh.</textarea>
            </div>

            <div class="form-section-title">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/></svg>
              Giải phóng giường
            </div>

            <div class="bed-release-card">
              <div class="bed-release-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/></svg></div>
              <div class="bed-release-info">
                <div class="bed-release-code" id="bed-release-code"><?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['MaGiuongHienThi'] ?? $bn_mac_dinh['MaGiuong']) : '---'; ?></div>
                <div class="bed-release-meta" id="bed-release-meta"><?php echo $bn_mac_dinh ? htmlspecialchars(($bn_mac_dinh['TenPhong'] ?? '—') . ' · ' . ($bn_mac_dinh['TenKhoa'] ?? '—')) : '---'; ?></div>
              </div>
              <div class="bed-release-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></div>
              <div class="bed-release-status">
                <div class="bed-release-status-icon" style="background:#fef3d7; color:#b45309;">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                    <path d="M3 21l9-9"/><path d="M12.22 9.78L14.5 7.5a2.121 2.121 0 0 1 3 3L15.22 12.78"/><path d="M19 15l-3 3"/>
                  </svg>
                </div>
                <div class="bed-release-status-text">
                  <div class="bed-release-status-title">Vệ sinh</div>
                  <div class="bed-release-status-desc">Cần vệ sinh trước khi dùng lại</div>
                </div>
              </div>
            </div>

            <div class="transfer-warning">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              <div>
                Khi xác nhận xuất viện, hệ thống sẽ:
                <ul>
                  <li>Đánh dấu bệnh nhân <strong id="warn-ten-bn"><?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['HoTen']) : ''; ?></strong> đã xuất viện</li>
                  <li>Đổi trạng thái giường <strong id="warn-ma-giuong"><?php echo $bn_mac_dinh ? htmlspecialchars($bn_mac_dinh['MaGiuongHienThi'] ?? $bn_mac_dinh['MaGiuong']) : ''; ?></strong> sang <strong>"Vệ sinh"</strong></li>
                  <li>Nhân viên vệ sinh cần xử lý trước khi giường được dùng lại</li>
                  <li>In giấy ra viện và bàn giao cho bệnh nhân</li>
                  <li>Ghi nhận vào lịch sử biến động</li>
                </ul>
              </div>
            </div>

            <div class="form-actions">
              <button type="button" class="btn btn-secondary" onclick="window.location.reload();">Hủy</button>
              <button type="submit" name="btn_xuat_vien" value="1" class="btn btn-primary" id="btn-submit-form">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="14" height="14">
                  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                  <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Xác nhận xuất viện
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
      Đang nằm viện: <strong><?php echo $tong_san_sang; ?></strong> · Đã xuất hôm nay: <strong><?php echo $xuat_vien_hom_nay; ?></strong> · Đang vệ sinh: <strong><?php echo $giuong_ve_sinh; ?></strong>
      <?php if (!$is_admin && $user_ten_khoa): ?>
        · Khoa: <strong><?php echo htmlspecialchars($user_ten_khoa); ?></strong>
      <?php endif; ?>
    </div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>

</div>

<script>
function normalizeText(str) {
  return (str || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/đ/g, 'd')
    .trim();
}

function selectPatientItem(item) {
  if (!item) return;
  document.querySelectorAll('.patient-item').forEach(function (i) { i.classList.remove('selected'); });
  item.classList.add('selected');

  var maTiepNhan = item.getAttribute('data-ma-tiep-nhan');
  var hoTen = item.getAttribute('data-ho-ten');
  var maHoSo = item.getAttribute('data-ma-ho-so');
  var ngaySinh = item.getAttribute('data-ngay-sinh');
  var gioiTinh = item.getAttribute('data-gioi-tinh');
  var maGiuong = item.getAttribute('data-ma-giuong');
  var maGiuongHt = item.getAttribute('data-ma-giuong-ht') || maGiuong;
  var tenPhong = item.getAttribute('data-ten-phong');
  var tenKhoa = item.getAttribute('data-ten-khoa');
  var ngayVao = item.getAttribute('data-ngay-vao');
  var bacSi = item.getAttribute('data-bac-si');
  var chanDoan = item.getAttribute('data-chan-doan');
  var soNgay = item.getAttribute('data-so-ngay');

  document.getElementById('badge-ma-bn').textContent = maHoSo;
  document.getElementById('input-ma-tiep-nhan').value = maTiepNhan;
  document.getElementById('input-ma-giuong').value = maGiuong;
  document.getElementById('input-ma-bn').value = maHoSo;
  document.getElementById('input-ho-ten').value = hoTen;
  document.getElementById('input-ngay-sinh').value = ngaySinh;
  document.getElementById('input-gioi-tinh').value = gioiTinh;
  document.getElementById('tv-khoa').textContent = tenKhoa;
  document.getElementById('tv-buong-giuong').textContent = tenPhong + ' · ' + maGiuongHt;
  document.getElementById('tv-ngay-vao').textContent = ngayVao;
  document.getElementById('tv-so-ngay').textContent = soNgay + ' ngày';
  document.getElementById('tv-bac-si').textContent = bacSi;
  document.querySelector('textarea[name="chan_doan_cuoi"]').value = chanDoan;
  document.getElementById('bed-release-code').textContent = maGiuongHt;
  document.getElementById('bed-release-meta').textContent = tenPhong + ' · ' + tenKhoa;
  document.getElementById('warn-ten-bn').textContent = hoTen;
  document.getElementById('warn-ma-giuong').textContent = maGiuongHt;
}

function applyFilters() {
  var khoaEl = document.getElementById('filter-khoa');
  var searchEl = document.getElementById('search-input');

  var khoaFilter = khoaEl ? (khoaEl.value || '').trim() : '';
  var keyword = normalizeText(searchEl ? searchEl.value : '');

  var visibleCount = 0;
  var firstVisible = null;

  document.querySelectorAll('#patient-list .patient-item').forEach(function (item) {
    var itemKhoa = (item.getAttribute('data-khoa') || '').trim();
    var searchableText = normalizeText([
      item.getAttribute('data-ho-ten'),
      item.getAttribute('data-ma-ho-so'),
      item.getAttribute('data-ma-giuong-ht'),
      item.getAttribute('data-ten-phong'),
      item.getAttribute('data-ten-khoa'),
      item.textContent
    ].join(' '));

    var matchKhoa = (!khoaFilter || khoaFilter === 'Tất cả khoa' || itemKhoa === khoaFilter);
    var matchSearch = (!keyword || searchableText.indexOf(keyword) !== -1);

    var show = matchKhoa && matchSearch;
    item.style.display = show ? '' : 'none';

    if (show) {
      visibleCount++;
      if (!firstVisible) firstVisible = item;
    }
  });

  var badgeCount = document.getElementById('ds-count');
  if (badgeCount) badgeCount.textContent = visibleCount;

  var emptyMsg = document.getElementById('empty-filter-msg');
  if (emptyMsg) emptyMsg.style.display = (visibleCount === 0) ? '' : 'none';

  var currentSelected = document.querySelector('#patient-list .patient-item.selected');
  if (firstVisible) {
    if (!currentSelected || currentSelected.style.display === 'none') {
      selectPatientItem(firstVisible);
    }
  }
}

document.querySelectorAll('#patient-list .patient-item').forEach(function (item) {
  item.addEventListener('click', function () {
    selectPatientItem(this);
    showToast('Đã chọn: ' + this.getAttribute('data-ho-ten'));
  });
});

var filterKhoaSelect = document.getElementById('filter-khoa');
if (filterKhoaSelect && filterKhoaSelect.tagName === 'SELECT') {
  filterKhoaSelect.addEventListener('change', function () {
    var val = this.value;
    document.querySelectorAll('#sidebar-khoa-list .filter-item').forEach(function (li) {
      li.classList.toggle('active', (li.getAttribute('data-khoa') || '') === val);
    });
    applyFilters();
  });
}

document.querySelectorAll('#sidebar-khoa-list .filter-item:not(.static)').forEach(function (li) {
  li.addEventListener('click', function () {
    document.querySelectorAll('#sidebar-khoa-list .filter-item').forEach(function (item) {
      item.classList.remove('active');
    });
    this.classList.add('active');

    var khoaVal = this.getAttribute('data-khoa') || '';
    var sel = document.getElementById('filter-khoa');
    if (sel && sel.tagName === 'SELECT') {
      sel.value = khoaVal;
    }
    applyFilters();
  });
});

var searchInputEl = document.getElementById('search-input');
if (searchInputEl) {
  searchInputEl.addEventListener('input', applyFilters);
}

var btnLocEl = document.getElementById('btn-loc');
if (btnLocEl) {
  btnLocEl.addEventListener('click', applyFilters);
}

document.querySelectorAll('.radio-opt').forEach(function (opt) {
  opt.addEventListener('click', function () {
    document.querySelectorAll('.radio-opt').forEach(function (o) { o.classList.remove('active'); });
    this.classList.add('active');
    this.querySelector('input[type="radio"]').checked = true;
  });
});

document.getElementById('btn-huy').addEventListener('click', function () {
  if (confirm('Hủy thao tác xuất viện?')) window.location.reload();
});

document.getElementById('btn-xac-nhan').addEventListener('click', function () {
  var maGV = document.getElementById('input-ma-giuong').value;
  var maTN = document.getElementById('input-ma-tiep-nhan').value;
  if (!maGV || !maTN) { alert('Vui lòng chọn bệnh nhân trước!'); return; }
  var hoTen = document.getElementById('input-ho-ten').value;
  if (confirm('Xác nhận xuất viện cho bệnh nhân: ' + hoTen + '?')) {
    document.getElementById('form-xuatvien-submit').submit();
  }
});

document.getElementById('form-xuatvien-submit').addEventListener('submit', function (e) {
  var maGV = document.getElementById('input-ma-giuong').value;
  var maTN = document.getElementById('input-ma-tiep-nhan').value;
  if (!maGV || !maTN) {
    e.preventDefault();
    alert('Vui lòng chọn bệnh nhân trước khi xuất viện!');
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

var flashText = <?php echo json_encode($flash_message, JSON_UNESCAPED_UNICODE); ?>;
if (flashText) {
  showToast(flashText);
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

document.addEventListener('DOMContentLoaded', function() {
    var firstItem = document.querySelector('.patient-item.selected');
    if (firstItem) selectPatientItem(firstItem);
});
</script>

</body>
</html>