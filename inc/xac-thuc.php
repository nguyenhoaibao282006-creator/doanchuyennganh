<?php
/**
 * inc/xac-thuc.php — Xác thực người dùng, phân quyền, chống đoán mật khẩu
 */

function nguoiDung(): ?array
{
    static $daDoc = false;
    static $nd = null;
    if ($daDoc) {
        return $nd;
    }
    $daDoc = true;
    $uid = $_SESSION['uid'] ?? null;
    if (!is_int($uid) && !ctype_digit((string) $uid)) {
        return null;
    }
    $st = db()->prepare('SELECT id, email, ho_ten, sdt, vai_tro, bi_khoa FROM nguoi_dung WHERE id = ?');
    $st->execute([(int) $uid]);
    $row = $st->fetch();
    if (!$row || !empty($row['bi_khoa'])) {
        dangXuat();
        $nd = null;
        return null;
    }
    $nd = $row;
    return $nd;
}

/**
 * Ma trận phân quyền: chức năng => các vai trò được phép.
 *  - quan_tri  : quản trị toàn hệ thống
 *  - chu_tro   : quản lý phòng của mình + xử lý lịch hẹn vào phòng của mình
 *  - khach_hang: sinh viên đi thuê — gom phòng, gửi lịch hẹn, tự hủy lịch đang chờ duyệt
 */
const MA_TRAN_QUYEN = [
    'dat_lich_hen'       => ['khach_hang'],
    'dat_coc'            => ['khach_hang'],
    'yeu_thich'          => ['khach_hang'],
    'danh_gia'           => ['khach_hang'],
    'bao_cao'            => ['khach_hang'],
    'quan_ly_phong'      => ['quan_tri', 'chu_tro'],
    'xu_ly_lich_hen'     => ['quan_tri', 'chu_tro'],
    'xu_ly_dat_coc'      => ['quan_tri', 'chu_tro'],
    'duyet_phong'        => ['quan_tri'],
    'xac_thuc_phong'     => ['quan_tri'],
    'xu_ly_bao_cao'      => ['quan_tri'],
    'quan_ly_nguoi_dung' => ['quan_tri'],
    'quan_ly_danh_muc'   => ['quan_tri'],
    'xem_lien_he'        => ['quan_tri'],
];

function coQuyen(string $chucNang, ?array $nd = null): bool
{
    $nd ??= nguoiDung();
    return $nd !== null
        && in_array($nd['vai_tro'], MA_TRAN_QUYEN[$chucNang] ?? [], true);
}

// Khách vãng lai vẫn được gom phòng vào danh sách hẹn (gửi lịch thì phải đăng nhập)
function duocDungDanhSachHen(?array $nd = null): bool
{
    $nd ??= nguoiDung();
    return $nd === null || coQuyen('dat_lich_hen', $nd);
}

function yeuCauChucNang(string $chucNang, string $goc = ''): array
{
    $nd = yeuCauDangNhap($goc);
    if (!coQuyen($chucNang, $nd)) {
        camTruyCap();
    }
    return $nd;
}

// Trang chuyển tới sau khi đăng nhập: quay lại trang đang xem dở, nếu không thì theo vai trò
function trangSauDangNhap(array $nd): string
{
    $dich = $_SESSION['sau_dang_nhap'] ?? '';
    unset($_SESSION['sau_dang_nhap']);
    if (is_string($dich) && str_starts_with($dich, '/') && !str_starts_with($dich, '//') && !str_contains($dich, '\\')) {
        return $dich;
    }
    return in_array($nd['vai_tro'], ['quan_tri', 'chu_tro'], true) ? 'quan-tri.php' : 'index.php';
}

function yeuCauDangNhap(string $goc = ''): array
{
    $nd = nguoiDung();
    if ($nd === null) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['sau_dang_nhap'] = $_SERVER['REQUEST_URI'] ?? '';
        }
        $_SESSION['flash_loi'] = 'Vui lòng đăng nhập để tiếp tục.';
        header('Location: ' . $goc . 'dang-nhap.php');
        exit;
    }
    return $nd;
}

function camTruyCap(): never
{
    ghiLogBaoMat('cam_truy_cap', ['trang' => $_SERVER['REQUEST_URI'] ?? '']);
    http_response_code(403);
    require __DIR__ . '/../403.php';
    exit;
}

function yeuCauQuyen(string $vaiTro, string $goc = ''): array
{
    return yeuCauQuyenTrong([$vaiTro], $goc);
}

function yeuCauQuyenTrong(array $cacVaiTro, string $goc = ''): array
{
    $nd = yeuCauDangNhap($goc);
    if (!in_array($nd['vai_tro'], $cacVaiTro, true)) {
        camTruyCap();
    }
    return $nd;
}

function dangNhap(int $uid): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $uid;
    $_SESSION['hoat_dong'] = time();
}

function dangXuat(): void
{
    $_SESSION = [];
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
}

function soLanSai(string $email): int
{
    $st = db()->prepare(
        'SELECT COUNT(*) FROM dang_nhap_sai
         WHERE email = ? AND thoi_gian > NOW() - INTERVAL 15 MINUTE'
    );
    $st->execute([$email]);
    return (int) $st->fetchColumn();
}

function ghiLanSai(string $email): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $st = db()->prepare('INSERT INTO dang_nhap_sai (email, ip) VALUES (?, ?)');
    $st->execute([$email, $ip]);
    ghiLogBaoMat('dang_nhap_sai', ['email' => $email]);
}
