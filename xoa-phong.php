<?php
/**
 * xoa-phong.php — Xóa phòng trọ: chỉ nhận POST + CSRF + quyền quan_ly_phong;
 * bắt lỗi ràng buộc 1451 và dọn file ảnh local khi xóa thành công.
 */
require __DIR__ . '/inc/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Phương thức không hợp lệ (chỉ hỗ trợ POST).');
}

$nd = yeuCauChucNang('quan_ly_phong');

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['flash_loi'] = 'Mã phòng không hợp lệ.';
    header('Location: quan-tri.php');
    exit;
}

$stPhong = db()->prepare('SELECT nguoi_dung_id, anh FROM phong_tro WHERE id = ?');
$stPhong->execute([$id]);
$phongRow = $stPhong->fetch();
if (!$phongRow) {
    $_SESSION['flash_loi'] = "Phòng #$id không tồn tại.";
    header('Location: quan-tri.php');
    exit;
}

if ($nd['vai_tro'] === 'chu_tro' && (int) $phongRow['nguoi_dung_id'] !== (int) $nd['id']) {
    camTruyCap();
}

$stAnhPhu = db()->prepare('SELECT duong_dan FROM anh_phong WHERE phong_tro_id = ?');
$stAnhPhu->execute([$id]);
$dsAnhPhu = $stAnhPhu->fetchAll(PDO::FETCH_COLUMN);

try {
    $st = db()->prepare('DELETE FROM phong_tro WHERE id = ?');
    $st->execute([$id]);

    // Dọn file ảnh local sau khi xóa DB thành công
    $dsCanXoa = array_filter([$phongRow['anh'], ...$dsAnhPhu], fn($x) => $x && !str_starts_with($x, 'http'));
    foreach ($dsCanXoa as $file) {
        $duongDan = __DIR__ . '/uploads/' . basename($file);
        if (is_file($duongDan)) {
            @unlink($duongDan);
        }
    }

    $_SESSION['flash'] = "Đã xóa phòng trọ #$id.";
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1451) {
        $_SESSION['flash_loi'] = "Không thể xóa phòng #$id vì đã có sinh viên đặt lịch hẹn xem phòng này.";
    } else {
        throw $e;
    }
}

header('Location: quan-tri.php');
exit;
