<?php
/**
 * 404.php — Trang báo lỗi không tìm thấy tài nguyên (HTTP 404 Not Found)
 * Hoạt động cả khi được require từ PHP (chi-tiet.php) lẫn khi Apache gọi qua ErrorDocument 404.
 */
require_once __DIR__ . '/inc/config.php';
http_response_code(404);

$tieuDe = '404 - Không tìm thấy trang';
$trang  = '';
if (!isset($goc)) {
    $goc = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/';
    if ($goc === '//') {
        $goc = '/';
    }
}
require __DIR__ . '/inc/header.php';
?>
<section class="bao khoang-muc">
  <div class="hop">
    <span class="nhan nhan--cam">Lỗi 404</span>
    <h1 class="mt-2">Không tìm thấy phòng trọ hoặc trang bạn yêu cầu</h1>
    <p class="chu-nho">Liên kết có thể đã bị thay đổi, gõ sai đường dẫn hoặc mã phòng trọ không tồn tại trên hệ thống.</p>
    <div class="mt-2 flex-hang">
      <a class="nut nut--chinh" href="<?= e($goc) ?>index.php">Về trang chủ</a>
      <a class="nut nut--vien" href="<?= e($goc) ?>danh-sach.php">Xem danh sách phòng trọ</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
