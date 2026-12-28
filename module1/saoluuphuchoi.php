<?php
/**
 * ============================================================
 * TRANG SAO LƯU & PHỤC HỒI DỮ LIỆU
 * Hệ thống Quản lý Giường bệnh — Bệnh viện Đa khoa Tâm Trí Cao Lãnh
 * ------------------------------------------------------------
 * - Sao lưu: chạy mysqldump thật, lưu file .sql vào thư mục  <gốc web>/backups/
 *   và ghi lịch sử vào bảng SAO_LUU.
 * - Phục hồi: từ bản đã sao lưu hoặc từ file .sql tải lên (chạy bằng mysql client).
 * - Sao lưu tự động: dùng Task Scheduler (Windows) / cron gọi lệnh
 *       php saoluuphuchoi.php auto
 *   Lệnh này chỉ sao lưu khi Cấu hình chung đã bật "Sao lưu tự động"
 *   và lịch (mục bên dưới) đã đến hạn.
 * Chỉ Quản trị viên được vào trang này.
 *
 * Nếu mysqldump / mysql không nằm trong PATH và không ở thư mục XAMPP mặc định,
 * khai báo đường dẫn ở đầu config/database.php, ví dụ:
 *     define('MYSQLDUMP_PATH', 'D:\\XAMPP-PHP\\xampp\\mysql\\bin\\mysqldump.exe');
 *     define('MYSQL_PATH',     'D:\\XAMPP-PHP\\xampp\\mysql\\bin\\mysql.exe');
 * ============================================================
 */

// ==================== HẰNG SỐ ====================
// Nhóm dữ liệu có thể sao lưu: khóa => [nhãn, danh sách bảng]
const SL_NHOM = [
    'database'   => ['Cơ sở dữ liệu giường bệnh', ['BENH_NHAN', 'TIEP_NHAN_NOI_TRU', 'GIUONG', 'PHAN_GIUONG', 'TRANG_THAI_GIUONG', 'DANG_KY_CA_TRUC']],
    'categories' => ['Danh mục khoa / buồng',     ['TANG', 'KHOA', 'LOAI_PHONG', 'PHONG']],
    'users'      => ['Hồ sơ người dùng và phân quyền', ['TAI_KHOAN', 'PHAN_QUYEN']],
    'logs'       => ['Nhật ký truy cập',          ['NHAT_KY_TRUY_CAP']],
    'config'     => ['Cấu hình hệ thống',         ['CAU_HINH']],
];
const SL_VIEW = ['VIEW_BENH_NHAN_NOI_TRU', 'VIEW_DANH_SACH_GIUONG', 'VIEW_GIUONG_TRONG', 'VIEW_LICH_SU_GIUONG', 'VIEW_PHONG_THONG_KE'];
// Lịch sao lưu: khóa lưu trong CAU_HINH => [nhãn, số giây tối thiểu giữa hai lần sao lưu tự động]
const SL_LICH = [
    'NGAY'  => ['Mỗi ngày (khuyến nghị 19:00)', 23 * 3600],
    '12GIO' => ['Mỗi 12 giờ',                         11 * 3600],
    'TUAN'  => ['Mỗi tuần (Chủ nhật)',                6 * 86400 + 23 * 3600],
    'KHONG' => ['Không tự động',                      null],
];
const SL_KICH_THUOC_TOI_DA_TAI_LEN = 524288000; // 500 MB (còn bị giới hạn bởi php.ini)

// ==================== HÀM HỖ TRỢ (đặt trước để dùng cả khi chạy dòng lệnh) ====================
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function slThuMuc(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
}

/** Kiểm tra một hàm PHP có bị tắt trong php.ini hay không. */
function slHamBiTat(string $ten): bool
{
    $ds = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    return in_array($ten, $ds, true);
}

/** Tạo thư mục sao lưu (nếu chưa có) và chặn truy cập trực tiếp từ web. */
function slChuanBiThuMuc(): ?string
{
    $d = slThuMuc();
    if (!is_dir($d) && !@mkdir($d, 0775, true) && !is_dir($d)) {
        return 'Không tạo được thư mục sao lưu: ' . $d;
    }
    if (!is_writable($d)) {
        return 'Thư mục sao lưu không ghi được: ' . $d;
    }
    if (!is_file($d . '/.htaccess')) {
        @file_put_contents($d . '/.htaccess', "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
    }
    if (!is_file($d . '/index.html')) {
        @file_put_contents($d . '/index.html', '');
    }
    return null;
}

/** Tìm chương trình dòng lệnh (mysqldump, mysql). $tenCoThe: các tên có thể có, $hang: tên hằng khai báo đường dẫn. */
function slTimLenh(array $tenCoThe, string $hang): ?string
{
    if (defined($hang) && is_file((string)constant($hang))) {
        return (string)constant($hang);
    }
    $win = DIRECTORY_SEPARATOR === '\\';
    $thuMuc = $win
        ? [
            // [MODIFIED] Thêm đường dẫn XAMPP thực tế của bạn lên đầu danh sách
            'D:\\XAMPP-PHP\\xampp\\mysql\\bin',
            'C:\\xampp\\mysql\\bin',
            'D:\\xampp\\mysql\\bin',
            'E:\\xampp\\mysql\\bin',
            'C:\\wamp64\\bin\\mysql',
            'C:\\laragon\\bin\\mysql',
          ]
        : ['/usr/bin', '/usr/local/bin', '/usr/local/mysql/bin', '/opt/lampp/bin', '/Applications/XAMPP/xamppfiles/bin'];
    foreach (explode(PATH_SEPARATOR, (string)getenv('PATH')) as $p) {
        if ($p !== '') {
            $thuMuc[] = $p;
        }
    }
    foreach ($thuMuc as $d) {
        foreach ($tenCoThe as $ten) {
            $f = rtrim($d, '/\\') . DIRECTORY_SEPARATOR . $ten . ($win ? '.exe' : '');
            if (is_file($f)) {
                return $f;
            }
        }
    }
    return null;
}

/** Tạo file cấu hình tạm chứa thông tin đăng nhập MySQL (để không đưa mật khẩu lên dòng lệnh). */
function slTaoCnf(array $kn): string
{
    $f = tempnam(sys_get_temp_dir(), 'slcnf');
    // [MODIFIED] Sửa lỗi Arrow Function cho PHP < 7.4
    $esc = function($s) { return str_replace(['\\', '"'], ['\\\\', '\\"'], (string)$s); };
    $noiDung = "[client]\nuser=\"" . $esc($kn['user']) . "\"\npassword=\"" . $esc($kn['pass']) . "\"\nhost=\"" . $esc($kn['host']) . "\"\nport=" . (int)$kn['port'] . "\n";
    file_put_contents($f, $noiDung);
    @chmod($f, 0600);
    return $f;
}

/**
 * Chạy một lệnh dòng lệnh. Trả về [mã thoát, nội dung stderr].
 * [MODIFIED] Tự động fallback sang exec() nếu proc_open bị tắt trong php.ini.
 */
function slChay(array $lenh, ?string $nhapTuTep = null): array
{
    $null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';

    // Cách 1: Dùng proc_open nếu có sẵn
    if (function_exists('proc_open') && !slHamBiTat('proc_open')) {
        $mo = [
            0 => $nhapTuTep !== null ? ['file', $nhapTuTep, 'r'] : ['file', $null, 'r'],
            1 => ['file', $null, 'w'],
            2 => ['pipe', 'w'],
        ];
        $tienTrinh = @proc_open($lenh, $mo, $pipes, null, null, ['bypass_shell' => true]);
        if (is_resource($tienTrinh)) {
            $loi = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $ma = proc_close($tienTrinh);
            return [$ma, trim((string)$loi)];
        }
    }

    // Cách 2: Fallback dùng exec() nếu proc_open không khả dụng
    if (!function_exists('exec') || slHamBiTat('exec')) {
        return [-1, 'Cả proc_open và exec đều bị tắt trong php.ini. Hãy mở một trong hai hàm này trong php.ini rồi khởi động lại Apache.'];
    }

    // Ghép lệnh: cmd arg1 arg2 ... < input > NUL 2> tempfile
    $cmd = '';
    foreach ($lenh as $arg) {
        $cmd .= ($cmd !== '' ? ' ' : '') . escapeshellarg((string)$arg);
    }
    $tempErr = tempnam(sys_get_temp_dir(), 'slerr');
    if ($nhapTuTep !== null) {
        $cmd .= ' < ' . escapeshellarg($nhapTuTep);
    } else {
        $cmd .= ' < ' . escapeshellarg($null);
    }
    $cmd .= ' > ' . escapeshellarg($null);
    $cmd .= ' 2> ' . escapeshellarg($tempErr);

    $out = [];
    $ma = 0;
    @exec($cmd, $out, $ma);
    $loi = is_file($tempErr) ? (string)file_get_contents($tempErr) : '';
    @unlink($tempErr);
    return [(int)$ma, trim($loi)];
}

function slDungLuong($byte): string
{
    $byte = (float)$byte;
    foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $dv) {
        if ($byte < 1024 || $dv === 'TB') {
            return ($i === 0 ? (string)(int)$byte : rtrim(rtrim(number_format($byte, 1, '.', ''), '0'), '.')) . ' ' . $dv;
        }
        $byte /= 1024;
    }
    return '';
}

function slDocCauHinh(PDO $pdo): array
{
    $cfg = ['tu_dong_sao_luu' => '1', 'lich_sao_luu' => 'NGAY', 'so_ban_giu' => '30', 'mui_gio' => 'Asia/Ho_Chi_Minh'];
    foreach ($pdo->query("SELECT MaCauHinh, GiaTri FROM CAU_HINH WHERE MaCauHinh IN ('tu_dong_sao_luu','lich_sao_luu','so_ban_giu','mui_gio')")->fetchAll() as $r) {
        $cfg[$r['MaCauHinh']] = $r['GiaTri'];
    }
    if (!isset(SL_LICH[$cfg['lich_sao_luu']])) {
        $cfg['lich_sao_luu'] = 'NGAY';
    }
    $cfg['so_ban_giu'] = (string)min(365, max(1, (int)$cfg['so_ban_giu']));
    return $cfg;
}

/** Khóa tránh hai tác vụ sao lưu / phục hồi chạy cùng lúc. */
function slKhoa()
{
    $f = @fopen(slThuMuc() . '/.lock', 'c');
    if (!$f || !flock($f, LOCK_EX | LOCK_NB)) {
        return null;
    }
    return $f;
}

/**
 * Sao lưu các nhóm dữ liệu vào một file .sql và ghi lịch sử vào SAO_LUU.
 * Trả về ['ok' => bool, 'ten' => tên tệp, 'msg' => thông báo, 'kichThuoc' => byte].
 */
function slTaoSaoLuu(PDO $pdo, array $kn, array $nhom, string $loai, ?int $nguoi, string $tienTo = 'sao_luu', ?string $ghiChu = null): array
{
    $nhom = array_values(array_intersect(array_keys(SL_NHOM), $nhom));
    if (!$nhom) {
        return ['ok' => false, 'ten' => '', 'msg' => 'Vui lòng chọn ít nhất một nhóm dữ liệu để sao lưu.', 'kichThuoc' => 0];
    }
    if ($loi = slChuanBiThuMuc()) {
        return ['ok' => false, 'ten' => '', 'msg' => $loi, 'kichThuoc' => 0];
    }
    $dump = slTimLenh(['mysqldump', 'mariadb-dump'], 'MYSQLDUMP_PATH');
    if (!$dump) {
        return ['ok' => false, 'ten' => '', 'msg' => 'Không tìm thấy chương trình mysqldump. Hãy khai báo MYSQLDUMP_PATH trong config/database.php.', 'kichThuoc' => 0];
    }

    $ten = $tienTo . '_' . date('Ymd_His') . '_' . substr(bin2hex(random_bytes(2)), 0, 4) . '.sql';
    $duongDan = slThuMuc() . DIRECTORY_SEPARATOR . $ten;

    $bang = [];
    foreach ($nhom as $k) {
        $bang = array_merge($bang, SL_NHOM[$k][1]);
    }
    $day = count($nhom) === count(SL_NHOM);          // đủ mọi nhóm: lấy luôn view và stored procedure
    if ($day) {
        $bang = array_merge($bang, SL_VIEW);
    }

    // Chỉ sao lưu bảng / view đang tồn tại, để cơ sở dữ liệu bị thiếu một mục vẫn sao lưu được phần còn lại
    $tonTai = [];
    foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $tonTai[strtoupper($t)] = $t;
    }
    $bangThat = [];
    $thieu = [];
    foreach ($bang as $b) {
        if (isset($tonTai[strtoupper($b)])) {
            $bangThat[] = $tonTai[strtoupper($b)];
        } else {
            $thieu[] = $b;
        }
    }
    if (!$bangThat) {
        return ['ok' => false, 'ten' => '', 'msg' => 'Không có bảng nào để sao lưu trong cơ sở dữ liệu.', 'kichThuoc' => 0];
    }
    if ($thieu) {
        $ghiChu = mb_substr(trim(($ghiChu ? $ghiChu . '. ' : '') . 'Bỏ qua mục không tồn tại: ' . implode(', ', $thieu)), 0, 250);
    }

    $cnf = slTaoCnf($kn);
    $lenh = [$dump, '--defaults-extra-file=' . $cnf, '--single-transaction', '--default-character-set=utf8mb4', '--result-file=' . $duongDan];
    // mysqldump bản MySQL 8 cần tắt column-statistics khi nối vào MariaDB
    if (function_exists('shell_exec') && !slHamBiTat('shell_exec')) {
        $phienBan = @shell_exec(escapeshellarg($dump) . ' --version 2>&1');
        if ($phienBan && stripos($phienBan, 'MariaDB') === false && preg_match('/Ver 8\./', $phienBan)) {
            $lenh[] = '--column-statistics=0';
        }
    }
    if ($day) {
        $lenh[] = '--routines';
    }
    $lenh[] = $kn['db'];
    $lenh = array_merge($lenh, $bangThat);

    [$ma, $stderr] = slChay($lenh);
    @unlink($cnf);

    $kichThuoc = is_file($duongDan) ? (int)filesize($duongDan) : 0;
    $hopLe = ($ma === 0 && $kichThuoc > 0);
    if ($hopLe) {
        $fp = fopen($duongDan, 'rb');
        fseek($fp, max(0, $kichThuoc - 4096));
        $duoi = (string)fread($fp, 4096);
        fclose($fp);
        $hopLe = strpos($duoi, 'Dump completed') !== false;
        if (!$hopLe && $stderr === '') {
            $stderr = 'File sao lưu không hoàn chỉnh.';
        }
    }
    if (!$hopLe) {
        @unlink($duongDan);
    }

    $thongDiep = $hopLe ? '' : mb_substr($stderr !== '' ? $stderr : 'mysqldump trả về mã lỗi ' . $ma, 0, 250);
    try {
        $pdo->prepare('INSERT INTO SAO_LUU (Loai, TenTep, KichThuoc, PhamVi, TrangThai, NguoiThucHien, GhiChu) VALUES (?,?,?,?,?,?,?)')
            ->execute([$loai, $ten, $hopLe ? $kichThuoc : 0, implode(',', $nhom), $hopLe ? 'THANH_CONG' : 'THAT_BAI', $nguoi, $hopLe ? $ghiChu : $thongDiep]);
    } catch (Throwable $e) {
        error_log('[saoluu] ' . $e->getMessage());
    }
    return $hopLe
        ? ['ok' => true, 'ten' => $ten, 'msg' => 'Đã sao lưu thành công: ' . $ten . ' (' . slDungLuong($kichThuoc) . ').'
            . ($thieu ? ' Lưu ý: bỏ qua mục không tồn tại trong cơ sở dữ liệu: ' . implode(', ', $thieu) . '.' : ''), 'kichThuoc' => $kichThuoc]
        : ['ok' => false, 'ten' => $ten, 'msg' => 'Sao lưu thất bại: ' . $thongDiep, 'kichThuoc' => 0];
}

/** Xóa các bản sao lưu cũ vượt quá số lượng giữ lại, và các dòng thất bại quá 30 ngày. Trả về số bản đã xóa. */
function slDonDep(PDO $pdo, int $giuLai): int
{
    $giuLai = max(1, $giuLai);
    $xoa = 0;
    $dong = $pdo->query("SELECT MaSaoLuu, TenTep FROM SAO_LUU WHERE TrangThai = 'THANH_CONG'
                           ORDER BY ThoiGian DESC, MaSaoLuu DESC LIMIT 18446744073709551615 OFFSET " . $giuLai)->fetchAll();
    foreach ($dong as $r) {
        if (preg_match('/^[A-Za-z0-9_.-]+\.sql$/', $r['TenTep'])) {
            @unlink(slThuMuc() . DIRECTORY_SEPARATOR . $r['TenTep']);
        }
        $pdo->prepare('DELETE FROM SAO_LUU WHERE MaSaoLuu = ?')->execute([$r['MaSaoLuu']]);
        $xoa++;
    }
    $pdo->exec("DELETE FROM SAO_LUU WHERE TrangThai = 'THAT_BAI' AND ThoiGian < (NOW() - INTERVAL 30 DAY)");
    return $xoa;
}

/** Đã đến hạn sao lưu tự động chưa (dựa vào bản tự động thành công gần nhất). */
function slDenHan(PDO $pdo, string $lich): bool
{
    $gioiHan = SL_LICH[$lich][1] ?? null;
    if ($gioiHan === null) {
        return false;
    }
    $cuoi = $pdo->query("SELECT MAX(ThoiGian) FROM SAO_LUU WHERE Loai = 'TU_DONG' AND TrangThai = 'THANH_CONG'")->fetchColumn();
    return !$cuoi || (time() - strtotime($cuoi)) >= $gioiHan;
}

/**
 * Kiểm tra file .sql trước khi phục hồi. Trả về null nếu ổn, hoặc câu mô tả lỗi.
 * $quetNguyHiem = true: quét thêm các câu lệnh không được phép (dùng cho file tải lên).
 */
function slKiemTraTep(string $duongDan, bool $quetNguyHiem): ?string
{
    $kichThuoc = (int)@filesize($duongDan);
    if ($kichThuoc <= 0) {
        return 'File rỗng hoặc không đọc được.';
    }
    $fp = fopen($duongDan, 'rb');
    $dau = (string)fread($fp, 2048);
    if (!preg_match('/--\s+(MySQL|MariaDB)\s+dump/i', $dau)) {
        fclose($fp);
        return 'File không phải bản sao lưu do mysqldump tạo ra.';
    }
    fseek($fp, max(0, $kichThuoc - 4096));
    $duoi = (string)fread($fp, 4096);
    if (strpos($duoi, 'Dump completed') === false) {
        fclose($fp);
        return 'File sao lưu không hoàn chỉnh (thiếu phần kết thúc), có thể bị cắt ngang.';
    }
    if ($quetNguyHiem) {
        $choPhep = [];
        foreach (SL_NHOM as [, $dsBang]) {
            $choPhep = array_merge($choPhep, $dsBang);
        }
        $choPhep = array_flip(array_map('strtoupper', array_merge($choPhep, SL_VIEW)));
        rewind($fp);
        while (($dong = fgets($fp)) !== false) {
            if (strncmp($dong, 'INSERT INTO ', 12) === 0 || $dong[0] === '(' || strncmp($dong, '--', 2) === 0) {
                continue;     // dòng dữ liệu và chú thích
            }
            $d = preg_replace('/^\s*\/\*!\d+\s*/', '', $dong);
            if (preg_match('/^\s*(DROP\s+DATABASE|CREATE\s+DATABASE|USE\s|GRANT\s|REVOKE\s|CREATE\s+USER|ALTER\s+USER|DROP\s+USER|RENAME\s+USER|SET\s+PASSWORD|SHUTDOWN|LOAD\s+DATA|INSTALL\s+|SYSTEM\s|SOURCE\s|\\\\!|\\\\\.)/i', $d)
                || preg_match('/\bINTO\s+(OUTFILE|DUMPFILE)\b/i', $d) || preg_match('/\bLOAD_FILE\s*\(/i', $d)) {
                fclose($fp);
                return 'File chứa câu lệnh không được phép: ' . mb_substr(trim($d), 0, 60);
            }
            if (preg_match('/^\s*(?:DROP\s+TABLE(?:\s+IF\s+EXISTS)?|CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|DROP\s+VIEW(?:\s+IF\s+EXISTS)?|LOCK\s+TABLES|INSERT\s+INTO)\s+`?([A-Za-z0-9_]+)`?/i', $d, $m)
                && !isset($choPhep[strtoupper($m[1])])) {
                fclose($fp);
                return 'File có bảng không thuộc hệ thống này: ' . $m[1];
            }
        }
    }
    fclose($fp);
    return null;
}

/**
 * Chép file sao lưu sang file tạm, bỏ mệnh đề DEFINER=... (view, trigger, thủ tục lưu sẵn).
 * Nhờ đó phục hồi được cả khi người dùng tạo ra bản sao lưu không tồn tại trên máy chủ này.
 */
function slLamSachDefiner(string $nguon, string $dich): bool
{
    $vao = @fopen($nguon, 'rb');
    $ra = @fopen($dich, 'wb');
    if (!$vao || !$ra) {
        return false;
    }
    while (($dong = fgets($vao)) !== false) {
        if (strncmp($dong, 'INSERT INTO ', 12) !== 0 && strpos($dong, 'DEFINER') !== false) {
            $dong = preg_replace('/\s*DEFINER\s*=\s*(?:`[^`]*`|[^\s@`*]+)(?:@(?:`[^`]*`|[^\s*`]+))?/i', '', $dong);
        }
        fwrite($ra, $dong);
    }
    fclose($vao);
    return fclose($ra);
}

/** Phục hồi từ một file .sql bằng mysql client. Trả về null nếu thành công, hoặc thông báo lỗi. */
function slChayPhucHoi(array $kn, string $duongDan): ?string
{
    $mysql = slTimLenh(['mysql', 'mariadb'], 'MYSQL_PATH');
    if (!$mysql) {
        return 'Không tìm thấy chương trình mysql. Hãy khai báo MYSQL_PATH trong config/database.php.';
    }
    $tam = slThuMuc() . DIRECTORY_SEPARATOR . '.phuchoi_' . bin2hex(random_bytes(6)) . '.sql';
    if (!slLamSachDefiner($duongDan, $tam)) {
        @unlink($tam);
        return 'Không tạo được tệp tạm trong thư mục sao lưu để phục hồi.';
    }
    $cnf = slTaoCnf($kn);
    [$ma, $stderr] = slChay([$mysql, '--defaults-extra-file=' . $cnf, '--default-character-set=utf8mb4', $kn['db']], $tam);
    @unlink($cnf);
    @unlink($tam);
    if ($ma === 0) {
        return null;
    }
    // Lấy dòng "ERROR ..." của mysql thay vì cả câu lệnh SQL bị lỗi
    $thongDiep = $stderr;
    if (preg_match_all('/^ERROR[^\r\n]*/m', $stderr, $m)) {
        $thongDiep = implode(' ', array_slice($m[0], 0, 2));
    }
    return mb_substr($thongDiep !== '' ? $thongDiep : 'mysql trả về mã lỗi ' . $ma, 0, 300);
}

function slTenTepHopLe(string $ten): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_.-]+\.sql$/', $ten);
}

// ==================== CHẠY TỪ DÒNG LỆNH: php saoluuphuchoi.php auto ====================
if (PHP_SAPI === 'cli') {
    require_once __DIR__ . '/../config/database.php';
    if (($argv[1] ?? '') !== 'auto') {
        fwrite(STDERR, "Cách dùng: php saoluuphuchoi.php auto\n");
        exit(2);
    }
    if (!$ketNoiThanhCong) {
        fwrite(STDERR, "Không kết nối được cơ sở dữ liệu.\n");
        exit(1);
    }
    $cfg = slDocCauHinh($pdo);
    date_default_timezone_set($cfg['mui_gio'] ?: 'Asia/Ho_Chi_Minh');
    if ($cfg['tu_dong_sao_luu'] !== '1' || $cfg['lich_sao_luu'] === 'KHONG') {
        echo "Sao lưu tự động đang tắt trong cấu hình.\n";
        exit(0);
    }
    if (!slDenHan($pdo, $cfg['lich_sao_luu'])) {
        echo "Chưa đến hạn sao lưu.\n";
        exit(0);
    }
    if ($loi = slChuanBiThuMuc()) {
        fwrite(STDERR, $loi . "\n");
        exit(1);
    }
    $khoa = slKhoa();
    if (!$khoa) {
        fwrite(STDERR, "Đang có tác vụ sao lưu hoặc phục hồi khác chạy.\n");
        exit(1);
    }
    $knCli = ['host' => $host, 'port' => $port, 'db' => $dbname, 'user' => $username, 'pass' => $password];
    $kq = slTaoSaoLuu($pdo, $knCli, array_keys(SL_NHOM), 'TU_DONG', null, 'sao_luu_tu_dong');
    if ($kq['ok']) {
        $xoa = slDonDep($pdo, (int)$cfg['so_ban_giu']);
        echo $kq['msg'] . ($xoa ? " Đã xóa $xoa bản cũ." : '') . "\n";
        exit(0);
    }
    fwrite(STDERR, $kq['msg'] . "\n");
    exit(1);
}

// ==================== TRANG WEB ====================
require_once __DIR__ . '/../config/auth.php';
yeuCauAdmin();   // chỉ Quản trị viên
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
if (!$ketNoiThanhCong) {
    http_response_code(500);
    echo 'Không kết nối được cơ sở dữ liệu. Vui lòng kiểm tra lại cấu hình kết nối.';
    error_log('[saoluu] ' . $loiKetNoi);
    exit;
}

$cfg = slDocCauHinh($pdo);
try {
    date_default_timezone_set($cfg['mui_gio'] ?: 'Asia/Ho_Chi_Minh');
} catch (Throwable $e) {
    date_default_timezone_set('Asia/Ho_Chi_Minh');
}
$kn = ['host' => $host, 'port' => $port, 'db' => $dbname, 'user' => $username, 'pass' => $password];
$maToi = (int)($_SESSION['user_id'] ?? 0);

function slFlash(string $loai, string $nd): void
{
    $_SESSION['flash_saoluu'] = ['loai' => $loai, 'nd' => $nd];
}

// ---------- Tải một bản sao lưu về máy ----------
if (isset($_GET['tai'])) {
    $ten = (string)$_GET['tai'];
    $st = $pdo->prepare("SELECT COUNT(*) FROM SAO_LUU WHERE TenTep = ? AND TrangThai = 'THANH_CONG'");
    $st->execute([$ten]);
    $f = slThuMuc() . DIRECTORY_SEPARATOR . $ten;
    if (slTenTepHopLe($ten) && (int)$st->fetchColumn() === 1 && is_file($f)) {
        ghiNhatKy($pdo, 'SUA', 'Bản sao lưu ' . $ten, 'THANH_CONG', 'Tải bản sao lưu về máy');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $ten . '"');
        header('Content-Length: ' . filesize($f));
        readfile($f);
        exit;
    }
    slFlash('error', 'Không tìm thấy bản sao lưu cần tải.');
    header('Location: saoluuphuchoi.php');
    exit;
}

// ---------- Xử lý sao lưu / phục hồi / lưu cài đặt ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    set_time_limit(0);
    ignore_user_abort(true);
    $hanhDong = (string)($_POST['action'] ?? '');

    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        slFlash('error', 'Tệp tải lên vượt quá giới hạn của máy chủ (post_max_size = ' . ini_get('post_max_size') . ', upload_max_filesize = ' . ini_get('upload_max_filesize') . '). Hãy tăng giá trị trong php.ini hoặc dùng bản sao lưu có sẵn.');
    } elseif (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        slFlash('error', 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang rồi thử lại.');
    } else {
        try {
            // Lưu lịch và số bản giữ lại (dùng cho cả "Lưu cài đặt" và "Sao lưu ngay")
            if (in_array($hanhDong, ['save_settings', 'backup'], true)) {
                $lich = (string)($_POST['schedule'] ?? $cfg['lich_sao_luu']);
                if (!isset(SL_LICH[$lich])) {
                    $lich = $cfg['lich_sao_luu'];
                }
                $giu = min(365, max(1, (int)($_POST['keep_count'] ?? $cfg['so_ban_giu'])));
                $upsert = $pdo->prepare('INSERT INTO CAU_HINH (MaCauHinh, GiaTri) VALUES (?, ?) ON DUPLICATE KEY UPDATE GiaTri = VALUES(GiaTri)');
                $upsert->execute(['lich_sao_luu', $lich]);
                $upsert->execute(['so_ban_giu', (string)$giu]);
                $cfg['lich_sao_luu'] = $lich;
                $cfg['so_ban_giu'] = (string)$giu;
            }

            if ($hanhDong === 'save_settings') {
                ghiNhatKy($pdo, 'SUA', 'Cài đặt sao lưu', 'THANH_CONG', 'Lịch ' . $cfg['lich_sao_luu'] . ', giữ ' . $cfg['so_ban_giu'] . ' bản');
                slFlash('success', 'Đã lưu cài đặt sao lưu.');

            } elseif ($hanhDong === 'backup') {
                $nhom = isset($_POST['scope']) && is_array($_POST['scope']) ? array_map('strval', $_POST['scope']) : [];
                $khoa = null;
                if (!($loi = slChuanBiThuMuc())) {
                    $khoa = slKhoa();
                }
                if ($loi) {
                    slFlash('error', $loi);
                } elseif (!$khoa) {
                    slFlash('error', 'Đang có tác vụ sao lưu hoặc phục hồi khác, vui lòng thử lại sau ít phút.');
                } else {
                    $kq = slTaoSaoLuu($pdo, $kn, $nhom, 'THU_CONG', $maToi);
                    if ($kq['ok']) {
                        $xoa = slDonDep($pdo, (int)$cfg['so_ban_giu']);
                        ghiNhatKy($pdo, 'THEM', 'Bản sao lưu ' . $kq['ten'], 'THANH_CONG', slDungLuong($kq['kichThuoc']));
                        slFlash('success', $kq['msg'] . ($xoa ? " Đã xóa $xoa bản cũ theo giới hạn giữ lại." : ''));
                    } else {
                        ghiNhatKy($pdo, 'THEM', 'Bản sao lưu', 'THAT_BAI', $kq['msg']);
                        slFlash('error', $kq['msg']);
                    }
                    flock($khoa, LOCK_UN);
                    fclose($khoa);
                }

            } elseif ($hanhDong === 'restore') {
                $upload = $_FILES['backup_upload'] ?? null;
                $coTaiLen = $upload && (int)$upload['error'] !== UPLOAD_ERR_NO_FILE;
                $kiemTra = isset($_POST['check_integrity']);
                $sanSao = isset($_POST['auto_backup']);
                $duongDan = '';
                $tenNguon = '';
                $tepTam = '';
                $loi = slChuanBiThuMuc();

                if (!$loi) {
                    if ($coTaiLen) {
                        if ((int)$upload['error'] !== UPLOAD_ERR_OK) {
                            $loi = ((int)$upload['error'] === UPLOAD_ERR_INI_SIZE || (int)$upload['error'] === UPLOAD_ERR_FORM_SIZE)
                                ? 'Tệp vượt quá giới hạn upload_max_filesize (' . ini_get('upload_max_filesize') . ') trong php.ini.'
                                : 'Tải tệp lên thất bại (mã lỗi ' . (int)$upload['error'] . ').';
                        } elseif (strtolower(pathinfo((string)$upload['name'], PATHINFO_EXTENSION)) !== 'sql') {
                            $loi = 'Chỉ chấp nhận tệp có đuôi .sql.';
                        } elseif ((int)$upload['size'] > SL_KICH_THUOC_TOI_DA_TAI_LEN) {
                            $loi = 'Tệp quá lớn (tối đa ' . slDungLuong(SL_KICH_THUOC_TOI_DA_TAI_LEN) . ').';
                        } else {
                            $tepTam = slThuMuc() . DIRECTORY_SEPARATOR . '.tailen_' . bin2hex(random_bytes(6)) . '.sql';
                            if (!move_uploaded_file($upload['tmp_name'], $tepTam)) {
                                $loi = 'Không lưu được tệp tải lên vào thư mục sao lưu.';
                            } else {
                                $duongDan = $tepTam;
                                $tenNguon = (string)$upload['name'];
                            }
                        }
                    } else {
                        $ten = trim((string)($_POST['backup_file'] ?? ''));
                        if ($ten === '') {
                            $loi = 'Vui lòng chọn bản sao lưu hoặc tệp .sql để phục hồi.';
                        } else {
                            $st = $pdo->prepare("SELECT COUNT(*) FROM SAO_LUU WHERE TenTep = ? AND TrangThai = 'THANH_CONG'");
                            $st->execute([$ten]);
                            $f = slThuMuc() . DIRECTORY_SEPARATOR . $ten;
                            if (!slTenTepHopLe($ten) || (int)$st->fetchColumn() !== 1 || !is_file($f)) {
                                $loi = 'Bản sao lưu đã chọn không tồn tại hoặc tệp đã bị xóa.';
                            } else {
                                $duongDan = $f;
                                $tenNguon = $ten;
                            }
                        }
                    }
                }

                $khoa = null;
                if (!$loi) {
                    $khoa = slKhoa();
                    if (!$khoa) {
                        $loi = 'Đang có tác vụ sao lưu hoặc phục hồi khác, vui lòng thử lại sau ít phút.';
                    }
                }
                if (!$loi && ($kiemTra || $coTaiLen)) {
                    $loi = slKiemTraTep($duongDan, $coTaiLen);
                    if ($loi) {
                        $loi = 'Kiểm tra tệp thất bại: ' . $loi;
                    }
                }
                $banTruoc = '';
                if (!$loi && $sanSao) {
                    $kqTruoc = slTaoSaoLuu($pdo, $kn, array_keys(SL_NHOM), 'THU_CONG', $maToi, 'truoc_phuc_hoi', 'Sao lưu tự động trước khi phục hồi');
                    if (!$kqTruoc['ok']) {
                        $loi = 'Không thể sao lưu an toàn trước khi phục hồi, đã hủy phục hồi. ' . $kqTruoc['msg'];
                    } else {
                        $banTruoc = $kqTruoc['ten'];
                    }
                }
                if (!$loi) {
                    $loi = slChayPhucHoi($kn, $duongDan);
                    if ($loi) {
                        $ketQuaLoi = 'Phục hồi thất bại: ' . $loi;
                        if ($banTruoc !== '') {
                            // Phục hồi dở dang có thể để dữ liệu ở trạng thái lỗi: tự đưa về bản đã sao lưu ngay trước đó
                            $lui = slChayPhucHoi($kn, slThuMuc() . DIRECTORY_SEPARATOR . $banTruoc);
                            $ketQuaLoi .= $lui === null
                                ? ' Hệ thống đã tự động khôi phục lại dữ liệu như trước khi phục hồi (' . $banTruoc . ').'
                                : ' Tự động khôi phục lại cũng thất bại (' . $lui . '). Hãy phục hồi thủ công từ bản ' . $banTruoc . '.';
                        }
                        $loi = $ketQuaLoi;
                        ghiNhatKy($pdo, 'SUA', 'Phục hồi dữ liệu', 'THAT_BAI', $tenNguon);
                    } else {
                        ghiNhatKy($pdo, 'SUA', 'Phục hồi dữ liệu', 'THANH_CONG', 'Từ ' . $tenNguon);
                        slFlash('success', 'Đã phục hồi dữ liệu từ ' . $tenNguon . '.' . ($banTruoc !== '' ? ' Bản sao lưu an toàn trước khi phục hồi: ' . $banTruoc . '.' : '')
                            . ' Nếu danh sách tài khoản thay đổi, hãy đăng nhập lại.');
                    }
                }
                if ($loi) {
                    slFlash('error', $loi);
                }
                if ($tepTam !== '') {
                    @unlink($tepTam);
                }
                if ($khoa) {
                    flock($khoa, LOCK_UN);
                    fclose($khoa);
                }
            } else {
                slFlash('error', 'Thao tác không hợp lệ.');
            }
        } catch (Throwable $e) {
            error_log('[saoluu] ' . $e->getMessage());
            slFlash('error', 'Đã xảy ra lỗi, vui lòng thử lại.');
        }
    }
    header('Location: saoluuphuchoi.php');
    exit;
}

// ==================== DỮ LIỆU HIỂN THỊ ====================
$thongBao = $_SESSION['flash_saoluu'] ?? null;
unset($_SESSION['flash_saoluu']);

$thuMuc = slThuMuc();
$lichSu = $pdo->query('SELECT s.*, t.HoTen FROM SAO_LUU s LEFT JOIN TAI_KHOAN t ON t.MaTaiKhoan = s.NguoiThucHien
                        ORDER BY s.ThoiGian DESC, s.MaSaoLuu DESC LIMIT 15')->fetchAll();
$danhSachPhucHoi = [];
foreach ($pdo->query("SELECT * FROM SAO_LUU WHERE TrangThai = 'THANH_CONG' ORDER BY ThoiGian DESC, MaSaoLuu DESC LIMIT 100")->fetchAll() as $r) {
    if (slTenTepHopLe($r['TenTep']) && is_file($thuMuc . DIRECTORY_SEPARATOR . $r['TenTep'])) {
        $danhSachPhucHoi[] = $r;
    }
}
$ganNhat = $pdo->query("SELECT * FROM SAO_LUU WHERE TrangThai = 'THANH_CONG' ORDER BY ThoiGian DESC, MaSaoLuu DESC LIMIT 1")->fetch();

$thuMucDoDung = is_dir($thuMuc) ? $thuMuc : dirname($thuMuc);
$dungLuongTrong = @disk_free_space($thuMucDoDung);
$dungLuongTong = @disk_total_space($thuMucDoDung);

$hoTenToi = $_SESSION['ho_ten'] ?? ($_SESSION['username'] ?? 'Quản trị viên');
$dongLenhTuDong = (DIRECTORY_SEPARATOR === '\\' ? 'C:\\xampp\\php\\php.exe' : 'php') . ' "' . __FILE__ . '" auto';
$nhomMacDinh = ['database', 'categories', 'users', 'config'];
$coMysqldump = (bool)slTimLenh(['mysqldump', 'mariadb-dump'], 'MYSQLDUMP_PATH');
// [MODIFIED] Kiểm tra xem có hàm nào chạy lệnh ngoài được không
$coChayLenh = (function_exists('proc_open') && !slHamBiTat('proc_open'))
           || (function_exists('exec') && !slHamBiTat('exec'));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Sao lưu &amp; Phục hồi — Hệ thống</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/saoluuphuchoi.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .sl-alert { border-radius: 6px; padding: 10px 14px; font-size: 13px; margin-bottom: 16px; word-break: break-word; }
  .sl-alert.success { color: #0b6a0b; background: #e3f4e3; border: 1px solid #c8e6c8; }
  .sl-alert.error { color: #a8231a; background: #fde7e5; border: 1px solid #f5d5d2; }
  .sl-alert.warn { color: #7a5107; background: #fdf3dd; border: 1px solid #f1dfb2; }
  .status-icon.warn { background: #fdf3dd; color: #91620a; }
  .btn-danger { background: #d13438; color: #fff; border: 1px solid #d13438; }
  .btn-danger:hover { background: #a8231a; }
  .sl-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 14px; }
  .sl-code { font-family: Consolas, monospace; font-size: 11.5px; background: #f3f2f1; padding: 2px 5px; border-radius: 3px; word-break: break-all; }
  .sl-muted { color: #605e5c; font-size: 11.5px; }
  .tbtn:disabled, .btn:disabled { opacity: .5; cursor: not-allowed; }
  .link-btn + .link-btn { margin-left: 10px; }
  a.link-btn { text-decoration: underline; }
</style>
</head>
<body>

<div class="window">

  <!-- ============ TITLE BAR ============ -->
  <header class="titlebar">
    <div class="tb-left">
      <div class="app-icon">H</div>
      <span class="app-title">Hệ thống Quản lý Giường bệnh</span>
      <span class="app-sub">— Bệnh viện Đa khoa Tâm Trí Cao Lãnh</span>
    </div>
    <div class="tb-right">
      <button class="wc" type="button"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc" type="button"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close" type="button"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <!-- ============ MENU NGANG (tự động chèn từ menu.php) ============ -->
  <div id="menu-placeholder"></div>

  <!-- ============ TOOLBAR ============ -->
  <div class="toolbar">
    <button type="submit" form="form-backup" name="action" value="backup" class="tbtn" <?php echo $coMysqldump && $coChayLenh ? '' : 'disabled'; ?>>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Sao lưu ngay
    </button>
    <button type="button" class="tbtn" onclick="document.getElementById('panel-restore').scrollIntoView({behavior:'smooth'})">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
      Phục hồi
    </button>
    <div class="tsep"></div>
    <button type="button" class="tbtn" onclick="document.getElementById('history').scrollIntoView({behavior:'smooth'})">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      Lịch sử sao lưu
    </button>
  </div>

  <!-- ============ NỘI DUNG ============ -->
  <div class="content">

    <!-- SIDEBAR -->
    <aside class="sidebar">
      <div class="side-title">Cài đặt hệ thống</div>
      <ul class="tree">
        <li><a href="hethong.php">Cấu hình chung</a></li>
        <li><a href="phanquyennguoidung.php">Phân quyền người dùng</a></li>
        <li><a href="nhatkytruycap.php">Nhật ký truy cập</a></li>
        <li class="active">Sao lưu &amp; Phục hồi</li>
      </ul>
    </aside>

    <!-- MAIN -->
    <main class="main">
      <div class="page-head">
        <div class="page-title">Sao lưu &amp; Phục hồi dữ liệu <span>· Hệ thống</span></div>
      </div>

      <?php if ($thongBao): ?>
        <div class="sl-alert <?php echo $thongBao['loai'] === 'success' ? 'success' : 'error'; ?>"><?php echo h($thongBao['nd']); ?></div>
      <?php endif; ?>
      <?php if (!$coMysqldump): ?>
        <div class="sl-alert warn">Chưa tìm thấy chương trình <strong>mysqldump</strong> trên máy chủ nên chưa thể sao lưu. Khai báo <span class="sl-code">define('MYSQLDUMP_PATH', 'D:\\XAMPP-PHP\\xampp\\mysql\\bin\\mysqldump.exe');</span> trong config/database.php.</div>
      <?php endif; ?>
      <?php if (!$coChayLenh): ?>
        <div class="sl-alert warn">Cả hai hàm <span class="sl-code">proc_open</span> và <span class="sl-code">exec</span> đều bị tắt trong <strong>php.ini</strong>. Hãy mở ít nhất một trong hai hàm này (xóa khỏi dòng <span class="sl-code">disable_functions</span>) rồi khởi động lại Apache.</div>
      <?php endif; ?>

      <!-- Trạng thái hiện tại -->
      <div class="status-card">
        <div class="status-icon <?php echo $ganNhat ? 'success' : 'warn'; ?>">
          <?php if ($ganNhat): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
          <?php else: ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="8" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          <?php endif; ?>
        </div>
        <div class="status-info">
          <?php if ($ganNhat): ?>
            <div class="status-title">Đã có bản sao lưu dữ liệu</div>
            <div class="status-desc">Bản sao lưu gần nhất: <strong><?php echo h(date('d/m/Y H:i:s', strtotime($ganNhat['ThoiGian']))); ?></strong> — Kích thước: <strong><?php echo h(slDungLuong($ganNhat['KichThuoc'])); ?></strong></div>
          <?php else: ?>
            <div class="status-title">Chưa có bản sao lưu nào</div>
            <div class="status-desc">Hãy sao lưu dữ liệu ngay để tránh mất mát khi có sự cố.</div>
          <?php endif; ?>
        </div>
        <button type="submit" form="form-backup" name="action" value="backup" class="btn btn-primary" <?php echo $coMysqldump && $coChayLenh ? '' : 'disabled'; ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Sao lưu ngay
        </button>
      </div>

      <div class="two-columns">
        <!-- Cột trái: Sao lưu -->
        <div class="panel">
          <div class="panel-head">
            <h3>Sao lưu dữ liệu</h3>
          </div>
          <form id="form-backup" class="panel-body" method="POST" action="saoluuphuchoi.php" onsubmit="return slXacNhanSaoLuu(event);">
            <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">

            <div class="form-group">
              <label>Vị trí lưu trữ</label>
              <input type="text" value="<?php echo h($thuMuc); ?>" readonly>
              <span class="help-text">Thư mục được chặn truy cập trực tiếp từ trình duyệt.</span>
            </div>

            <div class="form-group">
              <label>Phạm vi sao lưu</label>
              <div class="checkbox-group">
                <?php foreach (SL_NHOM as $khoaNhom => [$nhan]): ?>
                  <label class="cb-item"><input type="checkbox" name="scope[]" value="<?php echo h($khoaNhom); ?>" <?php echo in_array($khoaNhom, $nhomMacDinh, true) ? 'checked' : ''; ?>> <?php echo h($nhan); ?></label>
                <?php endforeach; ?>
              </div>
              <span class="help-text">Chọn đủ 5 mục để sao lưu toàn bộ (kèm view và thủ tục lưu sẵn). Khi phục hồi từ bản không đầy đủ, chỉ các bảng trong bản đó được ghi đè.</span>
            </div>

            <div class="form-group">
              <label>Lịch sao lưu tự động</label>
              <select name="schedule">
                <?php foreach (SL_LICH as $ma => [$nhan]): ?>
                  <option value="<?php echo h($ma); ?>" <?php echo $cfg['lich_sao_luu'] === $ma ? 'selected' : ''; ?>><?php echo h($nhan); ?></option>
                <?php endforeach; ?>
              </select>
              <span class="help-text">
                <?php echo $cfg['tu_dong_sao_luu'] === '1' ? 'Sao lưu tự động đang BẬT trong Cấu hình chung.' : 'Sao lưu tự động đang TẮT trong Cấu hình chung, lịch sẽ chưa có tác dụng.'; ?>
                Để chạy tự động, tạo tác vụ định kỳ (Task Scheduler / cron) với lệnh:
                <span class="sl-code"><?php echo h($dongLenhTuDong); ?></span>
              </span>
            </div>

            <div class="form-group">
              <label>Số bản sao lưu giữ lại</label>
              <input type="number" name="keep_count" value="<?php echo (int)$cfg['so_ban_giu']; ?>" min="1" max="365">
              <span class="help-text">Bản sao lưu cũ hơn sẽ tự động bị xóa</span>
            </div>

            <div class="sl-actions">
              <button type="submit" name="action" value="save_settings" class="btn btn-secondary" formnovalidate>Lưu cài đặt</button>
              <button type="submit" name="action" value="backup" class="btn btn-primary" <?php echo $coMysqldump && $coChayLenh ? '' : 'disabled'; ?>>Sao lưu ngay</button>
            </div>
          </form>
        </div>

        <!-- Cột phải: Phục hồi -->
        <div class="panel" id="panel-restore">
          <div class="panel-head">
            <h3>Phục hồi dữ liệu</h3>
          </div>
          <form class="panel-body" method="POST" action="saoluuphuchoi.php" enctype="multipart/form-data"
                onsubmit="return confirm('Phục hồi sẽ GHI ĐÈ dữ liệu hiện tại. Bạn chắc chắn muốn tiếp tục?');">
            <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
            <input type="hidden" name="action" value="restore">

            <div class="restore-warning">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
              <div>
                <strong>Cảnh báo:</strong> Phục hồi dữ liệu sẽ ghi đè dữ liệu hiện tại. Chỉ dùng tệp do hệ thống này sao lưu hoặc từ nguồn tin cậy, vì tệp được thực thi như câu lệnh SQL.
              </div>
            </div>

            <div class="form-group">
              <label>Chọn bản sao lưu để phục hồi</label>
              <select name="backup_file">
                <?php if (!$danhSachPhucHoi): ?>
                  <option value="">— Chưa có bản sao lưu nào —</option>
                <?php endif; ?>
                <?php foreach ($danhSachPhucHoi as $bk): ?>
                  <option value="<?php echo h($bk['TenTep']); ?>">
                    <?php echo h(date('Y-m-d H:i', strtotime($bk['ThoiGian']))); ?> — <?php echo $bk['Loai'] === 'TU_DONG' ? 'Tự động' : 'Thủ công'; ?> (<?php echo h(slDungLuong($bk['KichThuoc'])); ?>) — <?php echo h($bk['PhamVi'] ?? ''); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label>Hoặc chọn tệp từ máy tính</label>
              <div class="file-upload">
                <input type="file" name="backup_upload" id="fileInput" accept=".sql" hidden>
                <button type="button" class="file-btn" onclick="document.getElementById('fileInput').click()">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                  Chọn tệp .sql
                </button>
                <span class="file-name" id="fileName">Chưa chọn tệp nào</span>
              </div>
              <span class="help-text">Nếu chọn tệp, hệ thống phục hồi từ tệp này thay cho bản trong danh sách.</span>
            </div>

            <div class="form-group">
              <label>Hành động</label>
              <div class="checkbox-group">
                <label class="cb-item"><input type="checkbox" name="check_integrity" checked> Kiểm tra tính toàn vẹn trước khi phục hồi</label>
                <label class="cb-item"><input type="checkbox" name="auto_backup" checked> Tự động sao lưu trước khi phục hồi</label>
              </div>
            </div>

            <button type="submit" class="btn btn-danger" style="width:100%; justify-content:center;" <?php echo $coChayLenh ? '' : 'disabled'; ?>>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:4px"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
              Bắt đầu phục hồi
            </button>
          </form>
        </div>
      </div>

      <!-- Lịch sử sao lưu -->
      <div class="history-section" id="history">
        <h3>Lịch sử sao lưu gần đây</h3>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Thời gian</th>
                <th>Loại</th>
                <th>Kích thước</th>
                <th>Tệp / Phạm vi</th>
                <th>Trạng thái</th>
                <th style="width:150px">Hành động</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$lichSu): ?>
                <tr><td colspan="6" style="text-align:center;color:#605e5c;padding:18px">Chưa có lịch sử sao lưu.</td></tr>
              <?php endif; ?>
              <?php foreach ($lichSu as $row):
                $thanhCong = $row['TrangThai'] === 'THANH_CONG';
                $tonTai = $thanhCong && slTenTepHopLe($row['TenTep']) && is_file($thuMuc . DIRECTORY_SEPARATOR . $row['TenTep']);
              ?>
              <tr>
                <td><?php echo h(date('d/m/Y H:i', strtotime($row['ThoiGian']))); ?></td>
                <td>
                  <span class="tag tag-<?php echo $row['Loai'] === 'TU_DONG' ? 'auto' : 'manual'; ?>"><?php echo $row['Loai'] === 'TU_DONG' ? 'Tự động' : 'Thủ công'; ?></span>
                </td>
                <td><?php echo $thanhCong ? h(slDungLuong($row['KichThuoc'])) : '—'; ?></td>
                <td>
                  <span title="<?php echo h($thuMuc . DIRECTORY_SEPARATOR . $row['TenTep']); ?>"><?php echo h($row['TenTep']); ?></span>
                  <div class="sl-muted">
                    <?php echo h($row['PhamVi'] ?? ''); ?>
                    <?php if ($row['HoTen']): ?> · <?php echo h($row['HoTen']); ?><?php endif; ?>
                    <?php if (!$thanhCong && $row['GhiChu']): ?> · <?php echo h($row['GhiChu']); ?><?php endif; ?>
                    <?php if ($thanhCong && !$tonTai): ?> · tệp không còn trên máy chủ<?php endif; ?>
                  </div>
                </td>
                <td>
                  <span class="status <?php echo $thanhCong ? 'success' : 'fail'; ?>"><?php echo $thanhCong ? 'Thành công' : 'Thất bại'; ?></span>
                </td>
                <td>
                  <?php if ($tonTai): ?>
                    <button type="button" class="link-btn" onclick="slPhucHoiTuLichSu('<?php echo h($row['TenTep']); ?>')">Phục hồi</button>
                    <a class="link-btn" href="saoluuphuchoi.php?tai=<?php echo urlencode($row['TenTep']); ?>">Tải về</a>
                  <?php else: ?>
                    <button type="button" class="link-btn" disabled>Phục hồi</button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <!-- ============ STATUS BAR ============ -->
  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Dung lượng trống: <?php echo $dungLuongTrong !== false ? h(slDungLuong($dungLuongTrong)) . ' / ' . h(slDungLuong($dungLuongTong)) : 'không xác định'; ?></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo h($hoTenToi); ?> — <?php echo h(nhanVaiTro()); ?></div>
    <!-- 🔧 ĐÃ SỬA: Thêm id="realtime-clock" để đồng hồ chạy thời gian thực -->
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<!-- Form ẩn: phục hồi trực tiếp từ một dòng trong lịch sử -->
<form id="form-restore-history" method="POST" action="saoluuphuchoi.php" style="display:none">
  <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
  <input type="hidden" name="action" value="restore">
  <input type="hidden" name="backup_file" id="rh-file" value="">
  <input type="hidden" name="check_integrity" value="1">
  <input type="hidden" name="auto_backup" value="1">
</form>

<script>
/* Hiển thị tên file đã chọn */
document.getElementById('fileInput').addEventListener('change', function () {
  var fileNameEl = document.getElementById('fileName');
  fileNameEl.textContent = (this.files && this.files.length > 0) ? this.files[0].name : 'Chưa chọn tệp nào';
});

/* Phục hồi từ một dòng trong lịch sử */
function slPhucHoiTuLichSu(ten) {
  if (!confirm('Phục hồi từ bản sao lưu "' + ten + '"?\nDữ liệu hiện tại sẽ bị GHI ĐÈ (hệ thống tự sao lưu trước khi phục hồi).')) { return; }
  document.getElementById('rh-file').value = ten;
  document.getElementById('form-restore-history').submit();
}

/* Cần chọn ít nhất một nhóm dữ liệu khi sao lưu; đang lưu cài đặt thì bỏ qua kiểm tra */
function slXacNhanSaoLuu(e) {
  var nut = e.submitter;
  if (nut && nut.value === 'save_settings') { return true; }
  var chon = document.querySelectorAll('#form-backup input[name="scope[]"]:checked').length;
  if (chon === 0) { alert('Vui lòng chọn ít nhất một nhóm dữ liệu để sao lưu.'); return false; }
  return true;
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