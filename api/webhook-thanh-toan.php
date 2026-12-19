<?php
/**
 * api/webhook-thanh-toan.php — Nhận Webhook biến động số dư tự động từ SePay / Casso (MB Bank 0901150871).
 */
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/thanh-toan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    traJson(['loi' => 'Chỉ hỗ trợ phương thức POST'], 405);
}

$layEnv = static fn(string $k): string =>
    (string) ($_ENV[$k] ?? $_SERVER[$k] ?? (getenv($k) !== false ? getenv($k) : ''));

$secret = $layEnv('WEBHOOK_SECRET');
if ($secret === '') {
    traJson(['loi' => 'Chưa cấu hình WEBHOOK_SECRET trên máy chủ'], 503);
}

$authHeader  = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$tokenHeader = $_SERVER['HTTP_SECURE_TOKEN'] ?? '';
$guiLen = '';
if (preg_match('/^(?:Apikey|Bearer)\s+(.+)$/i', trim($authHeader), $m)) {
    $guiLen = trim($m[1]);
} elseif ($tokenHeader !== '') {
    $guiLen = trim($tokenHeader);
} elseif (isset($_GET['key']) && is_string($_GET['key'])) {
    $guiLen = trim($_GET['key']);
}

if ($guiLen === '' || !hash_equals($secret, $guiLen)) {
    ghiLogBaoMat('webhook_sai_khoa', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '-']);
    traJson(['loi' => 'Xác thực Webhook không hợp lệ'], 401);
}

$raw = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    traJson(['loi' => 'JSON không hợp lệ'], 400);
}

$dsGiaoDich = [];
if (isset($payload['data']) && is_array($payload['data'])) {
    foreach ($payload['data'] as $item) {
        if (!is_array($item)) continue;
        $dsGiaoDich[] = [
            'noi_dung' => (string) ($item['description'] ?? $item['content'] ?? ''),
            'so_tien'  => (int) ($item['amount'] ?? $item['transferAmount'] ?? 0),
            'loai'     => 'in',
        ];
    }
} else {
    $dsGiaoDich[] = [
        'noi_dung' => (string) ($payload['content'] ?? $payload['description'] ?? ''),
        'so_tien'  => (int) ($payload['transferAmount'] ?? $payload['amount'] ?? 0),
        'loai'     => (string) ($payload['transferType'] ?? 'in'),
    ];
}

$pdo = db();
$daXacNhan = [];
foreach ($dsGiaoDich as $gd) {
    if ($gd['loai'] !== 'in') {
        continue;
    }
    $khop = xuLyBienDongThanhToan($pdo, $gd['noi_dung'], $gd['so_tien'], false);
    if ($khop !== null) {
        $daXacNhan[] = $khop;
    }
}

traJson([
    'success'     => true,
    'da_xac_nhan' => $daXacNhan,
]);
