<?php
/**
 * 403.php — Trang báo lỗi không có quyền truy cập (HTTP 403 Forbidden)
 * Hoạt động cả khi được require từ PHP (camTruyCap) lẫn khi Apache gọi qua ErrorDocument 403.
 */
require_once __DIR__ . '/inc/config.php';
http_response_code(403);

$tieuDe = '403 - Không có quyền truy cập';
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
    <span class="nhan nhan--do">Lỗi 403</span>
    <h1 class="mt-2">Bạn không có quyền truy cập trang này</h1>
    <p class="chu-nho">Tài khoản hiện tại không đủ quyền hạn để thực hiện chức năng quản trị hoặc xem tài nguyên này.</p>
    <div class="mt-2">
      <a class="nut nut--chinh" href="<?= e($goc) ?>index.php">Quay về trang chủ</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
