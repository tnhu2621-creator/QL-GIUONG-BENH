<?php
/**
 * BÁO CÁO BIẾN ĐỘNG GIƯỜNG BỆNH
 * 🔧 SỬA: Đọc tên + địa chỉ bệnh viện từ bảng CAU_HINH
 *        (đồng bộ với trang Cấu hình hệ thống)
 * 🔧 SỬA LẦN 2: Áp dụng font Times New Roman cho cả file xuất Excel và PDF
 * 🔧 SỬA LẦN 3: Sửa lỗi Timeline và nút Lọc nhanh để lọc đúng theo khoảng ngày (from -> to) và khoa
 * 🔧 SỬA LẦN 4: Biểu đồ công suất mặc định theo ngày, tự thích ứng khi lọc theo khoảng thời gian dài (tuần/tháng)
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

// ==================== LẤY THAM SỐ LỌC ====================
$filter_khoa = isset($_GET['MaKhoa']) ? intval($_GET['MaKhoa']) : 0;
$filter_type = $_GET['type'] ?? 'all';
$from_date = $_GET['from'] ?? date('Y-m-d', strtotime('-5 days'));
$to_date = $_GET['to'] ?? date('Y-m-d');

try {
    $from_dt = new DateTime($from_date);
    $to_dt = new DateTime($to_date);
    if ($to_dt < $from_dt) $to_dt = clone $from_dt;
} catch (Exception $e) {
    $from_dt = new DateTime('-5 days');
    $to_dt = new DateTime();
}
$from_date = $from_dt->format('Y-m-d');
$to_date = $to_dt->format('Y-m-d');
$today = date('Y-m-d');

$timeline_range_label = ($from_date === $to_date)
    ? $from_dt->format('d/m/Y')
    : ($from_dt->format('d/m/Y') . ' đến ' . $to_dt->format('d/m/Y'));

// Xác định quick-chip đang active dựa trên from/to
$active_chip = 'custom';
$yesterday = date('Y-m-d', strtotime('-1 day'));
$day_of_week = intval(date('N')); // 1 = T2 .. 7 = CN
$week_start = date('Y-m-d', strtotime('-' . ($day_of_week - 1) . ' days'));
$month_start = date('Y-m-01');
$quarter_month = (int)(floor((intval(date('n')) - 1) / 3) * 3 + 1);
$quarter_start = date('Y-' . str_pad($quarter_month, 2, '0', STR_PAD_LEFT) . '-01');

if ($from_date === $today && $to_date === $today) {
    $active_chip = 'today';
} elseif ($from_date === $yesterday && $to_date === $yesterday) {
    $active_chip = 'yesterday';
} elseif ($from_date === $week_start && $to_date === $today) {
    $active_chip = 'week';
} elseif ($from_date === $month_start && $to_date === $today) {
    $active_chip = 'month';
} elseif ($from_date === $quarter_start && $to_date === $today) {
    $active_chip = 'quarter';
}

// ==================== LẤY DỮ LIỆU ====================
try {
    // 1. Danh sách Khoa
    $stmt = $pdo->query("SELECT MaKhoa, TenKhoa FROM khoa WHERE TrangThai = 'HOAT_DONG' ORDER BY TenKhoa");
    $ds_khoa = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $ten_khoa_hien_tai = 'Tất cả khoa';
    if ($filter_khoa > 0) {
        foreach ($ds_khoa as $k) {
            if ($k['MaKhoa'] == $filter_khoa) { $ten_khoa_hien_tai = $k['TenKhoa']; break; }
        }
    }

    // Điều kiện lọc khoa
    $khoa_where = $filter_khoa > 0 ? " AND tn.MaKhoa = " . intval($filter_khoa) : "";

    // 2. Thống kê
    // Nhập viện
    $sql_in = "SELECT COUNT(*) FROM tiep_nhan_noi_tru tn WHERE DATE(tn.NgayGioTiepNhan) BETWEEN ? AND ?" . $khoa_where;
    $stmt = $pdo->prepare($sql_in);
    $stmt->execute([$from_date, $to_date]);
    $tong_nhap_vien = intval($stmt->fetchColumn());

    // Xuất viện
    $sql_out = "SELECT COUNT(*) FROM tiep_nhan_noi_tru tn WHERE tn.NgayRa IS NOT NULL AND DATE(tn.NgayRa) BETWEEN ? AND ?" . $khoa_where;
    $stmt = $pdo->prepare($sql_out);
    $stmt->execute([$from_date, $to_date]);
    $tong_xuat_vien = intval($stmt->fetchColumn());

    $tong_bien_dong = $tong_nhap_vien + $tong_xuat_vien;
    $tang_rong = $tong_nhap_vien - $tong_xuat_vien;

    // 3. Dữ liệu biểu đồ (mặc định theo ngày; tự gom nhóm khi lọc khoảng dài)
    $day_diff = intval($from_dt->diff($to_dt)->days) + 1;
    $chart_mode = 'day';
    if ($day_diff > 14 && $day_diff <= 90) {
        $chart_mode = 'week';
    } elseif ($day_diff > 90) {
        $chart_mode = 'month';
    }

    $chart_title_text = ($chart_mode === 'day')
        ? 'Công suất sử dụng giường theo ngày'
        : (($chart_mode === 'week')
            ? 'Công suất sử dụng giường theo tuần (' . $from_dt->format('d/m/Y') . ' – ' . $to_dt->format('d/m/Y') . ')'
            : 'Công suất sử dụng giường theo tháng (' . $from_dt->format('d/m/Y') . ' – ' . $to_dt->format('d/m/Y') . ')');

    $sql_beds = "SELECT COUNT(*) FROM giuong g JOIN phong p ON g.MaPhong = p.MaPhong";
    if ($filter_khoa > 0) $sql_beds .= " WHERE p.MaKhoa = " . intval($filter_khoa);
    $stmt = $pdo->query($sql_beds);
    $total_beds = intval($stmt->fetchColumn());

    $buckets = [];
    if ($chart_mode === 'day') {
        $cur = clone $from_dt;
        while ($cur <= $to_dt) {
            $d_str = $cur->format('Y-m-d');
            $buckets[] = [
                'start' => $d_str,
                'end' => $d_str,
                'display' => $cur->format('d/m'),
                'is_today' => ($d_str === $today)
            ];
            $cur->modify('+1 day');
        }
        if (count($buckets) > 14) {
            $buckets = array_slice($buckets, -14);
        }
    } elseif ($chart_mode === 'week') {
        $cur = clone $from_dt;
        while ($cur <= $to_dt) {
            $b_start = clone $cur;
            $b_end = clone $cur;
            $b_end->modify('+6 days');
            if ($b_end > $to_dt) $b_end = clone $to_dt;
            $buckets[] = [
                'start' => $b_start->format('Y-m-d'),
                'end' => $b_end->format('Y-m-d'),
                'display' => $b_start->format('d/m') . '-' . $b_end->format('d/m'),
                'is_today' => ($today >= $b_start->format('Y-m-d') && $today <= $b_end->format('Y-m-d'))
            ];
            $cur = clone $b_end;
            $cur->modify('+1 day');
        }
        if (count($buckets) > 12) {
            $buckets = array_slice($buckets, -12);
        }
    } else {
        $cur = new DateTime($from_dt->format('Y-m-01'));
        $end_month = new DateTime($to_dt->format('Y-m-01'));
        while ($cur <= $end_month) {
            $m_start = clone $cur;
            if ($m_start < $from_dt) $m_start = clone $from_dt;
            $m_end = new DateTime($cur->format('Y-m-t'));
            if ($m_end > $to_dt) $m_end = clone $to_dt;
            $buckets[] = [
                'start' => $m_start->format('Y-m-d'),
                'end' => $m_end->format('Y-m-d'),
                'display' => 'T' . $cur->format('n/y'),
                'is_today' => ($today >= $m_start->format('Y-m-d') && $today <= $m_end->format('Y-m-d'))
            ];
            $cur->modify('+1 month');
        }
        if (count($buckets) > 12) {
            $buckets = array_slice($buckets, -12);
        }
    }

    $chart_data = [];
    $max_val = 0;

    foreach ($buckets as $b) {
        $b_start = $b['start'];
        $b_end = $b['end'];

        $sql_in_range = "SELECT COUNT(*) FROM tiep_nhan_noi_tru tn WHERE DATE(tn.NgayGioTiepNhan) BETWEEN ? AND ?" . $khoa_where;
        $stmt = $pdo->prepare($sql_in_range);
        $stmt->execute([$b_start, $b_end]);
        $in_val = intval($stmt->fetchColumn());

        $sql_out_range = "SELECT COUNT(*) FROM tiep_nhan_noi_tru tn WHERE tn.NgayRa IS NOT NULL AND DATE(tn.NgayRa) BETWEEN ? AND ?" . $khoa_where;
        $stmt = $pdo->prepare($sql_out_range);
        $stmt->execute([$b_start, $b_end]);
        $out_val = intval($stmt->fetchColumn());

        $sql_occ_range = "SELECT COUNT(*) FROM tiep_nhan_noi_tru tn 
                          WHERE DATE(tn.NgayGioTiepNhan) <= ? 
                          AND (tn.NgayRa IS NULL OR DATE(tn.NgayRa) >= ?)
                          AND tn.TrangThai IN ('DANG_DIEU_TRI', 'DA_XUAT_VIEN')" . $khoa_where;
        $stmt = $pdo->prepare($sql_occ_range);
        $stmt->execute([$b_end, $b_start]);
        $used_in_range = intval($stmt->fetchColumn());

        $occ = $total_beds > 0 ? round(($used_in_range / $total_beds) * 100) : 0;
        if ($occ > 100) $occ = 100;

        $max_val = max($max_val, $in_val, $out_val);

        $chart_data[] = [
            'date' => $b_start,
            'display' => $b['display'],
            'in' => $in_val,
            'out' => $out_val,
            'occupancy' => $occ,
            'is_today' => $b['is_today']
        ];
    }

    // Scale bar height (tối đa là 100%)
    $scale_max = max($max_val, 10);

    // 4. Timeline sự kiện theo khoảng ngày lọc
    $khoa_tn_where = $filter_khoa > 0 ? " AND tn.MaKhoa = " . intval($filter_khoa) : "";

    $sql_timeline = "SELECT tn.MaTiepNhan, tn.NgayGioTiepNhan, tn.NgayRa, tn.ChanDoanSoBo, tn.BacSiTiepNhan,
                            bn.HoTen, bn.MaHoSo, bn.GioiTinh, bn.NgaySinh,
                            g.MaGiuong, p.TenPhong, k.TenKhoa,
                            tk.HoTen as NguoiThucHien, tk.VaiTro as VaiTroNguoiThucHien
                     FROM tiep_nhan_noi_tru tn
                     JOIN benh_nhan bn ON tn.MaBenhNhan = bn.MaBenhNhan
                     LEFT JOIN giuong g ON tn.BenhNhanDangNoiTru = g.MaGiuong
                     LEFT JOIN phong p ON g.MaPhong = p.MaPhong
                     LEFT JOIN khoa k ON COALESCE(p.MaKhoa, tn.MaKhoa) = k.MaKhoa
                     LEFT JOIN tai_khoan tk ON tn.BacSiTiepNhan = tk.HoTen
                     WHERE (
                         DATE(tn.NgayGioTiepNhan) BETWEEN ? AND ?
                         OR (tn.NgayRa IS NOT NULL AND DATE(tn.NgayRa) BETWEEN ? AND ?)
                     )" . $khoa_tn_where . "
                     ORDER BY COALESCE(tn.NgayRa, tn.NgayGioTiepNhan) DESC
                     LIMIT 50";
    $stmt = $pdo->prepare($sql_timeline);
    $stmt->execute([$from_date, $to_date, $from_date, $to_date]);
    $ds_timeline_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $timeline = [];
    foreach ($ds_timeline_raw as $r) {
        $ngay_vao = date('Y-m-d', strtotime($r['NgayGioTiepNhan']));
        if ($ngay_vao >= $from_date && $ngay_vao <= $to_date) {
            $timeline[] = [
                'type' => 'in',
                'time' => ($from_date === $to_date)
                    ? date('H:i', strtotime($r['NgayGioTiepNhan']))
                    : date('d/m H:i', strtotime($r['NgayGioTiepNhan'])),
                'title' => 'Nhập viện — ' . $r['HoTen'],
                'meta' => ($r['MaGiuong'] ? 'Giường ' . $r['MaGiuong'] . ' · ' : '') . ($r['TenKhoa'] ?: 'Chưa xác định') . ' · HS ' . $r['MaHoSo'],
                'note' => 'Chẩn đoán: ' . ($r['ChanDoanSoBo'] ?: 'Chưa có'),
                'user' => $r['BacSiTiepNhan'] ?: 'Hệ thống',
                'user_role' => $r['VaiTroNguoiThucHien'] ?: 'Bác sĩ',
                'ts' => strtotime($r['NgayGioTiepNhan'])
            ];
        }
        if (!empty($r['NgayRa'])) {
            $ngay_ra = date('Y-m-d', strtotime($r['NgayRa']));
            if ($ngay_ra >= $from_date && $ngay_ra <= $to_date) {
                $timeline[] = [
                    'type' => 'out',
                    'time' => ($from_date === $to_date)
                        ? date('H:i', strtotime($r['NgayRa']))
                        : date('d/m H:i', strtotime($r['NgayRa'])),
                    'title' => 'Xuất viện — ' . $r['HoTen'],
                    'meta' => ($r['MaGiuong'] ? 'Giường ' . $r['MaGiuong'] . ' · ' : '') . ($r['TenKhoa'] ?: 'Chưa xác định') . ' · HS ' . $r['MaHoSo'],
                    'note' => 'Đã hoàn tất điều trị',
                    'user' => $r['BacSiTiepNhan'] ?: 'Hệ thống',
                    'user_role' => $r['VaiTroNguoiThucHien'] ?: 'Bác sĩ',
                    'ts' => strtotime($r['NgayRa'])
                ];
            }
        }
    }

    if ($filter_type === 'in' || $filter_type === 'out') {
        $timeline = array_values(array_filter($timeline, function($ev) use ($filter_type) {
            return $ev['type'] === $filter_type;
        }));
    }

    usort($timeline, function($a, $b) { return $b['ts'] - $a['ts']; });
    $timeline = array_slice($timeline, 0, 20);
    $timeline_count = count($timeline);

    // 5. Cảnh báo quá tải
    $overload_data = [];
    foreach ($ds_khoa as $khoa) {
        $sql_bed = "SELECT COUNT(*) FROM giuong g 
                    JOIN phong p ON g.MaPhong = p.MaPhong 
                    WHERE p.MaKhoa = ?";
        $stmt = $pdo->prepare($sql_bed);
        $stmt->execute([$khoa['MaKhoa']]);
        $beds = intval($stmt->fetchColumn());

        $sql_used = "SELECT COUNT(*) FROM giuong g 
                     JOIN phong p ON g.MaPhong = p.MaPhong 
                     WHERE p.MaKhoa = ? AND g.TrangThai = 'DANG_DIEU_TRI'";
        $stmt = $pdo->prepare($sql_used);
        $stmt->execute([$khoa['MaKhoa']]);
        $used = intval($stmt->fetchColumn());

        $occ = $beds > 0 ? round(($used / $beds) * 100) : 0;

        if ($occ >= 85) {
            $overload_data[] = [
                'ten' => $khoa['TenKhoa'],
                'beds' => $beds,
                'used' => $used,
                'occ' => $occ,
                'level' => $occ >= 90 ? 'danger' : 'warning'
            ];
        }
    }

    usort($overload_data, function($a, $b) { return $b['occ'] - $a['occ']; });

} catch (PDOException $e) {
    die("Lỗi truy vấn CSDL: " . $e->getMessage());
}

// ==================== HÀM HỖ TRỢ ====================
function getInitials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) {
        return mb_substr($words[0], 0, 1, 'UTF-8') . mb_substr(end($words), 0, 1, 'UTF-8');
    }
    return mb_substr($name, 0, 2, 'UTF-8');
}

function getAvatarClass($vai_tro) {
    $vt = mb_strtolower($vai_tro, 'UTF-8');
    if (strpos($vt, 'bác sĩ') !== false) return 'avatar-bs';
    if (strpos($vt, 'điều dưỡng') !== false) return 'avatar-dd';
    if (strpos($vt, 'hộ sinh') !== false) return 'avatar-hs';
    if (strpos($vt, 'kỹ thuật') !== false) return 'avatar-kty';
    return 'avatar-dd';
}

// ==================== XỬ LÝ XUẤT EXCEL ====================
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (ob_get_level()) ob_end_clean();

    $filename = 'BienDongGiuongBenh_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF";

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head>';
    echo '<meta charset="UTF-8">';
    echo '<style>
        table { border-collapse: collapse; font-family: "Times New Roman", Times, serif; }
        td, th { border: 1px solid #666; padding: 6px 8px; font-family: "Times New Roman", Times, serif; font-size: 12pt; vertical-align: middle; }
        th { background: #0078d4; color: #fff; font-weight: bold; text-align: center; }
        .hospital { font-size: 13pt; font-weight: bold; color: #005a9e; text-align: center; background: #f5f8fc; height: 30px; }
        .hospital-sub { font-size: 11.5pt; font-style: italic; text-align: center; background: #f8fbff; height: 24px; color: #555; }
        .title { font-size: 16pt; font-weight: bold; color: #005a9e; text-align: center; background: #e8f3fc; }
        .subtitle { font-size: 12pt; text-align: center; background: #f8fbff; font-style: italic; }
        .section { font-size: 13pt; font-weight: bold; color: #005a9e; background: #dceafa; }
        .total-row { background: #f0f7ff; font-weight: bold; }
        .stat-label { background: #f0f7ff; font-weight: bold; width: 220px; font-size: 12pt; }
        .num { text-align: center; font-size: 12pt; }
    </style></head><body>';

    echo '<table>';
    echo '<tr><td colspan="5" class="hospital">' . htmlspecialchars($ten_benh_vien) . '</td></tr>';
    if ($dia_chi_bv !== '') {
        echo '<tr><td colspan="5" class="hospital-sub">' . htmlspecialchars($dia_chi_bv) . '</td></tr>';
    }
    echo '<tr><td colspan="5" class="title">BÁO CÁO BIẾN ĐỘNG GIƯỜNG BỆNH</td></tr>';
    echo '<tr><td colspan="5" class="subtitle">' . htmlspecialchars($ten_khoa_hien_tai)
        . ' — Từ ' . $from_dt->format('d/m/Y') . ' đến ' . $to_dt->format('d/m/Y') . '</td></tr>';
    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr><td colspan="5" class="section">I. THỐNG KÊ TỔNG QUAN</td></tr>';
    echo '<tr><td class="stat-label">Chỉ số</td><td colspan="4" class="stat-label">Giá trị</td></tr>';
    echo '<tr><td class="stat-label">Tổng biến động</td><td colspan="4" class="num">' . $tong_bien_dong . '</td></tr>';
    echo '<tr><td class="stat-label">Nhập viện</td><td colspan="4" class="num">' . $tong_nhap_vien . '</td></tr>';
    echo '<tr><td class="stat-label">Xuất viện</td><td colspan="4" class="num">' . $tong_xuat_vien . '</td></tr>';
    echo '<tr><td class="stat-label">Tăng ròng</td><td colspan="4" class="num">' . ($tang_rong >= 0 ? '+' : '') . $tang_rong . '</td></tr>';
    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr><td colspan="5" class="section">II. CHI TIẾT BIẾN ĐỘNG THEO KỲ LỌC</td></tr>';
    echo '<tr>
        <th style="width:50px;">STT</th>
        <th style="width:120px;">Thời gian</th>
        <th style="width:120px;">Nhập viện</th>
        <th style="width:120px;">Xuất viện</th>
        <th style="width:120px;">Công suất (%)</th>
    </tr>';

    $stt = 1;
    foreach ($chart_data as $cd) {
        echo '<tr>';
        echo '<td class="num">' . $stt++ . '</td>';
        echo '<td class="num">' . $cd['display'] . '</td>';
        echo '<td class="num">' . $cd['in'] . '</td>';
        echo '<td class="num">' . $cd['out'] . '</td>';
        echo '<td class="num">' . $cd['occupancy'] . '</td>';
        echo '</tr>';
    }
    echo '<tr class="total-row">';
    echo '<td colspan="2" class="num">TỔNG</td>';
    echo '<td class="num">' . $tong_nhap_vien . '</td>';
    echo '<td class="num">' . $tong_xuat_vien . '</td>';
    echo '<td class="num">—</td>';
    echo '</tr>';
    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr><td colspan="5" class="section">III. DÒNG BIẾN ĐỘNG — ' . $timeline_range_label . '</td></tr>';
    if (empty($timeline)) {
        echo '<tr><td colspan="5" class="num" style="font-style:italic;">Không có biến động nào trong khoảng thời gian đã chọn.</td></tr>';
    } else {
        echo '<tr>
            <th style="width:50px;">STT</th>
            <th style="width:110px;">Thời gian</th>
            <th style="width:100px;">Loại</th>
            <th>Chi tiết</th>
            <th style="width:180px;">Người thực hiện</th>
        </tr>';
        $stt2 = 1;
        foreach ($timeline as $ev) {
            $loai = ($ev['type'] === 'in') ? 'Nhập viện' : 'Xuất viện';
            echo '<tr>';
            echo '<td class="num">' . $stt2++ . '</td>';
            echo '<td class="num">' . $ev['time'] . '</td>';
            echo '<td class="num">' . $loai . '</td>';
            echo '<td>' . htmlspecialchars($ev['title']) . '<br><small>' . htmlspecialchars($ev['meta']) . '</small><br><small>' . htmlspecialchars($ev['note']) . '</small></td>';
            echo '<td>' . htmlspecialchars($ev['user']) . '</td>';
            echo '</tr>';
        }
    }
    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr><td colspan="5" class="section">IV. CẢNH BÁO QUÁ TẢI</td></tr>';
    if (empty($overload_data)) {
        echo '<tr><td colspan="5" class="num" style="font-style:italic;">Không có khoa nào quá tải.</td></tr>';
    } else {
        echo '<tr>
            <th style="width:50px;">STT</th>
            <th style="width:250px;">Khoa</th>
            <th style="width:100px;">Giường dùng</th>
            <th style="width:100px;">Tổng giường</th>
            <th style="width:120px;">Công suất (%)</th>
        </tr>';
        $stt3 = 1;
        foreach ($overload_data as $ol) {
            echo '<tr>';
            echo '<td class="num">' . $stt3++ . '</td>';
            echo '<td>' . htmlspecialchars($ol['ten']) . '</td>';
            echo '<td class="num">' . $ol['used'] . '</td>';
            echo '<td class="num">' . $ol['beds'] . '</td>';
            echo '<td class="num">' . $ol['occ'] . '</td>';
            echo '</tr>';
        }
    }

    echo '<tr><td colspan="5"></td></tr>';
    echo '<tr><td colspan="5" style="text-align:right;font-style:italic;">Xuất lúc: '
        . date('d/m/Y H:i') . ' — ' . htmlspecialchars($ho_ten_nv) . '</td></tr>';

    echo '</table></body></html>';
    exit;
}

// ==================== XỬ LÝ XUẤT PDF ====================
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if (ob_get_level()) ob_end_clean();

    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <title>Báo cáo biến động giường bệnh — PDF</title>
        <style>
            @page { size: A4 portrait; margin: 12mm 12mm; }
            * { box-sizing: border-box; }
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
            .title { font-size: 20px; font-weight: bold; margin: 16px 0 6px; text-transform: uppercase; text-align: center; }
            .subtitle { font-size: 13px; font-style: italic; margin-bottom: 14px; text-align: center; }

            .section-title {
                font-size: 14px; font-weight: bold; color: #005a9e;
                margin: 18px 0 8px; padding: 6px 10px;
                background: #e8f3fc; border-left: 4px solid #0078d4;
                text-transform: uppercase;
            }
            .section-title:first-of-type { margin-top: 0; }

            table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-family: 'Times New Roman', Times, serif; }
            th, td { border: 1px solid #333; padding: 5px 6px; font-size: 13px; vertical-align: middle; font-family: 'Times New Roman', Times, serif; }
            th {
                background: #d9e8f5; font-weight: bold;
                text-align: center; text-transform: uppercase; font-size: 12.5px;
            }
            td.center { text-align: center; }
            tr.total-row td { background: #f0f0f0; font-weight: bold; }
            small { font-size: 11.5px; color: #555; }

            .summary-cards {
                display: grid; grid-template-columns: repeat(4, 1fr);
                gap: 8px; margin-bottom: 12px;
            }
            .summary-card { border: 1px solid #999; padding: 10px 12px; background: #f9f9f9; }
            .summary-card .lbl { font-size: 12px; color: #555; margin-bottom: 4px; }
            .summary-card .val { font-size: 18px; font-weight: bold; }
            .val.blue { color: #0078d4; }
            .val.green { color: #107c10; }
            .val.red { color: #c42b1c; }
            .val.gray { color: #333; }

            .footer {
                margin-top: 30px; display: flex;
                justify-content: space-between; font-size: 13px;
            }
            .sign-area { text-align: center; min-width: 220px; }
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
                .summary-cards { page-break-inside: avoid; }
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

    <div class="title">Báo cáo biến động giường bệnh</div>
    <div class="subtitle">
        <?php echo htmlspecialchars($ten_khoa_hien_tai); ?>
        — Từ <?php echo $from_dt->format('d/m/Y'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?>
        — Ngày lập: <?php echo date('d/m/Y H:i'); ?>
    </div>

    <div class="section-title">I. Thống kê tổng quan</div>
    <div class="summary-cards">
        <div class="summary-card">
            <div class="lbl">Tổng biến động</div>
            <div class="val gray"><?php echo $tong_bien_dong; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Nhập viện</div>
            <div class="val green"><?php echo $tong_nhap_vien; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Xuất viện</div>
            <div class="val red"><?php echo $tong_xuat_vien; ?></div>
        </div>
        <div class="summary-card">
            <div class="lbl">Tăng ròng</div>
            <div class="val <?php echo $tang_rong >= 0 ? 'blue' : 'red'; ?>">
                <?php echo ($tang_rong >= 0 ? '+' : '') . $tang_rong; ?>
            </div>
        </div>
    </div>

    <div class="section-title">II. Chi tiết biến động theo kỳ lọc</div>
    <table>
        <thead>
            <tr>
                <th style="width:50px;">STT</th>
                <th style="width:120px;">Thời gian</th>
                <th style="width:120px;">Nhập viện</th>
                <th style="width:120px;">Xuất viện</th>
                <th style="width:120px;">Công suất (%)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($chart_data)): ?>
                <tr><td colspan="5" class="center" style="font-style:italic;">Không có dữ liệu.</td></tr>
            <?php else: $stt = 1; foreach ($chart_data as $cd): ?>
                <tr>
                    <td class="center"><?php echo $stt++; ?></td>
                    <td class="center"><?php echo $cd['display']; ?></td>
                    <td class="center"><?php echo $cd['in']; ?></td>
                    <td class="center"><?php echo $cd['out']; ?></td>
                    <td class="center"><?php echo $cd['occupancy']; ?>%</td>
                </tr>
            <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="2" class="center">TỔNG</td>
                    <td class="center"><?php echo $tong_nhap_vien; ?></td>
                    <td class="center"><?php echo $tong_xuat_vien; ?></td>
                    <td class="center">—</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="section-title">III. Dòng biến động — <?php echo $timeline_range_label; ?></div>
    <table>
        <thead>
            <tr>
                <th style="width:50px;">STT</th>
                <th style="width:100px;">Thời gian</th>
                <th style="width:100px;">Loại</th>
                <th>Chi tiết</th>
                <th style="width:180px;">Người thực hiện</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($timeline)): ?>
                <tr><td colspan="5" class="center" style="font-style:italic;">Không có biến động nào trong khoảng thời gian đã chọn.</td></tr>
            <?php else: $stt = 1; foreach ($timeline as $ev):
                $loai = ($ev['type'] === 'in') ? 'Nhập viện' : 'Xuất viện';
            ?>
                <tr>
                    <td class="center"><?php echo $stt++; ?></td>
                    <td class="center"><?php echo $ev['time']; ?></td>
                    <td class="center"><?php echo $loai; ?></td>
                    <td>
                        <?php echo htmlspecialchars($ev['title']); ?><br>
                        <small><?php echo htmlspecialchars($ev['meta']); ?></small><br>
                        <small><?php echo htmlspecialchars($ev['note']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($ev['user']); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="section-title">IV. Cảnh báo quá tải</div>
    <table>
        <thead>
            <tr>
                <th style="width:50px;">STT</th>
                <th>Khoa</th>
                <th style="width:110px;">Giường dùng</th>
                <th style="width:110px;">Tổng giường</th>
                <th style="width:120px;">Công suất (%)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($overload_data)): ?>
                <tr><td colspan="5" class="center" style="font-style:italic;">Không có khoa nào quá tải.</td></tr>
            <?php else: $stt = 1; foreach ($overload_data as $ol): ?>
                <tr>
                    <td class="center"><?php echo $stt++; ?></td>
                    <td><?php echo htmlspecialchars($ol['ten']); ?></td>
                    <td class="center"><?php echo $ol['used']; ?></td>
                    <td class="center"><?php echo $ol['beds']; ?></td>
                    <td class="center"><?php echo $ol['occ']; ?>%</td>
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
<title>Biến động giường bệnh — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/bienDongGiuongBenh.css">
<script src="../js/menu-loader.js" defer></script>
<style>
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
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Làm mới
    </button>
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
  </div>

  <div class="content">

    <aside class="sidebar">
      <div class="sidebar-section">
        <div class="side-title">Khoa</div>
        <ul class="tree">
          <li class="<?php echo $filter_khoa == 0 ? 'active' : ''; ?>">
            <a href="?from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span>Tất cả khoa</span>
              <span class="count"><?php echo $tong_bien_dong; ?></span>
            </a>
          </li>
          <?php foreach ($ds_khoa as $k): 
              $count_k = 0;
              $sql_cnt = "SELECT (SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND DATE(NgayGioTiepNhan) BETWEEN ? AND ?) + 
                                  (SELECT COUNT(*) FROM tiep_nhan_noi_tru WHERE MaKhoa = ? AND NgayRa IS NOT NULL AND DATE(NgayRa) BETWEEN ? AND ?)";
              $stmt = $pdo->prepare($sql_cnt);
              $stmt->execute([$k['MaKhoa'], $from_date, $to_date, $k['MaKhoa'], $from_date, $to_date]);
              $count_k = intval($stmt->fetchColumn());
          ?>
          <li class="<?php echo $filter_khoa == $k['MaKhoa'] ? 'active' : ''; ?>">
            <a href="?MaKhoa=<?php echo $k['MaKhoa']; ?>&from=<?php echo $from_date; ?>&to=<?php echo $to_date; ?>" style="text-decoration:none;color:inherit;display:flex;justify-content:space-between;width:100%;">
              <span><?php echo htmlspecialchars($k['TenKhoa']); ?></span>
              <span class="count"><?php echo $count_k; ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="sidebar-section">
        <div class="side-title">Loại biến động</div>
        <ul class="tree type-tree">
          <li class="<?php echo $filter_type == 'all' ? 'active' : ''; ?>" data-type="all">
            <span class="type-dot type-all"></span><span>Tất cả</span><span class="count"><?php echo $tong_bien_dong; ?></span>
          </li>
          <li class="<?php echo $filter_type == 'in' ? 'active' : ''; ?>" data-type="in">
            <span class="type-dot type-in"></span><span>Nhập viện</span><span class="count"><?php echo $tong_nhap_vien; ?></span>
          </li>
          <li class="<?php echo $filter_type == 'out' ? 'active' : ''; ?>" data-type="out">
            <span class="type-dot type-out"></span><span>Xuất viện</span><span class="count"><?php echo $tong_xuat_vien; ?></span>
          </li>
          <li data-type="transfer"><span class="type-dot type-transfer"></span><span>Chuyển giường</span><span class="count">0</span></li>
          <li data-type="maint"><span class="type-dot type-maint"></span><span>Bảo trì</span><span class="count">0</span></li>
          <li data-type="clean"><span class="type-dot type-clean"></span><span>Vệ sinh</span><span class="count">0</span></li>
        </ul>
      </div>

      <div class="sidebar-section legend">
        <div class="side-title">Chú thích</div>
        <div class="legend-item"><span class="type-dot type-in"></span><span>Nhập viện (+)</span></div>
        <div class="legend-item"><span class="type-dot type-out"></span><span>Xuất viện (-)</span></div>
        <div class="legend-item"><span class="type-dot type-transfer"></span><span>Chuyển giường (↔)</span></div>
        <div class="legend-item"><span class="type-dot type-maint"></span><span>Bảo trì</span></div>
        <div class="legend-item"><span class="type-dot type-clean"></span><span>Vệ sinh</span></div>
      </div>
    </aside>

    <main class="main">

      <div class="page-head">
        <div>
          <div class="page-title">Biến động giường bệnh</div>
          <div class="page-subtitle"><?php echo htmlspecialchars($ten_khoa_hien_tai); ?> · Từ <?php echo $from_dt->format('d/m'); ?> đến <?php echo $to_dt->format('d/m/Y'); ?> · Cập nhật lúc <?php echo date('H:i, d/m/Y'); ?></div>
        </div>
        <div class="head-tools">
          <button class="icon-action" title="Xem hướng dẫn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </button>
          <button class="icon-action" title="Làm mới dữ liệu" onclick="window.location.reload();">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
          </button>
        </div>
      </div>

      <form class="filter-bar" method="GET" action="bienDongGiuongBenh.php">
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
          <label>Loại biến động</label>
          <select name="type">
            <option value="all" <?php echo $filter_type == 'all' ? 'selected' : ''; ?>>Tất cả loại</option>
            <option value="in" <?php echo $filter_type == 'in' ? 'selected' : ''; ?>>Nhập viện</option>
            <option value="out" <?php echo $filter_type == 'out' ? 'selected' : ''; ?>>Xuất viện</option>
            <option value="transfer">Chuyển giường</option>
            <option value="maint">Bảo trì / Vệ sinh</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
          </svg>
          Lọc
        </button>
        <a href="bienDongGiuongBenh.php" class="btn btn-secondary" style="text-decoration:none;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
          Xóa lọc
        </a>
      </form>

      <div class="quick-filters">
        <span class="quick-label">Lọc nhanh:</span>
        <button type="button" class="quick-chip <?php echo $active_chip === 'today' ? 'active' : ''; ?>">Hôm nay</button>
        <button type="button" class="quick-chip <?php echo $active_chip === 'yesterday' ? 'active' : ''; ?>">Hôm qua</button>
        <button type="button" class="quick-chip <?php echo $active_chip === 'week' ? 'active' : ''; ?>">Tuần này</button>
        <button type="button" class="quick-chip <?php echo $active_chip === 'month' ? 'active' : ''; ?>">Tháng này</button>
        <button type="button" class="quick-chip <?php echo $active_chip === 'quarter' ? 'active' : ''; ?>">Quý này</button>
        <button type="button" class="quick-chip <?php echo $active_chip === 'custom' ? 'active' : ''; ?>">Tùy chọn</button>
      </div>

      <div class="stats">
        <div class="stat total">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
          </div>
          <div class="stat-content">
            <div class="lbl">Tổng biến động</div>
            <div class="val"><?php echo $tong_bien_dong; ?></div>
            <div class="sub">Trong kỳ báo cáo</div>
          </div>
        </div>
        <div class="stat in">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14"/><polyline points="19 12 12 19 5 12"/></svg>
          </div>
          <div class="stat-content">
            <div class="lbl">Nhập viện</div>
            <div class="val"><?php echo $tong_nhap_vien; ?></div>
            <div class="sub">Trong kỳ báo cáo</div>
          </div>
        </div>
        <div class="stat out">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5"/><polyline points="5 12 12 5 19 12"/></svg>
          </div>
          <div class="stat-content">
            <div class="lbl">Xuất viện</div>
            <div class="val"><?php echo $tong_xuat_vien; ?></div>
            <div class="sub">Trong kỳ báo cáo</div>
          </div>
        </div>
        <div class="stat net">
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/></svg>
          </div>
          <div class="stat-content">
            <div class="lbl">Tăng ròng</div>
            <div class="val"><?php echo ($tang_rong >= 0 ? '+' : '') . $tang_rong; ?></div>
            <div class="sub">Bệnh nhân nội trú</div>
          </div>
        </div>
      </div>

      <div class="chart-panel">
        <div class="chart-head">
          <h3>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            <?php echo htmlspecialchars($chart_title_text); ?>
          </h3>
          <div class="chart-legend">
            <span class="legend-chip"><span class="legend-dot dot-in"></span>Nhập viện</span>
            <span class="legend-chip"><span class="legend-dot dot-out"></span>Xuất viện</span>
            <span class="legend-chip"><span class="legend-dot dot-occupancy"></span>Công suất</span>
          </div>
        </div>
        <div class="chart-body">
          <div class="chart-y-axis">
            <span>100%</span><span>75%</span><span>50%</span><span>25%</span><span>0%</span>
          </div>
          <div class="chart-grid">
            <div class="grid-line" style="bottom: 0%"></div>
            <div class="grid-line" style="bottom: 25%"></div>
            <div class="grid-line" style="bottom: 50%"></div>
            <div class="grid-line" style="bottom: 75%"></div>
            <div class="grid-line" style="bottom: 100%"></div>

            <?php foreach ($chart_data as $cd): 
                $h_in = $scale_max > 0 ? round(($cd['in'] / $scale_max) * 100) : 0;
                $h_out = $scale_max > 0 ? round(($cd['out'] / $scale_max) * 100) : 0;
            ?>
            <div class="chart-col <?php echo $cd['is_today'] ? 'today' : ''; ?>">
              <div class="col-bars">
                <div class="bar bar-in" style="height: <?php echo $h_in; ?>%" title="Nhập viện: <?php echo $cd['in']; ?>"></div>
                <div class="bar bar-out" style="height: <?php echo $h_out; ?>%" title="Xuất viện: <?php echo $cd['out']; ?>"></div>
              </div>
              <div class="col-occupancy" style="bottom: <?php echo $cd['occupancy']; ?>%"><span><?php echo $cd['occupancy']; ?>%</span></div>
              <div class="col-label"><?php echo $cd['display']; ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="timeline-panel">
        <div class="timeline-head">
          <h3>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Dòng biến động — <?php echo $timeline_range_label; ?>
          </h3>
          <span class="timeline-count"><?php echo $timeline_count; ?> biến động</span>
        </div>

        <div class="timeline-body">
          <?php if (empty($timeline)): ?>
              <p style="padding: 20px; text-align: center; color: #666;">Không có biến động nào trong khoảng thời gian đã chọn.</p>
          <?php else: ?>
              <?php foreach ($timeline as $ev): 
                  $avatar_class = getAvatarClass($ev['user_role']);
                  $initials = getInitials($ev['user']);
                  $icon_map = [
                      'in' => 'icon-in',
                      'out' => 'icon-out',
                      'transfer' => 'icon-transfer',
                      'maint' => 'icon-maint',
                      'clean' => 'icon-clean'
                  ];
                  $icon_class = $icon_map[$ev['type']] ?? 'icon-in';
              ?>
              <div class="timeline-item <?php echo $ev['type']; ?>">
                <div class="tl-time"><?php echo $ev['time']; ?></div>
                <div class="tl-marker">
                  <div class="tl-icon <?php echo $icon_class; ?>">
                    <?php if ($ev['type'] == 'in'): ?>
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <?php else: ?>
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="tl-content">
                  <div class="tl-title"><?php echo htmlspecialchars($ev['title']); ?></div>
                  <div class="tl-meta"><?php echo htmlspecialchars($ev['meta']); ?></div>
                  <div class="tl-note"><?php echo htmlspecialchars($ev['note']); ?></div>
                </div>
                <div class="tl-user">
                  <div class="mini-avatar <?php echo $avatar_class; ?>"><?php echo $initials; ?></div>
                  <span><?php echo htmlspecialchars($ev['user']); ?></span>
                </div>
              </div>
              <?php endforeach; ?>
          <?php endif; ?>

          <?php if ($timeline_count >= 20): ?>
          <div class="timeline-more">
            <button class="btn-more">Xem thêm biến động khác</button>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="info-panels">

        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
              Cảnh báo quá tải
            </h3>
          </div>
          <div class="info-body">
            <?php if (empty($overload_data)): ?>
                <p style="padding: 10px; color: #666;">Không có khoa nào quá tải.</p>
            <?php else: ?>
                <?php foreach (array_slice($overload_data, 0, 4) as $ol): 
                    $level = $ol['occ'] >= 90 ? 'danger' : 'warning';
                ?>
                <div class="overload-item <?php echo $level; ?>">
                  <div class="overload-head">
                    <div class="dept-name"><?php echo htmlspecialchars($ol['ten']); ?></div>
                    <div class="overload-percent"><?php echo $ol['occ']; ?>%</div>
                  </div>
                  <div class="overload-bar">
                    <div class="bar-fill <?php echo $level; ?>" style="width: <?php echo $ol['occ']; ?>%"></div>
                  </div>
                  <div class="overload-meta"><?php echo $ol['used']; ?>/<?php echo $ol['beds']; ?> giường đang sử dụng · <strong><?php echo $ol['occ'] >= 90 ? 'Nguy cơ quá tải' : 'Đang chú ý'; ?></strong></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="info-panel">
          <div class="info-head">
            <h3>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
              Thống kê nhanh
            </h3>
          </div>
          <div class="info-body">
            <div class="quick-stat-grid">
              <div class="quick-stat">
                <div class="qs-lbl">Thời gian nằm TB</div>
                <div class="qs-val">5,4 <small>ngày</small></div>
              </div>
              <div class="quick-stat">
                <div class="qs-lbl">Tần suất luân chuyển</div>
                <div class="qs-val">6,8 <small>lần/tháng</small></div>
              </div>
              <div class="quick-stat">
                <div class="qs-lbl">Công suất TB</div>
                <div class="qs-val"><?php echo !empty($chart_data) ? round(array_sum(array_column($chart_data, 'occupancy')) / count($chart_data)) : 0; ?>%</div>
              </div>
              <div class="quick-stat">
                <div class="qs-lbl">Tổng biến động</div>
                <div class="qs-val"><?php echo $tong_bien_dong; ?></div>
              </div>
            </div>

            <div class="alert-item info">
              <strong>Nhập viện:</strong> <?php echo $tong_nhap_vien; ?> ca trong kỳ báo cáo.
            </div>
            <div class="alert-item warning">
              <strong>Xuất viện:</strong> <?php echo $tong_xuat_vien; ?> ca trong kỳ báo cáo.
            </div>
            <div class="alert-item success">
              <strong>Tăng ròng:</strong> <?php echo ($tang_rong >= 0 ? '+' : '') . $tang_rong; ?> bệnh nhân nội trú.
            </div>
          </div>
        </div>

      </div>

    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Tổng biến động: <strong><?php echo $tong_bien_dong; ?></strong> · Nhập: <strong><?php echo $tong_nhap_vien; ?></strong> · Xuất: <strong><?php echo $tong_xuat_vien; ?></strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo htmlspecialchars($ho_ten_nv); ?> — <?php echo htmlspecialchars($vai_tro_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>

</div>

<script>
document.querySelectorAll('.tree:not(.type-tree) li').forEach(function (item) {
  item.addEventListener('click', function () {
    var parent = this.closest('.tree');
    parent.querySelectorAll('li').forEach(function (i) { i.classList.remove('active'); });
    this.classList.add('active');
  });
});

document.querySelectorAll('.type-tree li').forEach(function (item) {
  item.addEventListener('click', function () {
    document.querySelectorAll('.type-tree li').forEach(function (i) { i.classList.remove('active'); });
    this.classList.add('active');
    var type = this.dataset.type;
    document.querySelectorAll('.timeline-item').forEach(function (tl) {
      if (type === 'all' || tl.classList.contains(type)) {
        tl.style.display = '';
      } else {
        tl.style.display = 'none';
      }
    });
  });
});

function formatYMD(dateObj) {
  var y = dateObj.getFullYear();
  var m = String(dateObj.getMonth() + 1).padStart(2, '0');
  var d = String(dateObj.getDate()).padStart(2, '0');
  return y + '-' + m + '-' + d;
}

document.querySelectorAll('.quick-chip').forEach(function (chip) {
  chip.addEventListener('click', function () {
    var form = document.querySelector('form.filter-bar');
    var fromInput = form ? form.querySelector('input[name="from"]') : null;
    var toInput = form ? form.querySelector('input[name="to"]') : null;
    if (!form || !fromInput || !toInput) return;

    var label = this.textContent.trim();
    var now = new Date();
    var start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    var end = new Date(now.getFullYear(), now.getMonth(), now.getDate());

    if (label === 'Hôm nay') {
    } else if (label === 'Hôm qua') {
      start.setDate(start.getDate() - 1);
      end.setDate(end.getDate() - 1);
    } else if (label === 'Tuần này') {
      var day = start.getDay();
      var diffToMonday = (day === 0) ? 6 : day - 1;
      start.setDate(start.getDate() - diffToMonday);
    } else if (label === 'Tháng này') {
      start = new Date(now.getFullYear(), now.getMonth(), 1);
    } else if (label === 'Quý này') {
      var quarterStartMonth = Math.floor(now.getMonth() / 3) * 3;
      start = new Date(now.getFullYear(), quarterStartMonth, 1);
    } else if (label === 'Tùy chọn') {
      fromInput.focus();
      return;
    }

    fromInput.value = formatYMD(start);
    toInput.value = formatYMD(end);
    form.submit();
  });
});

document.querySelectorAll('.timeline-item').forEach(function (item) {
  item.addEventListener('click', function () {
    document.querySelectorAll('.timeline-item').forEach(function (i) { i.classList.remove('selected'); });
    this.classList.add('selected');
  });
});

var btnMore = document.querySelector('.btn-more');
if (btnMore) {
  btnMore.addEventListener('click', function () {
    alert('Tải thêm biến động...');
  });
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
</script>

</body>
</html>