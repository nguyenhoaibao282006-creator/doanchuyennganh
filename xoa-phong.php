<?php
/**
 * xoa-phong.php — Xóa phòng trọ: chỉ nhận POST + CSRF + quyền quan_tri; bắt lỗi ràng buộc 1451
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

$stOwner = db()->prepare('SELECT nguoi_dung_id FROM phong_tro WHERE id = ?');
$stOwner->execute([$id]);
$ownerId = $stOwner->fetchColumn();
if ($ownerId === false) {
    $_SESSION['flash_loi'] = "Phòng #$id không tồn tại.";
    header('Location: quan-tri.php');
    exit;
}
// Chủ trọ chỉ được xóa phòng của chính mình
if ($nd['vai_tro'] === 'chu_tro' && (int) $ownerId !== (int) $nd['id']) {
    camTruyCap();
}

try {
    $st = db()->prepare('DELETE FROM phong_tro WHERE id = ?');
    $st->execute([$id]);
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
