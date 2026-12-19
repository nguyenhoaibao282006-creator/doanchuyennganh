<?php
/**
 * gioi-thieu.php — Giới thiệu website Trọ Sinh Viên Đà Nẵng: sứ mệnh, số liệu thật từ CSDL,
 * điểm nổi bật, đối tượng sử dụng, các trường ĐH hỗ trợ, quy trình và câu hỏi thường gặp.
 */
require __DIR__ . '/inc/config.php';

// Số liệu thật lấy từ CSDL (chỉ tính tin đã duyệt công khai)
$soLieu = db()->query(
    "SELECT COUNT(*) AS so_tin,
            COALESCE(SUM(so_luong_trong), 0) AS so_trong,
            COALESCE(MIN(gia), 0) AS gia_thap
     FROM phong_tro
     WHERE trang_thai = 'da_duyet'"
)->fetch();
$soQuan   = (int) db()->query('SELECT COUNT(*) FROM quan_huyen')->fetchColumn();
$dsTruong = db()->query(
    'SELECT t.id, t.ma_truong, t.ten, t.quan_huyen_id, qh.ten AS ten_quan
     FROM truong_dh t
     LEFT JOIN quan_huyen qh ON qh.id = t.quan_huyen_id
     ORDER BY t.id'
)->fetchAll();

$tieuDe = 'Giới thiệu';
$trang  = 'gioi-thieu';
require __DIR__ . '/inc/header.php';
?>

<section class="hero">
  <div class="bao">
    <span class="nhan nhan--xanh">Về chúng tôi</span>
    <h1 class="hero__tieu-de mt-2">
      Tìm trọ gần trường,<br>
      <span>không lo bị “hớ”.</span>
    </h1>
    <p class="hero__mo-ta">
      <strong>Trọ Sinh Viên Đà Nẵng</strong> ra đời để giúp tân sinh viên lần đầu xa nhà tìm được chỗ ở
      an toàn, gần trường và minh bạch chi phí — kết nối trực tiếp với chủ trọ, không qua môi giới.
    </p>
    <div class="flex-hang">
      <a class="nut nut--chinh" href="danh-sach.php">🔍 Tìm phòng ngay</a>
      <?php if (nguoiDung() === null): ?>
        <a class="nut nut--vien" href="dang-ky.php">Tạo tài khoản sinh viên</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Số liệu thật -->
<div class="bao khoang-muc">
  <div class="luoi-so-lieu">
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $soLieu['so_tin'] ?></span>
      <span class="chu-nho">tin phòng trọ đang đăng</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $soLieu['so_trong'] ?></span>
      <span class="chu-nho">phòng còn trống</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= count($dsTruong) ?></span>
      <span class="chu-nho">trường ĐH được hỗ trợ</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= $soQuan ?></span>
      <span class="chu-nho">quận tại Đà Nẵng</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= e(vnd((int) $soLieu['gia_thap'])) ?></span>
      <span class="chu-nho">giá thuê thấp nhất / tháng</span>
    </div>
  </div>
</div>

<!-- Điểm nổi bật -->
<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>Điều làm nên sự khác biệt</h2>
      <p class="chu-nho">Những thứ sinh viên thật sự cần khi đi tìm trọ</p>
    </div>
  </div>
  <div class="luoi-3">
    <article class="hop">
      <span class="bieu-tuong">💡</span>
      <h3 class="mt-1">Minh bạch chi phí</h3>
      <p class="chu-nho">Mỗi phòng ghi rõ giá thuê, giá điện theo kWh, giá nước theo người — biết trước tổng chi tiêu hằng tháng, không phát sinh bất ngờ.</p>
    </article>
    <article class="hop">
      <span class="bieu-tuong">🎓</span>
      <h3 class="mt-1">Gần trường của bạn</h3>
      <p class="chu-nho">Tin đăng ghi khoảng cách tới trường ĐH gần nhất, lọc theo quận nơi trường bạn đặt cơ sở.</p>
    </article>
    <article class="hop">
      <span class="bieu-tuong">📅</span>
      <h3 class="mt-1">Hẹn xem nhiều phòng một lần</h3>
      <p class="chu-nho">Gom các phòng ưng ý vào danh sách hẹn, gửi một lịch duy nhất — đi xem trọn trong một buổi.</p>
    </article>
    <article class="hop">
      <span class="bieu-tuong">🤝</span>
      <h3 class="mt-1">Không qua môi giới</h3>
      <p class="chu-nho">Sinh viên làm việc trực tiếp với chủ trọ, không mất phí trung gian, không “cò” đẩy giá.</p>
    </article>
    <article class="hop">
      <span class="bieu-tuong">🏠</span>
      <h3 class="mt-1">Số phòng trống cập nhật thật</h3>
      <p class="chu-nho">Phòng được giữ ngay khi bạn đặt lịch và trả lại khi lịch bị hủy — không còn cảnh đến nơi thì “hết phòng rồi em”.</p>
    </article>
    <article class="hop">
      <span class="bieu-tuong">🛡️</span>
      <h3 class="mt-1">An toàn thông tin</h3>
      <p class="chu-nho">Mật khẩu được mã hóa, chống đoán mật khẩu, chống giả mạo biểu mẫu; chỉ chủ trọ liên quan mới thấy số điện thoại của bạn.</p>
    </article>
  </div>
</section>

<!-- Dành cho ai -->
<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>Một nền tảng, ba vai trò</h2>
      <p class="chu-nho">Mỗi người dùng chỉ thấy đúng những chức năng mình cần</p>
    </div>
  </div>
  <div class="luoi-3">
    <div class="hop">
      <h3 class="mt-0"><span class="nhan nhan--xanh">Sinh viên</span></h3>
      <ul class="ds-gach mt-2">
        <li>Tìm theo bán kính 1–5 km quanh trường ĐH &amp; xem Bản đồ số</li>
        <li>So sánh 2–3 phòng, lưu yêu thích, đánh giá 1–5 sao &amp; báo cáo vi phạm</li>
        <li>Đặt lịch hẹn xem phòng &amp; đặt cọc giữ chỗ VietQR tự động xác nhận</li>
      </ul>
    </div>
    <div class="hop">
      <h3 class="mt-0"><span class="nhan nhan--cam">Chủ trọ</span></h3>
      <ul class="ds-gach mt-2">
        <li>Đăng tin nhiều ảnh + video, minh bạch tiền cọc &amp; 5 chi phí phụ</li>
        <li>Đổi tình trạng phòng (Trống/Đã cọc/Đã thuê), xem lượt xem &amp; liên hệ</li>
        <li>Xác nhận, hủy, đổi giờ lịch hẹn &amp; đối soát giao dịch đặt cọc</li>
      </ul>
    </div>
    <div class="hop">
      <h3 class="mt-0"><span class="nhan nhan--toi">Quản trị viên</span></h3>
      <ul class="ds-gach mt-2">
        <li>Kiểm duyệt bài đăng (Duyệt / Từ chối kèm lý do) &amp; gắn Tích xanh</li>
        <li>Xử lý báo cáo khiếu nại, khóa/mở khóa tài khoản vi phạm</li>
        <li>Quản lý danh mục Quận, Loại phòng, Tiện ích &amp; Dashboard thống kê</li>
      </ul>
    </div>
  </div>
</section>

<!-- Các trường ĐH -->
<?php if ($dsTruong): ?>
<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>Tìm trọ quanh trường bạn</h2>
      <p class="chu-nho">Bấm vào trường để lọc ngay các phòng trọ trong bán kính 3 km gần trường nhất</p>
    </div>
  </div>
  <div class="luoi-truong">
    <?php foreach ($dsTruong as $t): ?>
      <a class="hop the-truong" href="danh-sach.php?truong=<?= (int) $t['id'] ?>&amp;bk=3&amp;sx=gan-nhat">
        <span class="nhan nhan--xanh"><?= e($t['ma_truong']) ?></span>
        <strong class="mt-1"><?= e($t['ten']) ?></strong>
        <span class="chu-nho">📍 Q. <?= e($t['ten_quan'] ?? 'Đà Nẵng') ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Quy trình -->
<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>Thuê trọ trong 4 bước</h2>
    </div>
  </div>
  <div class="luoi-4">
    <div class="hop"><span class="nhan nhan--xanh">Bước 1</span><h3 class="mt-1">Tìm &amp; lọc</h3><p class="chu-nho">Chọn quận gần trường, loại phòng và mức giá phù hợp túi tiền.</p></div>
    <div class="hop"><span class="nhan nhan--xanh">Bước 2</span><h3 class="mt-1">So sánh chi phí</h3><p class="chu-nho">Xem giá điện, nước, tiện ích; thêm phòng ưng ý vào danh sách hẹn.</p></div>
    <div class="hop"><span class="nhan nhan--xanh">Bước 3</span><h3 class="mt-1">Gửi lịch hẹn</h3><p class="chu-nho">Chọn ngày giờ rảnh, để lại số Zalo — chủ trọ sẽ xác nhận.</p></div>
    <div class="hop"><span class="nhan nhan--xanh">Bước 4</span><h3 class="mt-1">Đi xem &amp; chốt phòng</h3><p class="chu-nho">Đến xem tận nơi, theo dõi trạng thái lịch hẹn trong “Lịch hẹn của tôi”.</p></div>
  </div>
</section>

<!-- Câu hỏi thường gặp -->
<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>Câu hỏi thường gặp</h2>
    </div>
  </div>
  <div class="ds-hoi-dap">
    <details class="hop">
      <summary>Dùng website có mất phí không?</summary>
      <p class="chu-nho mt-1">Hoàn toàn miễn phí cho sinh viên. Bạn làm việc trực tiếp với chủ trọ, không có phí môi giới.</p>
    </details>
    <details class="hop">
      <summary>Có cần tài khoản để xem phòng không?</summary>
      <p class="chu-nho mt-1">Không. Bạn xem và gom phòng vào danh sách hẹn thoải mái; chỉ cần đăng nhập khi gửi lịch hẹn.</p>
    </details>
    <details class="hop">
      <summary>Đặt lịch rồi muốn đổi ý thì sao?</summary>
      <p class="chu-nho mt-1">Vào “Lịch hẹn của tôi”, mở lịch đang “Chờ chủ trọ duyệt” và bấm Hủy. Phòng sẽ được trả lại cho người khác.</p>
    </details>
    <details class="hop">
      <summary>Tôi là chủ trọ, muốn đăng tin thì làm thế nào?</summary>
      <p class="chu-nho mt-1">Liên hệ Ban quản trị để được cấp tài khoản chủ trọ, sau đó bạn tự đăng và quản lý phòng của mình.</p>
    </details>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
