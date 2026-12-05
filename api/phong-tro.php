<?php
/**
 * api/phong-tro.php — REST API trả JSON cho phòng trọ (GET ?q= hoặc GET ?id=)
 */
require __DIR__ . '/../inc/config.php';

use App\Data\KhoPhongTro;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    traJson(['loi' => 'Phương thức không được hỗ trợ'], 405);
}

$kho = new KhoPhongTro(db());

if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        traJson(['loi' => 'Tham số id không hợp lệ'], 400);
    }
    $phong = $kho->timTheoId($id);
    if ($phong === null) {
        traJson(['loi' => 'Không tìm thấy phòng trọ'], 404);
    }
    traJson(['du_lieu' => $phong]);
}

$loc = [
    'q'        => trim(chuoi($_GET['q'] ?? '')),
    'dm'       => filter_var($_GET['dm'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
    'qh'       => filter_var($_GET['qh'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
    'giaToiDa' => filter_var($_GET['gia'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
];
$sx = chuoi($_GET['sx'] ?? 'moi');

$ds = $kho->trang($loc, $sx, 12, 0);
traJson([
    'tong'    => $kho->dem($loc),
    'du_lieu' => $ds,
]);
