<?php
/**
 * CẬP NHẬT TRẠNG THÁI GIƯỜNG
 * 🔧 ĐÃ SỬA: Thêm phân quyền — chỉ user có quyền "sua" mới được cập nhật
 * 🔧 ĐÃ SỬA LẦN 2: Lọc giường theo Khoa của tài khoản đăng nhập
 * 🔧 ĐÃ SỬA LẦN 3: Đồng bộ hệ thống xác thực với quanlydanhmuc.php 
 *                 để menu được gọi ra đúng cách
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

// ==================== XÁC ĐỊNH KHOA CỦA USER ĐANG ĐĂNG NHẬP ====================
$user_ma_khoa = null;
$user_ten_khoa = '';

if (!$is_admin) {
    // 1. Ưu tiên lấy từ session
    $user_ma_khoa = isset($_SESSION['ma_khoa']) ? (int)$_SESSION['ma_khoa'] : null;

    // 2. Nếu chưa có, truy vấn từ bảng tai_khoan
    if (empty($user_ma_khoa) && !empty($_SESSION['user_id'])) {
        try {
            $st = $pdo->prepare("SELECT MaKhoa FROM tai_khoan WHERE MaTaiKhoan = ?");
            $st->execute([$_SESSION['user_id']]);
            $kq = $st->fetchColumn();
            if ($kq !== false && $kq !== null && $kq !== '') {
                $user_ma_khoa = (int)$kq;
                $_SESSION['ma_khoa'] = $user_ma_khoa; // cache lại session
            }
        } catch (PDOException $e) {
            error_log('[capnhatgiuong] Không lấy được MaKhoa của user: ' . $e->getMessage());
        }
    }

    // 3. Lấy tên khoa để hiển thị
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

                $_SESSION['flash_message'] = "Đã cập nhật trạng thái giường G" . $ma_giuong_post . " thành công.";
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

if ($ma_giuong > 0) {
    $stmt = $pdo->prepare("
        SELECT g.MaGiuong, g.TrangThai, g.ViTri, p.TenPhong, k.MaKhoa, k.TenKhoa
        FROM giuong g
        JOIN phong p ON g.MaPhong = p.MaPhong
        JOIN khoa k ON p.MaKhoa = k.MaKhoa
        WHERE g.MaGiuong = ?
    ");
    $stmt->execute([$ma_giuong]);
    $giuong = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$giuong) {
        $_SESSION['flash_error'] = "Không tìm thấy giường với mã G" . $ma_giuong;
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

    $sql = "SELECT g.MaGiuong, g.TrangThai, g.ViTri,
                   p.MaPhong, p.TenPhong, p.SoPhong,
                   k.MaKhoa, k.TenKhoa
            FROM giuong g
            JOIN phong p ON g.MaPhong = p.MaPhong
            JOIN khoa k ON p.MaKhoa = k.MaKhoa
            WHERE k.TrangThai = 'HOAT_DONG'
            $where_khoa
            ORDER BY k.TenKhoa, p.MaPhong, g.MaGiuong";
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
            'MaGiuong' => $g['MaGiuong'], 'TrangThai' => $g['TrangThai'], 'ViTri' => $g['ViTri']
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

      <?php if ($ma_giuong > 0 && $giuong): ?>
        <div class="modal-overlay">
          <div class="modal">
            <form method="POST" action="capnhattrangthaigiuong.php?MaGiuong=<?php echo $ma_giuong; ?>">
              <input type="hidden" name="MaGiuong" value="<?php echo $ma_giuong; ?>">
              <div class="modal-header">
                <h3>🛏️ Cập nhật giường — G<?php echo htmlspecialchars($giuong['MaGiuong']); ?></h3>
                <a href="capnhattrangthaigiuong.php" class="modal-close">✕</a>
              </div>
              <div class="modal-body">
                <label>Phòng / Khoa</label>
                <input type="text" value="<?php echo htmlspecialchars($giuong['TenPhong'] . ' — ' . $giuong['TenKhoa']); ?>" disabled>

                <label>Trạng thái hiện tại</label>
                <input type="text" value="<?php echo htmlspecialchars($giuong['TrangThai']); ?>" disabled>

                <label>Trạng thái mới <span style="color:#c42b1c;">*</span></label>
                <select name="newStatus" required <?php echo !$co_quyen_sua ? 'disabled' : ''; ?>>
                  <option value="">-- Chọn trạng thái --</option>
                  <option value="TRONG" <?php echo $giuong['TrangThai'] == 'TRONG' ? 'selected' : ''; ?>>Giường trống</option>
                  <option value="DANG_DIEU_TRI" <?php echo $giuong['TrangThai'] == 'DANG_DIEU_TRI' ? 'selected' : ''; ?>>Đang có bệnh nhân</option>
                  <option value="VỆ SINH" <?php echo $giuong['TrangThai'] == 'VỆ SINH' ? 'selected' : ''; ?>>Đang vệ sinh</option>
                  <option value="BAO_TRI" <?php echo $giuong['TrangThai'] == 'BAO_TRI' ? 'selected' : ''; ?>>Bảo trì / Hỏng</option>
                </select>

                <label>Ghi chú (nếu có)</label>
                <textarea name="note" rows="3" placeholder="Nhập lý do thay đổi..." <?php echo !$co_quyen_sua ? 'disabled' : ''; ?>></textarea>

                <?php if (!$co_quyen_sua): ?>
                  <div style="margin-top:12px;padding:10px;background:#fef4e5;border:1px solid #f5d9a5;border-radius:6px;font-size:12px;color:#a86b00;">
                    ⚠️ Bạn chỉ có quyền <strong>xem</strong>. Không thể thay đổi trạng thái giường.
                  </div>
                <?php endif; ?>
              </div>
              <div class="modal-footer">
                <a href="capnhattrangthaigiuong.php" class="btn-cancel">Hủy</a>
                <?php if ($co_quyen_sua): ?>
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
            <section class="dept-section">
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
                  <div class="room-section">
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
                      ?>
                        <a href="capnhattrangthaigiuong.php?MaGiuong=<?php echo $g['MaGiuong']; ?>" 
                           class="bed-item <?php echo $status_class; ?>">
                          <div class="bed-item-head">
                            <span class="bed-item-code">G<?php echo htmlspecialchars($g['MaGiuong']); ?></span>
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
    <div class="sb-item"><?php echo date('d/m/Y H:i'); ?></div>
  </footer>
</div>

</body>
</html>