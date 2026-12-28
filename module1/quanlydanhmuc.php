<?php

require_once __DIR__ . '/../config/auth.php';
yeuCauDangNhap();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/core.php';

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if (!isset($_SESSION['user_id'])) { header('Location: dangnhap.php'); exit; }
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
if (!$ketNoiThanhCong) {
    http_response_code(500);
    echo 'Không kết nối được cơ sở dữ liệu.';
    error_log('[danhmuc] ' . $loiKetNoi);
    exit;
}
try { date_default_timezone_set(coreCauHinh($pdo, 'mui_gio', 'Asia/Ho_Chi_Minh') ?: 'Asia/Ho_Chi_Minh'); }
catch (Throwable $e) { date_default_timezone_set('Asia/Ho_Chi_Minh'); }

$ho_ten_nv  = $_SESSION['ho_ten']  ?? 'Khách';
$vai_tro_nv = nhanVaiTro();

const DM_LOAI = ['tang' => 'Tầng', 'khoa' => 'Khoa', 'phong' => 'Phòng', 'giuong' => 'Giường'];
const DM_TRANG_THAI = [
    'HOAT_DONG'       => ['Hoạt động',       'empty'],
    'BAO_TRI'         => ['Bảo trì',         'cleaning'],
    'NGUNG_HOAT_DONG' => ['Ngừng hoạt động', 'maintenance'],
];

function dmFlash(string $loai, string $nd): void { $_SESSION['flash_danhmuc'] = ['loai' => $loai, 'nd' => $nd]; }
function dmGioiHan(string $giaTri, int $toiDa, string $ten, bool $batBuoc = false): string {
    $giaTri = trim($giaTri);
    if ($batBuoc && $giaTri === '') coreLoi("Vui lòng nhập $ten.");
    if (mb_strlen($giaTri) > $toiDa) coreLoi("$ten không được dài quá $toiDa ký tự.");
    return $giaTri;
}
function dmDongBoSoGiuong(PDO $pdo, int $maPhong): void {
    $pdo->prepare('UPDATE PHONG SET SoGiuong = (SELECT COUNT(*) FROM GIUONG WHERE MaPhong = ?) WHERE MaPhong = ?')
        ->execute([$maPhong, $maPhong]);
}
function dmLoiTrung(PDOException $e): ?string {
    $msg = (string)($e->errorInfo[2] ?? '');
    if (($e->errorInfo[1] ?? 0) !== 1062) return null;
    if (strpos($msg, 'uq_tang_ten') !== false)            return 'Tên tầng này đã tồn tại.';
    if (strpos($msg, 'uq_khoa_ten') !== false)            return 'Tên khoa này đã tồn tại.';
    if (strpos($msg, 'uq_phong_tang_sophong') !== false)  return 'Mã phòng này đã tồn tại trong tầng.';
    if (strpos($msg, 'uq_giuong_phong_so') !== false)     return 'Số giường này đã tồn tại trong phòng.';
    return 'Giá trị bị trùng với một mục đã có.';
}
function dmDichLoi(NghiepVuException $e): string {
    $truoc = $e->getPrevious();
    if ($truoc instanceof PDOException) {
        if ($t = dmLoiTrung($truoc)) return $t;
        if (($truoc->errorInfo[0] ?? '') === '23000')
            return 'Mục này đang được dùng ở nơi khác, không thể thực hiện.';
    }
    return $e->getMessage();
}
function formatBedCode($so_phong, $so_giuong): string {
    return 'TTG' . $so_phong . $so_giuong;
}
function dmLayMapMaHienThiGiuong(PDO $pdo): array {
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
function dmLuuMaHienThiGiuong(PDO $pdo, int $maGiuong, string $maHienThi): void {
    $key = 'BED_DISPLAY_CODE_' . $maGiuong;
    $maHienThi = trim($maHienThi);
    try {
        if ($maHienThi === '') {
            $st = $pdo->prepare("DELETE FROM CAU_HINH WHERE MaCauHinh = ?");
            $st->execute([$key]);
            return;
        }
        $st = $pdo->prepare("SELECT COUNT(*) FROM CAU_HINH WHERE MaCauHinh = ?");
        $st->execute([$key]);
        if ((int)$st->fetchColumn() > 0) {
            $up = $pdo->prepare("UPDATE CAU_HINH SET GiaTri = ? WHERE MaCauHinh = ?");
            $up->execute([$maHienThi, $key]);
        } else {
            $ins = $pdo->prepare("INSERT INTO CAU_HINH (MaCauHinh, GiaTri) VALUES (?, ?)");
            $ins->execute([$key, $maHienThi]);
        }
    } catch (Throwable $e) {
        error_log('[danhmuc] Không lưu được mã hiển thị giường #' . $maGiuong . ': ' . $e->getMessage());
    }
}
function dmTenGiuongHienThi(int $maGiuong, $soPhong, $soGiuong, array $mapMaHienThi = []): string {
    if (!empty($mapMaHienThi[$maGiuong])) {
        return $mapMaHienThi[$maGiuong];
    }
    return formatBedCode($soPhong, $soGiuong);
}
function dmLayMuc(PDO $pdo, string $loai, int $id, array $mapMaHienThi = []): ?array {
    $sql = [
        'tang'   => 'SELECT TenTang AS ten, TrangThai, NULL AS cha_loai, NULL AS cha_id FROM TANG WHERE MaTang = ?',
        'khoa'   => "SELECT TenKhoa AS ten, TrangThai, 'tang' AS cha_loai, MaTang AS cha_id FROM KHOA WHERE MaKhoa = ?",
        'phong'  => "SELECT TenPhong AS ten, TrangThai, 'khoa' AS cha_loai, MaKhoa AS cha_id FROM PHONG WHERE MaPhong = ?",
        'giuong' => "SELECT g.MaGiuong, p.SoPhong, g.SoGiuong, g.TrangThai, 'phong' AS cha_loai, g.MaPhong AS cha_id
                       FROM GIUONG g JOIN PHONG p ON p.MaPhong = g.MaPhong WHERE g.MaGiuong = ?",
    ];
    $st = $pdo->prepare($sql[$loai]); $st->execute([$id]);
    $row = $st->fetch() ?: null;
    if (!$row) return null;
    if ($loai === 'giuong') {
        $row['ten'] = dmTenGiuongHienThi((int)$row['MaGiuong'], $row['SoPhong'], $row['SoGiuong'], $mapMaHienThi);
    }
    return $row;
}
function dmDemCon(PDO $pdo, string $loai, int $id): array {
    $q = [
        'tang'  => ['SELECT COUNT(*) FROM KHOA WHERE MaTang = ?',
                    'SELECT COUNT(*) FROM PHONG WHERE MaTang = ?',
                    'SELECT COUNT(*) FROM GIUONG g JOIN PHONG p ON p.MaPhong = g.MaPhong WHERE p.MaTang = ?'],
        'khoa'  => [null,
                    'SELECT COUNT(*) FROM PHONG WHERE MaKhoa = ?',
                    'SELECT COUNT(*) FROM GIUONG g JOIN PHONG p ON p.MaPhong = g.MaPhong WHERE p.MaKhoa = ?'],
        'phong' => [null, null, 'SELECT COUNT(*) FROM GIUONG WHERE MaPhong = ?'],
    ];
    $kq = ['khoa' => 0, 'phong' => 0, 'giuong' => 0];
    foreach (['khoa', 'phong', 'giuong'] as $i => $k) {
        if (!empty($q[$loai][$i])) {
            $st = $pdo->prepare($q[$loai][$i]); $st->execute([$id]);
            $kq[$k] = (int)$st->fetchColumn();
        }
    }
    return $kq;
}
function getBedStatusClass($tt) {
    $map = ['TRONG'=>'empty','DANG_DIEU_TRI'=>'occupied','VỆ SINH'=>'cleaning','CHO_VE_SINH'=>'cleaning','BAO_TRI'=>'maintenance','HONG'=>'maintenance'];
    return $map[trim((string)$tt)] ?? 'empty';
}
function getBedStatusLabel($tt) {
    return ['empty'=>'Trống','occupied'=>'Có BN','cleaning'=>'Vệ sinh','maintenance'=>'Bảo trì'][getBedStatusClass($tt)];
}

// ==================== XỬ LÝ POST ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!laAdmin()) hienTrang403('Chỉ Quản trị viên được thêm, sửa, xóa danh mục.');
    $action = (string)($_POST['action'] ?? '');
    $backType = isset(DM_LOAI[$_GET['type'] ?? '']) ? $_GET['type'] : 'giuong';
    $backId = (int)($_GET['id'] ?? 0);

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        dmFlash('error', 'Phiên làm việc không hợp lệ.');
    } else {
        try {
            switch ($action) {
                case 'add':
                    $type = (string)($_POST['add-type'] ?? '');
                    $parent = (int)($_POST['add-parent'] ?? 0);
                    $note = dmGioiHan((string)($_POST['add-note'] ?? ''), 255, 'Ghi chú');
                    if (!isset(DM_LOAI[$type])) coreLoi('Loại danh mục không hợp lệ.');
                    $kq = coreTrongGiaoDich($pdo, function () use ($pdo, $type, $parent, $note) {
                        if ($type === 'tang') {
                            $name = dmGioiHan((string)($_POST['add-name'] ?? ''), 50, 'Tên tầng', true);
                            $pdo->prepare("INSERT INTO TANG (TenTang, MoTa, TrangThai) VALUES (?, ?, 'HOAT_DONG')")->execute([$name, $note !== '' ? $note : null]);
                            return ['id' => (int)$pdo->lastInsertId(), 'ten' => $name];
                        }
                        if ($type === 'khoa') {
                            $name = dmGioiHan((string)($_POST['add-name'] ?? ''), 100, 'Tên khoa', true);
                            $st = $pdo->prepare('SELECT TrangThai FROM TANG WHERE MaTang = ?'); $st->execute([$parent]);
                            $tt = $st->fetchColumn();
                            if ($tt === false) coreLoi('Vui lòng chọn tầng chứa khoa.');
                            if ($tt !== 'HOAT_DONG') coreLoi('Tầng đang ngừng hoạt động.');
                            $pdo->prepare("INSERT INTO KHOA (TenKhoa, MaTang, MoTa, TrangThai) VALUES (?, ?, ?, 'HOAT_DONG')")->execute([$name, $parent, $note !== '' ? $note : null]);
                            return ['id' => (int)$pdo->lastInsertId(), 'ten' => $name];
                        }
                        if ($type === 'phong') {
                            $name = dmGioiHan((string)($_POST['add-name'] ?? ''), 100, 'Tên phòng', true);
                            $soPhong = dmGioiHan((string)($_POST['add-code'] ?? ''), 10, 'Mã phòng', true);
                            $st = $pdo->prepare('SELECT MaTang, TrangThai FROM KHOA WHERE MaKhoa = ?'); $st->execute([$parent]);
                            $k = $st->fetch();
                            if (!$k) coreLoi('Vui lòng chọn khoa chứa phòng.');
                            if ($k['TrangThai'] !== 'HOAT_DONG') coreLoi('Khoa đang ngừng hoạt động.');
                            $pdo->prepare("INSERT INTO PHONG (SoPhong, MaKhoa, MaTang, TenPhong, SoGiuong, TrangThai, MoTa) VALUES (?, ?, ?, ?, 0, 'HOAT_DONG', ?)")
                                ->execute([$soPhong, $parent, $k['MaTang'], $name, $note !== '' ? $note : null]);
                            return ['id' => (int)$pdo->lastInsertId(), 'ten' => $name];
                        }
                        $maPhongChon = (int)($_POST['add-bed-room'] ?? 0);
                        if ($maPhongChon <= 0) $maPhongChon = $parent;
                        $soGiuong = (int)($_POST['add-bed-number'] ?? 0);
                        $viTri = dmGioiHan((string)($_POST['add-position'] ?? ''), 100, 'Vị trí');

                        $st = $pdo->prepare('SELECT p.SoPhong, p.TrangThai, k.TrangThai AS TTKhoa FROM PHONG p JOIN KHOA k ON p.MaKhoa = k.MaKhoa WHERE p.MaPhong = ? FOR UPDATE');
                        $st->execute([$maPhongChon]); $p = $st->fetch();
                        if (!$p) coreLoi('Vui lòng chọn phòng chứa giường.');
                        if ($p['TrangThai'] === 'NGUNG_HOAT_DONG') coreLoi('Phòng đang ngừng hoạt động.');
                        if ($p['TTKhoa'] !== 'HOAT_DONG') coreLoi('Khoa của phòng đang ngừng hoạt động.');

                        if ($soGiuong <= 0) {
                            $st = $pdo->prepare('SELECT COALESCE(MAX(SoGiuong), 0) + 1 FROM GIUONG WHERE MaPhong = ?');
                            $st->execute([$maPhongChon]); $soGiuong = (int)$st->fetchColumn();
                        }
                        if ($soGiuong < 1 || $soGiuong > 99) coreLoi('Số giường phải từ 1 đến 99.');
                        $pdo->prepare("INSERT INTO GIUONG (MaPhong, SoGiuong, TrangThai, ViTri, MoTa) VALUES (?, ?, 'TRONG', ?, ?)")
                            ->execute([$maPhongChon, $soGiuong, $viTri !== '' ? $viTri : null, $note !== '' ? $note : null]);
                        $id = (int)$pdo->lastInsertId();
                        dmDongBoSoGiuong($pdo, $maPhongChon);
                        return ['id' => $id, 'ten' => formatBedCode($p['SoPhong'], $soGiuong)];
                    });
                    ghiNhatKy($pdo, 'THEM', DM_LOAI[$type] . ' ' . $kq['ten'], 'THANH_CONG', 'Thêm mới từ Quản lý danh mục');
                    dmFlash('success', 'Đã thêm ' . mb_strtolower(DM_LOAI[$type], 'UTF-8') . ' ' . $kq['ten'] . ' thành công.');
                    $backType = $type; $backId = $kq['id'];
                    break;

                case 'edit':
                    $type = (string)($_POST['edit-type'] ?? '');
                    $id = (int)($_POST['edit-code'] ?? 0);
                    $note = dmGioiHan((string)($_POST['edit-note'] ?? ''), 255, 'Ghi chú');
                    $statusMoi = (string)($_POST['edit-status'] ?? '');
                    $displayCodeInput = dmGioiHan((string)($_POST['edit-display-code'] ?? ''), 50, 'Mã hiển thị');
                    if (!isset(DM_LOAI[$type]) || $id <= 0) coreLoi('Mục cần sửa không hợp lệ.');
                    $ten = coreTrongGiaoDich($pdo, function () use ($pdo, $type, $id, $note, $statusMoi, $displayCodeInput) {
                        $mapCurrent = dmLayMapMaHienThiGiuong($pdo);
                        $hien = dmLayMuc($pdo, $type, $id, $mapCurrent);
                        if (!$hien) coreLoi('Mục cần sửa không tồn tại.');
                        $ghiNote = $note !== '' ? $note : null;
                        if ($type === 'tang') {
                            $name = dmGioiHan((string)($_POST['edit-name'] ?? ''), 50, 'Tên tầng', true);
                            $pdo->prepare('UPDATE TANG SET TenTang = ?, MoTa = ? WHERE MaTang = ?')->execute([$name, $ghiNote, $id]);
                        } elseif ($type === 'khoa') {
                            $name = dmGioiHan((string)($_POST['edit-name'] ?? ''), 100, 'Tên khoa', true);
                            $pdo->prepare('UPDATE KHOA SET TenKhoa = ?, MoTa = ? WHERE MaKhoa = ?')->execute([$name, $ghiNote, $id]);
                        } elseif ($type === 'phong') {
                            $name = dmGioiHan((string)($_POST['edit-name'] ?? ''), 100, 'Tên phòng', true);
                            $soPhong = dmGioiHan((string)($_POST['edit-room-code'] ?? ''), 10, 'Mã phòng', true);
                            $pdo->prepare('UPDATE PHONG SET TenPhong = ?, SoPhong = ?, MoTa = ? WHERE MaPhong = ?')->execute([$name, $soPhong, $ghiNote, $id]);
                        } else {
                            $soGiuong = (int)($_POST['edit-bed-number'] ?? 0);
                            $viTri = dmGioiHan((string)($_POST['edit-position'] ?? ''), 100, 'Vị trí');
                            $newMaPhong = (int)($_POST['edit-room-id'] ?? 0);

                            if ($soGiuong < 1 || $soGiuong > 99) coreLoi('Số giường phải từ 1 đến 99.');

                            $st = $pdo->prepare("SELECT TrangThai FROM PHONG WHERE MaPhong = ?");
                            $st->execute([$newMaPhong]);
                            $ttPhongMoi = $st->fetchColumn();
                            if ($ttPhongMoi === false) coreLoi('Phòng mới không hợp lệ.');
                            if ($ttPhongMoi === 'NGUNG_HOAT_DONG') coreLoi('Phòng mới đang ngừng hoạt động.');

                            $pdo->prepare('UPDATE GIUONG SET SoGiuong = ?, ViTri = ?, MoTa = ?, MaPhong = ? WHERE MaGiuong = ?')
                                ->execute([$soGiuong, $viTri !== '' ? $viTri : null, $ghiNote, $newMaPhong, $id]);
                            dmLuuMaHienThiGiuong($pdo, $id, $displayCodeInput);

                            dmDongBoSoGiuong($pdo, $newMaPhong);
                            if ($hien['cha_id'] && $hien['cha_id'] != $newMaPhong) {
                                dmDongBoSoGiuong($pdo, (int)$hien['cha_id']);
                            }
                        }
                        if ($type === 'giuong') {
                            $mapGiuong = ['empty' => 'TRONG', 'occupied' => 'DANG_DIEU_TRI', 'cleaning' => 'VỆ SINH', 'maintenance' => 'BAO_TRI'];
                            $ttMoi = $mapGiuong[$statusMoi] ?? null;
                            if ($ttMoi !== null && $ttMoi !== $hien['TrangThai'] && getBedStatusClass($hien['TrangThai']) !== $statusMoi) {
                                coreDoiTrangThaiGiuong($pdo, $id, $ttMoi);
                            }
                        } elseif ($statusMoi !== '' && $statusMoi !== $hien['TrangThai']) {
                            if (!isset(DM_TRANG_THAI[$statusMoi]) || ($type !== 'phong' && $statusMoi === 'BAO_TRI')) {
                                coreLoi('Trạng thái không hợp lệ.');
                            }
                            if ($statusMoi === 'HOAT_DONG') {
                                if ($type === 'khoa') {
                                    $c = $pdo->prepare('SELECT t.TenTang, t.TrangThai FROM KHOA k JOIN TANG t ON t.MaTang = k.MaTang WHERE k.MaKhoa = ?');
                                } elseif ($type === 'phong') {
                                    $c = $pdo->prepare('SELECT k.TenKhoa, k.TrangThai FROM PHONG p JOIN KHOA k ON k.MaKhoa = p.MaKhoa WHERE p.MaPhong = ?');
                                } else {
                                    $c = null;
                                }
                                if ($c) {
                                    $c->execute([$id]);
                                    $cha = $c->fetch(PDO::FETCH_NUM);
                                    if ($cha && $cha[1] !== 'HOAT_DONG') {
                                        coreLoi('Hãy bật hoạt động cho "' . $cha[0] . '" trước.');
                                    }
                                }
                            } else {
                                if (coreDemGiuongCoBenhNhan($pdo, $type, $id) > 0) {
                                    coreLoi('Còn bệnh nhân đang nằm tại đây nên chưa thể ngừng hoạt động hoặc bảo trì.');
                                }
                            }

                            if ($type === 'phong') {
                                $pdo->prepare('UPDATE PHONG SET TrangThai = ? WHERE MaPhong = ?')->execute([$statusMoi, $id]);
                            } else {
                                coreDoiTrangThaiDanhMuc($pdo, $type, $id, $statusMoi);
                            }
                        }
                        $mapSau = dmLayMapMaHienThiGiuong($pdo);
                        return dmLayMuc($pdo, $type, $id, $mapSau)['ten'];
                    });
                    ghiNhatKy($pdo, 'SUA', DM_LOAI[$type] . ' ' . $ten, 'THANH_CONG', 'Cập nhật từ Quản lý danh mục');
                    dmFlash('success', 'Đã cập nhật ' . mb_strtolower(DM_LOAI[$type], 'UTF-8') . ' ' . $ten . ' thành công.');
                    $backType = $type; $backId = $id;
                    break;

                case 'delete':
                    $type = (string)($_POST['delete-type'] ?? '');
                    $id = (int)($_POST['delete-code'] ?? 0);
                    if (!isset(DM_LOAI[$type]) || $id <= 0) coreLoi('Mục cần xóa không hợp lệ.');
                    $mapCurrent = dmLayMapMaHienThiGiuong($pdo);
                    $muc = dmLayMuc($pdo, $type, $id, $mapCurrent);
                    if (!$muc) coreLoi('Mục cần xóa không tồn tại.');
                    coreTrongGiaoDich($pdo, function () use ($pdo, $type, $id, $muc) {
                        $lyDo = coreLyDoKhongXoaDuoc($pdo, $type, $id);
                        if ($type === 'phong' && coreDemGiuongCoBenhNhan($pdo, 'phong', $id) === 0) {
                            $in = "'" . implode("','", CORE_LUOT_DANG_MO) . "'";
                            $stTn = $pdo->prepare(
                                "SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU tn
                                 LEFT JOIN GIUONG g ON g.MaGiuong = tn.BenhNhanDangNoiTru
                                 WHERE tn.TrangThai IN ($in) AND g.MaPhong = ?"
                            );
                            $stTn->execute([$id]);
                            if ((int)$stTn->fetchColumn() > 0) {
                                coreLoi('Phòng đang có bệnh nhân điều trị, không thể xóa.');
                            }
                            $lyDo = null;
                        }
                        if ($lyDo) coreLoi($lyDo);

                        if ($type === 'giuong') {
                            $pdo->prepare('DELETE FROM GIUONG WHERE MaGiuong = ?')->execute([$id]);
                            dmLuuMaHienThiGiuong($pdo, $id, '');
                            dmDongBoSoGiuong($pdo, (int)$muc['cha_id']);
                        } elseif ($type === 'phong') {
                            $pdo->prepare('DELETE pg FROM PHAN_GIUONG pg JOIN GIUONG g ON g.MaGiuong = pg.MaGiuong WHERE g.MaPhong = ?')->execute([$id]);
                            $pdo->prepare('DELETE FROM GIUONG WHERE MaPhong = ?')->execute([$id]);
                            $pdo->prepare('DELETE FROM PHONG WHERE MaPhong = ?')->execute([$id]);
                        } elseif ($type === 'khoa') {
                            $pdo->prepare('DELETE pg FROM PHAN_GIUONG pg JOIN GIUONG g ON g.MaGiuong = pg.MaGiuong JOIN PHONG p ON p.MaPhong = g.MaPhong WHERE p.MaKhoa = ?')->execute([$id]);
                            $pdo->prepare('DELETE g FROM GIUONG g JOIN PHONG p ON g.MaPhong = p.MaPhong WHERE p.MaKhoa = ?')->execute([$id]);
                            $pdo->prepare('DELETE FROM PHONG WHERE MaKhoa = ?')->execute([$id]);
                            $pdo->prepare('DELETE FROM KHOA WHERE MaKhoa = ?')->execute([$id]);
                        } else {
                            $pdo->prepare('DELETE pg FROM PHAN_GIUONG pg JOIN GIUONG g ON g.MaGiuong = pg.MaGiuong JOIN PHONG p ON p.MaPhong = g.MaPhong WHERE p.MaTang = ?')->execute([$id]);
                            $pdo->prepare('DELETE g FROM GIUONG g JOIN PHONG p ON g.MaPhong = p.MaPhong WHERE p.MaTang = ?')->execute([$id]);
                            $pdo->prepare('DELETE FROM PHONG WHERE MaTang = ?')->execute([$id]);
                            $pdo->prepare('DELETE FROM KHOA WHERE MaTang = ?')->execute([$id]);
                            $pdo->prepare('DELETE FROM TANG WHERE MaTang = ?')->execute([$id]);
                        }
                    });
                    ghiNhatKy($pdo, 'XOA', DM_LOAI[$type] . ' ' . $muc['ten'], 'THANH_CONG', 'Xóa từ Quản lý danh mục');
                    dmFlash('success', 'Đã xóa ' . mb_strtolower(DM_LOAI[$type], 'UTF-8') . ' ' . $muc['ten'] . '.');
                    $backType = $muc['cha_loai'] ?? 'giuong';
                    $backId = (int)($muc['cha_id'] ?? 0);
                    break;

                default: coreLoi('Thao tác không hợp lệ.');
            }
        } catch (NghiepVuException $e) { dmFlash('error', dmDichLoi($e)); }
        catch (PDOException $e) {
            $trung = dmLoiTrung($e);
            if ($trung === null) error_log('[danhmuc] ' . $e->getMessage());
            dmFlash('error', $trung ?? (($e->errorInfo[0] ?? '') === '23000'
                ? 'Mục này đang được dùng ở nơi khác, không thể thực hiện.'
                : 'Lỗi cơ sở dữ liệu, vui lòng thử lại.'));
        } catch (Throwable $e) {
            error_log('[danhmuc] ' . $e->getMessage());
            dmFlash('error', 'Đã xảy ra lỗi, vui lòng thử lại.');
        }
    }
    header('Location: quanlydanhmuc.php' . ($backId > 0 ? '?type=' . $backType . '&id=' . $backId : ''));
    exit;
}

// ==================== LẤY DỮ LIỆU ====================
$thongBao = $_SESSION['flash_danhmuc'] ?? null;
unset($_SESSION['flash_danhmuc']);
$laAdmin = laAdmin();

try {
    $mapMaHienThiGiuong = dmLayMapMaHienThiGiuong($pdo);

    $tong_tang   = (int)$pdo->query('SELECT COUNT(*) FROM TANG')->fetchColumn();
    $tong_khoa   = (int)$pdo->query('SELECT COUNT(*) FROM KHOA')->fetchColumn();
    $tong_phong  = (int)$pdo->query('SELECT COUNT(*) FROM PHONG')->fetchColumn();
    $tong_giuong = (int)$pdo->query('SELECT COUNT(*) FROM GIUONG')->fetchColumn();

    $ds_tang_all  = $pdo->query("SELECT MaTang, TenTang FROM TANG WHERE TrangThai = 'HOAT_DONG' ORDER BY MaTang")->fetchAll();
    $ds_khoa_all  = $pdo->query("SELECT MaKhoa, TenKhoa FROM KHOA WHERE TrangThai = 'HOAT_DONG' ORDER BY TenKhoa")->fetchAll();

    $ds_phong_all = $pdo->query(
        "SELECT p.MaPhong, p.MaKhoa, p.TenPhong, p.SoPhong, COALESCE(MAX(g.SoGiuong), 0) + 1 AS tiep,
                k.TenKhoa, t.TenTang
           FROM PHONG p
           JOIN KHOA k ON p.MaKhoa = k.MaKhoa
           JOIN TANG t ON k.MaTang = t.MaTang
           LEFT JOIN GIUONG g ON g.MaPhong = p.MaPhong
          WHERE p.TrangThai <> 'NGUNG_HOAT_DONG'
          GROUP BY p.MaPhong, p.MaKhoa, p.TenPhong, p.SoPhong, k.TenKhoa, t.TenTang
          ORDER BY p.TenPhong, p.MaPhong"
    )->fetchAll();

    $rows = $pdo->query(
        'SELECT t.MaTang, t.TenTang, t.TrangThai AS TTTang,
                k.MaKhoa, k.TenKhoa, k.TrangThai AS TTKhoa,
                p.MaPhong, p.TenPhong, p.SoPhong, p.TrangThai AS TTPhong,
                g.MaGiuong, g.SoGiuong, g.TrangThai AS TrangThaiGiuong
           FROM TANG t
           LEFT JOIN KHOA k ON t.MaTang = k.MaTang
           LEFT JOIN PHONG p ON k.MaKhoa = p.MaKhoa
           LEFT JOIN GIUONG g ON p.MaPhong = g.MaPhong
          ORDER BY t.MaTang, k.MaKhoa, p.MaPhong, g.SoGiuong'
    )->fetchAll();

    $tree = [];
    foreach ($rows as $r) {
        $mt = $r['MaTang'];
        if (!isset($tree[$mt])) $tree[$mt] = ['MaTang' => $mt, 'TenTang' => $r['TenTang'], 'TT' => $r['TTTang'], 'khoa_list' => []];
        if ($r['MaKhoa']) {
            $mk = $r['MaKhoa'];
            if (!isset($tree[$mt]['khoa_list'][$mk]))
                $tree[$mt]['khoa_list'][$mk] = ['MaKhoa' => $mk, 'TenKhoa' => $r['TenKhoa'], 'TT' => $r['TTKhoa'], 'phong_list' => []];
            if ($r['MaPhong']) {
                $mp = $r['MaPhong'];
                if (!isset($tree[$mt]['khoa_list'][$mk]['phong_list'][$mp]))
                    $tree[$mt]['khoa_list'][$mk]['phong_list'][$mp] = [
                        'MaPhong' => $mp, 'TenPhong' => $r['TenPhong'], 'SoPhong' => $r['SoPhong'], 'TT' => $r['TTPhong'], 'giuong_list' => [],
                    ];
                if ($r['MaGiuong'])
                    $tree[$mt]['khoa_list'][$mk]['phong_list'][$mp]['giuong_list'][] = [
                        'MaGiuong' => $r['MaGiuong'], 'SoGiuong' => $r['SoGiuong'], 'TrangThai' => $r['TrangThaiGiuong'],
                    ];
            }
        }
    }

    $selected_type = isset(DM_LOAI[$_GET['type'] ?? '']) ? $_GET['type'] : 'giuong';
    $selected_id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $selected_item = null;

    $truyVan = [
        'giuong' => 'SELECT g.MaGiuong, g.SoGiuong, g.TrangThai, g.ViTri, g.MoTa, p.MaPhong, p.TenPhong, p.SoPhong,
                            k.MaKhoa, k.TenKhoa, t.MaTang, t.TenTang
                       FROM GIUONG g JOIN PHONG p ON g.MaPhong = p.MaPhong JOIN KHOA k ON p.MaKhoa = k.MaKhoa
                       LEFT JOIN TANG t ON k.MaTang = t.MaTang WHERE g.MaGiuong = ?',
        'phong'  => 'SELECT p.MaPhong, p.TenPhong, p.SoPhong, p.TrangThai, p.MoTa, k.MaKhoa, k.TenKhoa, t.MaTang, t.TenTang,
                            (SELECT COUNT(*) FROM GIUONG WHERE MaPhong = p.MaPhong) AS so_giuong_that
                       FROM PHONG p JOIN KHOA k ON p.MaKhoa = k.MaKhoa LEFT JOIN TANG t ON k.MaTang = t.MaTang WHERE p.MaPhong = ?',
        'khoa'   => 'SELECT k.MaKhoa, k.TenKhoa, k.TrangThai, k.MoTa, t.MaTang, t.TenTang
                       FROM KHOA k LEFT JOIN TANG t ON k.MaTang = t.MaTang WHERE k.MaKhoa = ?',
        'tang'   => 'SELECT MaTang, TenTang, TrangThai, MoTa FROM TANG WHERE MaTang = ?',
    ];
    if ($selected_id > 0) {
        $st = $pdo->prepare($truyVan[$selected_type]); $st->execute([$selected_id]);
        $selected_item = $st->fetch() ?: null;
    }

    if (!$selected_item) {
        $first = $pdo->query(
            'SELECT g.MaGiuong, g.SoGiuong, g.TrangThai, g.ViTri, g.MoTa, p.MaPhong, p.TenPhong, p.SoPhong,
                    k.MaKhoa, k.TenKhoa, t.MaTang, t.TenTang
               FROM GIUONG g JOIN PHONG p ON g.MaPhong = p.MaPhong JOIN KHOA k ON p.MaKhoa = k.MaKhoa
               LEFT JOIN TANG t ON k.MaTang = t.MaTang ORDER BY g.MaGiuong ASC LIMIT 1'
        )->fetch();
        if ($first) {
            $selected_item = $first; $selected_type = 'giuong'; $selected_id = (int)$first['MaGiuong'];
        } elseif ($tree) {
            $selected_type = 'tang'; $selected_id = (int)array_key_first($tree);
            $st = $pdo->prepare($truyVan['tang']); $st->execute([$selected_id]);
            $selected_item = $st->fetch() ?: null;
        }
    }

    $beds_in_room = [];
    if ($selected_item && isset($selected_item['MaPhong'])) {
        $st = $pdo->prepare('SELECT MaGiuong, SoGiuong, TrangThai, ViTri FROM GIUONG WHERE MaPhong = ? ORDER BY SoGiuong');
        $st->execute([$selected_item['MaPhong']]);
        $beds_in_room = $st->fetchAll();
    }

    $dem_con = ['khoa' => 0, 'phong' => 0, 'giuong' => 0];
    $ly_do_khong_xoa = null;
    $co_benh_nhan = false;
    if ($selected_item) {
        $dem_con = dmDemCon($pdo, $selected_type, $selected_id);
        $ly_do_khong_xoa = coreLyDoKhongXoaDuoc($pdo, $selected_type, $selected_id);
        if ($selected_type === 'phong' && coreDemGiuongCoBenhNhan($pdo, 'phong', $selected_id) === 0) {
            $in = "'" . implode("','", CORE_LUOT_DANG_MO) . "'";
            $stTn = $pdo->prepare(
                "SELECT COUNT(*) FROM TIEP_NHAN_NOI_TRU tn
                 LEFT JOIN GIUONG g ON g.MaGiuong = tn.BenhNhanDangNoiTru
                 WHERE tn.TrangThai IN ($in) AND g.MaPhong = ?"
            );
            $stTn->execute([$selected_id]);
            $ly_do_khong_xoa = ((int)$stTn->fetchColumn() > 0)
                ? 'Phòng đang có bệnh nhân điều trị, không thể xóa.'
                : null;
        }
        $co_benh_nhan = coreDemGiuongCoBenhNhan($pdo, $selected_type, $selected_id) > 0;
    }

    $moTaMacDinh = [
        'loai' => 'phong',
        'cha'  => 0,
        'khoa' => $selected_item && isset($selected_item['MaKhoa']) ? (int)$selected_item['MaKhoa'] : 0,
        'phong'=> $selected_item && isset($selected_item['MaPhong']) ? (int)$selected_item['MaPhong'] : 0,
    ];
    if ($selected_item) {
        if ($selected_type === 'tang')   $moTaMacDinh['loai'] = 'khoa';
        if ($selected_type === 'khoa')   $moTaMacDinh['loai'] = 'phong';
        if ($selected_type === 'phong')  $moTaMacDinh['loai'] = 'giuong';
        if ($selected_type === 'giuong') $moTaMacDinh['loai'] = 'giuong';
    }

    $duLieuJs = [
        'tang'  => array_map(function($t) { return ['id' => (int)$t['MaTang'], 'ten' => $t['TenTang']]; }, $ds_tang_all),
        'khoa'  => array_map(function($k) { return ['id' => (int)$k['MaKhoa'], 'ten' => $k['TenKhoa']]; }, $ds_khoa_all),
        'phong' => array_map(function($p) {
            return [
                'id'      => (int)$p['MaPhong'],
                'khoa_id' => (int)$p['MaKhoa'],
                'ten'     => $p['TenPhong'] . ' (' . $p['SoPhong'] . ')',
                'tiep'    => min(99, (int)$p['tiep']),
            ];
        }, $ds_phong_all),
        'macDinh' => $moTaMacDinh,
    ];
} catch (PDOException $e) {
    error_log('[danhmuc] ' . $e->getMessage());
    http_response_code(500);
    echo 'Lỗi truy vấn cơ sở dữ liệu. Vui lòng thử lại sau.';
    exit;
}

function dmTenMuc(string $loai, array $it, array $mapMaHienThi = []): string {
    if ($loai === 'giuong') return dmTenGiuongHienThi((int)$it['MaGiuong'], $it['SoPhong'], $it['SoGiuong'], $mapMaHienThi);
    if ($loai === 'phong') return $it['TenPhong'];
    if ($loai === 'khoa') return $it['TenKhoa'];
    return $it['TenTang'];
}
function dmNhanCay(?string $tt): string {
    if ($tt === null || $tt === 'HOAT_DONG') return '';
    return '<span class="node-flag ' . ($tt === 'BAO_TRI' ? 'bt' : 'ng') . '">' . h($tt === 'BAO_TRI' ? 'Bảo trì' : 'Ngừng') . '</span>';
}
function dmRenderTrangThai(string $loai, array $it, bool $coBenhNhan): void {
    if ($loai === 'giuong') {
        $hienTai = getBedStatusClass($it['TrangThai']);
        $ds = ['empty' => 'Trống', 'occupied' => 'Có bệnh nhân', 'cleaning' => 'Vệ sinh', 'maintenance' => 'Bảo trì'];
        foreach ($ds as $k => $v) {
            $khoa = $coBenhNhan || ($k === 'occupied' && $hienTai !== 'occupied');
            echo '<label class="status-opt ' . ($hienTai === $k ? 'active' : '') . '"' . ($k === 'occupied' && $hienTai !== 'occupied' ? ' title="Trạng thái này chỉ do chức năng phân giường đặt"' : '') . '>'
               . '<input type="radio" name="edit-status" value="' . $k . '" ' . ($hienTai === $k ? 'checked' : '') . ($khoa ? ' disabled' : '') . '>'
               . '<span class="dot ' . $k . '"></span> ' . h($v) . '</label>';
        }
        return;
    }
    $hienTai = $it['TrangThai'];
    foreach (DM_TRANG_THAI as $k => [$nhan, $dot]) {
        if ($k === 'BAO_TRI' && $loai !== 'phong') continue;
        echo '<label class="status-opt ' . ($hienTai === $k ? 'active' : '') . '">'
           . '<input type="radio" name="edit-status" value="' . h($k) . '" ' . ($hienTai === $k ? 'checked' : '') . ($coBenhNhan && $k !== 'HOAT_DONG' && $hienTai === 'HOAT_DONG' ? ' disabled' : '') . '>'
           . '<span class="dot ' . $dot . '"></span> ' . h($nhan) . '</label>';
    }
}
function dmRenderTruongSua(string $loai, array $it, bool $coBN, array $con, array $ds_phong = [], array $mapMaHienThi = []): void {
    if ($loai === 'giuong') {
        $maHienThiVal = dmTenGiuongHienThi((int)$it['MaGiuong'], $it['SoPhong'], $it['SoGiuong'], $mapMaHienThi);
        echo '<div class="form-row">'
           . '<div class="form-group"><label>Mã hiển thị</label><input type="text" name="edit-display-code" maxlength="50" value="' . h($maHienThiVal) . '" placeholder="Mặc định: ' . h(formatBedCode($it['SoPhong'], $it['SoGiuong'])) . '"></div>'
           . '<div class="form-group"><label>Số giường <span class="req">*</span></label><input type="number" name="edit-bed-number" min="1" max="99" required value="' . (int)$it['SoGiuong'] . '"></div></div>';

        echo '<div class="form-row">'
           . '<div class="form-group"><label>Vị trí</label><input type="text" name="edit-position" maxlength="100" value="' . h($it['ViTri'] ?? '') . '"></div>'
           . '<div class="form-group"><label>Chuyển đến Phòng <span class="req">*</span></label>'
           . '<select name="edit-room-id" class="edit-room-select" required>';
        foreach ($ds_phong as $p) {
            $selected = ($p['MaPhong'] == $it['MaPhong']) ? ' selected' : '';
            echo "<option value='{$p['MaPhong']}' data-khoa='".h($p['TenKhoa'])."' data-tang='".h($p['TenTang'])."'{$selected}>"
                 . h($p['TenPhong']) . ' (' . h($p['SoPhong']) . ')'
                 . "</option>";
        }
        echo '</select></div></div>';

        echo '<div class="form-row">'
           . '<div class="form-group"><label>Thuộc Khoa</label><input type="text" class="edit-khoa-display" value="' . h($it['TenKhoa']) . '" disabled></div>'
           . '<div class="form-group"><label>Thuộc Tầng</label><input type="text" class="edit-tang-display" value="' . h($it['TenTang']) . '" disabled></div>'
           . '</div>';
    } elseif ($loai === 'phong') {
        echo '<div class="form-row">'
           . '<div class="form-group"><label>Mã phòng <span class="req">*</span></label><input type="text" name="edit-room-code" maxlength="10" required value="' . h($it['SoPhong']) . '"></div>'
           . '<div class="form-group"><label>Tên <span class="req">*</span></label><input type="text" name="edit-name" maxlength="100" required value="' . h($it['TenPhong']) . '"></div></div>';
        echo '<div class="form-row">'
           . '<div class="form-group"><label>Thuộc Khoa</label><input type="text" value="' . h($it['TenKhoa']) . '" disabled></div>'
           . '<div class="form-group"><label>Số giường hiện có</label><input type="text" value="' . (int)($it['so_giuong_that'] ?? $con['giuong']) . '" disabled></div></div>';
    } elseif ($loai === 'khoa') {
        echo '<div class="form-group"><label>Tên <span class="req">*</span></label><input type="text" name="edit-name" maxlength="100" required value="' . h($it['TenKhoa']) . '"></div>';
        echo '<div class="form-row">'
           . '<div class="form-group"><label>Thuộc Tầng</label><input type="text" value="' . h($it['TenTang'] ?? '—') . '" disabled></div>'
           . '<div class="form-group"><label>Số phòng / giường</label><input type="text" value="' . (int)$con['phong'] . ' phòng · ' . (int)$con['giuong'] . ' giường" disabled></div></div>';
    } else {
        echo '<div class="form-group"><label>Tên <span class="req">*</span></label><input type="text" name="edit-name" maxlength="50" required value="' . h($it['TenTang']) . '"></div>';
        echo '<div class="form-group"><label>Gồm</label><input type="text" value="' . (int)$con['khoa'] . ' khoa · ' . (int)$con['phong'] . ' phòng · ' . (int)$con['giuong'] . ' giường" disabled></div>';
    }
    echo '<div class="form-group"><label>' . ($loai === 'giuong' ? 'Trạng thái hiện tại' : 'Trạng thái hoạt động') . '</label><div class="status-selector">';
    dmRenderTrangThai($loai, $it, $coBN);
    echo '</div>';
    if ($coBN) {
        echo '<span class="dm-note">' . ($loai === 'giuong'
            ? 'Giường đang có bệnh nhân: hãy chuyển giường hoặc làm thủ tục xuất viện trước khi đổi trạng thái.'
            : 'Còn bệnh nhân đang nằm tại đây nên chưa thể ngừng hoạt động hoặc bảo trì.') . '</span>';
    } elseif ($loai === 'giuong') {
        echo '<span class="dm-note">Để trống "Mã hiển thị" nếu muốn tự động ghép theo mẫu TTG + Mã phòng + Số giường. Trạng thái "Có bệnh nhân" do chức năng phân giường đặt.</span>';
    } else {
        echo '<span class="dm-note">Mục ngừng hoạt động sẽ không xuất hiện khi tiếp nhận và phân giường.</span>';
    }
    echo '</div>';
    echo '<div class="form-group"><label>Ghi chú</label><textarea name="edit-note" rows="2" maxlength="255">' . h($it['MoTa'] ?? '') . '</textarea></div>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quản lý danh mục — Hệ thống Quản lý Giường bệnh</title>
<link rel="stylesheet" href="../css/hethong.css">
<link rel="stylesheet" href="../css/menu.css">
<link rel="stylesheet" href="../css/quanlydanhmuc.css">
<script src="../js/menu-loader.js" defer></script>
<style>
  .node-flag { font-size: 10px; padding: 1px 6px; border-radius: 8px; margin-left: 6px; flex-shrink: 0; }
  .node-flag.ng { background: #ededed; color: #5a5a5a; }
  .node-flag.bt { background: #fdf3dd; color: #91620a; }
  .tree-node.inactive > .node-row .node-name, .tree-node.inactive > .node-row .node-icon { opacity: .5; }
  .dm-note { display: block; color: #605e5c; font-size: 12px; margin-top: 6px; }
  .dm-block { background: #fde7e5; border: 1px solid #f5d5d2; color: #a8231a; border-radius: 6px; padding: 10px 12px; font-size: 13px; margin-bottom: 10px; }
  .status-opt input:disabled + .dot, .status-opt:has(input:disabled) { opacity: .55; cursor: not-allowed; }

  .tree-node > .node-children { display: none; padding-left: 20px; position: relative; }
  .tree-node.open > .node-children { display: block; }

  .node-caret svg { transition: transform 0.18s ease; transform: rotate(0deg); display: block; }
  .tree-node.open > .node-row > .node-caret svg { transform: rotate(90deg); }

  .node-row {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 6px 10px;
      border-radius: 5px;
      cursor: pointer;
      user-select: none;
      transition: background 0.12s;
  }
  .node-row:hover { background: #eef4fa; }
  .node-row.selected { background: #e3f0fb; font-weight: 600; color: #0078d4; }

  .node-caret {
      display: inline-flex; align-items: center; justify-content: center;
      width: 22px; height: 22px; flex-shrink: 0;
      border-radius: 4px; color: #6b7280;
  }
  .node-row:hover .node-caret { background: #d7e6f5; color: #005a9e; }

  .node-row .node-name {
      flex: 1; min-width: 0;
      overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
      color: #1a202c;
  }
  .tree-node.inactive .node-row .node-name { color: #8a8886; }
  .node-row.selected .node-name { color: #0078d4; }

  .node-detail {
      display: inline-flex; align-items: center; justify-content: center;
      width: 22px; height: 22px; flex-shrink: 0;
      border-radius: 4px;
      color: #0078d4;
      text-decoration: none;
      opacity: 0;
      transition: opacity 0.15s, background 0.15s;
      font-size: 14px;
      font-weight: 700;
  }
  .node-row:hover .node-detail { opacity: 1; }
  .node-detail:hover { background: #d7e6f5; color: #005a9e; }

  .node-row.bed { padding-left: 40px; }
  .node-row.bed .node-icon { color: #6b7280; }
</style>
</head>
<body>
<div class="window">

  <header class="titlebar">
    <div class="tb-left">
      <div class="app-icon">H</div>
      <span class="app-title">Hệ thống Quản lý Giường bệnh</span>
      <span class="app-sub">— Bệnh viện Đa khoa Tâm Trí Cao Lãnh</span>
    </div>
    <div class="tb-right">
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0" y1="5" x2="10" y2="5" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc"><svg width="10" height="10" viewBox="0 0 10 10"><rect x="0.5" y="0.5" width="9" height="9" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
      <button class="wc close"><svg width="10" height="10" viewBox="0 0 10 10"><line x1="0.5" y1="0.5" x2="9.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/><line x1="9.5" y1="0.5" x2="0.5" y2="9.5" stroke="currentColor" stroke-width="1.2"/></svg></button>
    </div>
  </header>

  <div id="menu-placeholder"></div>

  <div class="toolbar">
    <?php if (laAdmin()): ?>
    <button class="tbtn" id="btn-add">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Thêm mới
    </button>
    <button class="tbtn" id="btn-edit">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
      Sửa
    </button>
    <button class="tbtn" id="btn-delete">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
      Xóa
    </button>
    <?php endif; ?>
    <div class="tsep"></div>
    <button class="tbtn" onclick="window.location.reload();">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
      Làm mới
    </button>
  </div>

  <div class="content">

    <!-- CÂY PHÂN CẤP -->
    <aside class="tree-panel">
      <div class="tree-panel-head">
        <span class="side-title">Cây phân cấp</span>
        <button class="tree-toggle-all" title="Mở / Đóng tất cả">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
      </div>

      <div class="tree-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="tree-search-input" placeholder="Tìm tầng, khoa, phòng...">
      </div>

      <div class="hier-tree">
        <?php if (empty($tree)): ?>
          <p style="padding: 20px; color: #666; text-align: center;">Chưa có dữ liệu danh mục trong CSDL.</p>
        <?php else: ?>
          <?php foreach ($tree as $tang):
              $is_floor_sel = ($selected_type === 'tang' && $selected_id == $tang['MaTang']);
          ?>
          <div class="tree-node t-floor<?php echo $tang['TT'] !== 'HOAT_DONG' ? ' inactive' : ''; ?>">
            <div class="node-row floor <?php echo $is_floor_sel ? 'selected' : ''; ?>" data-level="1">
              <?php if (!empty($tang['khoa_list'])): ?>
                <span class="node-caret"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg></span>
              <?php else: ?>
                <span class="node-caret" style="visibility:hidden;"></span>
              <?php endif; ?>
              <svg class="node-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
              <span class="node-name"><?php echo h($tang['TenTang']); ?></span><?php echo dmNhanCay($tang['TT']); ?>
              <span class="node-count"><?php echo count($tang['khoa_list']); ?> khoa</span>
              <a class="node-detail" href="?type=tang&id=<?php echo $tang['MaTang']; ?>" title="Xem chi tiết tầng">→</a>
            </div>

            <div class="node-children">
              <?php foreach ($tang['khoa_list'] as $khoa):
                  $is_dept_sel = ($selected_type === 'khoa' && $selected_id == $khoa['MaKhoa']);
              ?>
              <div class="tree-node t-dept<?php echo $khoa['TT'] !== 'HOAT_DONG' ? ' inactive' : ''; ?>">
                <div class="node-row dept <?php echo $is_dept_sel ? 'selected' : ''; ?>" data-level="2">
                  <?php if (!empty($khoa['phong_list'])): ?>
                    <span class="node-caret"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg></span>
                  <?php else: ?>
                    <span class="node-caret" style="visibility:hidden;"></span>
                  <?php endif; ?>
                  <svg class="node-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                  <span class="node-name"><?php echo h($khoa['TenKhoa']); ?></span><?php echo dmNhanCay($khoa['TT']); ?>
                  <span class="node-count"><?php echo count($khoa['phong_list']); ?> phòng</span>
                  <a class="node-detail" href="?type=khoa&id=<?php echo $khoa['MaKhoa']; ?>" title="Xem chi tiết khoa">→</a>
                </div>

                <div class="node-children">
                  <?php foreach ($khoa['phong_list'] as $phong):
                      $is_room_sel = ($selected_type === 'phong' && $selected_id == $phong['MaPhong']);
                  ?>
                  <div class="tree-node t-room<?php echo $phong['TT'] !== 'HOAT_DONG' ? ' inactive' : ''; ?>">
                    <div class="node-row room <?php echo $is_room_sel ? 'selected' : ''; ?>" data-level="3">
                      <?php if (!empty($phong['giuong_list'])): ?>
                        <span class="node-caret"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="9 18 15 12 9 6"/></svg></span>
                      <?php else: ?>
                        <span class="node-caret" style="visibility:hidden;"></span>
                      <?php endif; ?>
                      <svg class="node-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="1"/><path d="M3 12h18"/></svg>
                      <span class="node-name"><?php echo h($phong['TenPhong']); ?></span><?php echo dmNhanCay($phong['TT']); ?>
                      <span class="node-count"><?php echo count($phong['giuong_list']); ?> giường</span>
                      <a class="node-detail" href="?type=phong&id=<?php echo $phong['MaPhong']; ?>" title="Xem chi tiết phòng">→</a>
                    </div>
                    <div class="node-children">
                      <?php foreach ($phong['giuong_list'] as $g):
                          $st_class = getBedStatusClass($g['TrangThai']);
                          $is_sel = ($selected_type === 'giuong' && $selected_id == $g['MaGiuong']);
                          $bed_code = dmTenGiuongHienThi((int)$g['MaGiuong'], $phong['SoPhong'], $g['SoGiuong'], $mapMaHienThiGiuong);
                      ?>
                      <div class="node-row bed <?php echo $is_sel ? 'selected' : ''; ?>" data-level="4"
                           data-href="?type=giuong&id=<?php echo $g['MaGiuong']; ?>">
                        <svg class="node-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 18h20"/><path d="M4 18v-2h16v2"/></svg>
                        <span class="node-name"><?php echo h($bed_code); ?></span>
                        <span class="bed-status-dot <?php echo $st_class; ?>"></span>
                      </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </aside>

    <!-- CHI TIẾT -->
    <main class="main">
      <div class="breadcrumb">
        <?php if ($selected_item): ?>
          <?php if ($selected_type !== 'tang'): ?>
            <a href="?type=tang&id=<?php echo (int)($selected_item['MaTang'] ?? 0); ?>"><?php echo h($selected_item['TenTang'] ?? '—'); ?></a>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          <?php endif; ?>
          <?php if ($selected_type === 'phong' || $selected_type === 'giuong'): ?>
            <a href="?type=khoa&id=<?php echo (int)($selected_item['MaKhoa'] ?? 0); ?>"><?php echo h($selected_item['TenKhoa'] ?? '—'); ?></a>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          <?php endif; ?>
          <?php if ($selected_type === 'giuong'): ?>
            <a href="?type=phong&id=<?php echo (int)($selected_item['MaPhong'] ?? 0); ?>"><?php echo h($selected_item['TenPhong'] ?? '—'); ?></a>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          <?php endif; ?>
          <span class="current"><?php echo h(dmTenMuc($selected_type, $selected_item, $mapMaHienThiGiuong)); ?></span>
        <?php else: ?>
          <span class="current">Chưa chọn mục nào</span>
        <?php endif; ?>
      </div>

      <div class="page-head">
        <div class="page-title">Chi tiết danh mục <span>· Cấu hình thông tin</span></div>
        <div class="head-tools">
          <span class="badge-level level-<?php echo ['giuong' => 'bed', 'phong' => 'room', 'khoa' => 'dept', 'tang' => 'floor'][$selected_type]; ?>">
            <?php echo ['giuong' => 'Cấp 4 · Giường', 'phong' => 'Cấp 3 · Phòng', 'khoa' => 'Cấp 2 · Khoa', 'tang' => 'Cấp 1 · Tầng'][$selected_type] ?? ''; ?>
          </span>
        </div>
      </div>

      <?php if ($thongBao): ?>
        <div style="padding:10px 14px;font-size:13px;margin-bottom:16px;border-radius:6px;<?php echo ($thongBao['loai'] === 'success') ? 'color:#0b6a0b;background:#e3f4e3;border:1px solid #c8e6c8;' : 'color:#a8231a;background:#fde7e5;border:1px solid #f5d5d2;'; ?>">
          <?php echo h($thongBao['nd']); ?>
        </div>
      <?php endif; ?>

      <div class="stats">
        <div class="stat floor"><div class="lbl">Tổng số tầng</div><div class="val"><?php echo $tong_tang; ?></div></div>
        <div class="stat dept"><div class="lbl">Tổng số khoa</div><div class="val"><?php echo $tong_khoa; ?></div></div>
        <div class="stat room"><div class="lbl">Tổng số phòng</div><div class="val"><?php echo $tong_phong; ?></div></div>
        <div class="stat bed"><div class="lbl">Tổng số giường</div><div class="val"><?php echo $tong_giuong; ?></div></div>
      </div>

      <div class="detail-layout">
        <?php if ($selected_item): ?>
        <div class="detail-form">
          <div class="panel-head"><h3>Thông tin chi tiết</h3></div>
          <form class="panel-body" method="POST" action="quanlydanhmuc.php?type=<?php echo h($selected_type); ?>&id=<?php echo (int)$selected_id; ?>">
            <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="edit-type" value="<?php echo h($selected_type); ?>">
            <input type="hidden" name="edit-code" value="<?php echo (int)$selected_id; ?>">
            <div class="form-group"><label>Mã (ID)</label><input type="text" value="#<?php echo (int)$selected_id; ?>" disabled></div>
            <?php dmRenderTruongSua($selected_type, $selected_item, $co_benh_nhan, $dem_con, $ds_phong_all, $mapMaHienThiGiuong); ?>
            <?php if ($laAdmin): ?>
            <div class="form-actions">
              <button type="button" class="btn btn-secondary" onclick="window.location.reload();">Hủy bỏ</button>
              <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            </div>
            <?php endif; ?>
          </form>
        </div>

        <?php if ($selected_type === 'giuong' && !empty($beds_in_room)): ?>
        <div class="detail-list">
          <div class="panel-head"><h3>Giường trong <?php echo h($selected_item['TenPhong']); ?></h3></div>
          <div class="bed-list">
            <?php foreach ($beds_in_room as $bed):
                $st_class = getBedStatusClass($bed['TrangThai']);
                $is_sel = ($bed['MaGiuong'] == $selected_id);
                $bed_code = dmTenGiuongHienThi((int)$bed['MaGiuong'], $selected_item['SoPhong'], $bed['SoGiuong'], $mapMaHienThiGiuong);
            ?>
            <div class="bed-item <?php echo $is_sel ? 'selected' : ''; ?>" onclick="window.location.href='?type=giuong&id=<?php echo $bed['MaGiuong']; ?>'" style="cursor:pointer;">
              <div class="bed-item-head">
                <span class="bed-code"><?php echo h($bed_code); ?></span>
                <span class="bed-tag tag-<?php echo $st_class; ?>"><?php echo getBedStatusLabel($bed['TrangThai']); ?></span>
              </div>
              <div class="bed-item-name"><?php echo h($bed['ViTri'] ?: 'Giường thường · 1 người'); ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php else: ?>
          <div style="padding: 40px; text-align: center; color: #666;">CSDL chưa có dữ liệu.</div>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <footer class="statusbar">
    <div class="sb-item"><span class="sb-dot"></span> Sẵn sàng</div>
    <div class="sb-item">Đang chọn: <strong><?php
      if ($selected_item) {
        if ($selected_type === 'giuong') echo h(dmTenGiuongHienThi((int)$selected_item['MaGiuong'], $selected_item['SoPhong'], $selected_item['SoGiuong'], $mapMaHienThiGiuong));
        elseif ($selected_type === 'phong') echo h($selected_item['TenPhong']);
        elseif ($selected_type === 'khoa') echo h($selected_item['TenKhoa']);
        else echo h($selected_item['TenTang']);
      } else echo 'Chưa chọn';
    ?></strong></div>
    <div class="spacer"></div>
    <div class="sb-item">NV: <?php echo h($ho_ten_nv); ?></div>
    <div class="sb-item" id="realtime-clock"><?php echo date('d/m/Y H:i:s'); ?></div>
  </footer>
</div>

<!-- MODAL THÊM MỚI -->
<?php if ($laAdmin): ?>
<div class="modal-overlay" id="modal-add">
  <div class="modal modal-md">
    <form method="POST" action="quanlydanhmuc.php?type=<?php echo h($selected_type); ?>&id=<?php echo (int)$selected_id; ?>" id="form-add" autocomplete="off">
      <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
      <input type="hidden" name="action" value="add">
      <div class="modal-header">
        <div class="modal-title">
          <div class="modal-title-icon icon-add"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
          <div><div class="modal-title-text">Thêm mới <span id="add-type-label">Phòng</span></div><div class="modal-title-sub">Điền thông tin để tạo mới</div></div>
        </div>
        <button type="button" class="modal-close" data-close><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label>Loại danh mục <span class="req">*</span></label>
          <div class="type-selector">
            <label class="type-opt"><input type="radio" name="add-type" value="tang"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/></svg>Tầng</label>
            <label class="type-opt"><input type="radio" name="add-type" value="khoa"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/></svg>Khoa</label>
            <label class="type-opt active"><input type="radio" name="add-type" value="phong" checked><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="6" width="18" height="12" rx="1"/></svg>Phòng</label>
            <label class="type-opt"><input type="radio" name="add-type" value="giuong"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12h20"/><path d="M4 12V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/></svg>Giường</label>
          </div>
        </div>
        <div class="form-row" id="row-code-name">
          <div class="form-group" id="row-code"><label>Mã <span class="req">*</span></label><input type="text" name="add-code" id="add-code" maxlength="10" placeholder="VD: 101, 102"></div>
          <div class="form-group" id="row-name"><label>Tên <span class="req">*</span></label><input type="text" name="add-name" id="add-name" maxlength="100" placeholder="VD: Phòng 101"></div>
        </div>

        <div class="form-row" id="row-bed-dept-room" style="display:none;">
          <div class="form-group">
            <label>Thuộc Khoa <span class="req">*</span></label>
            <select id="add-bed-khoa"></select>
          </div>
          <div class="form-group">
            <label>Thuộc Phòng <span class="req">*</span></label>
            <select name="add-bed-room" id="add-bed-room"></select>
          </div>
        </div>

        <div class="form-group" id="row-parent">
          <label>Thuộc <span id="add-parent-label">Khoa</span></label>
          <select name="add-parent" id="add-parent"></select>
        </div>
        <div class="form-row" id="row-bed-fields" style="display:none;">
          <div class="form-group"><label>Số giường (thứ tự)</label><input type="number" name="add-bed-number" id="add-bed-number" value="1" min="1" max="99"></div>
          <div class="form-group"><label>Vị trí</label><input type="text" name="add-position" maxlength="100" placeholder="VD: Gần cửa sổ"></div>
        </div>
        <div class="form-group"><label>Mô tả / Ghi chú</label><textarea name="add-note" rows="2" maxlength="255" placeholder="Nhập mô tả ngắn..."></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close>Hủy bỏ</button>
        <button type="submit" class="btn btn-primary">Thêm mới</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- MODAL SỬA -->
<?php if ($laAdmin && $selected_item): ?>
<div class="modal-overlay" id="modal-edit">
  <div class="modal modal-md">
    <form method="POST" action="quanlydanhmuc.php?type=<?php echo h($selected_type); ?>&id=<?php echo (int)$selected_id; ?>">
      <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="edit-type" value="<?php echo h($selected_type); ?>">
      <input type="hidden" name="edit-code" value="<?php echo (int)$selected_id; ?>">
      <div class="modal-header">
        <div class="modal-title">
          <div class="modal-title-icon icon-edit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></div>
          <div><div class="modal-title-text">Sửa <?php echo h(DM_LOAI[$selected_type]); ?></div><div class="modal-title-sub">ID: <strong>#<?php echo (int)$selected_id; ?></strong></div></div>
        </div>
        <button type="button" class="modal-close" data-close><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
      </div>
      <div class="modal-body"><?php dmRenderTruongSua($selected_type, $selected_item, $co_benh_nhan, $dem_con, $ds_phong_all, $mapMaHienThiGiuong); ?></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close>Hủy bỏ</button>
        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- MODAL XÓA -->
<?php if ($laAdmin && $selected_item): ?>
<div class="modal-overlay" id="modal-delete">
  <div class="modal modal-sm">
    <form method="POST" action="quanlydanhmuc.php?type=<?php echo h($selected_type); ?>&id=<?php echo (int)$selected_id; ?>">
      <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="delete-type" value="<?php echo h($selected_type); ?>">
      <input type="hidden" name="delete-code" value="<?php echo (int)$selected_id; ?>">
      <div class="modal-header danger">
        <div class="modal-title">
          <div class="modal-title-icon icon-delete"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/></svg></div>
          <div><div class="modal-title-text">Xác nhận xóa</div><div class="modal-title-sub">Không thể hoàn tác</div></div>
        </div>
        <button type="button" class="modal-close" data-close><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
      </div>
      <div class="modal-body">
        <div class="delete-warning"><p>Bạn chắc chắn muốn xóa <?php echo h(mb_strtolower(DM_LOAI[$selected_type], 'UTF-8')); ?> <strong><?php echo h(dmTenMuc($selected_type, $selected_item, $mapMaHienThiGiuong)); ?></strong>?</p></div>
        <?php if ($ly_do_khong_xoa): ?>
          <div class="dm-block" id="dm-khong-xoa-duoc"><?php echo h($ly_do_khong_xoa); ?></div>
        <?php else: ?>
          <?php if ($selected_type === 'phong' && !empty($beds_in_room)): ?>
          <div class="delete-details">
            <div class="delete-details-title">Các giường con sẽ bị xóa kèm:</div>
            <ul class="delete-children-list">
              <?php foreach ($beds_in_room as $bed): ?>
                <li><span class="child-type">Giường</span> <?php echo h(dmTenGiuongHienThi((int)$bed['MaGiuong'], $selected_item['SoPhong'], $bed['SoGiuong'], $mapMaHienThiGiuong)); ?></li>
              <?php endforeach; ?>
            </ul>
            <div class="delete-count">Tổng cộng: <strong><?php echo count($beds_in_room); ?> giường</strong></div>
          </div>
          <?php elseif ($selected_type === 'khoa' || $selected_type === 'tang'): ?>
          <div class="delete-details">
            <div class="delete-details-title">Các mục con sẽ bị xóa kèm:</div>
            <div class="delete-count">
              <?php if ($selected_type === 'tang'): ?><strong><?php echo (int)$dem_con['khoa']; ?> khoa</strong> · <?php endif; ?>
              <strong><?php echo (int)$dem_con['phong']; ?> phòng</strong> · <strong><?php echo (int)$dem_con['giuong']; ?> giường</strong>
            </div>
          </div>
          <?php endif; ?>
          <label class="delete-confirm"><input type="checkbox" id="confirm-delete"><span>Tôi hiểu rõ và đồng ý xóa vĩnh viễn</span></label>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close>Hủy bỏ</button>
        <button type="submit" class="btn btn-danger" id="btn-confirm-delete" disabled>Xóa vĩnh viễn</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  var D = <?php echo json_encode($duLieuJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var $ = function (id) { return document.getElementById(id); };
  var overlay = function (id) { var e = $(id); if (e) e.classList.add('show'); };

  var bA = $('btn-add'), bE = $('btn-edit'), bD = $('btn-delete');
  if (bE) bE.addEventListener('click', function () { overlay('modal-edit'); });
  if (bD) bD.addEventListener('click', function () { overlay('modal-delete'); });

  document.querySelectorAll('[data-close]').forEach(function (b) {
    b.addEventListener('click', function () { this.closest('.modal-overlay').classList.remove('show'); });
  });
  document.querySelectorAll('.modal-overlay').forEach(function (ov) {
    ov.addEventListener('click', function (e) { if (e.target === ov) ov.classList.remove('show'); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.show').forEach(function (o) { o.classList.remove('show'); });
  });

  var NHAN = { tang: 'Tầng', khoa: 'Khoa', phong: 'Phòng', giuong: 'Giường' };
  var CHA = { khoa: 'Tầng', phong: 'Khoa', giuong: 'Phòng' };
  var NGUON_CHA = { khoa: 'tang', phong: 'khoa' };
  var loaiHienTai = 'phong';

  function capNhatSoGiuongTuPhongId(phongId) {
    var p = D.phong.filter(function (x) { return String(x.id) === String(phongId); })[0];
    $('add-bed-number').value = p ? p.tiep : 1;
  }

  function napDanhSachKhoaChoGiuong(khoaIdMacDinh) {
    var selKhoa = $('add-bed-khoa');
    selKhoa.innerHTML = '';
    if (!D.khoa.length) {
      var o0 = document.createElement('option');
      o0.value = '';
      o0.textContent = '— Chưa có khoa nào đang hoạt động —';
      selKhoa.appendChild(o0);
      return;
    }
    D.khoa.forEach(function (k) {
      var o = document.createElement('option');
      o.value = String(k.id);
      o.textContent = k.ten;
      selKhoa.appendChild(o);
    });
    if (khoaIdMacDinh && D.khoa.some(function (k) { return k.id === khoaIdMacDinh; })) {
      selKhoa.value = String(khoaIdMacDinh);
    }
  }

  function locPhongTheoKhoa(khoaId, phongIdMacDinh) {
    var selPhong = $('add-bed-room');
    selPhong.innerHTML = '';
    var dsPhong = D.phong.filter(function (p) { return String(p.khoa_id) === String(khoaId); });
    if (!dsPhong.length) {
      var o0 = document.createElement('option');
      o0.value = '';
      o0.textContent = '— Khoa này chưa có phòng hoạt động —';
      selPhong.appendChild(o0);
      $('add-bed-number').value = 1;
      return;
    }
    dsPhong.forEach(function (p) {
      var o = document.createElement('option');
      o.value = String(p.id);
      o.textContent = p.ten;
      selPhong.appendChild(o);
    });
    if (phongIdMacDinh && dsPhong.some(function (p) { return p.id === phongIdMacDinh; })) {
      selPhong.value = String(phongIdMacDinh);
    }
    capNhatSoGiuongTuPhongId(selPhong.value);
  }

  function capNhatLoai(type, tuyChon) {
    tuyChon = tuyChon || {};
    loaiHienTai = type;
    document.querySelectorAll('.type-opt').forEach(function (el) { el.classList.remove('active'); });
    var r = document.querySelector('.type-opt input[name="add-type"][value="' + type + '"]');
    r.checked = true; r.closest('.type-opt').classList.add('active');
    $('add-type-label').textContent = NHAN[type];
    $('add-parent-label').textContent = CHA[type] || '';
    $('add-name').placeholder = type === 'phong' ? 'VD: Phòng 101' : 'VD: ' + NHAN[type] + ' mới';

    var isBed = (type === 'giuong');
    $('row-bed-dept-room').style.display = isBed ? '' : 'none';
    $('row-parent').style.display = (type === 'tang' || isBed) ? 'none' : '';
    $('row-code-name').style.display = isBed ? 'none' : '';
    $('row-code').style.display = type === 'phong' ? '' : 'none';
    $('row-name').style.display = isBed ? 'none' : '';
    $('row-bed-fields').style.display = isBed ? '' : 'none';

    $('add-name').required = !isBed;
    $('add-code').required = type === 'phong';
    $('add-parent').required = (type !== 'tang' && !isBed);
    $('add-bed-khoa').required = isBed;
    $('add-bed-room').required = isBed;

    if (isBed) {
      var phongGoiY = tuyChon.phong || 0;
      var khoaGoiY = tuyChon.khoa || 0;
      if (phongGoiY && !khoaGoiY) {
        var pFound = D.phong.filter(function (x) { return x.id === phongGoiY; })[0];
        if (pFound) khoaGoiY = pFound.khoa_id;
      }
      napDanhSachKhoaChoGiuong(khoaGoiY);
      locPhongTheoKhoa($('add-bed-khoa').value, phongGoiY);
    } else {
      var sel = $('add-parent'); sel.innerHTML = '';
      if (NGUON_CHA[type]) {
        var ds = D[NGUON_CHA[type]];
        if (!ds.length) {
          var o0 = document.createElement('option'); o0.value = ''; o0.textContent = '— Chưa có ' + CHA[type].toLowerCase() + ' nào đang hoạt động —'; sel.appendChild(o0);
        }
        ds.forEach(function (it) { var o = document.createElement('option'); o.value = it.id; o.textContent = it.ten; sel.appendChild(o); });
        var maCha = tuyChon.cha || 0;
        if (maCha && ds.some(function (it) { return it.id === maCha; })) sel.value = String(maCha);
      }
    }
  }

  if (bA) {
    bA.addEventListener('click', function () {
      $('form-add').reset();
      capNhatLoai(D.macDinh.loai, {
        cha: D.macDinh.cha,
        khoa: D.macDinh.khoa,
        phong: D.macDinh.phong
      });
      overlay('modal-add');
    });
    document.querySelectorAll('.type-opt input[name="add-type"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        capNhatLoai(this.value, { khoa: D.macDinh.khoa, phong: D.macDinh.phong });
      });
    });
    $('add-bed-khoa').addEventListener('change', function () {
      locPhongTheoKhoa(this.value, 0);
    });
    $('add-bed-room').addEventListener('change', function () {
      capNhatSoGiuongTuPhongId(this.value);
    });
    $('form-add').addEventListener('submit', function (e) {
      if (loaiHienTai === 'giuong') {
        if (!$('add-bed-khoa').value) {
          e.preventDefault();
          alert('Chưa có khoa đang hoạt động để chọn.');
          return;
        }
        if (!$('add-bed-room').value) {
          e.preventDefault();
          alert('Khoa đã chọn chưa có phòng hoạt động để thêm giường.');
          return;
        }
      } else if (loaiHienTai !== 'tang' && !$('add-parent').value) {
        e.preventDefault();
        alert('Chưa chọn ' + CHA[loaiHienTai].toLowerCase() + '. Hãy tạo ' + CHA[loaiHienTai].toLowerCase() + ' đang hoạt động trước.');
      }
    });
  }

  document.querySelectorAll('.edit-room-select').forEach(function(sel) {
    sel.addEventListener('change', function() {
      var opt = this.options[this.selectedIndex];
      var form = this.closest('form');
      var khoaInput = form.querySelector('.edit-khoa-display');
      var tangInput = form.querySelector('.edit-tang-display');
      if (khoaInput) khoaInput.value = opt.getAttribute('data-khoa');
      if (tangInput) tangInput.value = opt.getAttribute('data-tang');
    });
  });

  document.querySelectorAll('.status-opt input').forEach(function (r) {
    r.addEventListener('change', function () {
      var nhom = this.closest('.status-selector');
      nhom.querySelectorAll('.status-opt').forEach(function (e) { e.classList.remove('active'); });
      this.closest('.status-opt').classList.add('active');
    });
  });

  var cf = $('confirm-delete');
  if (cf) cf.addEventListener('change', function () { $('btn-confirm-delete').disabled = !this.checked; });

  <?php if (!$laAdmin): ?>
  document.querySelectorAll('.detail-form input, .detail-form select, .detail-form textarea').forEach(function (el) { el.disabled = true; });
  <?php endif; ?>

  document.querySelectorAll('.node-row').forEach(function (row) {
    row.addEventListener('click', function (e) {
      if (this.classList.contains('bed')) {
        var href = this.getAttribute('data-href');
        if (href) window.location.href = href;
        return;
      }

      var detailLink = null;
      var caretEl = null;
      var el = e.target;
      while (el && el !== this) {
        if (el.classList && el.classList.contains('node-detail')) { detailLink = el; break; }
        if (el.classList && el.classList.contains('node-caret')) { caretEl = el; break; }
        el = el.parentNode;
      }
      if (detailLink) {
        var dHref = detailLink.getAttribute('href');
        if (dHref) window.location.href = dHref;
        return;
      }
      if (caretEl) {
        var tnode = this.closest('.tree-node');
        if (tnode) tnode.classList.toggle('open');
        return;
      }

      var rowLink = this.querySelector('.node-detail');
      if (rowLink && rowLink.getAttribute('href')) {
        window.location.href = rowLink.getAttribute('href');
      }
    });
  });

  var tgAll = document.querySelector('.tree-toggle-all');
  if (tgAll) {
    tgAll.addEventListener('click', function () {
      var nodes = document.querySelectorAll('.tree-node');
      var coNodeDong = Array.prototype.some.call(nodes, function (n) { return !n.classList.contains('open'); });
      nodes.forEach(function (n) { n.classList.toggle('open', coNodeDong); });
    });
  }

  function boDau(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }
  function layTen(row) { var n = row.querySelector('.node-name'); return n ? boDau(n.textContent) : ''; }
  function layCon(node) {
    var kq = [];
    Array.prototype.forEach.call(node.children, function (c) {
      if (c.classList.contains('node-children')) {
        Array.prototype.forEach.call(c.children, function (x) { kq.push(x); });
      }
    });
    return kq;
  }
  function loc(node, kw, cha) {
    var row = node.classList.contains('tree-node') ? node.children[0] : node;
    var khop = kw === '' || layTen(row).indexOf(kw) !== -1 || cha;
    var coCon = false;
    if (node.classList.contains('tree-node')) {
      layCon(node).forEach(function (c) { if (loc(c, kw, khop && kw !== '')) coCon = true; });
    }
    var hien = khop || coCon;
    node.style.display = hien ? '' : 'none';
    if (node.classList.contains('tree-node') && kw !== '' && coCon) node.classList.add('open');
    return hien;
  }
  var si = $('tree-search-input');
  if (si) {
    si.addEventListener('input', function () {
      var kw = boDau(this.value.trim());
      document.querySelectorAll('.hier-tree > .tree-node').forEach(function (n) { loc(n, kw, false); });
    });
  }

  var clockEl = $('realtime-clock');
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
})();
</script>

</body>
</html>