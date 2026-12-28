<?php
/**
 * BÁO CÁO CÔNG SUẤT SỬ DỤNG GIƯỜNG
 * 🔧 SỬA: Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 *        (đồng bộ với trang Cấu hình hệ thống)
 * 🔧 SỬA LẦN 2: Chỉnh font chữ xuất Excel và PDF thành Times New Roman
 */
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';
require_once __DIR__ . '/../module1/check_quyen.php';
requireQuyenXem();

if (!isset($_SESSION['user_id'])) {
    header('Location: /web/module1/dangnhap.php');
    exit;
}

$ho_ten_nv  = $_SESSION['ho_ten']  ?? 'Khách';
$vai_tro_nv = $_SESSION['vai_tro'] ?? 'Nhân viên';
$co_quyen_xuat = coQuyen('Báo cáo thống kê', 'xuat_bao_cao');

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

// ==================== ĐỌC THAM SỐ LỌC ====================
$filter_khoa = isset($_GET['MaKhoa']) ? intval($_GET['MaKhoa']) : 0;
$period      = $_GET['period'] ?? 'week';
$metric      = $_GET['metric'] ?? 'cong_suat';
$quick       = $_GET['quick']  ?? '';

$CA_PERIOD = ['day', 'week', 'month', 'quarter', 'year'];
$CA_METRIC = ['cong_suat', 'luot_su_dung', 'ngay_nam'];
if (!in_array($period, $CA_PERIOD, true)) $period = 'week';
if (!in_array($metric, $CA_METRIC, true)) $metric = 'cong_suat';

// ==================== XỬ LÝ NGÀY ====================
$today = new DateTime();

if ($quick !== '') {
    switch ($quick) {
        case 'tuan_nay':
            $from_dt = clone $today; $from_dt->modify('monday this week');
            $to_dt   = clone $from_dt; $to_dt->modify('sunday this week');
            break;
        case 'tuan_truoc':
            $from_dt = clone $today; $from_dt->modify('monday last week');
            $to_dt   = clone $from_dt; $to_dt->modify('sunday this week');
            break;
        case 'thang_nay':
            $from_dt = new DateTime(date('Y-m-01'));
            $to_dt   = new DateTime(date('Y-m-t'));
            break;
        case 'thang_truoc':
            $from_dt = new DateTime(date('Y-m-01', strtotime('first day of last month')));
            $to_dt   = new DateTime(date('Y-m-t',  strtotime('last day of last month')));
            break;
        case 'quy_nay':
            $q = (int)ceil((int)date('n') / 3);
            $from_dt = new DateTime(date('Y') . '-' . str_pad(($q - 1) * 3 + 1, 2, '0', STR_PAD_LEFT) . '-01');
            $to_dt   = clone $from_dt; $to_dt->modify('+2 months')->modify('last day of this month');
            break;
        case 'nam_nay':
            $from_dt = new DateTime(date('Y') . '-01-01');
            $to_dt   = new DateTime(date('Y') . '-12-31');
            break;
        default:
            $from_dt = clone $today; $from_dt->modify('-7 days');
            $to_dt = clone $today;
    }
    $period = ($quick === 'nam_nay') ? 'year' :
              (($quick === 'quy_nay') ? 'quarter' :
              ((strpos($quick, 'thang') === 0) ? 'month' :
              ((strpos($quick, 'tuan')  === 0) ? 'week'  : 'day')));
}
elseif (isset($_GET['from']) || isset($_GET['to'])) {
    try {
        $from_dt = new DateTime($_GET['from'] ?? date('Y-m-d', strtotime('-7 days')));
        $to_dt   = new DateTime($_GET['to']   ?? date('Y-m-d'));
    } catch (Exception $e) {
        $from_dt = new DateTime('-7 days');
        $to_dt   = new DateTime();
    }
    if ($to_dt < $from_dt) $to_dt = clone $from_dt;
}
else {
    switch ($period) {
        case 'day':    $from_dt = clone $today; $to_dt = clone $today; break;
        case 'week':
            $from_dt = clone $today; $from_dt->modify('monday this week');
            $to_dt   = clone $from_dt; $to_dt->modify('sunday this week');
            break;
        case 'month':  $from_dt = new DateTime(date('Y-m-01')); $to_dt = new DateTime(date('Y-m-t')); break;
        case 'quarter':
            $q = (int)ceil((int)date('n') / 3);
            $from_dt = new DateTime(date('Y') . '-' . str_pad(($q - 1) * 3 + 1, 2, '0', STR_PAD_LEFT) . '-01');
            $to_dt   = clone $from_dt; $to_dt->modify('+2 months')->modify('last day of this month');
            break;
        case 'year':
        default:
            $from_dt = new DateTime(date('Y') . '-01-01');
            $to_dt   = new DateTime(date('Y') . '-12-31');
            break;
    }
}
$from_date = $from_dt->format('Y-m-d');
$to_date   = $to_dt->format('Y-m-d');

// ==================== LẤY DỮ LIỆU ====================
try {
    $ds_khoa = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY TenKhoa")->fetchAll(PDO::FETCH_ASSOC);

    $ten_khoa_hien_tai = 'Tất cả khoa';
    if ($filter_khoa > 0) {
        foreach ($ds_khoa as $k) {
            if ($k['MaKhoa'] == $filter_khoa) { $ten_khoa_hien_tai = $k['TenKhoa']; break; }
        }
    }

    $stats_all = [];
    $stats_by_khoa = [];
    $total_beds_all = 0; $total_used_all = 0;
    $total_turns_all = 0; $total_days_all = 0;

    foreach ($ds_khoa as $khoa) {
        $ma_khoa = $khoa['MaKhoa'];

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM giuong g JOIN phong p ON g.MaPhong = p.MaPhong WHERE p.MaKhoa = ?");
        $stmt->execute([$ma_khoa]); $tong_giuong = intval($stmt->fetchColumn());

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM giuong g JOIN phong p ON g.MaPhong = p.MaPhong WHERE p.MaKhoa = ? AND g.TrangThai = 'DANG_DIEU_TRI'");
        $stmt->execute([$ma_khoa]); $dang_su_dung = intval($stmt->fetchColumn());

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND DATE(NgayGioTiepNhan) BETWEEN ? AND ?");
        $stmt->execute([$ma_khoa, $from_date, $to_date]); $luot_su_dung = intval($stmt->fetchColumn());

        $stmt = $pdo->prepare("SELECT SUM(DATEDIFF(IFNULL(NgayRa, CURDATE()), NgayGioTiepNhan)) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND DATE(NgayGioTiepNhan) BETWEEN ? AND ?");
        $stmt->execute([$ma_khoa, $from_date, $to_date]); $tong_ngay = intval($stmt->fetchColumn());

        $cong_suat = $tong_giuong > 0 ? round(($dang_su_dung / $tong_giuong) * 100, 1) : 0;
        $ngay_nam_tb = $luot_su_dung > 0 ? round($tong_ngay / $luot_su_dung, 1) : 0;
        $luan_chuyen = $tong_giuong > 0 ? round($luot_su_dung / $tong_giuong, 1) : 0;

        if ($cong_suat >= 90) $xep_loai = ['excellent', 'Xuất sắc'];
        elseif ($cong_suat >= 75) $xep_loai = ['good', 'Tốt'];
        elseif ($cong_suat >= 60) $xep_loai = ['normal', 'Trung bình'];
        else $xep_loai = ['low', 'Thấp'];

        $row = [
            'MaKhoa' => $ma_khoa, 'TenKhoa' => $khoa['TenKhoa'],
            'TongGiuong' => $tong_giuong, 'DangSuDung' => $dang_su_dung,
            'CongSuat' => $cong_suat, 'LuotSuDung' => $luot_su_dung,
            'NgayNamTB' => $ngay_nam_tb, 'LuanChuyen' => $luan_chuyen,
            'XepLoai' => $xep_loai
        ];

        $stats_all[$ma_khoa] = $row;

        if ($filter_khoa == 0 || $ma_khoa == $filter_khoa) {
            $stats_by_khoa[] = $row;
            $total_beds_all  += $tong_giuong;
            $total_used_all  += $dang_su_dung;
            $total_turns_all += $luot_su_dung;
            $total_days_all  += $tong_ngay;
        }
    }

    $cong_suat_tb = $total_beds_all > 0 ? round(($total_used_all / $total_beds_all) * 100, 1) : 0;
    $ngay_nam_tb_all = $total_turns_all > 0 ? round($total_days_all / $total_turns_all, 1) : 0;
    $luan_chuyen_all = $total_beds_all > 0 ? round($total_turns_all / $total_beds_all, 1) : 0;

    usort($stats_by_khoa, function($a, $b) { return $b['CongSuat'] <=> $a['CongSuat']; });

    // Biểu đồ
    $chart_data = [];
    $current = clone $from_dt;
    $so_ngay = $from_dt->diff($to_dt)->days + 1;
    $step = $so_ngay > 60 ? 7 : 1;

    while ($current <= $to_dt) {
        $start_loop = clone $current;
        $end_loop = clone $current;
        $end_loop->modify('+' . ($step - 1) . ' days');
        if ($end_loop > $to_dt) $end_loop = clone $to_dt;

        $s = $start_loop->format('Y-m-d');
        $e = $end_loop->format('Y-m-d');

        $sql_occ = "SELECT AVG(cnt) FROM (
                        SELECT DATE(NgayGioTiepNhan) AS d, COUNT(*) AS cnt
                        FROM tiep_nhan_noi_tru
                        WHERE DATE(NgayGioTiepNhan) BETWEEN ? AND ?
                        AND TrangThai IN ('DANG_DIEU_TRI','DA_XUAT_VIEN')";
        if ($filter_khoa > 0) $sql_occ .= " AND MaKhoa = " . intval($filter_khoa);
        $sql_occ .= " GROUP BY DATE(NgayGioTiepNhan)) AS t";
        $stmt = $pdo->prepare($sql_occ);
        $stmt->execute([$s, $e]);
        $used_avg = floatval($stmt->fetchColumn());
        $occ = $total_beds_all > 0 ? round(($used_avg / $total_beds_all) * 100, 1) : 0;
        if ($occ > 100) $occ = 100;

        $sql_turns = "SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE DATE(NgayGioTiepNhan) BETWEEN ? AND ?";
        if ($filter_khoa > 0) $sql_turns .= " AND MaKhoa = " . intval($filter_khoa);
        $stmt = $pdo->prepare($sql_turns);
        $stmt->execute([$s, $e]);
        $turns = intval($stmt->fetchColumn());

        $sql_days = "SELECT AVG(DATEDIFF(IFNULL(NgayRa, CURDATE()), NgayGioTiepNhan))
                     FROM tiep_nhan_noi_tru WHERE DATE(NgayGioTiepNhan) BETWEEN ? AND ?";
        if ($filter_khoa > 0) $sql_days .= " AND MaKhoa = " . intval($filter_khoa);
        $stmt = $pdo->prepare($sql_days);
        $stmt->execute([$s, $e]);
        $avg_days = round(floatval($stmt->fetchColumn()), 1);

        if ($metric === 'luot_su_dung') {
            $value = $turns; $display_value = $turns;
        } elseif ($metric === 'ngay_nam') {
            $value = $avg_days; $display_value = number_format($avg_days, 1, ',', '.');
        } else {
            $value = $occ; $display_value = number_format($occ, 0);
        }

        $chart_data[] = [
            'date' => $s, 'date_end' => $e,
            'display' => $step > 1
                ? $start_loop->format('d/m') . ' - ' . $end_loop->format('d/m')
                : $start_loop->format('d/m'),
            'weekday' => ['T2','T3','T4','T5','T6','T7','CN'][(int)$start_loop->format('N') - 1],
            'value' => $value, 'display_value' => $display_value,
            'is_weekend' => in_array($start_loop->format('N'), [6, 7]),
            'is_today' => ($s <= date('Y-m-d') && date('Y-m-d') <= $e),
            'turns' => $turns, 'avg_days' => $avg_days, 'occupancy' => $occ
        ];

        $current->modify('+' . $step . ' days');
    }

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

function getIconClass($cong_suat) {
    if ($cong_suat >= 90) return 'excellent';
    if ($cong_suat >= 75) return 'good';
    if ($cong_suat >= 60) return 'normal';
    return 'low';
}

$period_label_map = [
    'day' => 'Theo ngày', 'week' => 'Theo tuần', 'month' => 'Theo tháng',
    'quarter' => 'Theo quý', 'year' => 'Theo năm'
];
$metric_label_map = [
    'cong_suat' => 'Công suất sử dụng (%)',
    'luot_su_dung' => 'Số lượt sử dụng (lượt/ngày)',
    'ngay_nam' => 'Ngày nằm trung bình (ngày)'
];

$max_chart_value = 0;
foreach ($chart_data as $cd) if ($cd['value'] > $max_chart_value) $max_chart_value = $cd['value'];

if ($metric === 'cong_suat') {
    $y_max = 100;
    $y_steps = [100, 75, 50, 25, 0];
} else {
    $y_max = max(1, ceil($max_chart_value * 1.2));
    $y_max = (int)(ceil($y_max / 4) * 4);
    $y_steps = [$y_max, $y_max*0.75, $y_max*0.5, $y_max*0.25, 0];
}

// ==================== 🔧 XUẤT EXCEL (Times New Roman) ====================
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (ob_get_level()) ob_end_clean();

    $filename = 'BaoCao_CongSuatSuDungGiuong_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF";

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head>';
    echo '<meta charset="UTF-8">';
    echo '<style>
        /* 🔧 SỬ DỤNG FONT TIMES NEW ROMAN CHO EXCEL */
        table { border-collapse: collapse; font-family: "Times New Roman", Times, serif; }
        td, th { border: 1px solid #666; padding: 6px 8px; font-family: "Times New Roman", Times, serif; font-size: 12pt; vertical-align: middle; }
        th { background: #0078d4; color: #fff; font-weight: bold; text-align: center; }
        .title { font-size: 16pt; font-weight: bold; color: #005a9e; text-align: center; background: #e8f3fc; }
        .hospital { font-size: 13pt; font-weight: bold; color: #005a9e; text-align: center; background: #f5f8fc; }
        .subtitle { font-size: 12pt; text-align: center; background: #f8fbff; font-style: italic; }
        .total-row { background: #f0f7ff; font-weight: bold; }
    </style></head><body>';

    echo '<table>';
    echo '<tr><td colspan="8" class="hospital">' . htmlspecialchars($ten_benh_vien) . '</td></tr>';
    if ($dia_chi_bv !== '') {
        echo '<tr><td colspan="8" class="subtitle">' . htmlspecialchars($dia_chi_bv) . '</td></tr>';
    }
    echo '<tr><td colspan="8" class="title">BÁO CÁO CÔNG SUẤT SỬ DỤNG GIƯỜNG</td></tr>';
    echo '<tr><td colspan="8" class="subtitle">' . htmlspecialchars($ten_khoa_hien_tai)
        . ' — Từ ' . $from_dt->format('d/m/Y') . ' đến ' . $to_dt->format('d/m/Y')
        . ' — Kỳ: ' . $period_label_map[$period]
        . ' — Chỉ số: ' . $metric_label_map[$metric] . '</td></tr>';
    echo '<tr><td colspan="8"></td></tr>';

    echo '<tr>
        <th>STT</th>
        <th>Khoa</th>
        <th>Tổng giường</th>
        <th>Đang dùng</th>
        <th>Công suất (%)</th>
        <th>Lượt sử dụng</th>
        <th>Ngày nằm TB</th>
        <th>Xếp loại</th>
    </tr>';

    $stt = 1;
    foreach ($stats_by_khoa as $s) {
        echo '<tr>';
        echo '<td style="text-align:center;">' . $stt++ . '</td>';
        echo '<td>' . htmlspecialchars($s['TenKhoa']) . '</td>';
        echo '<td style="text-align:center;">' . $s['TongGiuong'] . '</td>';
        echo '<td style="text-align:center;">' . $s['DangSuDung'] . '</td>';
        echo '<td style="text-align:center;">' . number_format($s['CongSuat'], 1, ',', '.') . '</td>';
        echo '<td style="text-align:center;">' . $s['LuotSuDung'] . '</td>';
        echo '<td style="text-align:center;">' . number_format($s['NgayNamTB'], 1, ',', '.') . '</td>';
        echo '<td style="text-align:center;">' . $s['XepLoai'][1] . '</td>';
        echo '</tr>';
    }

    echo '<tr class="total-row">';
    echo '<td colspan="2" style="text-align:center;">TỔNG / TRUNG BÌNH</td>';
    echo '<td style="text-align:center;">' . $total_beds_all . '</td>';
    echo '<td style="text-align:center;">' . $total_used_all . '</td>';
    echo '<td style="text-align:center;">' . number_format($cong_suat_tb, 1, ',', '.') . '</td>';
    echo '<td style="text-align:center;">' . $total_turns_all . '</td>';
    echo '<td style="text-align:center;">' . number_format($ngay_nam_tb_all, 1, ',', '.') . '</td>';
    echo '<td style="text-align:center;">—</td>';
    echo '</tr>';

    echo '<tr><td colspan="8"></td></tr>';
    echo '<tr><td colspan="8" style="text-align:right;font-style:italic;">Xuất lúc: '
        . date('d/m/Y H:i') . ' — ' . htmlspecialchars($ho_ten_nv) . '</td></tr>';

    echo '</table></body></html>';
    exit;
}

// ==================== 🔧 XUẤT PDF (Times New Roman) ====================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if (ob_get_level()) ob_end_clean();

    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <title>Báo cáo công suất sử dụng giường — PDF</title>
        <style>
            @page { size: A4 landscape; margin: 12mm 10mm; }
            * { box-sizing: border-box; }
            /* 🔧 SỬ DỤNG FONT TIMES NEW ROMAN TOÀN TRANG */
            body {
                font-family: 'Times New Roman', Times, serif;
                font-size: 13px;
                color: #000;
                margin: 0;
                padding: 10px 15px;
                background: #fff;
            }
            .header { text-align: center; margin-bottom: 12px; }
            .hospital { font-size: 15px; font-weight: bold; text-transform: uppercase; }
            .hospital-sub { font-size: 13px; font-style: italic; margin-top: 2px; }
            .title { font-size: 20px; font-weight: bold; margin: 16px 0 6px; text-transform: uppercase; }
            .subtitle { font-size: 13px; font-style: italic; margin-bottom: 12px; }
            .info-line {
                display: flex; justify-content: space-between; font-size: 13px;
                margin-bottom: 10px; padding: 6px 0;
                border-top: 1px solid #ccc; border-bottom: 1px solid #ccc;
            }
            table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-family: 'Times New Roman', Times, serif; }
            th, td { border: 1px solid #333; padding: 5px 6px; font-size: 13px; vertical-align: middle; font-family: 'Times New Roman', Times, serif; }
            th {
                background: #d9e8f5; font-weight: bold;
                text-align: center; text-transform: uppercase; font-size: 12.5px;
            }
            td.center { text-align: center; }
            tr.total-row td { background: #f0f0f0; font-weight: bold; }
            .summary {
                display: grid; grid-template-columns: repeat(4, 1fr);
                gap: 8px; margin-bottom: 12px;
            }
            .summary-card { border: 1px solid #999; padding: 8px 10px; background: #f9f9f9; }
            .summary-card .lbl { font-size: 12px; color: #555; margin-bottom: 4px; }
            .summary-card .val { font-size: 18px; font-weight: bold; color: #0078d4; }
            .footer {
                margin-top: 24px; display: flex;
                justify-content: space-between; font-size: 13px;
            }
            .sign-area { text-align: center; min-width: 200px; }
            .sign-area .role { font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }
            .sign-area .hint { font-style: italic; color: #666; font-size: 11px; }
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
            .toolbar-print .hint-text {
                display: block; margin-top: 6px; font-size: 11.5px;
                color: #555; font-style: italic;
            }
            @media print {
                .toolbar-print { display: none !important; }
                body { padding: 0; }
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

    <div class="title">Báo cáo công suất sử dụng giường</div>
    <div class="subtitle">
        <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
        — Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?>
        — Kỳ: <?php echo $period_label_map[$period]; ?>
    </div>

    <div class="info-line">
        <span>Chỉ số báo cáo: <strong><?php echo $metric_label_map[$metric]; ?></strong></span>
        <span>Ngày lập: <strong><?php echo date('d/m/Y H:i'); ?></strong></span>
    </div>

    <div class="summary">
        <div class="summary-card">
            <div class="lbl">Công suất TB</div>
            <div class="val"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</div>
        </div>
        <div class="summary-card">
            <div class="lbl">Tổng giường</div>
            <div class="val"><?php echo $total_beds_all; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Tổng lượt sử dụng</div>
            <div class="val"><?php echo $total_turns_all; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Ngày nằm TB</div>
            <div class="val"><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?> <span style="font-size:13px;">ngày</span></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40px;">STT</th>
                <th>Khoa</th>
                <th style="width:90px;">Tổng giường</th>
                <th style="width:90px;">Đang dùng</th>
                <th style="width:100px;">Công suất (%)</th>
                <th style="width:100px;">Lượt sử dụng</th>
                <th style="width:100px;">Ngày nằm TB</th>
                <th style="width:100px;">Xếp loại</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($stats_by_khoa)): ?>
                <tr><td colspan="8" class="center" style="font-style:italic; color:#666; padding:20px;">
                    Không có dữ liệu cho bộ lọc hiện tại.
                </td></tr>
            <?php else: $stt = 1; foreach ($stats_by_khoa as $s): ?>
                <tr>
                    <td class="center"><?php echo $stt++; ?></td>
                    <td><?php echo htmlspecialchars($s['TenKhoa']); ?></td>
                    <td class="center"><?php echo $s['TongGiuong']; ?></td>
                    <td class="center"><?php echo $s['DangSuDung']; ?></td>
                    <td class="center"><?php echo number_format($s['CongSuat'], 1, ',', '.'); ?></td>
                    <td class="center"><?php echo $s['LuotSuDung']; ?></td>
                    <td class="center"><?php echo number_format($s['NgayNamTB'], 1, ',', '.'); ?></td>
                    <td class="center"><?php echo $s['XepLoai'][1]; ?></td>
                </tr>
            <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="2" class="center">TỔNG / TRUNG BÌNH</td>
                    <td class="center"><?php echo $total_beds_all; ?></td>
                    <td class="center"><?php echo $total_used_all; ?></td>
                    <td class="center"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?></td>
                    <td class="center"><?php echo $total_turns_all; ?></td>
                    <td class="center"><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?></td>
                    <td class="center">—</td>
                </tr>
            <?php endif; ?>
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
<title>Báo cáo công suất sử dụng giường — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/baoCaoCongSuatSuDungGiuong.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .quick-chip.active { background: #0078d4 !important; color: #fff !important; font-weight: 700; }
  .tree.period-tree li a { display: flex; gap: 8px; padding: 8px 12px; text-decoration: none; color: inherit; width: 100%; box-sizing: border-box; border-radius: 6px; }
  .tree.period-tree li a:hover { background: #eef4fb; }
  .tree.period-tree li.active a { background: #e6f1fb; color: #0067c0; font-weight: 700; }
  .tbtn { text-decoration: none; color: inherit; }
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
    <button class="tbtn tbtn-primary" onclick="document.querySelector('.filter-bar').submit();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Chạy báo cáo
    </button>
    <?php if ($co_quyen_xuat): ?>
    <a class="tbtn"
       href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Xuất Excel
    </a>
    <a class="tbtn"
       href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>"
       target="_blank">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Xuất PDF
    </a>
    <?php endif; ?>
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree dept-tree">
          <?php
          function buildUrl($params = []) {
              global $period, $metric, $quick, $from_date, $to_date;
              $q = array_merge([
                  'period' => $period, 'metric' => $metric,
                  'from' => $from_date, 'to' => $to_date
              ], $params);
              return '?' . http_build_query(array_filter($q, function($v){ return $v !== '' && $v !== null; }));
          }
          ?>
          <li class="<?php echo $filter_khoa == 0 ? 'active' : ''; ?>">
            <a href="<?php echo buildUrl(['MaKhoa' => 0]); ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span>Tất cả khoa</span><span class="count"><?php echo $total_beds_all; ?></span>
            </a>
          </li>
          <?php foreach ($ds_khoa as $k):
              $bed_count = isset($stats_all[$k['MaKhoa']]) ? $stats_all[$k['MaKhoa']]['TongGiuong'] : 0;
          ?>
          <li class="<?php echo $filter_khoa == $k['MaKhoa'] ? 'active' : ''; ?>">
            <a href="<?php echo buildUrl(['MaKhoa' => $k['MaKhoa']]); ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span><?php echo htmlspecialchars($k['TenKhoa']); ?></span><span class="count"><?php echo $bed_count; ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Kỳ báo cáo</div>
        <ul class="tree period-tree">
          <?php foreach ($period_label_map as $pk => $pl): ?>
            <li class="<?php echo $period === $pk ? 'active' : ''; ?>">
              <a href="<?php echo buildUrl(['period' => $pk, 'quick' => '']); ?>">
                <span><?php
                  $icons = ['day'=>'📅','week'=>'📆','month'=>'🗓️','quarter'=>'📊','year'=>'📈'];
                  echo $icons[$pk] ?? '📅';
                ?></span>
                <span><?php echo $pl; ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích</div>
        <div class="legend-item"><span class="legend-swatch sw-excellent"></span><span>Xuất sắc (&gt; 90%)</span></div>
        <div class="legend-item"><span class="legend-swatch sw-good"></span><span>Tốt (75-90%)</span></div>
        <div class="legend-item"><span class="legend-swatch sw-normal"></span><span>Trung bình (60-75%)</span></div>
        <div class="legend-item"><span class="legend-swatch sw-low"></span><span>Thấp (&lt; 60%)</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Báo cáo công suất sử dụng giường</div>
          <div class="page-subtitle">
            <?php echo htmlspecialchars($ten_khoa_hien_tai); ?> ·
            Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?> ·
            Kỳ: <strong><?php echo $period_label_map[$period]; ?></strong> ·
            Chỉ số: <strong><?php echo $metric_label_map[$metric]; ?></strong> ·
            Cập nhật lúc <strong><?php echo date('H:i, d/m/Y'); ?></strong>
          </div>
        </div>
      </div>

      <form class="filter-bar" method="GET" action="baoCaoCongSuatSuDungGiuong.php">
        <input type="hidden" name="quick" value="">
        <div class="filter-group">
          <label>Từ ngày</label>
          <input type="date" name="from" value="<?php echo $from_date; ?>">
        </div>
        <div class="filter-group">
          <label>Đến ngày</label>
          <input type="date" name="to" value="<?php echo $to_date; ?>">
        </div>
        <div class="filter-group">
          <label>Khoa</label>
          <select name="MaKhoa">
            <option value="0">Tất cả khoa</option>
            <?php foreach ($ds_khoa as $k): ?>
              <option value="<?php echo $k['MaKhoa']; ?>" <?php echo ($filter_khoa == $k['MaKhoa']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($k['TenKhoa']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label>Kỳ báo cáo</label>
          <select name="period">
            <?php foreach ($period_label_map as $pk => $pl): ?>
              <option value="<?php echo $pk; ?>" <?php echo $period === $pk ? 'selected' : ''; ?>><?php echo $pl; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label>Chỉ số</label>
          <select name="metric">
            <option value="cong_suat" <?php echo $metric === 'cong_suat' ? 'selected' : ''; ?>>Công suất sử dụng (%)</option>
            <option value="luot_su_dung" <?php echo $metric === 'luot_su_dung' ? 'selected' : ''; ?>>Số lượt sử dụng</option>
            <option value="ngay_nam" <?php echo $metric === 'ngay_nam' ? 'selected' : ''; ?>>Ngày nằm trung bình</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
          Chạy báo cáo
        </button>
        <a href="baoCaoCongSuatSuDungGiuong.php" class="btn btn-secondary" style="text-decoration:none;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          Xóa lọc
        </a>
      </form>

      <div class="quick-filters">
        <span class="quick-label">Kỳ nhanh:</span>
        <button type="button" class="quick-chip <?php echo $quick === 'tuan_nay' ? 'active' : ''; ?>" data-quick="tuan_nay">Tuần này</button>
        <button type="button" class="quick-chip <?php echo $quick === 'tuan_truoc' ? 'active' : ''; ?>" data-quick="tuan_truoc">Tuần trước</button>
        <button type="button" class="quick-chip <?php echo $quick === 'thang_nay' ? 'active' : ''; ?>" data-quick="thang_nay">Tháng này</button>
        <button type="button" class="quick-chip <?php echo $quick === 'thang_truoc' ? 'active' : ''; ?>" data-quick="thang_truoc">Tháng trước</button>
        <button type="button" class="quick-chip <?php echo $quick === 'quy_nay' ? 'active' : ''; ?>" data-quick="quy_nay">Quý này</button>
        <button type="button" class="quick-chip <?php echo $quick === 'nam_nay' ? 'active' : ''; ?>" data-quick="nam_nay">Năm nay</button>
      </div>

      <div class="stats">
        <div class="stat primary">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Công suất TB</div>
            <div class="val"><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</div>
            <div class="sub"><?php echo htmlspecialchars($ten_khoa_hien_tai); ?></div>
          </div>
        </div>
        <div class="stat beds">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng giường</div>
            <div class="val"><?php echo $total_beds_all; ?></div>
            <div class="sub">
              <?php echo htmlspecialchars($ten_khoa_hien_tai); ?> · 
              <?php echo ($filter_khoa > 0) ? '1 khoa đang chọn' : count($ds_khoa) . ' khoa'; ?>
            </div>
          </div>
        </div>
        <div class="stat turns">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Tổng lượt sử dụng</div>
            <div class="val"><?php echo $total_turns_all; ?></div>
            <div class="sub">Trong kỳ báo cáo</div>
          </div>
        </div>
        <div class="stat los">
          <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
          <div class="stat-content">
            <div class="lbl">Ngày nằm TB</div>
            <div class="val"><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?> <small>ngày</small></div>
            <div class="sub"><?php echo htmlspecialchars($ten_khoa_hien_tai); ?></div>
          </div>
        </div>
      </div>

      <div class="chart-panel">
        <div class="chart-head">
          <div class="chart-title-group">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
              <?php echo $metric_label_map[$metric]; ?> theo thời gian
            </h3>
            <div class="chart-subtitle">
              Từ <?php echo $from_dt->format('d/m'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?> ·
              <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
              <?php if ($step > 1): ?> · Gộp theo tuần<?php endif; ?>
            </div>
          </div>
          <div class="chart-legend">
            <span class="legend-chip"><span class="legend-dot dot-occupancy"></span><?php echo $metric_label_map[$metric]; ?></span>
            <?php if ($metric === 'cong_suat'): ?>
              <span class="legend-chip"><span class="legend-dot dot-target"></span>Mục tiêu (85%)</span>
            <?php endif; ?>
          </div>
        </div>
        <div class="chart-body">
          <div class="chart-y-axis">
            <?php foreach ($y_steps as $s): ?>
              <span><?php
                if ($metric === 'cong_suat') echo $s . '%';
                elseif ($metric === 'ngay_nam') echo $s . 'n';
                else echo $s;
              ?></span>
            <?php endforeach; ?>
          </div>
          <div class="chart-grid">
            <?php foreach ($y_steps as $i => $s): 
                $bottom = ($i / (count($y_steps) - 1)) * 100;
            ?>
              <div class="grid-line" style="bottom: <?php echo $bottom; ?>%"></div>
            <?php endforeach; ?>

            <?php if ($metric === 'cong_suat'): ?>
              <div class="target-line" style="bottom: 85%">
                <span class="target-label">Mục tiêu 85%</span>
              </div>
            <?php endif; ?>

            <?php foreach ($chart_data as $cd): 
                $bar_height = $y_max > 0 ? min(100, max(2, ($cd['value'] / $y_max) * 100)) : 2;
            ?>
            <div class="chart-col <?php echo $cd['is_weekend'] ? 'weekend' : ''; ?> <?php echo $cd['is_today'] ? 'today' : ''; ?>">
              <div class="col-bar">
                <div class="bar-main <?php echo ($metric === 'cong_suat' && $cd['value'] >= 75) ? 'highlight' : ''; ?>" 
                     style="height: <?php echo $bar_height; ?>%" 
                     title="<?php echo $cd['display']; ?>: <?php echo $cd['display_value']; ?>">
                  <span class="bar-value"><?php echo $cd['display_value']; ?></span>
                </div>
              </div>
              <div class="col-label"><?php echo $cd['display']; ?></div>
              <div class="col-weekday"><?php echo $cd['weekday']; ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="chart-footer">
          <div class="chart-insight">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></svg>
            <strong>Nhận xét:</strong>
            <?php if ($metric === 'cong_suat'): ?>
              Công suất trung bình của <strong><?php echo htmlspecialchars($ten_khoa_hien_tai); ?></strong> đạt <strong><?php echo $cong_suat_tb; ?>%</strong>.
            <?php elseif ($metric === 'luot_su_dung'): ?>
              Tổng lượt sử dụng: <strong><?php echo $total_turns_all; ?></strong> lượt trong kỳ.
            <?php else: ?>
              Ngày nằm TB: <strong><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?> ngày</strong>.
            <?php endif; ?>
            <?php
            $max_val = 0; $max_label = '';
            foreach ($chart_data as $cd) if ($cd['value'] > $max_val) { $max_val = $cd['value']; $max_label = $cd['display']; }
            if ($max_val > 0) echo ' Đạt đỉnh <strong>' . ($metric === 'ngay_nam' ? number_format($max_val, 1, ',', '.') : $max_val) . '</strong> vào ' . $max_label . '.';
            ?>
          </div>
        </div>
      </div>

      <div class="table-panel">
        <div class="table-head">
          <h3>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
            Chi tiết công suất <?php echo ($filter_khoa > 0) ? 'của ' . htmlspecialchars($ten_khoa_hien_tai) : 'theo khoa'; ?>
          </h3>
        </div>
        <div class="table-body">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:280px">Khoa</th>
                <th style="text-align:center">Tổng giường</th>
                <th style="text-align:center">Giường sử dụng</th>
                <th style="text-align:center">Công suất</th>
                <th style="text-align:center">Lượt sử dụng</th>
                <th style="text-align:center">Ngày nằm TB</th>
                <th style="text-align:center">Luân chuyển</th>
                <th style="text-align:center">Xếp loại</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($stats_by_khoa)): ?>
                <tr><td colspan="8" style="text-align:center; padding: 20px; color:#999;">Không có dữ liệu cho bộ lọc hiện tại.</td></tr>
              <?php else: foreach ($stats_by_khoa as $s): 
                  $icon_class = $s['XepLoai'][0]; $xep_loai_text = $s['XepLoai'][1];
                  $occ = min(100, $s['CongSuat']);
              ?>
              <tr class="row-<?php echo $icon_class; ?>" data-dept="<?php echo $s['MaKhoa']; ?>">
                <td>
                  <div class="dept-cell">
                    <div class="dept-icon <?php echo $icon_class; ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg></div>
                    <div>
                      <div class="dept-name-cell"><?php echo htmlspecialchars($s['TenKhoa']); ?></div>
                      <div class="dept-floor">Tổng <?php echo $s['TongGiuong']; ?> giường</div>
                    </div>
                  </div>
                </td>
                <td class="num-cell"><?php echo $s['TongGiuong']; ?></td>
                <td class="num-cell"><strong><?php echo $s['DangSuDung']; ?></strong></td>
                <td>
                  <div class="occ-cell">
                    <div class="occ-bar"><div class="occ-fill <?php echo $icon_class; ?>" style="width: <?php echo $occ; ?>%"></div></div>
                    <span class="occ-val <?php echo $icon_class; ?>"><?php echo number_format($s['CongSuat'], 1, ',', '.'); ?>%</span>
                  </div>
                </td>
                <td class="num-cell"><?php echo $s['LuotSuDung']; ?></td>
                <td class="num-cell"><?php echo number_format($s['NgayNamTB'], 1, ',', '.'); ?> <small>ngày</small></td>
                <td class="num-cell"><span class="turnover-val"><?php echo number_format($s['LuanChuyen'], 1, ',', '.'); ?></span></td>
                <td><span class="rate-badge <?php echo $icon_class; ?>"><?php echo $xep_loai_text; ?></span></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
            <?php if (!empty($stats_by_khoa)): ?>
            <tfoot>
              <tr class="total-row">
                <td><strong><?php echo ($filter_khoa > 0) ? htmlspecialchars($ten_khoa_hien_tai) : 'Toàn viện / Trung bình'; ?></strong></td>
                <td class="num-cell"><strong><?php echo $total_beds_all; ?></strong></td>
                <td class="num-cell"><strong><?php echo $total_used_all; ?></strong></td>
                <td>
                  <div class="occ-cell">
                    <div class="occ-bar"><div class="occ-fill total" style="width: <?php echo $cong_suat_tb; ?>%"></div></div>
                    <span class="occ-val total"><strong><?php echo number_format($cong_suat_tb, 1, ',', '.'); ?>%</strong></span>
                  </div>
                </td>
                <td class="num-cell"><strong><?php echo $total_turns_all; ?></strong></td>
                <td class="num-cell"><strong><?php echo number_format($ngay_nam_tb_all, 1, ',', '.'); ?></strong> <small>ngày</small></td>
                <td class="num-cell"><strong><?php echo number_format($luan_chuyen_all, 1, ',', '.'); ?></strong></td>
                <td><span class="rate-badge good">Tổng hợp</span></td>
              </tr>
            </tfoot>
            <?php endif; ?>
          </table>
        </div>
      </div>

      <div class="info-panels">
        <div class="info-panel">
          <div class="info-head">
            <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> Xếp hạng khoa theo công suất</h3>
          </div>
          <div class="info-body">
            <?php $rank = 1; foreach ($stats_by_khoa as $s): 
                $rank_class = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : 'normal'));
                $icon_class = $s['XepLoai'][0]; $occ = min(100, $s['CongSuat']);
            ?>
            <div class="ranking-item rank-<?php echo $rank <= 3 ? $rank : 'normal'; ?>">
              <div class="rank-badge <?php echo $rank_class; ?>"><?php echo $rank; ?></div>
              <div class="rank-info">
                <div class="rank-name"><?php echo htmlspecialchars($s['TenKhoa']); ?></div>
                <div class="rank-dept"><?php echo $s['TongGiuong']; ?> giường</div>
              </div>
              <div class="rank-value <?php echo $icon_class; ?>">
                <?php echo number_format($s['CongSuat'], 1, ',', '.'); ?>%
                <div class="rank-bar"><div class="rank-fill <?php echo $icon_class; ?>" style="width: <?php echo $occ; ?>%"></div></div>
              </div>
            </div>
            <?php $rank++; if ($rank > 6) break; endforeach; ?>
            <?php if (empty($stats_by_khoa)): ?>
              <p style="padding: 10px; color: #999; text-align: center;">Không có dữ liệu.</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="info-panel">
          <div class="info-head">
            <h3><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></svg> Phân tích & nhận xét</h3>
          </div>
          <div class="info-body">
            <?php 
            $khoa_cao = !empty($stats_by_khoa) ? $stats_by_khoa[0] : null;
            $khoa_thap = !empty($stats_by_khoa) ? end($stats_by_khoa) : null;
            reset($stats_by_khoa);
            ?>
            <?php if ($khoa_cao): ?>
            <div class="insight-item success">
              <div class="insight-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></div>
              <div class="insight-content">
                <div class="insight-title"><?php echo ($filter_khoa > 0) ? 'Khoa đang xem' : 'Khoa có công suất cao nhất'; ?></div>
                <div class="insight-desc"><strong><?php echo htmlspecialchars($khoa_cao['TenKhoa']); ?></strong> đạt <strong><?php echo number_format($khoa_cao['CongSuat'], 1, ',', '.'); ?>%</strong>.</div>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($khoa_thap && count($stats_by_khoa) > 1): ?>
            <div class="insight-item warning">
              <div class="insight-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
              <div class="insight-content">
                <div class="insight-title">Khoa cần chú ý</div>
                <div class="insight-desc"><strong><?php echo htmlspecialchars($khoa_thap['TenKhoa']); ?></strong> chỉ đạt <strong><?php echo number_format($khoa_thap['CongSuat'], 1, ',', '.'); ?>%</strong>.</div>
              </div>
            </div>
            <?php endif; ?>
            <div class="insight-item info">
              <div class="insight-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
              <div class="insight-content">
                <div class="insight-title">Kỳ báo cáo hiện tại</div>
                <div class="insight-desc"><strong><?php echo $period_label_map[$period]; ?></strong> — từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?>.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Kỳ: <strong><?php echo $from_dt->format('d/m'); ?> - <?php echo $to_dt->format('d/m/Y'); ?></strong> · Khoa: <strong><?php echo htmlspecialchars($ten_khoa_hien_tai); ?></strong> · Chỉ số: <strong><?php echo $metric_label_map[$metric]; ?></strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<script>
document.querySelectorAll('.quick-chip').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var quick = this.dataset.quick;
        var url = new URL(window.location.href);
        url.searchParams.set('quick', quick);
        url.searchParams.delete('from');
        url.searchParams.delete('to');
        window.location.href = url.toString();
    });
});

document.querySelector('input[name="from"]').addEventListener('change', function () {
    var url = new URL(window.location.href);
    url.searchParams.delete('quick');
    url.searchParams.set('from', this.value);
    url.searchParams.set('to', document.querySelector('input[name="to"]').value);
    window.location.href = url.toString();
});
document.querySelector('input[name="to"]').addEventListener('change', function () {
    var url = new URL(window.location.href);
    url.searchParams.delete('quick');
    url.searchParams.set('to', this.value);
    url.searchParams.set('from', document.querySelector('input[name="from"]').value);
    window.location.href = url.toString();
});

document.querySelectorAll('.chart-col').forEach(function (col) {
    col.addEventListener('click', function () {
        var label = this.querySelector('.col-label').textContent;
        var value = this.querySelector('.bar-value').textContent;
        alert('Kỳ ' + label + ': ' + value);
    });
});
document.querySelectorAll('.data-table tbody tr[data-dept]').forEach(function (row) {
    row.addEventListener('click', function () {
        alert('Xem chi tiết: ' + this.querySelector('.dept-name-cell').textContent);
    });
});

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
</script>

</body>
</html>