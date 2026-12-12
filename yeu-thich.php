<?php
/**
 * yeu-thich.php — Danh sách phòng yêu thích đã lưu trong CSDL của Sinh viên
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (nguoiDung() === null) {
        if ($id) {
            $_SESSION['sau_dang_nhap'] = '/chi-tiet.php?id=' . $id;
        }
        $_SESSION['flash_loi'] = 'Vui lòng đăng nhập tài khoản sinh viên để lưu phòng yêu thích.';
        header('Location: dang-nhap.php');
        exit;
    }

    $nd = yeuCauChucNang('yeu_thich');
    $kho = new KhoPhongTro(db());
    $phong = $id ? $kho->timTheoId($id, true) : null;

    if ($phong !== null) {
        $stCheck = db()->prepare('SELECT 1 FROM yeu_thich WHERE nguoi_dung_id = ? AND phong_tro_id = ?');
        $stCheck->execute([$nd['id'], $phong->id]);
        if ($stCheck->fetchColumn()) {
            db()->prepare('DELETE FROM yeu_thich WHERE nguoi_dung_id = ? AND phong_tro_id = ?')
                ->execute([$nd['id'], $phong->id]);
            $_SESSION['flash'] = 'Đã bỏ phòng khỏi danh sách yêu thích.';
        } else {
            db()->prepare('INSERT INTO yeu_thich (nguoi_dung_id, phong_tro_id) VALUES (?, ?)')
                ->execute([$nd['id'], $phong->id]);
            $_SESSION['flash'] = 'Đã lưu phòng vào danh sách yêu thích!';
        }
    }

    $quayVe = chuoi($_POST['quay_ve'] ?? '');
    if ($quayVe === 'chi-tiet' && $id) {
        header('Location: chi-tiet.php?id=' . $id);
    } else {
        header('Location: yeu-thich.php');
    }
    exit;
}

$nd = yeuCauChucNang('yeu_thich');
$st = db()->prepare('SELECT phong_tro_id FROM yeu_thich WHERE nguoi_dung_id = ? ORDER BY ngay_tao DESC');
$st->execute([$nd['id']]);
$ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));

$kho = new KhoPhongTro(db());
$map = $kho->timNhieuId($ids, true);
$ds  = [];
foreach ($ids as $id) {
    if (isset($map[$id])) {
        $ds[] = $map[$id];
    }
}

$tbOk = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$tieuDe = 'Phòng yêu thích đã lưu';
$trang  = 'yeu-thich';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h1>❤️ Phòng trọ yêu thích của tôi</h1>
      <p class="chu-nho">Bạn đang lưu <strong><?= count($ds) ?></strong> phòng trọ</p>
    </div>
    <a class="nut nut--vien" href="danh-sach.php">Tìm thêm phòng →</a>
  </div>

  <?php if ($tbOk): ?>
    <div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div>
  <?php endif; ?>

  <?php if (!$ds): ?>
    <div class="hop">
      <p><strong>Bạn chưa lưu phòng trọ nào.</strong></p>
      <p class="chu-nho">Hãy xem chi tiết phòng trọ và bấm "Lưu vào yêu thích" để dễ so sánh sau này.</p>
      <div class="mt-2">
        <a class="nut nut--chinh" href="danh-sach.php">Khám phá phòng trọ ngay</a>
      </div>
    </div>
  <?php else: ?>
    <div class="luoi-phong">
      <?php foreach ($ds as $p): ?>
        <article class="the-phong">
          <div class="the-phong__khung-anh">
            <img class="the-phong__anh" src="<?= e($p->urlAnh()) ?>" alt="<?= e($p->tieuDe) ?>" loading="lazy" width="400" height="300">
            <div class="the-phong__nhan-tren">
              <span class="nhan nhan--toi"><?= e($p->tenDanhMuc) ?></span>
              <?php if ($p->soLuongTrong > 0): ?>
                <span class="nhan nhan--xanh">Còn <?= $p->soLuongTrong ?> phòng</span>
              <?php else: ?>
                <span class="nhan nhan--do">Hết phòng</span>
              <?php endif; ?>
            </div>
          </div>
          <div class="the-phong__noi-dung">
            <p class="the-phong__gia"><?= e(vnd($p->gia)) ?> <span>/tháng</span></p>
            <h2 class="the-phong__tieu-de">
              <a href="chi-tiet.php?id=<?= $p->id ?>"><?= e($p->tieuDe) ?></a>
            </h2>
            <p class="the-phong__dia-chi">📍 <?= e($p->diaChi) ?>, Q. <?= e($p->tenQuan) ?></p>
            <p class="chu-nho">🎓 <?= e($p->khoangCach) ?></p>
          </div>
          <div class="the-phong__chan">
            <form method="post" action="yeu-thich.php">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $p->id ?>">
              <button type="submit" class="nut nut--do nut--nho">Bỏ lưu</button>
            </form>
            <a class="nut nut--chinh nut--nho" href="chi-tiet.php?id=<?= $p->id ?>">Chi tiết</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
