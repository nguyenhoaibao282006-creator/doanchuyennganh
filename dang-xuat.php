<?php
/**
 * dang-xuat.php — Chỉ nhận POST kèm mã CSRF (GET trả 405 Allow: POST)
 */
require __DIR__ . '/inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Phương thức không hợp lệ (chỉ hỗ trợ POST).');
}

dangXuat();
header('Location: index.php');
exit;
