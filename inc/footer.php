<?php
/**
 * inc/footer.php — Phần chân trang dùng chung & nạp JS module
 */
$goc ??= '';
?>
</main>
<footer class="chan-trang">
  <div class="bao">
    <div class="chan-trang__luoi">
      <div>
        <div class="logo">
          <img class="logo__icon" src="<?= e($goc) ?>favicon.svg" alt="" width="40" height="40">
          <span>
            <span class="logo__ten">Trọ <span>Sinh Viên</span></span>
            <span class="logo__phu">Đại học Đà Nẵng</span>
          </span>
        </div>
        <p class="mt-2 chu-nho">
          Nền tảng kết nối sinh viên với chủ trọ uy tín tại TP. Đà Nẵng. Minh bạch chi phí điện nước, không qua môi giới, kiểm duyệt an toàn PCCC.
        </p>
      </div>

      <div>
        <h2 class="chan-trang__tieu-de">Khu vực phổ biến</h2>
        <ul>
          <li><a href="<?= e($goc) ?>danh-sach.php?qh=1">Quận Liên Chiểu (ĐH Sư Phạm, Bách Khoa)</a></li>
          <li class="mt-1"><a href="<?= e($goc) ?>danh-sach.php?qh=4">Quận Ngũ Hành Sơn (ĐH Kinh Tế, VKU)</a></li>
          <li class="mt-1"><a href="<?= e($goc) ?>danh-sach.php?qh=2">Quận Hải Châu (ĐH SP Kỹ Thuật, Duy Tân)</a></li>
          <li class="mt-1"><a href="<?= e($goc) ?>danh-sach.php?qh=5">Quận Cẩm Lệ (ĐH Ngoại Ngữ)</a></li>
        </ul>
      </div>

      <div>
        <h2 class="chan-trang__tieu-de">Đồ án Chuyên ngành</h2>
        <p class="chu-nho"><strong>Đề tài:</strong> Website Tìm kiếm &amp; Đặt lịch Phòng trọ Đà Nẵng</p>
        <p class="chu-nho"><strong>Trường:</strong> ĐH Sư Phạm – Đại học Đà Nẵng</p>
        <p class="chu-nho"><strong>Sinh viên:</strong> Nguyễn Hoài Bảo (Lớp 24CNTT2)</p>
        <p class="chu-nho"><strong>GVHD:</strong> ThS. Nguyễn Trần Quốc Vinh</p>
      </div>

      <div>
        <h2 class="chan-trang__tieu-de">Liên kết nhanh</h2>
        <ul>
          <li><a href="<?= e($goc) ?>danh-sach.php">Tìm phòng trọ</a></li>
          <li class="mt-1"><a href="<?= e($goc) ?>gioi-thieu.php">Giới thiệu về website</a></li>
          <li class="mt-1"><a href="<?= e($goc) ?>lien-he.php">Gửi liên hệ hỗ trợ</a></li>
        </ul>
      </div>
    </div>

    <div class="chan-trang__ban-quyen">
      <span>© 2026 Trọ Sinh Viên Đà Nẵng — Nguyễn Hoài Bảo (Khoa Tin học, ĐH Sư Phạm ĐN)</span>
      <span>PHP 8.3 &amp; MySQL PDO • Bảo mật CSRF / CSP / HttpOnly</span>
    </div>
  </div>
</footer>
<?php if (!empty($dungBanDo)): ?>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<script type="module" src="<?= e($goc) ?>js/main.js"></script>
<?php if (!empty($jsTrang)): ?>
  <?php foreach ((array) $jsTrang as $tepJs): ?>
    <script type="module" src="<?= e($goc . $tepJs) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
