<?php
/**
 * chi-tiet.php — Chi tiết phòng trọ (?id=), ghi cookie da_xem và thêm vào danh sách hẹn
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;

$kho = new KhoPhongTro(db());
$id  = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$p   = $id ? $kho->timTheoId($id) : null;

if ($p === null) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Cookie "Đã xem gần đây": tối đa 4 id, mới nhất đứng đầu, đặt trước mọi output
$cu  = array_map('intval', explode(',', chuoi($_COOKIE['da_xem'] ?? '')));
$moi = array_values(array_unique([$p->id, ...array_filter($cu, fn($x) => $x > 0)]));
setcookie('da_xem', implode(',', array_slice($moi, 0, 4)), [
    'expires'  => time() + 30 * 24 * 3600,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
]);

$cungLoai = $kho->cungDanhMuc($p->danhMucId, $p->id, 3);
$choDatHen = duocDungDanhSachHen();

$tieuDe  = $p->tieuDe;
$trang   = 'danh-sach';
$jsTrang = ['js/dat-lich.js'];
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <p class="mb-2">
    <a class="nut nut--vien nut--nho" href="danh-sach.php">← Quay lại danh sách phòng</a>
  </p>

  <div class="luoi-2">
    <article class="hop">
      <img class="the-phong__anh" src="<?= e($p->urlAnh()) ?>" alt="<?= e($p->tieuDe) ?>" width="800" height="500">

      <div class="flex-hang mt-2">
        <span class="nhan nhan--toi"><?= e($p->tenDanhMuc) ?></span>
        <span class="nhan nhan--xanh">Quận <?= e($p->tenQuan) ?></span>
        <?php if ($p->soLuongTrong > 0): ?>
          <span class="nhan nhan--xanh">Còn <?= $p->soLuongTrong ?> phòng trống</span>
        <?php else: ?>
          <span class="nhan nhan--do">Đã hết phòng</span>
        <?php endif; ?>
      </div>

      <h1 class="mt-2"><?= e($p->tieuDe) ?></h1>
      <p class="the-phong__dia-chi">📍 <?= e($p->diaChi) ?>, Q. <?= e($p->tenQuan) ?>, TP. Đà Nẵng</p>
      <p class="chu-nho">🎓 <?= e($p->khoangCach) ?></p>

      <div class="khung-bang mt-2">
        <table class="bang">
          <thead>
            <tr>
              <th>Thông số</th>
              <th>Chi tiết</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Giá thuê phòng</td>
              <td><strong class="chu-xanh"><?= number_format($p->gia, 0, ',', '.') ?> đ/tháng</strong></td>
            </tr>
            <tr>
              <td>Diện tích</td>
              <td><?= e($p->dienTich) ?> m²</td>
            </tr>
            <tr>
              <td>Giá điện sinh hoạt</td>
              <td><?= number_format($p->giaDien, 0, ',', '.') ?> đ/kWh</td>
            </tr>
            <tr>
              <td>Giá nước sinh hoạt</td>
              <td><?= number_format($p->giaNuoc, 0, ',', '.') ?> đ/người/tháng</td>
            </tr>
            <tr>
              <td>Tiện ích có sẵn</td>
              <td><?= e($p->tienIch ?: 'Đang cập nhật') ?></td>
            </tr>
          </tbody>
        </table>
      </div>

      <h2 class="mt-3">Mô tả chi tiết</h2>
      <p class="doan-dai"><?= nl2br(e($p->moTa ?: 'Phòng trọ sạch sẽ, an ninh, phù hợp sinh viên Đà Nẵng.')) ?></p>
    </article>

    <aside class="hop">
      <p class="the-phong__gia"><?= e(vnd($p->gia)) ?> <span>/tháng</span></p>
      <p class="chu-nho mt-1">Chủ trọ: <strong><?= e($p->tenChuTro) ?></strong></p>
      <p class="chu-nho">Điện thoại: <strong><?= e($p->sdtChuTro) ?></strong></p>

      <hr class="mt-2 mb-2">

      <?php if ($p->soLuongTrong > 0 && !$choDatHen): ?>
        <div class="thong-bao thong-bao--loi">
          Tài khoản chủ trọ / quản trị không đặt lịch hẹn. Hãy dùng tài khoản sinh viên để đặt lịch xem phòng.
        </div>
      <?php elseif ($p->soLuongTrong > 0): ?>
        <form method="post" action="dat-lich.php" id="form-them-hen" data-phong-id="<?= $p->id ?>">
          <?= csrfField() ?>
          <input type="hidden" name="hanh_dong" value="them">
          <input type="hidden" name="id" value="<?= $p->id ?>">
          <div class="nhom-o">
            <label for="so-luong-phong">Số lượng phòng muốn giữ/hẹn xem</label>
            <input class="o-nhap" type="number" id="so-luong-phong" name="sl" value="1" min="1" max="<?= $p->soLuongTrong ?>" required>
          </div>
          <button type="submit" class="nut nut--chinh" id="nut-them-hen">
            📅 Thêm vào danh sách hẹn xem
          </button>
        </form>
        <p id="ket-qua-them-hen" class="chu-nho mt-1" aria-live="polite"></p>
      <?php else: ?>
        <div class="thong-bao thong-bao--loi">
          Rất tiếc, phòng này hiện đã được thuê hết. Bạn có thể chọn các phòng khác bên dưới.
        </div>
      <?php endif; ?>

      <div class="mt-2">
        <button type="button" class="nut nut--vien" id="nut-luu-yeu-thich" data-id="<?= $p->id ?>">
          ❤️ Lưu vào yêu thích (Trình duyệt)
        </button>
      </div>
    </aside>
  </div>

  <?php if ($cungLoai): ?>
    <div class="mt-3">
      <h2>Phòng cùng loại hình (<?= e($p->tenDanhMuc) ?>)</h2>
      <div class="luoi-phong mt-2">
        <?php foreach ($cungLoai as $pt): ?>
          <article class="the-phong">
            <div class="the-phong__khung-anh">
              <img class="the-phong__anh" src="<?= e($pt->urlAnh()) ?>" alt="<?= e($pt->tieuDe) ?>" loading="lazy" width="400" height="300">
            </div>
            <div class="the-phong__noi-dung">
              <p class="the-phong__gia"><?= e(vnd($pt->gia)) ?> <span>/tháng</span></p>
              <h3 class="the-phong__tieu-de">
                <a href="chi-tiet.php?id=<?= $pt->id ?>"><?= e($pt->tieuDe) ?></a>
              </h3>
              <p class="the-phong__dia-chi">📍 <?= e($pt->diaChi) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
