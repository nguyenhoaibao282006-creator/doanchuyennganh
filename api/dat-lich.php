<?php
/**
 * api/dat-lich.php — REST API danh sách hẹn xem phòng (GET xem, POST thêm JSON kèm X-CSRF-Token)
 */
require __DIR__ . '/../inc/config.php';

use App\Data\KhoPhongTro;
use App\Services\DanhSachHen;

$method = $_SERVER['REQUEST_METHOD'];
$hen    = new DanhSachHen();

if (!duocDungDanhSachHen()) {
    traJson(['loi' => 'Tài khoản chủ trọ / quản trị không dùng chức năng đặt lịch hẹn.'], 403);
}

if ($method === 'GET') {
    traJson([
        'so_mon'  => $hen->soMon(),
        'du_lieu' => $hen->tatCa(),
    ]);
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    traJson(['loi' => 'Phương thức không được hỗ trợ'], 405);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    traJson(['loi' => 'Dữ liệu gửi lên không phải JSON hợp lệ'], 400);
}

$id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$sl = filter_var($data['sl'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);

if ($id === false) {
    traJson(['loi' => 'Mã phòng không hợp lệ'], 404);
}

$kho   = new KhoPhongTro(db());
$phong = $kho->timTheoId($id, true);
if ($phong === null) {
    traJson(['loi' => 'Phòng trọ không tồn tại'], 404);
}

$daCo = (int) ($hen->tatCa()[$phong->id] ?? 0);
if ($sl === false || ($daCo + $sl) > $phong->soLuongTrong) {
    traJson(['loi' => 'Số lượng không hợp lệ hoặc vượt quá số phòng còn trống'], 422);
}

$hen->them($phong->id, $sl);
traJson([
    'thong_bao' => 'Đã thêm vào danh sách hẹn',
    'so_mon'    => $hen->soMon(),
]);
