<?php
/**
 * inc/config.php — Nạp đầu tiên ở mọi trang: Composer autoload, .env, lỗi, log, header bảo mật, session & CSRF
 */

require_once __DIR__ . '/../vendor/autoload.php';

$env = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$env->safeLoad();

$laHttps = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

define('DEBUG', (($_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? getenv('APP_DEBUG')) ?: '') === 'true');

error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/php-error.log');

require_once __DIR__ . '/ham.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/xac-thuc.php';
require_once __DIR__ . '/csrf.php';

// Header bảo mật gửi kèm mọi trang (CSP không dùng unsafe-inline)
if (!headers_sent()) {
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' https://unpkg.com; "
        . "style-src 'self' 'unsafe-inline' https://unpkg.com; "
        . "img-src 'self' https://images.unsplash.com https://*.tile.openstreetmap.org https://unpkg.com https://img.vietqr.io data:; "
        . "connect-src 'self' https://api.open-meteo.com; "
        . "frame-src https://www.youtube.com https://www.youtube-nocookie.com; "
        . "object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'none'"
    );
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header_remove('X-Powered-By');
    if ($laHttps) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// Cookie phiên an toàn — đặt TRƯỚC session_start()
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'secure'   => $laHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// 30 phút không hoạt động: bỏ phiên cũ, cấp mã mới
if (time() - ($_SESSION['hoat_dong'] ?? time()) > 30 * 60) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['hoat_dong'] = time();

// Mọi request POST (form hoặc fetch) phải mang mã CSRF đúng — ngoại trừ webhook thanh toán xác thực bằng WEBHOOK_SECRET riêng
$laWebhook = str_ends_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/api/webhook-thanh-toan.php');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$laWebhook && !csrfHopLe()) {
    ghiLogBaoMat('csrf_sai', ['trang' => $_SERVER['REQUEST_URI'] ?? '']);
    $loi = 'Trang đã hết hạn, hãy tải lại trang rồi gửi lại.';
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'json')) {
        traJson(['loi' => $loi], 403);
    }
    http_response_code(403);
    exit($loi);
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (PHP_OS_FAMILY !== 'Windows') {
        @file_put_contents('php://stderr', "[APP_ERROR] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n");
    }
    http_response_code(500);
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        traJson(['loi' => 'Lỗi máy chủ'], 500);
    }
    if (DEBUG) {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        require __DIR__ . '/../500.php';
    }
});
