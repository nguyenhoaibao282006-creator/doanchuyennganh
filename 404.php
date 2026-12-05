<?php
/**
 * 404.php — Trang báo lỗi không tìm thấy tài nguyên (HTTP 404 Not Found)
 */
$tieuDe = '404 - Không tìm thấy trang';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>
<section class="bao khoang-muc">
  <div class="hop">
    <span class="nhan nhan--cam">Lỗi 404</span>
    <h1 class="mt-2">Không tìm thấy phòng trọ hoặc trang bạn yêu cầu</h1>
    <p class="chu-nho">Liên kết có thể đã bị thay đổi hoặc mã phòng trọ không tồn tại trên hệ thống.</p>
    <div class="mt-2 flex-hang">
      <a class="nut nut--chinh" href="index.php">Về trang chủ</a>
      <a class="nut nut--vien" href="danh-sach.php">Xem danh sách phòng trọ</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
