<?php

class NghiepVuException extends RuntimeException
{
}

// ------------------------------------------------------------
// HẰNG SỐ
// ------------------------------------------------------------
const CORE_LUOT_DANG_MO = ['CHO_PHAN_GIUONG', 'DA_PHAN_GIUONG', 'DANG_DIEU_TRI', 'CHO_XUAT_VIEN'];
const CORE_LUOT_DANG_NAM = ['DA_PHAN_GIUONG', 'DANG_DIEU_TRI', 'CHO_XUAT_VIEN'];
const CORE_CA_TRUC = ['SANG', 'CHIEU', 'DEM'];
const CORE_TOI_DA_CA_MOI_NGAY = 2;
const CORE_NGUONG_QUA_TAI = 90;

// Quyền mặc định theo vai trò (dùng khi tài khoản chưa có dòng nào trong PHAN_QUYEN)
// [xem, them, sua, xoa, xuat]
const CORE_QUYEN_MAC_DINH = [
    'GIAM_DOC'   => [
        'so_do_giuong' => [1, 0, 0, 0, 1], 'cap_nhat_trang_thai' => [1, 0, 0, 0, 0],
        'tiep_nhan_chuyen_giuong' => [1, 0, 0, 0, 0], 'lich_truc' => [1, 0, 0, 0, 0],
        'bao_cao' => [1, 0, 0, 0, 1], 'cau_hinh' => [0, 0, 0, 0, 0],
    ],
    'BAC_SI'     => [
        'so_do_giuong' => [1, 0, 0, 0, 0], 'cap_nhat_trang_thai' => [1, 0, 0, 0, 0],
        'tiep_nhan_chuyen_giuong' => [1, 1, 1, 0, 0], 'lich_truc' => [1, 0, 0, 0, 0],
        'bao_cao' => [1, 0, 0, 0, 0], 'cau_hinh' => [0, 0, 0, 0, 0],
    ],
    'DIEU_DUONG' => [
        'so_do_giuong' => [1, 0, 0, 0, 0], 'cap_nhat_trang_thai' => [1, 1, 1, 0, 0],
        'tiep_nhan_chuyen_giuong' => [1, 1, 1, 0, 0], 'lich_truc' => [1, 1, 0, 0, 0],
        'bao_cao' => [1, 0, 0, 0, 0], 'cau_hinh' => [0, 0, 0, 0, 0],
    ],
];

// [MODIFIED] Ánh xạ tên chức năng: key tiếng Anh (code) <-> tên tiếng Việt (DB)
const CORE_TEN_CHUC_NANG = [
    'quan_ly_danh_muc'        => 'Quản lý danh mục',
    'so_do_giuong'            => 'Sơ đồ giường bệnh',
    'cap_nhat_trang_thai'     => 'Cập nhật trạng thái giường',
    'tiep_nhan_chuyen_giuong' => 'Tiếp nhận & chuyển giường',
    'lich_truc'               => 'Phân công lịch trực',
    'bao_cao'                 => 'Báo cáo thống kê',
    'cau_hinh'                => 'Cấu hình hệ thống',
];

// ------------------------------------------------------------
// TIỆN ÍCH NỘI BỘ
// ------------------------------------------------------------

function coreTrongGiaoDich(PDO $pdo, callable $fn)
{
    if ($pdo->inTransaction()) {
        return $fn();
    }
    $pdo->beginTransaction();
    try {
        $kq = $fn();
        $pdo->commit();
        return $kq;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && !($e instanceof NghiepVuException)) {
            $sqlState = $e->errorInfo[0] ?? '';
            if ($sqlState === '45000') {
                throw new NghiepVuException($e->errorInfo[2] ?? $e->getMessage(), 0, $e);
            }
            if ($sqlState === '23000') {
                throw new NghiepVuException('Dữ liệu bị trùng hoặc vi phạm ràng buộc: ' . ($e->errorInfo[2] ?? ''), 0, $e);
            }
        }
        throw $e;
    }
}

function coreCat(string $chuoi, int $batDau, int $dai): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($chuoi, $batDau, $dai, 'UTF-8');
    }
    return (string)preg_replace('/^(.{' . $batDau . '})(.{0,' . $dai . '}).*$/us', '$2', $chuoi);
}

function coreBayGio(PDO $pdo): string
{
    return (string)$pdo->query('SELECT NOW()')->fetchColumn();
}

function coreLoi(string $thongBao): void
{
    throw new NghiepVuException($thongBao);
}

function coreNguoiThucHien(PDO $pdo, ?int $maTaiKhoan = null): int
{
    $ma = $maTaiKhoan ?? (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0);
    if ($ma <= 0) {
        coreLoi('Chưa xác định người thực hiện (chưa đăng nhập).');
    }
    $st = $pdo->prepare('SELECT TrangThai FROM TAI_KHOAN WHERE MaTaiKhoan = ?');
    $st->execute([$ma]);
    $tt = $st->fetchColumn();
    if ($tt === false || $tt !== 'HOAT_DONG') {
        coreLoi('Tài khoản thực hiện không tồn tại hoặc đã bị khóa.');
    }
    return $ma;
}

function coreGhiNhatKy(PDO $pdo, string $hanhDong, string $doiTuong, string $chiTiet = ''): void
{
    if (function_exists('ghiNhatKy')) {
        ghiNhatKy($pdo, $hanhDong, $doiTuong, 'THANH_CONG', $chiTiet !== '' ? $chiTiet : null);
    }
}

function coreMaGiuongHienThi(array $giuong): string
{
    return ($giuong['SoPhong'] ?? '?') . '-' . str_pad((string)($giuong['SoGiuong'] ?? '?'), 2, '0', STR_PAD_LEFT);
}

function coreCauHinh(PDO $pdo, string $khoa, ?string $macDinh = null): ?string
{
    $st = $pdo->prepare('SELECT GiaTri FROM CAU_HINH WHERE MaCauHinh = ?');
    $st->execute([$khoa]);
    $v = $st->fetchColumn();
    return $v === false ? $macDinh : (string)$v;
}

// ------------------------------------------------------------
// 1. PHÂN QUYỀN
// ------------------------------------------------------------

/**
 * Kiểm tra quyền theo ma trận PHAN_QUYEN.
 * $chucNang: CÓ THỂ truyền tên tiếng Anh (so_do_giuong, bao_cao, ...)
 *            HOẶC tên tiếng Việt (Sơ đồ giường bệnh, Báo cáo thống kê, ...).
 * $hanhDong: xem | them | sua | xoa | xuat
 * ADMIN luôn có mọi quyền. Tài khoản chưa có dòng nào trong PHAN_QUYEN dùng quyền mặc định theo vai trò.
 */
function coreCoQuyen(PDO $pdo, string $chucNang, string $hanhDong = 'xem', ?int $maTaiKhoan = null): bool
{
    $cot = ['xem' => 'Xem', 'them' => 'Them', 'sua' => 'Sua', 'xoa' => 'Xoa', 'xuat' => 'Xuat'];
    $idx = ['xem' => 0, 'them' => 1, 'sua' => 2, 'xoa' => 3, 'xuat' => 4];
    if (!isset($cot[$hanhDong])) {
        coreLoi('Hành động phân quyền không hợp lệ: ' . $hanhDong);
    }
    $ma = $maTaiKhoan ?? (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0);
    if ($ma <= 0) {
        return false;
    }
    $st = $pdo->prepare('SELECT VaiTro, TrangThai FROM TAI_KHOAN WHERE MaTaiKhoan = ?');
    $st->execute([$ma]);
    $tk = $st->fetch();
    if (!$tk || $tk['TrangThai'] !== 'HOAT_DONG') {
        return false;
    }
    if ($tk['VaiTro'] === 'ADMIN') {
        return true;
    }

    // [MODIFIED] Ánh xạ tên chức năng: tiếng Anh <-> tiếng Việt
    // $chucNangDb = tên dùng trong DB (tiếng Việt); $chucNangEn = tên dùng trong CORE_QUYEN_MAC_DINH (tiếng Anh)
    $chucNangDb = CORE_TEN_CHUC_NANG[$chucNang] ?? $chucNang;
    $chucNangEn = array_search($chucNang, CORE_TEN_CHUC_NANG, true);
    if ($chucNangEn === false) {
        $chucNangEn = $chucNang;
    }

    $st = $pdo->prepare('SELECT COUNT(*) FROM PHAN_QUYEN WHERE MaTaiKhoan = ?');
    $st->execute([$ma]);
    if ((int)$st->fetchColumn() > 0) {
        // Đã có phân quyền riêng -> đọc từ DB (dùng tên tiếng Việt)
        $st = $pdo->prepare('SELECT ' . $cot[$hanhDong] . ' FROM PHAN_QUYEN WHERE MaTaiKhoan = ? AND ChucNang = ?');
        $st->execute([$ma, $chucNangDb]);
        $v = $st->fetchColumn();
        return $v !== false && (int)$v === 1;
    }
    // Chưa có phân quyền riêng -> dùng quyền mặc định theo vai trò (dùng tên tiếng Anh)
    $macDinh = CORE_QUYEN_MAC_DINH[$tk['VaiTro']][$chucNangEn] ?? null;
    return $macDinh !== null && $macDinh[$idx[$hanhDong]] === 1;
}

function coreYeuCauQuyen(PDO $pdo, string $chucNang, string $hanhDong = 'xem'): void
{
    if (!coreCoQuyen($pdo, $chucNang, $hanhDong)) {
        coreLoi('Bạn không có quyền thực hiện thao tác này.');
    }
}

// ------------------------------------------------------------
// 1b. PHÂN QUYỀN THEO KHOA
// ------------------------------------------------------------

/**
 * Danh sách MaKhoa mà người dùng hiện tại được phép truy cập.
 * Trả về [] nếu KHÔNG giới hạn (Admin, Giám đốc) — nghĩa là xem được toàn viện.
 * Trả về mảng các MaKhoa nếu bị giới hạn theo phân quyền khoa.
 */
function coreDanhSachKhoaCuaToi(PDO $pdo, ?int $maTaiKhoan = null): array
{
    $ma = $maTaiKhoan ?? (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0);
    if ($ma <= 0) {
        return [];
    }
    $st = $pdo->prepare('SELECT VaiTro FROM TAI_KHOAN WHERE MaTaiKhoan = ?');
    $st->execute([$ma]);
    $vaiTro = $st->fetchColumn();
    if (in_array($vaiTro, ['ADMIN', 'GIAM_DOC'], true)) {
        return [];   // Không giới hạn
    }
    $st = $pdo->prepare('SELECT MaKhoa FROM phan_quyen_khoa WHERE MaTaiKhoan = ?');
    $st->execute([$ma]);
    $ds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    return empty($ds) ? [-1] : $ds;
}

function coreCoQuyenKhoa(PDO $pdo, int $maKhoa, ?int $maTaiKhoan = null): bool
{
    $ds = coreDanhSachKhoaCuaToi($pdo, $maTaiKhoan);
    if (empty($ds)) {
        return true;
    }
    return in_array($maKhoa, $ds, true);
}

function coreLocTheoKhoa(PDO $pdo, string $cotKhoa, ?int $maTaiKhoan = null): array
{
    $ds = coreDanhSachKhoaCuaToi($pdo, $maTaiKhoan);
    if (empty($ds)) {
        return ['', []];
    }
    $placeholders = implode(',', array_fill(0, count($ds), '?'));
    return [" AND $cotKhoa IN ($placeholders)", $ds];
}

// ------------------------------------------------------------
// 2. BỆNH NHÂN VÀ TIẾP NHẬN
// ------------------------------------------------------------

function coreTaoBenhNhan(PDO $pdo, array $d): int
{
    $hoTen = trim((string)($d['HoTen'] ?? ''));
    $ngaySinh = (string)($d['NgaySinh'] ?? '');
    $gioiTinh = (string)($d['GioiTinh'] ?? '');
    if ($hoTen === '') {
        coreLoi('Vui lòng nhập họ tên bệnh nhân.');
    }
    $dt = DateTime::createFromFormat('Y-m-d', $ngaySinh);
    if (!$dt || $dt->format('Y-m-d') !== $ngaySinh || $ngaySinh > date('Y-m-d')) {
        coreLoi('Ngày sinh không hợp lệ.');
    }
    if (!in_array($gioiTinh, ['NAM', 'NU', 'KHAC'], true)) {
        coreLoi('Giới tính không hợp lệ (NAM, NU hoặc KHAC).');
    }
    $cccd = trim((string)($d['CCCD'] ?? '')) ?: null;

    return coreTrongGiaoDich($pdo, function () use ($pdo, $d, $hoTen, $ngaySinh, $gioiTinh, $cccd) {
        if ($cccd !== null) {
            $st = $pdo->prepare('SELECT HoTen FROM BENH_NHAN WHERE CCCD = ?');
            $st->execute([$cccd]);
            if ($t = $st->fetchColumn()) {
                coreLoi('CCCD này đã có trong hệ thống (bệnh nhân ' . $t . ').');
            }
        }
        $so = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(MaHoSo, 3) AS UNSIGNED)), 0) FROM BENH_NHAN WHERE MaHoSo REGEXP '^HS[0-9]+$' FOR UPDATE")->fetchColumn();
        $maHoSo = 'HS' . str_pad((string)($so + 1), 6, '0', STR_PAD_LEFT);
        $st = $pdo->prepare(
            'INSERT INTO BENH_NHAN (MaHoSo, HoTen, NgaySinh, GioiTinh, CCCD, SoDienThoai, SoBHYT, DiaChi, NgheNghiep,
                                    NguoiLienHe, SDTNguoiLienHe, DiaChiNguoiLienHe, GhiChu)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $v = function($k) use ($d) { return (isset($d[$k]) && trim((string)$d[$k]) !== '') ? trim((string)$d[$k]) : null; };
        $st->execute([$maHoSo, $hoTen, $ngaySinh, $gioiTinh, $cccd, $v('SoDienThoai'), $v('SoBHYT'), $v('DiaChi'),
            $v('NgheNghiep'), $v('NguoiLienHe'), $v('SDTNguoiLienHe'), $v('DiaChiNguoiLienHe'), $v('GhiChu')]);
        $ma = (int)$pdo->lastInsertId();
        coreGhiNhatKy($pdo, 'THEM', 'Bệnh nhân ' . $maHoSo, $hoTen);
        return $ma;
    });
}

function coreLuotDangMo(PDO $pdo, int $maBenhNhan): ?array
{
    $in = "'" . implode("','", CORE_LUOT_DANG_MO) . "'";
    $st = $pdo->prepare("SELECT * FROM TIEP_NHAN_NOI_TRU WHERE MaBenhNhan = ? AND TrangThai IN ($in) LIMIT 1");
    $st->execute([$maBenhNhan]);
    return $st->fetch() ?: null;
}

function coreTiepNhan(PDO $pdo, int $maBenhNhan, int $maKhoa, array $tt = []): int
{
    $uuTien = $tt['MucDoUuTien'] ?? 'BINH_THUONG';
    if (!in_array($uuTien, ['BINH_THUONG', 'UU_TIEN_CAO', 'CAP_CUU'], true)) {
        coreLoi('Mức độ ưu tiên không hợp lệ.');
    }
    return coreTrongGiaoDich($pdo, function () use ($pdo, $maBenhNhan, $maKhoa, $tt, $uuTien) {
        $st = $pdo->prepare('SELECT HoTen, MaHoSo FROM BENH_NHAN WHERE MaBenhNhan = ? FOR UPDATE');
        $st->execute([$maBenhNhan]);
        $bn = $st->fetch();
        if (!$bn) {
            coreLoi('Bệnh nhân không tồn tại.');
        }
        $st = $pdo->prepare('SELECT k.TenKhoa, k.TrangThai AS ttKhoa, t.TrangThai AS ttTang
                               FROM KHOA k JOIN TANG t ON t.MaTang = k.MaTang WHERE k.MaKhoa = ?');
        $st->execute([$maKhoa]);
        $khoa = $st->fetch();
        if (!$khoa) {
            coreLoi('Khoa không tồn tại.');
        }
        if ($khoa['ttKhoa'] !== 'HOAT_DONG' || $khoa['ttTang'] !== 'HOAT_DONG') {
            coreLoi('Khoa hoặc tầng đang ngừng hoạt động.');
        }
        if ($luot = coreLuotDangMo($pdo, $maBenhNhan)) {
            coreLoi('Bệnh nhân đang có một lượt nội trú chưa kết thúc (mã tiếp nhận ' . $luot['MaTiepNhan'] . ').');
        }
        $st = $pdo->prepare(
            "INSERT INTO TIEP_NHAN_NOI_TRU (MaBenhNhan, MaKhoa, NgayGioTiepNhan, LyDoNhapVien, ChanDoanSoBo,
                                            BacSiTiepNhan, MucDoUuTien, TrangThai, GhiChu)
             VALUES (?, ?, NOW(), ?, ?, ?, ?, 'CHO_PHAN_GIUONG', ?)"
        );
        $v = function($k) use ($tt) { return (isset($tt[$k]) && trim((string)$tt[$k]) !== '') ? trim((string)$tt[$k]) : null; };
        $st->execute([$maBenhNhan, $maKhoa, $v('LyDoNhapVien'), $v('ChanDoanSoBo'), $v('BacSiTiepNhan'), $uuTien, $v('GhiChu')]);
        $ma = (int)$pdo->lastInsertId();
        coreGhiNhatKy($pdo, 'THEM', 'Tiếp nhận nội trú #' . $ma, $bn['MaHoSo'] . ' - ' . $bn['HoTen'] . ' - ' . $khoa['TenKhoa']);
        return $ma;
    });
}

function coreHuyTiepNhan(PDO $pdo, int $maTiepNhan, string $lyDo): void
{
    if (trim($lyDo) === '') {
        coreLoi('Phải nhập lý do hủy tiếp nhận.');
    }
    coreTrongGiaoDich($pdo, function () use ($pdo, $maTiepNhan, $lyDo) {
        $tn = coreLayTiepNhan($pdo, $maTiepNhan, true);
        if ($tn['TrangThai'] !== 'CHO_PHAN_GIUONG') {
            coreLoi('Chỉ hủy được lượt tiếp nhận đang chờ phân giường.');
        }
        $pdo->prepare("UPDATE TIEP_NHAN_NOI_TRU SET TrangThai = 'HUY', GhiChu = ? WHERE MaTiepNhan = ?")
            ->execute([coreCat('Hủy: ' . trim($lyDo), 0, 255), $maTiepNhan]);
        coreGhiNhatKy($pdo, 'SUA', 'Tiếp nhận nội trú #' . $maTiepNhan, 'Hủy tiếp nhận: ' . $lyDo);
    });
}

function coreLayTiepNhan(PDO $pdo, int $maTiepNhan, bool $khoaDong = false): array
{
    $st = $pdo->prepare('SELECT * FROM TIEP_NHAN_NOI_TRU WHERE MaTiepNhan = ?' . ($khoaDong ? ' FOR UPDATE' : ''));
    $st->execute([$maTiepNhan]);
    $tn = $st->fetch();
    if (!$tn) {
        coreLoi('Lượt tiếp nhận không tồn tại.');
    }
    return $tn;
}

// ------------------------------------------------------------
// 3. GIƯỜNG
// ------------------------------------------------------------

function coreLayGiuong(PDO $pdo, int $maGiuong, bool $khoaDong = false): array
{
    $st = $pdo->prepare(
        'SELECT g.MaGiuong, g.SoGiuong, g.TrangThai, g.MaPhong,
                p.SoPhong, p.TenPhong, p.TrangThai AS ttPhong, p.MaKhoa, p.MaTang,
                k.TenKhoa, k.TrangThai AS ttKhoa, t.TenTang, t.TrangThai AS ttTang
           FROM GIUONG g
           JOIN PHONG p ON p.MaPhong = g.MaPhong
           JOIN KHOA  k ON k.MaKhoa  = p.MaKhoa
           JOIN TANG  t ON t.MaTang  = p.MaTang
          WHERE g.MaGiuong = ?' . ($khoaDong ? ' FOR UPDATE' : '')
    );
    $st->execute([$maGiuong]);
    $g = $st->fetch();
    if (!$g) {
        coreLoi('Giường không tồn tại.');
    }
    return $g;
}

function coreDanhSachGiuongTrong(PDO $pdo, ?int $maKhoa = null, ?int $maPhong = null): array
{
    $sql = 'SELECT * FROM VIEW_GIUONG_TRONG WHERE 1=1';
    $tham = [];
    if ($maKhoa !== null) {
        $sql .= ' AND MaKhoa = ?';
        $tham[] = $maKhoa;
    }
    if ($maPhong !== null) {
        $sql .= ' AND MaPhong = ?';
        $tham[] = $maPhong;
    }
    $st = $pdo->prepare($sql . ' ORDER BY SoPhong, SoGiuong');
    $st->execute($tham);
    return $st->fetchAll();
}

function coreDanhSachChoPhanGiuong(PDO $pdo, ?int $maKhoa = null): array
{
    $sql = "SELECT tn.MaTiepNhan, tn.MaKhoa, k.TenKhoa, tn.NgayGioTiepNhan, tn.MucDoUuTien, tn.LyDoNhapVien, tn.ChanDoanSoBo,
                   bn.MaBenhNhan, bn.MaHoSo, bn.HoTen, bn.GioiTinh, bn.NgaySinh
              FROM TIEP_NHAN_NOI_TRU tn
              JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan
              JOIN KHOA k ON k.MaKhoa = tn.MaKhoa
             WHERE tn.TrangThai = 'CHO_PHAN_GIUONG'";
    $tham = [];
    if ($maKhoa !== null) {
        $sql .= ' AND tn.MaKhoa = ?';
        $tham[] = $maKhoa;
    }
    $sql .= " ORDER BY FIELD(tn.MucDoUuTien, 'CAP_CUU', 'UU_TIEN_CAO', 'BINH_THUONG'), tn.NgayGioTiepNhan";
    $st = $pdo->prepare($sql);
    $st->execute($tham);
    return $st->fetchAll();
}

function coreBenhNhanTrenGiuong(PDO $pdo, int $maGiuong): ?array
{
    $in = "'" . implode("','", CORE_LUOT_DANG_NAM) . "'";
    $st = $pdo->prepare(
        "SELECT tn.*, bn.HoTen, bn.MaHoSo FROM TIEP_NHAN_NOI_TRU tn
           JOIN BENH_NHAN bn ON bn.MaBenhNhan = tn.MaBenhNhan
          WHERE tn.BenhNhanDangNoiTru = ? AND tn.TrangThai IN ($in) LIMIT 1"
    );
    $st->execute([$maGiuong]);
    return $st->fetch() ?: null;
}

function coreKiemTraGiuongPhanDuoc(PDO $pdo, array $g): void
{
    if ($g['ttPhong'] !== 'HOAT_DONG' || $g['ttKhoa'] !== 'HOAT_DONG' || $g['ttTang'] !== 'HOAT_DONG') {
        coreLoi('Phòng, khoa hoặc tầng của giường ' . coreMaGiuongHienThi($g) . ' đang không hoạt động.');
    }
    $st = $pdo->prepare('SELECT ChoPhepPhanGiuong, TenTrangThai FROM TRANG_THAI_GIUONG WHERE MaTrangThai = ?');
    $st->execute([$g['TrangThai']]);
    $tt = $st->fetch();
    if (!$tt || (int)$tt['ChoPhepPhanGiuong'] !== 1) {
        coreLoi('Giường ' . coreMaGiuongHienThi($g) . ' đang ở trạng thái "' . ($tt['TenTrangThai'] ?? $g['TrangThai']) . '", không thể phân bệnh nhân.');
    }
    if (coreBenhNhanTrenGiuong($pdo, (int)$g['MaGiuong'])) {
        coreLoi('Giường ' . coreMaGiuongHienThi($g) . ' đang có bệnh nhân.');
    }
}

function coreMoLuotGiuong(PDO $pdo, array $tn, int $maGiuong, int $nguoi, string $thoiGian, ?string $ghiChu): int
{
    $pdo->prepare(
        "INSERT INTO PHAN_GIUONG (MaTiepNhan, MaBenhNhan, MaGiuong, ThoiGianNhanGiuong, TrangThai, NguoiThucHien, GhiChu)
         VALUES (?, ?, ?, ?, 'DANG_SU_DUNG', ?, ?)"
    )->execute([$tn['MaTiepNhan'], $tn['MaBenhNhan'], $maGiuong, $thoiGian, $nguoi, $ghiChu]);
    return (int)$pdo->lastInsertId();
}

function coreDongLuotGiuong(PDO $pdo, int $maTiepNhan, int $nguoi, string $thoiGian, string $trangThai = 'DA_TRA', ?string $ghiChu = null): ?int
{
    $st = $pdo->prepare("SELECT MaPhanGiuong, MaGiuong FROM PHAN_GIUONG WHERE MaTiepNhan = ? AND TrangThai = 'DANG_SU_DUNG' FOR UPDATE");
    $st->execute([$maTiepNhan]);
    $pg = $st->fetch();
    if (!$pg) {
        return null;
    }
    $pdo->prepare(
        'UPDATE PHAN_GIUONG SET TrangThai = ?, ThoiGianTraGiuong = GREATEST(?, ThoiGianNhanGiuong),
                NguoiTraGiuong = ?, GhiChu = COALESCE(?, GhiChu) WHERE MaPhanGiuong = ?'
    )->execute([$trangThai, $thoiGian, $nguoi, $ghiChu, $pg['MaPhanGiuong']]);
    return (int)$pg['MaGiuong'];
}

function corePhanGiuong(PDO $pdo, int $maTiepNhan, int $maGiuong, ?int $nguoi = null, ?string $ghiChu = null, array $capNhatTiepNhan = []): int
{
    return coreTrongGiaoDich($pdo, function () use ($pdo, $maTiepNhan, $maGiuong, $nguoi, $ghiChu, $capNhatTiepNhan) {
        $nguoi = coreNguoiThucHien($pdo, $nguoi);
        $tn = coreLayTiepNhan($pdo, $maTiepNhan, true);
        if ($tn['TrangThai'] !== 'CHO_PHAN_GIUONG') {
            coreLoi('Lượt tiếp nhận không ở trạng thái chờ phân giường.');
        }
        $g = coreLayGiuong($pdo, $maGiuong, true);
        coreKiemTraGiuongPhanDuoc($pdo, $g);
        $now = coreBayGio($pdo);

        $ma = coreMoLuotGiuong($pdo, $tn, $maGiuong, $nguoi, $now, $ghiChu);
        $pdo->prepare("UPDATE GIUONG SET TrangThai = 'DANG_DIEU_TRI' WHERE MaGiuong = ?")->execute([$maGiuong]);
        $pdo->prepare(
            "UPDATE TIEP_NHAN_NOI_TRU SET TrangThai = 'DANG_DIEU_TRI', BenhNhanDangNoiTru = ?, MaKhoa = ? WHERE MaTiepNhan = ?"
        )->execute([$maGiuong, $g['MaKhoa'], $maTiepNhan]);
        foreach (['BacSiTiepNhan', 'ChanDoanSoBo', 'LyDoNhapVien', 'GhiChu'] as $cot) {
            if (isset($capNhatTiepNhan[$cot]) && trim((string)$capNhatTiepNhan[$cot]) !== '') {
                $pdo->prepare("UPDATE TIEP_NHAN_NOI_TRU SET $cot = ? WHERE MaTiepNhan = ?")
                    ->execute([coreCat(trim((string)$capNhatTiepNhan[$cot]), 0, 255), $maTiepNhan]);
            }
        }
        coreGhiNhatKy($pdo, 'SUA', 'Giường ' . coreMaGiuongHienThi($g), 'Phân giường cho tiếp nhận #' . $maTiepNhan);
        return $ma;
    });
}

function coreChuyenGiuong(PDO $pdo, int $maTiepNhan, int $maGiuongMoi, ?int $nguoi = null, ?string $ghiChu = null): int
{
    return coreTrongGiaoDich($pdo, function () use ($pdo, $maTiepNhan, $maGiuongMoi, $nguoi, $ghiChu) {
        $nguoi = coreNguoiThucHien($pdo, $nguoi);
        $tn = coreLayTiepNhan($pdo, $maTiepNhan, true);
        if ($tn['TrangThai'] !== 'DANG_DIEU_TRI') {
            coreLoi('Chỉ chuyển giường được cho bệnh nhân đang điều trị.');
        }
        $maGiuongCu = $tn['BenhNhanDangNoiTru'] !== null ? (int)$tn['BenhNhanDangNoiTru'] : null;
        if ($maGiuongCu === $maGiuongMoi) {
            coreLoi('Giường mới trùng với giường hiện tại của bệnh nhân.');
        }
        $gMoi = coreLayGiuong($pdo, $maGiuongMoi, true);
        coreKiemTraGiuongPhanDuoc($pdo, $gMoi);
        $now = coreBayGio($pdo);

        $cuTuLichSu = coreDongLuotGiuong($pdo, $maTiepNhan, $nguoi, $now, 'DA_TRA', $ghiChu);
        $maGiuongCu = $cuTuLichSu ?? $maGiuongCu;
        if ($maGiuongCu !== null) {
            $pdo->prepare("UPDATE GIUONG SET TrangThai = 'VỆ SINH' WHERE MaGiuong = ?")->execute([$maGiuongCu]);
        }
        $ma = coreMoLuotGiuong($pdo, $tn, $maGiuongMoi, $nguoi, $now, $ghiChu);
        $pdo->prepare("UPDATE GIUONG SET TrangThai = 'DANG_DIEU_TRI' WHERE MaGiuong = ?")->execute([$maGiuongMoi]);
        $pdo->prepare('UPDATE TIEP_NHAN_NOI_TRU SET BenhNhanDangNoiTru = ?, MaKhoa = ?, GhiChu = COALESCE(?, GhiChu) WHERE MaTiepNhan = ?')
            ->execute([$maGiuongMoi, $gMoi['MaKhoa'], $ghiChu, $maTiepNhan]);
        coreGhiNhatKy($pdo, 'SUA', 'Giường ' . coreMaGiuongHienThi($gMoi), 'Chuyển giường cho tiếp nhận #' . $maTiepNhan);
        return $ma;
    });
}

function coreYeuCauXuatVien(PDO $pdo, int $maTiepNhan): void
{
    coreTrongGiaoDich($pdo, function () use ($pdo, $maTiepNhan) {
        $tn = coreLayTiepNhan($pdo, $maTiepNhan, true);
        if ($tn['TrangThai'] !== 'DANG_DIEU_TRI') {
            coreLoi('Chỉ chỉ định xuất viện cho bệnh nhân đang điều trị.');
        }
        $pdo->prepare("UPDATE TIEP_NHAN_NOI_TRU SET TrangThai = 'CHO_XUAT_VIEN' WHERE MaTiepNhan = ?")->execute([$maTiepNhan]);
        coreGhiNhatKy($pdo, 'SUA', 'Tiếp nhận nội trú #' . $maTiepNhan, 'Chỉ định xuất viện');
    });
}

function coreHuyYeuCauXuatVien(PDO $pdo, int $maTiepNhan): void
{
    coreTrongGiaoDich($pdo, function () use ($pdo, $maTiepNhan) {
        $tn = coreLayTiepNhan($pdo, $maTiepNhan, true);
        if ($tn['TrangThai'] !== 'CHO_XUAT_VIEN') {
            coreLoi('Lượt tiếp nhận không ở trạng thái chờ xuất viện.');
        }
        $pdo->prepare("UPDATE TIEP_NHAN_NOI_TRU SET TrangThai = 'DANG_DIEU_TRI' WHERE MaTiepNhan = ?")->execute([$maTiepNhan]);
        coreGhiNhatKy($pdo, 'SUA', 'Tiếp nhận nội trú #' . $maTiepNhan, 'Hủy chỉ định xuất viện');
    });
}

function coreXuatVien(PDO $pdo, int $maTiepNhan, ?string $ngayRa = null, ?int $nguoi = null, ?string $ghiChu = null): void
{
    coreTrongGiaoDich($pdo, function () use ($pdo, $maTiepNhan, $ngayRa, $nguoi, $ghiChu) {
        $nguoi = coreNguoiThucHien($pdo, $nguoi);
        $tn = coreLayTiepNhan($pdo, $maTiepNhan, true);
        if (!in_array($tn['TrangThai'], ['DANG_DIEU_TRI', 'CHO_XUAT_VIEN'], true)) {
            coreLoi('Chỉ làm thủ tục xuất viện cho bệnh nhân đang điều trị hoặc đang chờ xuất viện.');
        }
        $now = coreBayGio($pdo);
        if ($ngayRa === null || trim($ngayRa) === '') {
            $ra = $now;
        } else {
            $ts = strtotime(str_replace('T', ' ', $ngayRa));
            if ($ts === false) {
                coreLoi('Ngày giờ xuất viện không hợp lệ.');
            }
            $ra = date('Y-m-d H:i:s', $ts);
        }
        if ($ra < $tn['NgayGioTiepNhan']) {
            coreLoi('Ngày giờ xuất viện không được trước ngày giờ tiếp nhận.');
        }
        if ($ra > $now) {
            coreLoi('Ngày giờ xuất viện không được ở tương lai.');
        }

        $maGiuong = coreDongLuotGiuong($pdo, $maTiepNhan, $nguoi, $ra, 'DA_TRA', $ghiChu)
            ?? ($tn['BenhNhanDangNoiTru'] !== null ? (int)$tn['BenhNhanDangNoiTru'] : null);
        if ($maGiuong !== null) {
            $pdo->prepare("UPDATE GIUONG SET TrangThai = 'VỆ SINH' WHERE MaGiuong = ? AND TrangThai = 'DANG_DIEU_TRI'")->execute([$maGiuong]);
        }
        $pdo->prepare("UPDATE TIEP_NHAN_NOI_TRU SET TrangThai = 'DA_XUAT_VIEN', NgayRa = ?, GhiChu = COALESCE(?, GhiChu) WHERE MaTiepNhan = ?")
            ->execute([$ra, $ghiChu, $maTiepNhan]);
        coreGhiNhatKy($pdo, 'SUA', 'Tiếp nhận nội trú #' . $maTiepNhan, 'Xuất viện lúc ' . $ra);
    });
}

function coreHuyPhanGiuong(PDO $pdo, int $maTiepNhan, string $lyDo, ?int $nguoi = null): void
{
    if (trim($lyDo) === '') {
        coreLoi('Phải nhập lý do hủy phân giường.');
    }
    coreTrongGiaoDich($pdo, function () use ($pdo, $maTiepNhan, $lyDo, $nguoi) {
        $nguoi = coreNguoiThucHien($pdo, $nguoi);
        $tn = coreLayTiepNhan($pdo, $maTiepNhan, true);
        if ($tn['TrangThai'] !== 'DANG_DIEU_TRI') {
            coreLoi('Chỉ hủy phân giường cho bệnh nhân đang điều trị.');
        }
        $now = coreBayGio($pdo);
        $maGiuong = coreDongLuotGiuong($pdo, $maTiepNhan, $nguoi, $now, 'DA_HUY', trim($lyDo))
            ?? ($tn['BenhNhanDangNoiTru'] !== null ? (int)$tn['BenhNhanDangNoiTru'] : null);
        if ($maGiuong !== null) {
            $pdo->prepare("UPDATE GIUONG SET TrangThai = 'TRONG' WHERE MaGiuong = ?")->execute([$maGiuong]);
        }
        $pdo->prepare("UPDATE TIEP_NHAN_NOI_TRU SET TrangThai = 'CHO_PHAN_GIUONG', BenhNhanDangNoiTru = NULL WHERE MaTiepNhan = ?")
            ->execute([$maTiepNhan]);
        coreGhiNhatKy($pdo, 'SUA', 'Tiếp nhận nội trú #' . $maTiepNhan, 'Hủy phân giường: ' . $lyDo);
    });
}

function coreDoiTrangThaiGiuong(PDO $pdo, int $maGiuong, string $trangThaiMoi): void
{
    coreTrongGiaoDich($pdo, function () use ($pdo, $maGiuong, $trangThaiMoi) {
        $g = coreLayGiuong($pdo, $maGiuong, true);
        $st = $pdo->prepare('SELECT TenTrangThai FROM TRANG_THAI_GIUONG WHERE MaTrangThai = ?');
        $st->execute([$trangThaiMoi]);
        $ten = $st->fetchColumn();
        if ($ten === false) {
            coreLoi('Trạng thái giường không hợp lệ.');
        }
        if ($g['TrangThai'] === $trangThaiMoi) {
            return;
        }
        if ($bn = coreBenhNhanTrenGiuong($pdo, $maGiuong)) {
            coreLoi('Giường ' . coreMaGiuongHienThi($g) . ' đang có bệnh nhân ' . $bn['HoTen'] . '.');
        }
        if ($trangThaiMoi === 'DANG_DIEU_TRI') {
            coreLoi('Không đặt trạng thái "Đang điều trị" thủ công.');
        }
        $pdo->prepare('UPDATE GIUONG SET TrangThai = ? WHERE MaGiuong = ?')->execute([$trangThaiMoi, $maGiuong]);
        coreGhiNhatKy($pdo, 'SUA', 'Giường ' . coreMaGiuongHienThi($g), $g['TrangThai'] . ' -> ' . $trangThaiMoi);
    });
}

// ------------------------------------------------------------
// 4. DANH MỤC
// ------------------------------------------------------------

function coreDemGiuongCoBenhNhan(PDO $pdo, string $loai, int $id): int
{
    $loc = ['tang' => 'p.MaTang = ?', 'khoa' => 'p.MaKhoa = ?', 'phong' => 'p.MaPhong = ?', 'giuong' => 'g.MaGiuong = ?'];
    if (!isset($loc[$loai])) {
        coreLoi('Loại danh mục không hợp lệ.');
    }
    $in = "'" . implode("','", CORE_LUOT_DANG_NAM) . "'";
    $st = $pdo->prepare(
        "SELECT COUNT(DISTINCT g.MaGiuong) FROM GIUONG g JOIN PHONG p ON p.MaPhong = g.MaPhong
          WHERE {$loc[$loai]} AND (g.TrangThai = 'DANG_DIEU_TRI'
                OR EXISTS (SELECT 1 FROM TIEP_NHAN_NOI_TRU tn WHERE tn.BenhNhanDangNoiTru = g.MaGiuong AND tn.TrangThai IN ($in)))"
    );
    $st->execute([$id]);
    return (int)$st->fetchColumn();
}

function coreLyDoKhongXoaDuoc(PDO $pdo, string $loai, int $id): ?string
{
    if ($n = coreDemGiuongCoBenhNhan($pdo, $loai, $id)) {
        return "Còn $n giường đang có bệnh nhân, hãy chuyển giường hoặc làm thủ tục xuất viện trước.";
    }
    if ($loai === 'phong') {
        $in = "'" . implode("','", CORE_LUOT_DANG_MO) . "'";
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU tn
             LEFT JOIN GIUONG g ON g.MaGiuong = tn.BenhNhanDangNoiTru
             WHERE tn.TrangThai IN ($in) AND g.MaPhong = ?"
        );
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            return 'Phòng đang có bệnh nhân điều trị hoặc chờ xuất viện, không thể xóa.';
        }
        return null;
    }
    $cau = [
        'giuong' => ['SELECT COUNT(*) FROM PHAN_GIUONG WHERE MaGiuong = ?', 'Giường đã có lịch sử sử dụng.'],
        'khoa'   => ['SELECT (SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU WHERE MaKhoa = ?) + (SELECT COUNT(*) FROM PHAN_GIUONG pg JOIN GIUONG g ON g.MaGiuong = pg.MaGiuong JOIN PHONG p ON p.MaPhong = g.MaPhong WHERE p.MaKhoa = ?)', 'Khoa đã có lượt tiếp nhận hoặc lịch sử giường.'],
        'tang'   => ['SELECT (SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU tn JOIN KHOA k ON k.MaKhoa = tn.MaKhoa WHERE k.MaTang = ?) + (SELECT COUNT(*) FROM PHAN_GIUONG pg JOIN GIUONG g ON g.MaGiuong = pg.MaGiuong JOIN PHONG p ON p.MaPhong = g.MaPhong WHERE p.MaTang = ?)', 'Tầng đã có lượt tiếp nhận hoặc lịch sử giường.'],
    ];
    if (!isset($cau[$loai])) {
        coreLoi('Loại danh mục không hợp lệ.');
    }
    $st = $pdo->prepare($cau[$loai][0]);
    $st->execute(substr_count($cau[$loai][0], '?') === 2 ? [$id, $id] : [$id]);
    return ((int)$st->fetchColumn() > 0) ? $cau[$loai][1] : null;
}

function coreDoiTrangThaiDanhMuc(PDO $pdo, string $loai, int $id, string $trangThaiMoi): void
{
    $bang = ['tang' => ['TANG', 'MaTang'], 'khoa' => ['KHOA', 'MaKhoa'], 'phong' => ['PHONG', 'MaPhong']];
    if (!isset($bang[$loai])) {
        coreLoi('Loại danh mục không hợp lệ.');
    }
    $hopLe = $loai === 'phong' ? ['HOAT_DONG', 'BAO_TRI', 'NGUNG_HOAT_DONG'] : ['HOAT_DONG', 'NGUNG_HOAT_DONG'];
    if (!in_array($trangThaiMoi, $hopLe, true)) {
        coreLoi('Trạng thái không hợp lệ.');
    }
    coreTrongGiaoDich($pdo, function () use ($pdo, $bang, $loai, $id, $trangThaiMoi) {
        [$b, $c] = $bang[$loai];
        $st = $pdo->prepare("SELECT TrangThai FROM $b WHERE $c = ? FOR UPDATE");
        $st->execute([$id]);
        $cu = $st->fetchColumn();
        if ($cu === false) {
            coreLoi('Mục danh mục không tồn tại.');
        }
        if ($trangThaiMoi !== 'HOAT_DONG' && ($n = coreDemGiuongCoBenhNhan($pdo, $loai, $id))) {
            coreLoi("Không thể ngừng hoặc bảo trì vì còn $n giường đang có bệnh nhân.");
        }
        if ($trangThaiMoi !== 'HOAT_DONG' && $loai !== 'phong') {
            $in = "'" . implode("','", ['CHO_PHAN_GIUONG']) . "'";
            $dem = $pdo->prepare($loai === 'khoa'
                ? "SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU WHERE MaKhoa = ? AND TrangThai IN ($in)"
                : "SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU tn JOIN KHOA k ON k.MaKhoa = tn.MaKhoa WHERE k.MaTang = ? AND tn.TrangThai IN ($in)");
            $dem->execute([$id]);
            if ((int)$dem->fetchColumn() > 0) {
                coreLoi('Còn bệnh nhân đang chờ phân giường tại đây.');
            }
        }
        $pdo->prepare("UPDATE $b SET TrangThai = ? WHERE $c = ?")->execute([$trangThaiMoi, $id]);
        coreGhiNhatKy($pdo, 'SUA', strtoupper($loai) . " #$id", "$cu -> $trangThaiMoi");
    });
}

// ------------------------------------------------------------
// 5. LỊCH TRỰC
// ------------------------------------------------------------

function coreKiemTraNgayCa(string $ngay, string $ca): void
{
    $dt = DateTime::createFromFormat('Y-m-d', $ngay);
    if (!$dt || $dt->format('Y-m-d') !== $ngay) {
        coreLoi('Ngày trực không hợp lệ (định dạng YYYY-MM-DD).');
    }
    if (!in_array($ca, CORE_CA_TRUC, true)) {
        coreLoi('Ca trực không hợp lệ (SANG, CHIEU hoặc DEM).');
    }
}

function coreDangKyCaTruc(PDO $pdo, int $maTaiKhoan, string $ngay, string $ca, bool $choPhepQuaKhu = false): int
{
    coreKiemTraNgayCa($ngay, $ca);
    if (!$choPhepQuaKhu && $ngay < date('Y-m-d')) {
        coreLoi('Không đăng ký ca trực cho ngày đã qua.');
    }
    return coreTrongGiaoDich($pdo, function () use ($pdo, $maTaiKhoan, $ngay, $ca) {
        $st = $pdo->prepare('SELECT HoTen, TrangThai FROM TAI_KHOAN WHERE MaTaiKhoan = ? FOR UPDATE');
        $st->execute([$maTaiKhoan]);
        $tk = $st->fetch();
        if (!$tk || $tk['TrangThai'] !== 'HOAT_DONG') {
            coreLoi('Nhân viên không tồn tại hoặc đã bị khóa.');
        }
        $st = $pdo->prepare('SELECT CaTruc FROM DANG_KY_CA_TRUC WHERE MaTaiKhoan = ? AND NgayTruc = ?');
        $st->execute([$maTaiKhoan, $ngay]);
        $da = $st->fetchAll(PDO::FETCH_COLUMN);
        if (in_array($ca, $da, true)) {
            coreLoi($tk['HoTen'] . ' đã đăng ký ca này trong ngày ' . $ngay . '.');
        }
        if (count($da) >= CORE_TOI_DA_CA_MOI_NGAY) {
            coreLoi($tk['HoTen'] . ' đã đủ ' . CORE_TOI_DA_CA_MOI_NGAY . ' ca trong ngày ' . $ngay . '.');
        }
        $pdo->prepare('INSERT INTO DANG_KY_CA_TRUC (MaTaiKhoan, NgayTruc, CaTruc) VALUES (?, ?, ?)')->execute([$maTaiKhoan, $ngay, $ca]);
        $ma = (int)$pdo->lastInsertId();
        coreGhiNhatKy($pdo, 'THEM', 'Ca trực ' . $ca . ' ' . $ngay, $tk['HoTen']);
        return $ma;
    });
}

function coreHuyCaTruc(PDO $pdo, int $maTaiKhoan, string $ngay, string $ca, bool $choPhepQuaKhu = false): void
{
    coreKiemTraNgayCa($ngay, $ca);
    if (!$choPhepQuaKhu && $ngay < date('Y-m-d')) {
        coreLoi('Không hủy ca trực của ngày đã qua.');
    }
    coreTrongGiaoDich($pdo, function () use ($pdo, $maTaiKhoan, $ngay, $ca) {
        $st = $pdo->prepare('DELETE FROM DANG_KY_CA_TRUC WHERE MaTaiKhoan = ? AND NgayTruc = ? AND CaTruc = ?');
        $st->execute([$maTaiKhoan, $ngay, $ca]);
        if ($st->rowCount() === 0) {
            coreLoi('Không tìm thấy ca trực cần hủy.');
        }
        coreGhiNhatKy($pdo, 'XOA', 'Ca trực ' . $ca . ' ' . $ngay, 'Tài khoản #' . $maTaiKhoan);
    });
}

function coreLichTruc(PDO $pdo, string $tuNgay, string $denNgay, ?int $maKhoa = null): array
{
    $sql = "SELECT lt.NgayTruc, lt.CaTruc, tk.MaTaiKhoan, tk.HoTen, tk.VaiTro, tk.MaKhoa
              FROM DANG_KY_CA_TRUC lt JOIN TAI_KHOAN tk ON tk.MaTaiKhoan = lt.MaTaiKhoan
             WHERE lt.NgayTruc BETWEEN ? AND ?";
    $tham = [$tuNgay, $denNgay];
    if ($maKhoa !== null) {
        $sql .= ' AND tk.MaKhoa = ?';
        $tham[] = $maKhoa;
    }
    $st = $pdo->prepare($sql . " ORDER BY lt.NgayTruc, FIELD(lt.CaTruc, 'SANG', 'CHIEU', 'DEM'), tk.HoTen");
    $st->execute($tham);
    $kq = [];
    foreach ($st->fetchAll() as $r) {
        $kq[$r['NgayTruc']][$r['CaTruc']][] = $r;
    }
    return $kq;
}

function coreNhanVienRanh(PDO $pdo, string $ngay, ?int $maKhoa = null): array
{
    $sql = "SELECT MaTaiKhoan, HoTen, VaiTro, MaKhoa FROM TAI_KHOAN
             WHERE TrangThai = 'HOAT_DONG' AND VaiTro IN ('BAC_SI','DIEU_DUONG')
               AND MaTaiKhoan NOT IN (SELECT MaTaiKhoan FROM DANG_KY_CA_TRUC WHERE NgayTruc = ?)";
    $tham = [$ngay];
    if ($maKhoa !== null) {
        $sql .= ' AND MaKhoa = ?';
        $tham[] = $maKhoa;
    }
    $st = $pdo->prepare($sql . ' ORDER BY HoTen');
    $st->execute($tham);
    return $st->fetchAll();
}

// ------------------------------------------------------------
// 6. THỐNG KÊ VÀ BÁO CÁO
// ------------------------------------------------------------

function coreThongKeGiuong(PDO $pdo, ?int $maKhoa = null): array
{
    $sql = "SELECT COUNT(*) AS tong,
                   COALESCE(SUM(g.TrangThai = 'DANG_DIEU_TRI'), 0) AS dang_dieu_tri,
                   COALESCE(SUM(g.TrangThai = 'TRONG'), 0) AS trong,
                   COALESCE(SUM(g.TrangThai IN ('VỆ SINH','CHO_VE_SINH')), 0) AS ve_sinh,
                   COALESCE(SUM(g.TrangThai IN ('BAO_TRI','HONG')), 0) AS bao_tri
              FROM GIUONG g JOIN PHONG p ON p.MaPhong = g.MaPhong";
    $tham = [];
    if ($maKhoa !== null) {
        $sql .= ' WHERE p.MaKhoa = ?';
        $tham[] = $maKhoa;
    }
    $st = $pdo->prepare($sql);
    $st->execute($tham);
    $r = array_map('intval', $st->fetch());
    $suDungDuoc = $r['tong'] - $r['bao_tri'];
    $r['cong_suat'] = $suDungDuoc > 0 ? round($r['dang_dieu_tri'] * 100 / $suDungDuoc, 1) : 0.0;

    $sqlBn = "SELECT COALESCE(SUM(TrangThai = 'CHO_PHAN_GIUONG'), 0) AS cho_phan_giuong,
                     COALESCE(SUM(TrangThai = 'CHO_XUAT_VIEN'), 0) AS cho_xuat_vien
                FROM TIEP_NHAN_NOI_TRU" . ($maKhoa !== null ? ' WHERE MaKhoa = ?' : '');
    $st = $pdo->prepare($sqlBn);
    $st->execute($tham);
    return $r + array_map('intval', $st->fetch());
}

function coreThongKeTheoKhoa(PDO $pdo): array
{
    $kq = [];
    foreach ($pdo->query("SELECT MaKhoa, TenKhoa FROM KHOA WHERE TrangThai = 'HOAT_DONG' ORDER BY TenKhoa")->fetchAll() as $k) {
        $kq[] = ['MaKhoa' => (int)$k['MaKhoa'], 'TenKhoa' => $k['TenKhoa']] + coreThongKeGiuong($pdo, (int)$k['MaKhoa']);
    }
    return $kq;
}

function coreCanhBaoQuaTai(PDO $pdo, ?float $nguong = null): array
{
    if (coreCauHinh($pdo, 'canh_bao_qua_tai', '0') !== '1') {
        return [];
    }
    $nguong = $nguong ?? CORE_NGUONG_QUA_TAI;
    $kq = [];
    foreach (coreThongKeTheoKhoa($pdo) as $k) {
        if ($k['tong'] === 0) {
            continue;
        }
        $hetGiuong = $k['trong'] === 0 && $k['cho_phan_giuong'] > 0;
        if ($k['cong_suat'] >= $nguong || $hetGiuong) {
            $k['ly_do'] = $hetGiuong
                ? 'Hết giường trống, còn ' . $k['cho_phan_giuong'] . ' bệnh nhân chờ phân giường'
                : 'Công suất ' . $k['cong_suat'] . '% đạt ngưỡng ' . $nguong . '%';
            $kq[] = $k;
        }
    }
    return $kq;
}

function coreBienDong(PDO $pdo, string $tuNgay, string $denNgay, ?int $maKhoa = null): array
{
    $loc = $maKhoa !== null ? ' AND MaKhoa = ?' : '';
    $them = $maKhoa !== null ? [$maKhoa] : [];
    $dem = function (string $dk, array $tham) use ($pdo, $loc, $them) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU WHERE $dk$loc");
        $st->execute(array_merge($tham, $them));
        return (int)$st->fetchColumn();
    };
    $nhap = $dem("DATE(NgayGioTiepNhan) BETWEEN ? AND ? AND TrangThai <> 'HUY'", [$tuNgay, $denNgay]);
    $xuat = $dem('NgayRa IS NOT NULL AND DATE(NgayRa) BETWEEN ? AND ?', [$tuNgay, $denNgay]);

    $st = $pdo->prepare(
        "SELECT COUNT(*) AS so_luot, COALESCE(SUM(GREATEST(DATEDIFF(NgayRa, NgayGioTiepNhan), 1)), 0) AS tong_ngay
           FROM TIEP_NHAN_NOI_TRU WHERE NgayRa IS NOT NULL AND DATE(NgayRa) BETWEEN ? AND ?$loc"
    );
    $st->execute(array_merge([$tuNgay, $denNgay], $them));
    $r = $st->fetch();
    return [
        'nhap_vien'        => $nhap,
        'xuat_vien'        => $xuat,
        'tong_ngay_nam'    => (int)$r['tong_ngay'],
        'ngay_nam_tb'      => (int)$r['so_luot'] > 0 ? round($r['tong_ngay'] / $r['so_luot'], 1) : 0.0,
    ];
}

function coreLichSuGiuong(PDO $pdo, ?int $maGiuong = null, ?int $maBenhNhan = null, int $gioiHan = 200): array
{
    $sql = 'SELECT * FROM VIEW_LICH_SU_GIUONG WHERE 1=1';
    $tham = [];
    if ($maGiuong !== null) {
        $sql .= ' AND MaGiuong = ?';
        $tham[] = $maGiuong;
    }
    if ($maBenhNhan !== null) {
        $sql .= ' AND MaBenhNhan = ?';
        $tham[] = $maBenhNhan;
    }
    $st = $pdo->prepare($sql . ' ORDER BY ThoiGianNhanGiuong DESC LIMIT ' . max(1, $gioiHan));
    $st->execute($tham);
    return $st->fetchAll();
}

// ------------------------------------------------------------
// 7. KIỂM TRA VÀ ĐỒNG BỘ DỮ LIỆU
// ------------------------------------------------------------

function coreKiemTraToanVen(PDO $pdo): array
{
    $loi = [];
    $in = "'" . implode("','", CORE_LUOT_DANG_NAM) . "'";
    $q = function (string $sql) use ($pdo) { return $pdo->query($sql)->fetchAll(); };

    foreach ($q("SELECT g.MaGiuong, CONCAT(p.SoPhong,'-',LPAD(g.SoGiuong,2,'0')) AS ma FROM GIUONG g JOIN PHONG p ON p.MaPhong = g.MaPhong
                  WHERE g.TrangThai = 'DANG_DIEU_TRI'
                    AND NOT EXISTS (SELECT 1 FROM TIEP_NHAN_NOI_TRU tn WHERE tn.BenhNhanDangNoiTru = g.MaGiuong AND tn.TrangThai IN ($in))") as $r) {
        $loi[] = ['loai' => 'GIUONG_KHONG_CO_BN', 'MaGiuong' => (int)$r['MaGiuong'], 'mo_ta' => 'Giường ' . $r['ma'] . ' ở trạng thái đang điều trị nhưng không có bệnh nhân.'];
    }
    foreach ($q("SELECT tn.MaTiepNhan, tn.BenhNhanDangNoiTru AS mg FROM TIEP_NHAN_NOI_TRU tn LEFT JOIN GIUONG g ON g.MaGiuong = tn.BenhNhanDangNoiTru
                  WHERE tn.TrangThai IN ($in) AND (tn.BenhNhanDangNoiTru IS NULL OR g.MaGiuong IS NULL OR g.TrangThai <> 'DANG_DIEU_TRI')") as $r) {
        $loi[] = ['loai' => 'BN_KHONG_CO_GIUONG', 'MaTiepNhan' => (int)$r['MaTiepNhan'], 'mo_ta' => 'Tiếp nhận #' . $r['MaTiepNhan'] . ' đang nằm viện nhưng giường không khớp.'];
    }
    foreach ($q("SELECT tn.MaTiepNhan FROM TIEP_NHAN_NOI_TRU tn
                  WHERE tn.TrangThai IN ($in) AND tn.BenhNhanDangNoiTru IS NOT NULL
                    AND NOT EXISTS (SELECT 1 FROM PHAN_GIUONG pg WHERE pg.MaTiepNhan = tn.MaTiepNhan AND pg.TrangThai = 'DANG_SU_DUNG')") as $r) {
        $loi[] = ['loai' => 'THIEU_LICH_SU', 'MaTiepNhan' => (int)$r['MaTiepNhan'], 'mo_ta' => 'Tiếp nhận #' . $r['MaTiepNhan'] . ' chưa có lượt sử dụng giường.'];
    }
    foreach ($q("SELECT pg.MaPhanGiuong, pg.MaTiepNhan FROM PHAN_GIUONG pg JOIN TIEP_NHAN_NOI_TRU tn ON tn.MaTiepNhan = pg.MaTiepNhan
                  WHERE pg.TrangThai = 'DANG_SU_DUNG' AND (tn.TrangThai NOT IN ($in) OR tn.BenhNhanDangNoiTru IS NULL OR tn.BenhNhanDangNoiTru <> pg.MaGiuong)") as $r) {
        $loi[] = ['loai' => 'LICH_SU_LECH', 'MaPhanGiuong' => (int)$r['MaPhanGiuong'], 'MaTiepNhan' => (int)$r['MaTiepNhan'], 'mo_ta' => 'Lượt giường #' . $r['MaPhanGiuong'] . ' còn mở nhưng tiếp nhận #' . $r['MaTiepNhan'] . ' đã kết thúc.'];
    }
    foreach ($q("SELECT tn.MaTiepNhan FROM TIEP_NHAN_NOI_TRU tn WHERE tn.TrangThai = 'DA_XUAT_VIEN' AND tn.NgayRa IS NULL") as $r) {
        $loi[] = ['loai' => 'THIEU_NGAY_RA', 'MaTiepNhan' => (int)$r['MaTiepNhan'], 'mo_ta' => 'Tiếp nhận #' . $r['MaTiepNhan'] . ' đã xuất viện nhưng chưa có NgayRa.'];
    }
    return $loi;
}

function coreDongBoDuLieu(PDO $pdo, ?int $nguoi = null): array
{
    return coreTrongGiaoDich($pdo, function () use ($pdo, $nguoi) {
        $nguoi = coreNguoiThucHien($pdo, $nguoi);
        $in = "'" . implode("','", CORE_LUOT_DANG_NAM) . "'";
        $kq = ['bo_sung_lich_su' => 0, 'dat_lai_giuong' => 0, 'giai_phong_giuong' => 0, 'dong_luot_cu' => 0, 'bo_sung_ngay_ra' => 0];
        $now = coreBayGio($pdo);

        $rows = $pdo->query(
            "SELECT pg.MaPhanGiuong FROM PHAN_GIUONG pg JOIN TIEP_NHAN_NOI_TRU tn ON tn.MaTiepNhan = pg.MaTiepNhan
              WHERE pg.TrangThai = 'DANG_SU_DUNG' AND (tn.TrangThai NOT IN ($in) OR tn.BenhNhanDangNoiTru IS NULL OR tn.BenhNhanDangNoiTru <> pg.MaGiuong)"
        )->fetchAll();
        foreach ($rows as $r) {
            $pdo->prepare("UPDATE PHAN_GIUONG SET TrangThai = 'DA_TRA', ThoiGianTraGiuong = GREATEST(?, ThoiGianNhanGiuong), NguoiTraGiuong = ? WHERE MaPhanGiuong = ?")
                ->execute([$now, $nguoi, $r['MaPhanGiuong']]);
            $kq['dong_luot_cu']++;
        }
        $kq['bo_sung_ngay_ra'] = $pdo->exec(
            "UPDATE TIEP_NHAN_NOI_TRU tn SET tn.NgayRa = COALESCE(
                 (SELECT MAX(pg.ThoiGianTraGiuong) FROM PHAN_GIUONG pg WHERE pg.MaTiepNhan = tn.MaTiepNhan), tn.NgayGioTiepNhan)
              WHERE tn.TrangThai = 'DA_XUAT_VIEN' AND tn.NgayRa IS NULL"
        );
        $rows = $pdo->query(
            "SELECT tn.* FROM TIEP_NHAN_NOI_TRU tn
              WHERE tn.TrangThai IN ($in) AND tn.BenhNhanDangNoiTru IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM PHAN_GIUONG pg WHERE pg.MaTiepNhan = tn.MaTiepNhan AND pg.TrangThai = 'DANG_SU_DUNG')"
        )->fetchAll();
        foreach ($rows as $tn) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM PHAN_GIUONG WHERE MaGiuong = ? AND TrangThai = 'DANG_SU_DUNG'");
            $st->execute([$tn['BenhNhanDangNoiTru']]);
            if ((int)$st->fetchColumn() > 0) {
                continue;
            }
            coreMoLuotGiuong($pdo, $tn, (int)$tn['BenhNhanDangNoiTru'], $nguoi, $tn['NgayGioTiepNhan'] < $now ? $tn['NgayGioTiepNhan'] : $now, 'Bổ sung từ dữ liệu cũ');
            $kq['bo_sung_lich_su']++;
        }
        $kq['dat_lai_giuong'] = $pdo->exec(
            "UPDATE GIUONG g JOIN TIEP_NHAN_NOI_TRU tn ON tn.BenhNhanDangNoiTru = g.MaGiuong AND tn.TrangThai IN ($in)
                SET g.TrangThai = 'DANG_DIEU_TRI' WHERE g.TrangThai <> 'DANG_DIEU_TRI'"
        );
        $kq['giai_phong_giuong'] = $pdo->exec(
            "UPDATE GIUONG g SET g.TrangThai = 'TRONG'
              WHERE g.TrangThai = 'DANG_DIEU_TRI'
                AND NOT EXISTS (SELECT 1 FROM TIEP_NHAN_NOI_TRU tn WHERE tn.BenhNhanDangNoiTru = g.MaGiuong AND tn.TrangThai IN ($in))"
        );
        coreGhiNhatKy($pdo, 'SUA', 'Đồng bộ dữ liệu', json_encode($kq));
        return $kq;
    });
}