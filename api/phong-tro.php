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
    $phong = $kho->timTheoId($id, true);
    if ($phong === null) {
        traJson(['loi' => 'Không tìm thấy phòng trọ'], 404);
    }
    traJson(['du_lieu' => $phong]);
}

$duong = ['options' => ['min_range' => 1]];
$giaTu  = filter_var($_GET['giaTu'] ?? '', FILTER_VALIDATE_INT, $duong);
$giaDen = filter_var($_GET['giaDen'] ?? ($_GET['gia'] ?? ''), FILTER_VALIDATE_INT, $duong);

$tiRaw = $_GET['ti'] ?? [];
$tiChon = is_array($tiRaw)
    ? array_values(array_filter(array_map(fn($x) => trim(chuoi($x)), $tiRaw), fn($x) => $x !== ''))
    : (trim(chuoi($tiRaw)) !== '' ? [trim(chuoi($tiRaw))] : []);

$loc = [
    'q'       => trim(chuoi($_GET['q'] ?? '')),
    'dm'      => filter_var($_GET['dm'] ?? '', FILTER_VALIDATE_INT, $duong),
    'qh'      => filter_var($_GET['qh'] ?? '', FILTER_VALIDATE_INT, $duong),
    'truong'  => filter_var($_GET['truong'] ?? '', FILTER_VALIDATE_INT, $duong),
    'banKinh' => filter_var($_GET['bk'] ?? '', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0.5, 'max_range' => 20]]) ?: null,
    'giaTu'   => $giaTu,
    'giaDen'  => $giaDen,
    'dtTu'    => filter_var($_GET['dtTu'] ?? '', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 5]]),
    'xacThuc' => !empty($_GET['xt']) ? 1 : 0,
    'ti'      => $tiChon,
];
$sx = chuoi($_GET['sx'] ?? 'moi');

$ds = $kho->trang($loc, $sx, 12, 0);
traJson([
    'tong'    => $kho->dem($loc),
    'du_lieu' => $ds,
]);
