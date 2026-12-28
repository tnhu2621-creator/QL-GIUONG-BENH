<?php
/**
 * CẬP NHẬT TRẠNG THÁI GIƯỜNG
 * 🔧 ĐÃ SỬA: Thêm phân quyền — chỉ user có quyền "sua" mới được cập nhật
 * 🔧 ĐÃ SỬA LẦN 2: Lọc giường theo Khoa của tài khoản đăng nhập
 * 🔧 ĐÃ SỬA LẦN 3: Đồng bộ hệ thống xác thực với quanlydanhmuc.php 
 *                 để menu được gọi ra đúng cách
 * 🔧 ĐÃ SỬA LẦN 4: Thêm thanh lọc theo Khoa và Phòng (Cascading Filter)
 * 🔧 ĐÃ SỬA LẦN 5: Chặn cập nhật trạng thái nếu giường đang có bệnh nhân (DANG_DIEU_TRI)
 * 🔧 ĐÃ SỬA LẦN 6: Đồng bộ mã giường hiển thị theo chuẩn TTG{SoPhong}{SoGiuong} giống quanlydanhmuc.php
 * 🔧 ĐÃ SỬA LẦN 7: Thêm lọc theo Trạng thái giường kết hợp đồng thời với Khoa và Phòng
 * 🔧 ĐÃ SỬA LẦN 8: Đọc mã hiển thị tùy chỉnh (BED_DISPLAY_CODE_{id}) từ CAU_HINH khi sửa ở Quản lý danh mục
 */

// ==================== XÁC THỰC & KẾT NỐI CSDL (ĐỒNG BỘ VỚI QUANLYDANHMUC) ====================
require_once __DIR__ . '/../config/auth.php';
yeuCauDangNhap();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

// 🔧 PHÂN QUYỀN (giữ nguyên logic cũ)
require_once __DIR__ . '/../module1/check_quyen.php';
requireQuyenXem();   // chặn nếu không có quyền xem

$ho_ten_nv  = $_SESSION['ho_ten']  ?? 'Khách';
$vai_tro_nv = function_exists('nhanVaiTro') ? nhanVaiTro() : ($_SESSION['vai_tro'] ?? 'Nhân viên');

if (file_exists(__DIR__ . '/../module1/check_quyen_khoa.php')) {
    require_once __DIR__ . '/../module1/check_quyen_khoa.php';
}
$is_admin = function_exists('laAdmin') ? laAdmin() : false;

$ma_giuong = isset($_GET['MaGiuong']) ? intval($_GET['MaGiuong']) : 0;
$error_message = '';

// 🔧 BIẾN QUYỀN
$co_quyen_sua = coQuyen('Cập nhật trạng thái giường', 'sua');

function formatBedCode($so_phong, $so_giuong): string {
    return 'TTG' . trim((string)$so_phong) . trim((string)$so_giuong);
}

function cnLayMapMaHienThiGiuong(PDO $pdo): array {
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

function cnTenGiuongHienThi(int $maGiuong, $soPhong, $soGiuong, array $mapMaHienThi = []): string {
    if (!empty($mapMaHienThi[$maGiuong])) {
        return $mapMaHienThi[$maGiuong];
    }
    return formatBedCode($soPhong, $soGiuong);
}

// ==================== XÁC ĐỊNH KHOA CỦA USER ĐANG ĐĂNG NHẬP ====================
$vai_tro_upper = mb_strtoupper(trim((string)$vai_tro_nv), 'UTF-8');
$is_all_khoa_role = $is_admin || in_array($vai_tro_upper, ['GIAM_DOC', 'GIÁM ĐỐC', 'QUAN_TRI', 'QUẢN TRỊ'], true);

$user_ma_khoa = null;
$user_ten_khoa = '';
$allowed_khoa = [];

if (!$is_all_khoa_role) {
    // 1. Lấy danh sách khoa được phân quyền từ phan_quyen_khoa (nếu có)
    if (!empty($_SESSION['user_id'])) {
        try {
            $st_pk = $pdo->prepare("
                SELECT pk.MaKhoa
                FROM phan_quyen_khoa pk
                JOIN khoa k ON pk.MaKhoa = k.MaKhoa
                WHERE pk.MaTaiKhoan = ? AND k.TrangThai = 'HOAT_DONG'
            ");
            $st_pk->execute([$_SESSION['user_id']]);
            $allowed_khoa = array_map('intval', $st_pk->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            error_log('[capnhatgiuong] Lỗi đọc phan_quyen_khoa: ' . $e->getMessage());
        }
    }

    // 2. Fallback qua hàm hệ thống nếu có
    if (empty($allowed_khoa) && function_exists('getDanhSachKhoaChoPhep')) {
        $ds_cp = getDanhSachKhoaChoPhep();
        if (is_array($ds_cp) && !empty($ds_cp)) {
            $allowed_khoa = array_map('intval', $ds_cp);
        }
    }

    // 3. Fallback MaKhoa từ session hoặc bảng tai_khoan
    if (empty($allowed_khoa)) {
        $user_ma_khoa = isset($_SESSION['ma_khoa']) ? (int)$_SESSION['ma_khoa'] : null;
        if (empty($user_ma_khoa) && !empty($_SESSION['user_id'])) {
            try {
                $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
                $st->execute([$_SESSION['user_id']]);
                $kq = $st->fetchColumn();
                if ($kq !== false && $kq !== null && $kq !== '' && (int)$kq > 0) {
                    $user_ma_khoa = (int)$kq;
                    $_SESSION['ma_khoa'] = $user_ma_khoa;
                }
            } catch (PDOException $e) {
                error_log('[capnhatgiuong] Không lấy được MaKhoa của user: ' . $e->getMessage());
            }
        }
        if ($user_ma_khoa) {
            $allowed_khoa = [$user_ma_khoa];
        }
    } elseif (count($allowed_khoa) === 1) {
        $user_ma_khoa = $allowed_khoa[0];
    }

    if ($user_ma_khoa) {
        try {
            $st = $pdo->prepare("SELECT TenKhoa FROM khoa WHERE MaKhoa = ?");
            $st->execute([$user_ma_khoa]);
            $user_ten_khoa = (string)$st->fetchColumn();
        } catch (PDOException $e) { /* ignore */ }
    }
}

// Danh sách khoa được phép xem
if ($is_admin) {
    // Admin xem tất cả
    $allowed_khoa = [];
} elseif ($user_ma_khoa) {
    // User thường: CHỈ khoa của mình
    $allowed_khoa = [(int)$user_ma_khoa];
} else {
    // Fallback: dùng hàm cũ nếu chưa xác định được ma_khoa
    $allowed_khoa = function_exists('getDanhSachKhoaChoPhep') ? getDanhSachKhoaChoPhep() : [];
}

// ==================== XỬ LÝ POST CẬP NHẬT ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_luu'])) {

    // 🔧 KIỂM TRA QUYỀN SỬA
    if (!$co_quyen_sua) {
        $error_message = "Bạn không có quyền cập nhật trạng thái giường.";
    } else {
        $ma_giuong_post = intval($_POST['MaGiuong'] ?? 0);
        $trang_thai_moi = $_POST['newStatus'] ?? '';

        if ($trang_thai_moi === '' || $ma_giuong_post <= 0) {
            $error_message = "Vui lòng chọn trạng thái mới.";
        } else {
            try {
                $mapMaHienThi = cnLayMapMaHienThiGiuong($pdo);

                // 🔧 Lấy thông tin giường hiện tại + mã hiển thị
                $st_chk = $pdo->prepare("
                    SELECT g.TrangThai, g.SoGiuong, p.SoPhong
                    FROM giuong g
                    JOIN phong p ON g.MaPhong = p.MaPhong
                    WHERE g.MaGiuong = ?
                ");
                $st_chk->execute([$ma_giuong_post]);
                $info_giuong_post = $st_chk->fetch(PDO::FETCH_ASSOC);

                if (!$info_giuong_post) {
                    throw new Exception("Không tìm thấy giường cần cập nhật.");
                }

                $current_status = $info_giuong_post['TrangThai'];
                $ma_hien_thi_post = cnTenGiuongHienThi($ma_giuong_post, $info_giuong_post['SoPhong'], $info_giuong_post['SoGiuong'], $mapMaHienThi);

                // 🔧 KIỂM TRA BẢO MẬT: Trạng thái hiện tại có đang là DANG_DIEU_TRI không?
                if ($current_status === 'DANG_DIEU_TRI') {
                    throw new Exception("Không thể thay đổi trạng thái giường khi đang có bệnh nhân điều trị. Vui lòng làm thủ tục xuất viện trước.");
                }

                // 🔧 Kiểm tra bảo mật: giường phải thuộc khoa được phép
                if (!$is_admin && !empty($allowed_khoa)) {
                    $st = $pdo->prepare("
                        SELECT COUNT(*) FROM giuong g
                        JOIN phong p ON g.MaPhong = p.MaPhong
                        WHERE g.MaGiuong = ? AND p.MaKhoa IN (" . implode(',', array_map('intval', $allowed_khoa)) . ")
                    ");
                    $st->execute([$ma_giuong_post]);
                    if ((int)$st->fetchColumn() === 0) {
                        throw new Exception("Bạn không có quyền cập nhật giường này (không thuộc khoa của bạn).");
                    }
                }

                $pdo->prepare("UPDATE giuong SET TrangThai = ? WHERE MaGiuong = ?")
                    ->execute([$trang_thai_moi, $ma_giuong_post]);

                $_SESSION['flash_message'] = "Đã cập nhật trạng thái giường " . $ma_hien_thi_post . " thành công.";
                header("Location: capnhattrangthaigiuong.php");
                exit;
            } catch (Exception $e) {
                $error_message = $e->getMessage();
            } catch (PDOException $e) {
                $error_message = "Lỗi khi cập nhật: " . $e->getMessage();
            }
        }
    }
}

// ==================== LẤY DỮ LIỆU ====================
$giuong = null;
$tree = [];
$mapMaHienThi = cnLayMapMaHienThiGiuong($pdo);

if ($ma_giuong > 0) {
    $stmt = $pdo->prepare("
        SELECT g.MaGiuong, g.SoGiuong, g.TrangThai, g.ViTri, p.TenPhong, p.SoPhong, k.MaKhoa, k.TenKhoa
        FROM giuong g
        JOIN phong p ON g.MaPhong = p.MaPhong
        JOIN khoa k ON p.MaKhoa = k.MaKhoa
        WHERE g.MaGiuong = ?
    ");
    $stmt->execute([$ma_giuong]);
    $giuong = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$giuong) {
        $_SESSION['flash_error'] = "Không tìm thấy giường với mã #" . $ma_giuong;
        header('Location: capnhattrangthaigiuong.php');
        exit;
    }

    // 🔧 Kiểm tra quyền: giường phải thuộc khoa được phép
    if (!$is_admin && !empty($allowed_khoa) && !in_array((int)$giuong['MaKhoa'], $allowed_khoa)) {
        $_SESSION['flash_error'] = "Bạn không có quyền cập nhật giường thuộc khoa khác.";
        header('Location: capnhattrangthaigiuong.php');
        exit;
    }
} else {
    // 🔧 Áp dụng bộ lọc khoa
    $where_khoa = '';
    if (!$is_admin && !empty($allowed_khoa)) {
        $list = implode(',', array_map('intval', $allowed_khoa));
        $where_khoa = " AND k.MaKhoa IN ($list) ";
    }

    $sql = "SELECT g.MaGiuong, g.SoGiuong, g.TrangThai, g.ViTri,
                   p.MaPhong, p.TenPhong, p.SoPhong,
                   k.MaKhoa, k.TenKhoa
            FROM giuong g
            JOIN phong p ON g.MaPhong = p.MaPhong
            JOIN khoa k ON p.MaKhoa = k.MaKhoa
            WHERE k.TrangThai = 'HOAT_DONG'
            $where_khoa
            ORDER BY k.TenKhoa, p.MaPhong, g.SoGiuong, g.MaGiuong";
    $ds_giuong = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    foreach ($ds_giuong as $g) {
        $mk = $g['MaKhoa'];
        $mp = $g['MaPhong'];

        if (!isset($tree[$mk])) {
            $tree[$mk] = ['MaKhoa' => $mk, 'TenKhoa' => $g['TenKhoa'], 'phong_list' => []];
        }
        if (!isset($tree[$mk]['phong_list'][$mp])) {
            $tree[$mk]['phong_list'][$mp] = [
                'MaPhong' => $mp, 'TenPhong' => $g['TenPhong'],
                'SoPhong' => $g['SoPhong'], 'giuong_list' => []
            ];
        }
        $tree[$mk]['phong_list'][$mp]['giuong_list'][] = [
            'MaGiuong' => $g['MaGiuong'],
            'SoGiuong' => $g['SoGiuong'],
            'TrangThai' => $g['TrangThai'],
            'ViTri' => $g['ViTri']
        ];
    }
}

function getBedStatusClass($tt) {
    $tt = mb_strtolower(trim($tt), 'UTF-8');
    if (strpos($tt, 'trống') !== false || $tt === 'trong') return 'empty';
    if (strpos($tt, 'điều trị') !== false || $tt === 'dang_dieu_tri') return 'occupied';
    if (strpos($tt, 'vệ sinh') !== false || $tt === 've_sinh' || $tt === 'cho_ve_sinh') return 'cleaning';
    if (strpos($tt, 'bảo trì') !== false || $tt === 'bao_tri') return 'maintenance';
    return 'empty';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cập nhật trạng thái giường — Hệ thống Quản lý Giường bệnh</title>
<!-- 🔧 ĐỒNG BỘ THỨ TỰ CSS VỚI QUANLYDANHMUC.PHP -->
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/capnhattrangthaigiuong.css">
<script src="../js/menu-loader.js" defer></script>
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

  <!-- 🔧 Vị trí menu được load từ menu.php thông qua menu-loader.js -->
  <div id="menu-placeholder"></div>

  <div class="content">
    <main class="main" style="width:100%;">

      <?php if (!empty($_SESSION['flash_message'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
      <?php endif; ?>
      <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
      <?php endif; ?>
      <?php if (!empty($error_message)): ?>
        <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
      <?php endif; ?>

      <div class="page-head">
        <div class="page-title">
          Cập nhật trạng thái giường
          <span>
            ·
            <?php if ($is_admin): ?>
              Tất cả khoa
            <?php elseif (!empty($user_ten_khoa)): ?>
              Khoa <?php echo htmlspecialchars($user_ten_khoa); ?>
            <?php else: ?>
              Chỉ hiển thị giường thuộc khoa của bạn
            <?php endif; ?>
          </span>
        </div>
      </div>

      <!-- 🔧 THANH LỌC KHOA, PHÒNG VÀ TRẠNG THÁI GIƯỜNG -->
      <?php if ($ma_giuong === 0): // Chỉ hiển thị thanh lọc khi ở màn hình danh sách ?>
      <div class="filter-bar" style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; background: #fff; padding: 12px 15px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); align-items: center;">
        <div class="filter-group" style="display: flex; align-items: center; gap: 8px;">
          <label for="filter-khoa" style="font-weight: 600; font-size: 13px; color: #333;">Lọc theo Khoa:</label>
          <select id="filter-khoa" class="form-control" style="padding: 6px 12px; border: 1px solid #ccc; border-radius: 4px; outline: none; min-width: 200px; font-size: 13px;">
            <option value="">-- Tất cả các khoa --</option>
            <?php foreach ($tree as $khoa): ?>
              <option value="<?php echo $khoa['MaKhoa']; ?>"><?php echo htmlspecialchars($khoa['TenKhoa']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group" style="display: flex; align-items: center; gap: 8px;">
          <label for="filter-phong" style="font-weight: 600; font-size: 13px; color: #333;">Lọc theo Phòng:</label>
          <select id="filter-phong" class="form-control" style="padding: 6px 12px; border: 1px solid #ccc; border-radius: 4px; outline: none; min-width: 200px; font-size: 13px;" disabled>
            <option value="">-- Chọn Khoa trước --</option>
          </select>
        </div>

        <div class="filter-group" style="display: flex; align-items: center; gap: 8px;">
          <label for="filter-trang-thai" style="font-weight: 600; font-size: 13px; color: #333;">Lọc theo Trạng thái:</label>
          <select id="filter-trang-thai" class="form-control" style="padding: 6px 12px; border: 1px solid #ccc; border-radius: 4px; outline: none; min-width: 180px; font-size: 13px;">
            <option value="">-- Tất cả trạng thái --</option>
            <option value="empty">Giường trống</option>
            <option value="occupied">Đang có bệnh nhân</option>
            <option value="cleaning">Đang vệ sinh</option>
            <option value="maintenance">Bảo trì / Hỏng</option>
          </select>
        </div>
        
        <button type="button" id="btn-reset-filter" style="padding: 6px 12px; background: #f0f0f0; border: 1px solid #ccc; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 13px; color: #333; transition: 0.2s;">Hủy lọc</button>
      </div>
      <?php endif; ?>

      <?php if ($ma_giuong > 0 && $giuong): ?>
        <?php 
        // 🔧 KIỂM TRA TRẠNG THÁI ĐỂ VÔ HIỆU HÓA FORM NẾU ĐANG ĐIỀU TRỊ
        $is_dang_dieu_tri = ($giuong['TrangThai'] === 'DANG_DIEU_TRI');
        $ma_giuong_hien_thi = cnTenGiuongHienThi((int)$giuong['MaGiuong'], $giuong['SoPhong'], $giuong['SoGiuong'], $mapMaHienThi);
        ?>
        <div class="modal-overlay">
          <div class="modal">
            <form method="POST" action="capnhattrangthaigiuong.php?MaGiuong=<?php echo $ma_giuong; ?>">
              <input type="hidden" name="MaGiuong" value="<?php echo $ma_giuong; ?>">
              <div class="modal-header">
                <h3>🛏️ Cập nhật giường — <?php echo htmlspecialchars($ma_giuong_hien_thi); ?></h3>
                <a href="capnhattrangthaigiuong.php" class="modal-close">✕</a>
              </div>
              <div class="modal-body">
                <label>Phòng / Khoa</label>
                <input type="text" value="<?php echo htmlspecialchars($giuong['TenPhong'] . ' — ' . $giuong['TenKhoa']); ?>" disabled>

                <label>Trạng thái hiện tại</label>
                <input type="text" value="<?php echo htmlspecialchars($giuong['TrangThai']); ?>" disabled>

                <label>Trạng thái mới <span style="color:#c42b1c;">*</span></label>
                <select name="newStatus" required <?php echo (!$co_quyen_sua || $is_dang_dieu_tri) ? 'disabled' : ''; ?>>
                  <option value="">-- Chọn trạng thái --</option>
                  <option value="TRONG" <?php echo $giuong['TrangThai'] == 'TRONG' ? 'selected' : ''; ?>>Giường trống</option>
                  <option value="DANG_DIEU_TRI" <?php echo $giuong['TrangThai'] == 'DANG_DIEU_TRI' ? 'selected' : ''; ?>>Đang có bệnh nhân</option>
                  <option value="VỆ SINH" <?php echo $giuong['TrangThai'] == 'VỆ SINH' ? 'selected' : ''; ?>>Đang vệ sinh</option>
                  <option value="BAO_TRI" <?php echo $giuong['TrangThai'] == 'BAO_TRI' ? 'selected' : ''; ?>>Bảo trì / Hỏng</option>
                </select>

                <label>Ghi chú (nếu có)</label>
                <textarea name="note" rows="3" placeholder="Nhập lý do thay đổi..." <?php echo (!$co_quyen_sua || $is_dang_dieu_tri) ? 'disabled' : ''; ?>></textarea>

                <?php if (!$co_quyen_sua): ?>
                  <div style="margin-top:12px;padding:10px;background:#fef4e5;border:1px solid #f5d9a5;border-radius:6px;font-size:12px;color:#a86b00;">
                    ⚠️ Bạn chỉ có quyền <strong>xem</strong>. Không thể thay đổi trạng thái giường.
                  </div>
                <?php elseif ($is_dang_dieu_tri): ?>
                  <div style="margin-top:12px;padding:10px;background:#fef4e5;border:1px solid #f5d9a5;border-radius:6px;font-size:12px;color:#a86b00;">
                    ⚠️ Giường đang có bệnh nhân điều trị. Không thể thay đổi trạng thái thủ công. Vui lòng thực hiện <strong>Xuất viện</strong> cho bệnh nhân trước.
                  </div>
                <?php endif; ?>
              </div>
              <div class="modal-footer">
                <a href="capnhattrangthaigiuong.php" class="btn-cancel">Hủy</a>
                <?php if ($co_quyen_sua && !$is_dang_dieu_tri): ?>
                  <button type="submit" name="btn_luu" class="btn-save">💾 Lưu thay đổi</button>
                <?php endif; ?>
              </div>
            </form>
          </div>
        </div>

      <?php else: ?>
        <?php if (empty($tree)): ?>
          <p class="empty-msg">
            <?php if (!$is_admin && empty($user_ma_khoa)): ?>
              ⚠️ Tài khoản của bạn chưa được gán Khoa. Vui lòng liên hệ Admin để cập nhật.
            <?php elseif (!$is_admin): ?>
              Không có giường nào thuộc <strong>Khoa <?php echo htmlspecialchars($user_ten_khoa ?: 'của bạn'); ?></strong>.
            <?php else: ?>
              Không có giường nào trong hệ thống.
            <?php endif; ?>
          </p>
        <?php else: ?>
          <?php foreach ($tree as $khoa): 
              $tong_giuong_khoa = 0;
              foreach ($khoa['phong_list'] as $p) { $tong_giuong_khoa += count($p['giuong_list']); }
          ?>
            <!-- 🔧 THÊM DATA-MAKHOA ĐỂ JS NHẬN DIỆN -->
            <section class="dept-section" data-makhoa="<?php echo $khoa['MaKhoa']; ?>">
              <div class="dept-header">
                <div class="dept-icon">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/>
                  </svg>
                </div>
                <span><?php echo htmlspecialchars($khoa['TenKhoa']); ?></span>
                <span class="dept-count"><?php echo $tong_giuong_khoa; ?> giường · <?php echo count($khoa['phong_list']); ?> phòng</span>
              </div>

              <div class="dept-body">
                <?php foreach ($khoa['phong_list'] as $phong): ?>
                  <!-- 🔧 THÊM DATA-MAPHONG VÀ DATA-MAKHOA ĐỂ JS NHẬN DIỆN -->
                  <div class="room-section" data-maphong="<?php echo $phong['MaPhong']; ?>" data-makhoa="<?php echo $khoa['MaKhoa']; ?>">
                    <div class="room-header">
                      <span class="room-icon">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <rect x="3" y="6" width="18" height="12" rx="1"/><path d="M3 12h18"/>
                        </svg>
                      </span>
                      <span><?php echo htmlspecialchars($phong['TenPhong']); ?></span>
                      <span class="room-count"><?php echo count($phong['giuong_list']); ?> giường</span>
                    </div>

                    <div class="bed-grid">
                      <?php foreach ($phong['giuong_list'] as $g): 
                          $status_class = getBedStatusClass($g['TrangThai']);
                          $bed_code = cnTenGiuongHienThi((int)$g['MaGiuong'], $phong['SoPhong'], $g['SoGiuong'], $mapMaHienThi);
                      ?>
                        <a href="capnhattrangthaigiuong.php?MaGiuong=<?php echo $g['MaGiuong']; ?>" 
                           class="bed-item <?php echo $status_class; ?>"
                           data-status="<?php echo htmlspecialchars($status_class); ?>">
                          <div class="bed-item-head">
                            <span class="bed-item-code"><?php echo htmlspecialchars($bed_code); ?></span>
                            <span class="bed-item-dot"></span>
                          </div>
                          <span class="bed-item-status">
                            <?php echo htmlspecialchars($g['TrangThai']); ?>
                          </span>
                        </a>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endif; ?>

    </main>
  </div>

  <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">
      <?php 
      $tong = 0;
      foreach ($tree as $k) {
          foreach ($k['phong_list'] as $p) {
              $tong += count($p['giuong_list']);
          }
      }
      echo "Tổng: $tong giường";
      if (!$is_admin && $user_ten_khoa) {
          echo " · Khoa: " . htmlspecialchars($user_ten_khoa);
      }
      ?>
    </div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<!-- 🔧 SCRIPT XỬ LÝ LỌC KHOA / PHÒNG / TRẠNG THÁI GIƯỜNG -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterKhoa = document.getElementById('filter-khoa');
    const filterPhong = document.getElementById('filter-phong');
    const filterTrangThai = document.getElementById('filter-trang-thai');
    const btnReset = document.getElementById('btn-reset-filter');
    const deptSections = document.querySelectorAll('.dept-section');

    if (!filterKhoa || !filterPhong || !filterTrangThai || !btnReset) return;

    function populatePhongOptions(selectedMaKhoa) {
        if (selectedMaKhoa === '') {
            filterPhong.innerHTML = '<option value="">-- Chọn Khoa trước --</option>';
            filterPhong.value = '';
            filterPhong.disabled = true;
            return;
        }

        const prevPhong = filterPhong.value;
        filterPhong.innerHTML = '<option value="">-- Tất cả các phòng --</option>';
        filterPhong.disabled = false;

        const targetDept = document.querySelector(`.dept-section[data-makhoa="${selectedMaKhoa}"]`);
        if (targetDept) {
            targetDept.querySelectorAll('.room-section').forEach(room => {
                const maPhong = room.getAttribute('data-maphong');
                const tenPhongSpan = room.querySelector('.room-header span:nth-of-type(2)');
                const tenPhong = tenPhongSpan ? tenPhongSpan.innerText : 'Phòng ' + maPhong;
                filterPhong.innerHTML += `<option value="${maPhong}">${tenPhong}</option>`;
            });
        }

        if (prevPhong && filterPhong.querySelector(`option[value="${prevPhong}"]`)) {
            filterPhong.value = prevPhong;
        } else {
            filterPhong.value = '';
        }
    }

    function applyFilters() {
        const selectedMaKhoa = filterKhoa.value;
        const selectedMaPhong = filterPhong.value;
        const selectedStatus = filterTrangThai.value;

        deptSections.forEach(section => {
            const deptMaKhoa = section.getAttribute('data-makhoa');
            const matchKhoa = (selectedMaKhoa === '' || deptMaKhoa === selectedMaKhoa);

            if (!matchKhoa) {
                section.style.display = 'none';
                return;
            }

            let visibleRoomsInDept = 0;
            section.querySelectorAll('.room-section').forEach(room => {
                const roomMaPhong = room.getAttribute('data-maphong');
                const matchPhong = (selectedMaPhong === '' || roomMaPhong === selectedMaPhong);

                if (!matchPhong) {
                    room.style.display = 'none';
                    return;
                }

                let visibleBedsInRoom = 0;
                room.querySelectorAll('.bed-item').forEach(bed => {
                    const bedStatus = bed.getAttribute('data-status') || '';
                    const matchStatus = (selectedStatus === '' || bedStatus === selectedStatus);

                    if (matchStatus) {
                        bed.style.display = '';
                        visibleBedsInRoom++;
                    } else {
                        bed.style.display = 'none';
                    }
                });

                if (visibleBedsInRoom > 0) {
                    room.style.display = '';
                    visibleRoomsInDept++;
                } else {
                    room.style.display = 'none';
                }
            });

            section.style.display = (visibleRoomsInDept > 0) ? '' : 'none';
        });
    }

    filterKhoa.addEventListener('change', function() {
        populatePhongOptions(this.value);
        applyFilters();
    });

    filterPhong.addEventListener('change', function() {
        applyFilters();
    });

    filterTrangThai.addEventListener('change', function() {
        applyFilters();
    });

    btnReset.addEventListener('click', function() {
        filterKhoa.value = '';
        filterPhong.innerHTML = '<option value="">-- Chọn Khoa trước --</option>';
        filterPhong.value = '';
        filterPhong.disabled = true;
        filterTrangThai.value = '';
        applyFilters();
    });
});
</script>

<!-- 🔧 ĐỒNG HỒ THỜI GIAN THỰC (#realtime-clock) -->
<script>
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