<?php
/**
 * api/webhook-thanh-toan.php — Nhận Webhook biến động số dư tự động từ SePay / Casso (MB Bank 0901150871).
 * Khi tiền >= số tiền cọc về kèm mã giao dịch (VD: COC261219XXXXXX), tự động xác nhận Đã chuyển khoản & Đặt cọc thành công.
 */
require __DIR__ . '/../inc/config.php';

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

// Xác thực khóa bí mật theo chuẩn SePay (Authorization: Apikey <KEY>) hoặc Casso (Secure-Token: <KEY>)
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

// Chuẩn hóa danh sách giao dịch từ cả SePay (object đơn) và Casso (mảng data)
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
    if ($gd['loai'] !== 'in' || $gd['so_tien'] <= 0) {
        continue;
    }
    if (!preg_match('/\b(COC[0-9A-Z]{6,20})\b/i', $gd['noi_dung'], $m)) {
        continue;
    }
    $maGd = strtoupper($m[1]);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM dat_coc WHERE ma_giao_dich = ? FOR UPDATE');
        $st->execute([$maGd]);
        $row = $st->fetch();

        if ($row
            && in_array($row['trang_thai'], ['cho_thanh_toan', 'da_chuyen_khoan'], true)
            && $gd['so_tien'] >= (int) $row['so_tien']
        ) {
            $pdo->prepare("UPDATE dat_coc SET trang_thai = 'da_xac_nhan' WHERE id = ?")
                ->execute([$row['id']]);
            $pdo->prepare(
                "UPDATE phong_tro
                 SET so_luong_trong = IF(so_luong_trong > 0, so_luong_trong - 1, 0),
                     tinh_trang_thue = IF(so_luong_trong <= 1, 'da_coc', 'con_trong')
                 WHERE id = ?"
            )->execute([$row['phong_tro_id']]);

            $pdo->commit();
            $daXacNhan[] = $maGd;
            ghiLogBaoMat('webhook_coc_thanh_cong', ['ma_gd' => $maGd, 'so_tien' => $gd['so_tien']]);
        } else {
            $pdo->rollBack();
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[WEBHOOK_ERROR] ' . $e->getMessage());
    }
}

traJson([
    'success'     => true,
    'da_xac_nhan' => $daXacNhan,
]);
