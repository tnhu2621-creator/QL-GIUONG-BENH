<?php
require_once __DIR__ . '/../config/auth.php';
yeuCauAdmin();   // chỉ Quản trị viên
require_once __DIR__ . '/../config/database.php';

/* ============================================================
   CẤU HÌNH HỆ THỐNG  ↔  bảng CAU_HINH (MaCauHinh, GiaTri, MoTa)
   ============================================================ */

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Lựa chọn hợp lệ cho 2 ô chọn (khóa = giá trị lưu DB)
const MUI_GIO_DS = [
    'Asia/Ho_Chi_Minh' => '(GMT+7) Bangkok, Hanoi, Jakarta',
    'Asia/Singapore'   => '(GMT+8) Beijing, Singapore',
];
const DINH_DANG_NGAY_DS = [          // giá trị lưu DB => mẫu date() của PHP
    'DD/MM/YYYY' => 'd/m/Y',
    'MM/DD/YYYY' => 'm/d/Y',
    'YYYY-MM-DD' => 'Y-m-d',
];
// Các khóa trang này quản lý + nhãn dùng khi ghi nhật ký
const NHAN_CAU_HINH = [
    'ten_benh_vien'    => 'Tên bệnh viện',
    'ma_benh_vien'     => 'Mã bệnh viện',
    'dia_chi'          => 'Địa chỉ',
    'mui_gio'          => 'Múi giờ',
    'dinh_dang_ngay'   => 'Định dạng ngày',
    'tu_dong_sao_luu'  => 'Tự động sao lưu',
    'ghi_nhat_ky'      => 'Ghi nhật ký truy cập',
    'canh_bao_qua_tai' => 'Cảnh báo quá tải giường',
];
// Giá trị mặc định (khớp dữ liệu mẫu trong file SQL)
const CAU_HINH_MAC_DINH = [
    'ten_benh_vien'    => 'Bệnh viện Đa khoa Tâm Trí Cao Lãnh',
    'ma_benh_vien'     => '',
    'dia_chi'          => 'TP. Cao Lãnh, Đồng Tháp',
    'mui_gio'          => 'Asia/Ho_Chi_Minh',
    'dinh_dang_ngay'   => 'DD/MM/YYYY',
    'tu_dong_sao_luu'  => '1',
    'ghi_nhat_ky'      => '1',
    'canh_bao_qua_tai' => '0',
    'lich_sao_luu'     => 'NGAY',
    'so_ban_giu'       => '30',
    'phien_ban'        => '2.4.1',
];
// "Khôi phục mặc định" chỉ đặt lại các mục dưới đây (KHÔNG xóa tên/mã/địa chỉ bệnh viện)
const KHOA_KHOI_PHUC = ['mui_gio', 'dinh_dang_ngay', 'tu_dong_sao_luu', 'ghi_nhat_ky', 'canh_bao_qua_tai'];

/** Đọc toàn bộ CAU_HINH, khóa nào thiếu thì dùng mặc định. */
function docCauHinh(PDO $pdo): array
{
    $dong = $pdo->query("SELECT MaCauHinh, GiaTri FROM CAU_HINH")->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_merge(CAU_HINH_MAC_DINH, $dong);
}

// Mã chống giả mạo yêu cầu (CSRF)
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Thông báo "lưu rồi chuyển hướng" (tránh gửi lại form khi F5)
$thong_bao = $_SESSION['flash_hethong'] ?? null;
unset($_SESSION['flash_hethong']);
$save_success = ($thong_bao['loai'] ?? '') === 'success' ? $thong_bao['nd'] : '';
$save_error   = ($thong_bao['loai'] ?? '') === 'error'   ? $thong_bao['nd'] : '';
$save_info    = ($thong_bao['loai'] ?? '') === 'info'    ? $thong_bao['nd'] : '';

$cfg = CAU_HINH_MAC_DINH;
$thong_tin_he_thong = ['mysql' => '—', 'db' => '—'];

if (!$ketNoiThanhCong) {
    $save_error = 'Không kết nối được cơ sở dữ liệu. Vui lòng kiểm tra lại cấu hình kết nối.';
    error_log('[hethong] ' . $loiKetNoi);
} else {
    try {
        $cu  = docCauHinh($pdo);
        $cfg = $cu;
        $thong_tin_he_thong['mysql'] = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
        $thong_tin_he_thong['db']    = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();

        // ==================== XỬ LÝ LƯU / KHÔI PHỤC ====================
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
                $save_error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang rồi thử lại.';
            } else {
                $hanh_dong = $_POST['action'] ?? 'save';
                $moi = $cu;

                if ($hanh_dong === 'reset') {
                    foreach (KHOA_KHOI_PHUC as $k) {
                        $moi[$k] = CAU_HINH_MAC_DINH[$k];
                    }
                } else {
                    $moi['ten_benh_vien']   = trim($_POST['ten_benh_vien'] ?? '');
                    $moi['ma_benh_vien']    = trim($_POST['ma_benh_vien'] ?? '');
                    $moi['dia_chi']         = trim($_POST['dia_chi'] ?? '');
                    $moi['mui_gio']         = trim($_POST['mui_gio'] ?? '');
                    $moi['dinh_dang_ngay']  = trim($_POST['dinh_dang_ngay'] ?? '');
                    $moi['tu_dong_sao_luu']  = isset($_POST['tu_dong_sao_luu'])  ? '1' : '0';
                    $moi['ghi_nhat_ky']      = isset($_POST['ghi_nhat_ky'])      ? '1' : '0';
                    $moi['canh_bao_qua_tai'] = isset($_POST['canh_bao_qua_tai']) ? '1' : '0';

                    if ($moi['ten_benh_vien'] === '' || $moi['ma_benh_vien'] === '') {
                        $save_error = 'Vui lòng nhập đầy đủ Tên bệnh viện và Mã bệnh viện.';
                    } elseif (mb_strlen($moi['ten_benh_vien']) > 150) {
                        $save_error = 'Tên bệnh viện tối đa 150 ký tự.';
                    } elseif (!preg_match('/^[A-Za-z0-9._-]{1,30}$/', $moi['ma_benh_vien'])) {
                        $save_error = 'Mã bệnh viện chỉ gồm chữ không dấu, số, dấu gạch ngang/gạch dưới/chấm (tối đa 30 ký tự).';
                    } elseif (mb_strlen($moi['dia_chi']) > 255) {
                        $save_error = 'Địa chỉ tối đa 255 ký tự.';
                    } elseif (!isset(MUI_GIO_DS[$moi['mui_gio']])) {
                        $save_error = 'Múi giờ không hợp lệ.';
                    } elseif (!isset(DINH_DANG_NGAY_DS[$moi['dinh_dang_ngay']])) {
                        $save_error = 'Định dạng ngày tháng không hợp lệ.';
                    }
                }

                if ($save_error !== '') {
                    $cfg = $moi;   // giữ lại những gì người dùng đã nhập
                } else {
                    // Tìm các mục thật sự thay đổi
                    $doi = [];
                    foreach (array_keys(NHAN_CAU_HINH) as $k) {
                        if ($moi[$k] !== $cu[$k]) {
                            $doi[] = $k;
                        }
                    }

                    if (!$doi) {
                        $_SESSION['flash_hethong'] = ['loai' => 'info', 'nd' => 'Không có thay đổi nào để lưu.'];
                        header('Location: hethong.php');
                        exit;
                    }

                    // Sửa lỗi Arrow Function cho PHP < 7.4
                    $nhan = array_map(function($k) { return NHAN_CAU_HINH[$k]; }, $doi);
                    $chi_tiet = ($hanh_dong === 'reset' ? 'Khôi phục mặc định: ' : 'Đã sửa: ') . implode(', ', $nhan);

                    try {
                        $pdo->beginTransaction();
                        // Ghi nhật ký TRƯỚC khi cập nhật để việc "tắt ghi nhật ký" vẫn được ghi lại
                        // (nằm trong cùng giao dịch nên nếu lưu lỗi thì dòng nhật ký cũng bị hủy).
                        ghiNhatKy($pdo, 'SUA', 'Cấu hình hệ thống', 'THANH_CONG', $chi_tiet);

                        $st = $pdo->prepare(
                            "INSERT INTO CAU_HINH (MaCauHinh, GiaTri) VALUES (?, ?)
                             ON DUPLICATE KEY UPDATE GiaTri = ?"
                        );
                        foreach ($doi as $k) {
                            $st->execute([$k, $moi[$k], $moi[$k]]);
                        }
                        $pdo->commit();

                        $_SESSION['flash_hethong'] = [
                            'loai' => 'success',
                            'nd'   => $hanh_dong === 'reset'
                                ? 'Đã khôi phục các cài đặt mặc định (định dạng, thời gian, tùy chọn hệ thống).'
                                : 'Đã lưu cấu hình thành công.',
                        ];
                        header('Location: hethong.php');
                        exit;
                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log('[hethong] ' . $e->getMessage());
                        ghiNhatKy($pdo, 'SUA', 'Cấu hình hệ thống', 'THAT_BAI', 'Lỗi cơ sở dữ liệu khi lưu');
                        $save_error = 'Không lưu được cấu hình do lỗi cơ sở dữ liệu. Vui lòng thử lại.';
                        $cfg = $moi;
                    }
                }
            }
        }
    } catch (PDOException $e) {
        error_log('[hethong] ' . $e->getMessage());
        $save_error = 'Không đọc được bảng CAU_HINH. Hãy kiểm tra đã import đúng file SQL chưa.';
    }
}

// Áp dụng múi giờ và định dạng ngày đã cấu hình cho trang này
if (isset(MUI_GIO_DS[$cfg['mui_gio']])) {
    date_default_timezone_set($cfg['mui_gio']);
}
$mau_ngay = DINH_DANG_NGAY_DS[$cfg['dinh_dang_ngay']] ?? 'd/m/Y';

// Mô tả lịch sao lưu hiện tại (cấu hình ở trang Sao lưu & Phục hồi)
$lich_sao_luu_nhan = [
    'NGAY' => 'mỗi ngày', '12GIO' => 'mỗi 12 giờ', 'TUAN' => 'mỗi tuần', 'KHONG' => 'chưa đặt lịch',
][$cfg['lich_sao_luu']] ?? 'theo lịch đã cấu hình';

$ho_ten_nv  = $_SESSION['ho_ten'] ?? 'Khách';
$vai_tro_nv = nhanVaiTro();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hệ thống — Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<!-- CSS riêng cho menu -->
<link rel="stylesheet" href="../css/menu.css">
<!-- Script tự động chèn menu -->
<script src="../js/menu-loader.js" defer></script>
</head>
<body>

<div class="window">

  <!-- ============ TITLE BAR ============ -->
  <header class="titlebar">
    <div class="tb-left">
      <div class="app-icon">H</div>
      <span class="app-title">Hệ thống Quản lý Giường bệnh</span>
      <span class="app-sub">— <?php echo h($cfg['ten_benh_vien']); ?></span>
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

  <!-- ============ MENU NGANG (được chèn tự động) ============ -->
  <div id="menu-placeholder"></div>

  <!-- ============ TOOLBAR ============ -->
  <div class="toolbar">
    <button type="submit" form="form-cauhinh" class="tbtn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
      Lưu cấu hình
    </button>
    <button type="submit" form="form-macdinh" class="tbtn" onclick="return confirm('Khôi phục về mặc định các mục: Múi giờ, Định dạng ngày và 3 tùy chọn hệ thống?\n(Tên, mã, địa chỉ bệnh viện được giữ nguyên.)');">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Khôi phục mặc định
    </button>
    <div class="tsep"></div>
    <button type="button" class="tbtn" id="btn-phienban">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      Thông tin phiên bản
    </button>
  </div>

  <!-- ============ NỘI DUNG ============ -->
  <div class="content">

    <!-- SIDEBAR MENU HỆ THỐNG -->
    <aside class="sidebar">
      <div class="side-title">Cài đặt hệ thống</div>
      <ul class="tree">
        <li class="active">Cấu hình chung</li>
        <li><a href="phanquyennguoidung.php">Phân quyền người dùng</a></li>
        <li><a href="nhatkytruycap.php">Nhật ký truy cập</a></li>
        <li><a href="saoluuphuchoi.php">Sao lưu &amp; Phục hồi</a></li>
      </ul>
    </aside>

    <!-- MAIN PANEL -->
    <main class="main">
      <div class="page-head">
        <div class="page-title">Cấu hình chung <span>· Hệ thống</span></div>
      </div>

      <?php if (!empty($save_success)): ?>
        <div class="alert-success" style="color:#0b6a0b;background:#e3f4e3;border:1px solid #c8e6c8;border-radius:6px;padding:10px 14px;font-size:13px;margin-bottom:16px;">
          <?php echo h($save_success); ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($save_info)): ?>
        <div class="alert-info" style="color:#0b4f8a;background:#e6f1fb;border:1px solid #c5ddf3;border-radius:6px;padding:10px 14px;font-size:13px;margin-bottom:16px;">
          <?php echo h($save_info); ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($save_error)): ?>
        <div class="alert-error" style="color:#a8231a;background:#fde7e5;border:1px solid #f5d5d2;border-radius:6px;padding:10px 14px;font-size:13px;margin-bottom:16px;">
          <?php echo h($save_error); ?>
        </div>
      <?php endif; ?>

      <form class="config-form" id="form-cauhinh" method="POST" action="hethong.php" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
        <input type="hidden" name="action" value="save">

        <!-- SECTION 1: Thông tin chung -->
        <div class="form-section">
          <h3 class="section-title">Thông tin chung</h3>
          <div class="form-row">
            <div class="form-group">
              <label>Tên bệnh viện</label>
              <input type="text" name="ten_benh_vien" maxlength="150" required value="<?php echo h($cfg['ten_benh_vien']); ?>">
            </div>
            <div class="form-group">
              <label>Mã bệnh viện (BYT)</label>
              <input type="text" name="ma_benh_vien" maxlength="30" required placeholder="VD: BV-DK-TT-001" value="<?php echo h($cfg['ma_benh_vien']); ?>">
            </div>
          </div>
          <div class="form-group">
            <label>Địa chỉ</label>
            <input type="text" name="dia_chi" maxlength="255" value="<?php echo h($cfg['dia_chi']); ?>">
          </div>
        </div>

        <!-- SECTION 2: Định dạng & Thời gian -->
        <div class="form-section">
          <h3 class="section-title">Định dạng &amp; Thời gian</h3>
          <div class="form-row">
            <div class="form-group">
              <label>Múi giờ</label>
              <select name="mui_gio">
                <?php foreach (MUI_GIO_DS as $gia_tri => $nhan): ?>
                <option value="<?php echo h($gia_tri); ?>" <?php echo $cfg['mui_gio'] === $gia_tri ? 'selected' : ''; ?>><?php echo h($nhan); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Định dạng ngày tháng</label>
              <select name="dinh_dang_ngay">
                <?php foreach (DINH_DANG_NGAY_DS as $gia_tri => $mau): ?>
                <option value="<?php echo h($gia_tri); ?>" <?php echo $cfg['dinh_dang_ngay'] === $gia_tri ? 'selected' : ''; ?>><?php echo h($gia_tri); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <!-- SECTION 3: Tùy chọn hệ thống -->
        <div class="form-section">
          <h3 class="section-title">Tùy chọn hệ thống</h3>

          <div class="toggle-row">
            <div class="toggle-label">
              <span class="toggle-title">Tự động sao lưu dữ liệu</span>
              <span class="toggle-desc">Sao lưu tự động theo lịch đặt trong mục Sao lưu &amp; Phục hồi (hiện tại: <?php echo h($lich_sao_luu_nhan); ?>)</span>
            </div>
            <label class="switch">
              <input type="checkbox" name="tu_dong_sao_luu" <?php echo $cfg['tu_dong_sao_luu'] === '1' ? 'checked' : ''; ?>>
              <span class="slider"></span>
            </label>
          </div>

          <div class="toggle-row">
            <div class="toggle-label">
              <span class="toggle-title">Ghi nhật ký truy cập</span>
              <span class="toggle-desc">Lưu lại lịch sử đăng nhập và thao tác của người dùng</span>
            </div>
            <label class="switch">
              <input type="checkbox" name="ghi_nhat_ky" <?php echo $cfg['ghi_nhat_ky'] === '1' ? 'checked' : ''; ?>>
              <span class="slider"></span>
            </label>
          </div>

          <div class="toggle-row">
            <div class="toggle-label">
              <span class="toggle-title">Cảnh báo quá tải giường</span>
              <span class="toggle-desc">Hiển thị cảnh báo khi số giường trống xuống dưới 10%</span>
            </div>
            <label class="switch">
              <input type="checkbox" name="canh_bao_qua_tai" <?php echo $cfg['canh_bao_qua_tai'] === '1' ? 'checked' : ''; ?>>
              <span class="slider"></span>
            </label>
          </div>
        </div>

        <!-- Nút hành động -->
        <div class="form-actions">
          <button type="reset" class="btn btn-secondary">Hủy bỏ</button>
          <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        </div>

      </form>

      <!-- Form ẩn cho nút "Khôi phục mặc định" trên thanh công cụ -->
      <form id="form-macdinh" method="POST" action="hethong.php" style="display:none">
        <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
        <input type="hidden" name="action" value="reset">
      </form>
    </main>
  </div>

  <!-- ============ STATUS BAR ============ -->
  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Chế độ quản trị viên</div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo h($ho_ten_nv); ?> — <?php echo h($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock" data-date-format="<?php echo h($cfg['dinh_dang_ngay']); ?>"><?php echo date($mau_ngay . ' H:i:s'); ?></div>
  </footer>

</div>


<!-- HỘP THOẠI THÔNG TIN PHIÊN BẢN -->
<dialog id="dlg-phienban" style="border:1px solid #d0d7e2;border-radius:10px;padding:0;min-width:340px;box-shadow:0 8px 30px rgba(0,0,0,.18)">
  <div style="padding:18px 22px;font-family:'Segoe UI',Arial,sans-serif;font-size:13.5px;color:#1a202c">
    <div style="font-size:16px;font-weight:700;margin-bottom:12px;color:#005a9e">Thông tin phiên bản</div>
    <table style="border-collapse:collapse;width:100%">
      <tr><td style="padding:4px 14px 4px 0;color:#667">Hệ thống</td><td><strong><?php echo h($cfg['phien_ban']); ?></strong></td></tr>
      <tr><td style="padding:4px 14px 4px 0;color:#667">Bệnh viện</td><td><?php echo h($cfg['ten_benh_vien']); ?></td></tr>
      <tr><td style="padding:4px 14px 4px 0;color:#667">PHP</td><td><?php echo h(PHP_VERSION); ?></td></tr>
      <tr><td style="padding:4px 14px 4px 0;color:#667">MySQL / MariaDB</td><td><?php echo h($thong_tin_he_thong['mysql']); ?></td></tr>
      <tr><td style="padding:4px 14px 4px 0;color:#667">Cơ sở dữ liệu</td><td><?php echo h($thong_tin_he_thong['db']); ?></td></tr>
      <tr><td style="padding:4px 14px 4px 0;color:#667">Múi giờ</td><td><?php echo h(date_default_timezone_get()); ?></td></tr>
    </table>
    <div style="text-align:right;margin-top:16px">
      <button type="button" class="btn btn-primary" id="btn-dong-phienban">Đóng</button>
    </div>
  </div>
</dialog>

<script>
(function () {
  var dlg = document.getElementById('dlg-phienban');
  document.getElementById('btn-phienban').addEventListener('click', function () { dlg.showModal(); });
  document.getElementById('btn-dong-phienban').addEventListener('click', function () { dlg.close(); });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();

// 🔧 ĐỒNG HỒ THỜI GIAN THỰC (#realtime-clock)
(function () {
  const clockEl = document.getElementById('realtime-clock');
  if (!clockEl) return;

  const dateFormat = clockEl.dataset.dateFormat || 'DD/MM/YYYY';

  function pad2(n) {
    return String(n).padStart(2, '0');
  }

  function formatDateByConfig(now, fmt) {
    const day = pad2(now.getDate());
    const month = pad2(now.getMonth() + 1);
    const year = now.getFullYear();

    if (fmt === 'MM/DD/YYYY') return `${month}/${day}/${year}`;
    if (fmt === 'YYYY-MM-DD') return `${year}-${month}-${day}`;
    return `${day}/${month}/${year}`;
  }

  function updateClock() {
    const now = new Date();
    const datePart = formatDateByConfig(now, dateFormat);
    const hours = pad2(now.getHours());
    const minutes = pad2(now.getMinutes());
    const seconds = pad2(now.getSeconds());

    clockEl.textContent = `${datePart} ${hours}:${minutes}:${seconds}`;
  }

  updateClock();
  setInterval(updateClock, 1000);
})();
</script>

</body>
</html>