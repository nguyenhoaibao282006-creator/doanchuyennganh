<?php
/**
 * api/dem-lien-he.php — Ghi nhận lượt liên hệ (Gọi điện / Nhắn Zalo) cho từng tin đăng phòng trọ
 */
require __DIR__ . '/../inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    traJson(['loi' => 'Chỉ hỗ trợ POST'], 405);
}

$data = json_decode(file_get_contents('php://input') ?: '', true);
$id = filter_var($data['id'] ?? ($_POST['id'] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    traJson(['loi' => 'Mã phòng không hợp lệ'], 400);
}

db()->prepare("UPDATE phong_tro SET luot_lien_he = luot_lien_he + 1 WHERE id = ? AND trang_thai = 'da_duyet'")
    ->execute([$id]);

traJson(['ok' => true]);
