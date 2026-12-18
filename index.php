<?php
/**
 * index.php — Trang chủ Website Tìm kiếm & Đặt lịch Phòng trọ Sinh viên Đà Nẵng
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;

$kho = new KhoPhongTro(db());
$phongMoi = $kho->tatCa(6);
$dsDanhMuc = db()->query('SELECT id, ten FROM danh_muc ORDER BY id')->fetchAll();
$dsQuan    = db()->query('SELECT id, ten FROM quan_huyen ORDER BY id')->fetchAll();

// Đọc cookie da_xem (tối đa 4 id) và lấy bằng 1 câu SQL WHERE id IN (...)
$idsDaXem = [];
foreach (explode(',', chuoi($_COOKIE['da_xem'] ?? '')) as $x) {
    $id = filter_var($x, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id !== false) {
        $idsDaXem[] = $id;
    }
}
$idsDaXem = array_slice(array_unique($idsDaXem), 0, 4);
$mapDaXem = $kho->timNhieuId($idsDaXem);
$daXem = [];
foreach ($idsDaXem as $id) {
    if (isset($mapDaXem[$id])) {
        $daXem[] = $mapDaXem[$id];
    }
}

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDe = 'Trang chủ';
$trang  = 'index';
$jsTrang = ['js/trang-chu.js'];
require __DIR__ . '/inc/header.php';
?>

<?php if ($tbOk || $tbLoi): ?>
  <div class="bao mt-2">
    <?php if ($tbOk): ?><div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div><?php endif; ?>
    <?php if ($tbLoi): ?><div class="thong-bao thong-bao--loi"><?= e($tbLoi) ?></div><?php endif; ?>
  </div>
<?php endif; ?>

<section class="hero">
  <div class="bao hero__luoi">
    <div>
      <h1 class="hero__tieu-de">
        Phòng trọ sinh viên.<br>
        <span>Đà Nẵng an tâm.</span>
      </h1>

      <p class="hero__mo-ta">
        Website tìm kiếm và đặt lịch xem phòng trọ dành cho sinh viên tại TP. Đà Nẵng.
        Hỗ trợ lọc theo quận (Liên Chiểu, Hải Châu, Ngũ Hành Sơn...), minh bạch chi phí điện nước và kết nối trực tiếp với chủ trọ.
      </p>

      <!-- Thanh tìm kiếm nhanh (GET tới danh-sach.php) -->
      <form class="thanh-tim-kiem" method="get" action="danh-sach.php">
        <div class="nhom-o mb-0">
          <label for="tim-tu-khoa">Từ khóa / Tên đường</label>
          <input class="o-nhap" type="search" id="tim-tu-khoa" name="q" placeholder="VD: Tôn Đức Thắng, Sư Phạm...">
        </div>
        <div class="nhom-o mb-0">
          <label for="tim-quan">Quận tại Đà Nẵng</label>
          <select class="o-nhap" id="tim-quan" name="qh">
            <option value="">Tất cả quận</option>
            <?php foreach ($dsQuan as $q): ?>
              <option value="<?= (int) $q['id'] ?>"><?= e($q['ten']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="nhom-o mb-0">
          <label for="tim-loai">Loại phòng</label>
          <select class="o-nhap" id="tim-loai" name="dm">
            <option value="">Tất cả loại phòng</option>
            <?php foreach ($dsDanhMuc as $dm): ?>
              <option value="<?= (int) $dm['id'] ?>"><?= e($dm['ten']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="nut nut--chinh">🔍 Tìm phòng</button>
      </form>

      <div class="flex-hang mt-2 chu-nho">
        <span>✅ Không phí môi giới</span>
        <span>🛡️ Kiểm duyệt thông tin &amp; PCCC</span>
        <span id="thoi-tiet-da-nang" aria-live="polite">🌤️ Đang tải thời tiết Đà Nẵng...</span>
      </div>
    </div>

    <div class="hero__anh-khung">
      <img
        class="hero__anh"
        src="https://images.unsplash.com/photo-1702014862053-946a122b920d?auto=format&fit=crop&w=900&q=85"
        alt="Không gian phòng trọ hiện đại dành cho sinh viên Đà Nẵng"
        width="430"
        height="538"
      >
      <div class="hero__the-noi hero__the-noi--duoi">
        <div>
          <span class="chu-xanh chu-nho"><strong>✓ Phòng đã kiểm duyệt PCCC</strong></span>
          <p><strong>Phòng gác lửng sát ĐH Sư Phạm</strong></p>
          <p class="chu-nho">Liên Chiểu • 22m² • Đi bộ 3 phút</p>
        </div>
        <strong class="chu-xanh">1.8 triệu</strong>
      </div>
    </div>
  </div>
</section>

<?php if ($daXem): ?>
<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>👀 Phòng bạn đã xem gần đây</h2>
      <p class="chu-nho">Ghi nhớ tự động từ cookie trình duyệt (tối đa 4 phòng mới nhất)</p>
    </div>
  </div>
  <div class="luoi-phong">
    <?php foreach ($daXem as $p): ?>
      <article class="the-phong">
        <div class="the-phong__khung-anh">
          <img class="the-phong__anh" src="<?= e($p->urlAnh()) ?>" alt="<?= e($p->tieuDe) ?>" loading="lazy" width="400" height="300">
          <div class="the-phong__nhan-tren">
            <span class="nhan nhan--toi"><?= e($p->tenDanhMuc) ?></span>
          </div>
        </div>
        <div class="the-phong__noi-dung">
          <p class="the-phong__gia"><?= e(vnd($p->gia)) ?> <span>/tháng</span></p>
          <h3 class="the-phong__tieu-de">
            <a href="chi-tiet.php?id=<?= $p->id ?>"><?= e($p->tieuDe) ?></a>
          </h3>
          <p class="the-phong__dia-chi">📍 <?= e($p->diaChi) ?>, Q. <?= e($p->tenQuan) ?></p>
        </div>
        <div class="the-phong__chan">
          <span>📐 <?= e($p->dienTich) ?> m²</span>
          <a class="nut nut--vien nut--nho" href="chi-tiet.php?id=<?= $p->id ?>">Xem lại →</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>Phòng trọ mới nhất tại Đà Nẵng</h2>
      <p class="chu-nho">Danh sách tin đăng được cập nhật trực tiếp từ CSDL MySQL</p>
    </div>
    <a class="nut nut--vien" href="danh-sach.php">Xem tất cả phòng trọ →</a>
  </div>

  <div class="luoi-phong">
    <?php foreach ($phongMoi as $p): ?>
      <article class="the-phong">
        <div class="the-phong__khung-anh">
          <img class="the-phong__anh" src="<?= e($p->urlAnh()) ?>" alt="<?= e($p->tieuDe) ?>" loading="lazy" width="400" height="300">
          <div class="the-phong__nhan-tren">
            <?php if ($p->daXacThuc): ?>
              <span class="nhan nhan--xac-thuc">✓ Đã xác thực</span>
            <?php endif; ?>
            <span class="nhan nhan--toi"><?= e($p->tenDanhMuc) ?></span>
            <?php [$nhanTt, $lopTt] = $p->nhanTinhTrang(); ?>
            <span class="nhan <?= e($lopTt) ?>"><?= e($nhanTt) ?></span>
          </div>
        </div>
        <div class="the-phong__noi-dung">
          <p class="the-phong__gia"><?= e(vnd($p->gia)) ?> <span>/tháng</span></p>
          <h3 class="the-phong__tieu-de">
            <a href="chi-tiet.php?id=<?= $p->id ?>"><?= e($p->tieuDe) ?></a>
          </h3>
          <p class="the-phong__dia-chi">📍 <?= e($p->diaChi) ?>, Q. <?= e($p->tenQuan) ?></p>
          <p class="chu-nho">🎓 <?= e($p->khoangCach) ?></p>
        </div>
        <div class="the-phong__chan">
          <span>📐 <?= e($p->dienTich) ?> m²</span>
          <a class="nut nut--chinh nut--nho" href="chi-tiet.php?id=<?= $p->id ?>">Chi tiết</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h2>Quy trình tìm phòng trọ an toàn cho sinh viên</h2>
      <p class="chu-nho">3 bước đơn giản giúp bạn tìm được nơi ở ưng ý quanh trường học</p>
    </div>
  </div>
  <div class="luoi-3">
    <div class="hop">
      <span class="nhan nhan--xanh">Bước 1</span>
      <h3 class="mt-1">Tìm kiếm &amp; Lọc theo Quận</h3>
      <p class="chu-nho">Chọn khu vực gần trường ĐH Sư Phạm, Bách Khoa, Kinh Tế... và mức giá phù hợp ngân sách.</p>
    </div>
    <div class="hop">
      <span class="nhan nhan--xanh">Bước 2</span>
      <h3 class="mt-1">Xem chi tiết &amp; Dự tính chi phí</h3>
      <p class="chu-nho">Kiểm tra rõ giá điện nước, tiện ích có sẵn và thêm vào danh sách phòng hẹn xem.</p>
    </div>
    <div class="hop">
      <span class="nhan nhan--xanh">Bước 3</span>
      <h3 class="mt-1">Đặt lịch hẹn trực tiếp</h3>
      <p class="chu-nho">Gửi lịch hẹn xem phòng trực tiếp với chủ trọ, không qua trung gian môi giới.</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
