<?php
/**
 * api/kiem-tra-coc.php — API kiểm tra trạng thái giao dịch đặt cọc theo thời gian thực (polling 3 giây)
 */
require __DIR__ . '/../inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    traJson(['loi' => 'Chỉ hỗ trợ GET'], 405);
}

$nd = nguoiDung();
if ($nd === null) {
    traJson(['loi' => 'Chưa đăng nhập'], 401);
}

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    traJson(['loi' => 'Mã giao dịch không hợp lệ'], 400);
}

$st = db()->prepare(
    'SELECT dc.id, dc.nguoi_dung_id, dc.trang_thai, dc.ma_giao_dich, dc.so_tien, p.nguoi_dung_id AS chu_tro_id
     FROM dat_coc dc
     JOIN phong_tro p ON p.id = dc.phong_tro_id
     WHERE dc.id = ?'
);
$st->execute([$id]);
$row = $st->fetch();

$duocXem = $row && (
    $nd['vai_tro'] === 'quan_tri'
    || ($nd['vai_tro'] === 'chu_tro' && (int) $row['chu_tro_id'] === (int) $nd['id'])
    || ((int) $row['nguoi_dung_id'] === (int) $nd['id'])
);

if (!$duocXem) {
    traJson(['loi' => 'Không tìm thấy giao dịch'], 404);
}

traJson([
    'trang_thai'    => $row['trang_thai'],
    'da_thanh_cong' => $row['trang_thai'] === 'da_xac_nhan',
]);
