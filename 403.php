<?php
/**
 * 403.php — Trang báo lỗi không có quyền truy cập (HTTP 403 Forbidden)
 */
$tieuDe = '403 - Không có quyền truy cập';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>
<section class="bao khoang-muc">
  <div class="hop">
    <span class="nhan nhan--do">Lỗi 403</span>
    <h1 class="mt-2">Bạn không có quyền truy cập trang này</h1>
    <p class="chu-nho">Tài khoản hiện tại không đủ quyền hạn để thực hiện chức năng quản trị hoặc xem tài nguyên này.</p>
    <div class="mt-2">
      <a class="nut nut--chinh" href="index.php">Quay về trang chủ</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
