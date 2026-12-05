<?php
/**
 * quan-tri.php — Trang quản trị hệ thống (yeuCauQuyen('quan_tri')): quản lý phòng trọ phân trang & liên hệ
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;
use App\Data\KhoLienHe;

$nd = yeuCauChucNang('quan_ly_phong');
$laAdmin = $nd['vai_tro'] === 'quan_tri';

$kho = new KhoPhongTro(db());
$loc = $laAdmin ? [] : ['nguoi_dung_id' => $nd['id']];
$moiTrang = 10;
$tong     = $kho->dem($loc);
$soTrang  = max(1, (int) ceil($tong / $moiTrang));
$hienTai  = filter_var($_GET['trang'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'default' => 1],
]);
$hienTai  = min($hienTai, $soTrang);
$dsPhong  = $kho->trang($loc, 'moi', $moiTrang, ($hienTai - 1) * $moiTrang);

$dsLienHe = [];
if (coQuyen('xem_lien_he', $nd)) {
    $khoLienHe = new KhoLienHe(db());
    $dsLienHe  = $khoLienHe->tatCa();
}

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDe = 'Quản trị hệ thống';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h1><?= $laAdmin ? 'Bảng Quản Trị Phòng Trọ (Admin)' : 'Kênh Quản Lý Phòng Trọ của Chủ Trọ' ?></h1>
      <p class="chu-nho">
        <?= $laAdmin ? 'Quản trị viên' : 'Chủ trọ' ?>: <strong><?= e($nd['ho_ten']) ?></strong> • Tổng số phòng đang quản lý: <strong><?= $tong ?></strong>
      </p>
    </div>
    <div class="flex-hang">
      <a class="nut nut--chinh" href="them-phong.php">+ Thêm phòng trọ mới</a>
      <a class="nut nut--vien" href="lich-hen.php"><?= $laAdmin ? '📋 Xem tất cả lịch hẹn' : '📋 Lịch hẹn khách đặt' ?></a>
    </div>
  </div>

  <?php if ($tbOk): ?>
    <div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div>
  <?php endif; ?>
  <?php if ($tbLoi): ?>
    <div class="thong-bao thong-bao--loi"><?= e($tbLoi) ?></div>
  <?php endif; ?>

  <h2 class="mt-2">Danh sách phòng trọ (Trang <?= $hienTai ?>/<?= $soTrang ?>)</h2>
  <div class="khung-bang mt-1">
    <table class="bang">
      <thead>
        <tr>
          <th>ID</th>
          <th>Ảnh</th>
          <th>Tiêu đề &amp; Địa chỉ</th>
          <th>Giá thuê</th>
          <th>Còn trống</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($dsPhong as $p): ?>
          <tr>
            <td>#<?= $p->id ?></td>
            <td><img class="anh-thu-nho" src="<?= e($p->urlAnh()) ?>" alt="<?= e($p->tieuDe) ?>"></td>
            <td>
              <a href="chi-tiet.php?id=<?= $p->id ?>"><strong><?= e($p->tieuDe) ?></strong></a>
              <div class="chu-nho"><?= e($p->diaChi) ?>, Q. <?= e($p->tenQuan) ?> (<?= e($p->tenDanhMuc) ?>)</div>
            </td>
            <td><strong><?= number_format($p->gia, 0, ',', '.') ?> đ</strong></td>
            <td><?= $p->soLuongTrong ?></td>
            <td>
              <div class="flex-hang">
                <a class="nut nut--vien nut--nho" href="sua-phong.php?id=<?= $p->id ?>">Sửa</a>
                <form method="post" action="xoa-phong.php" class="form-xoa-phong">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= $p->id ?>">
                  <button type="submit" class="nut nut--do nut--nho">Xóa</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($soTrang > 1): ?>
    <nav class="phan-trang" aria-label="Phân trang quản trị">
      <?php for ($i = 1; $i <= $soTrang; $i++): ?>
        <?php if ($i === $hienTai): ?>
          <span class="hien-tai"><?= $i ?></span>
        <?php else: ?>
          <a href="?trang=<?= $i ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>

  <?php if (coQuyen('xem_lien_he', $nd)): ?>
  <h2 class="mt-3">Liên hệ đã nhận (mới nhất trước)</h2>
  <div class="khung-bang mt-1">
    <table class="bang">
      <thead>
        <tr>
          <th>Thời gian</th>
          <th>Người gửi</th>
          <th>Email / SĐT</th>
          <th>Nội dung</th>
          <th>Ảnh đính kèm</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$dsLienHe): ?>
          <tr><td colspan="5">Chưa có liên hệ nào.</td></tr>
        <?php else: ?>
          <?php foreach ($dsLienHe as $lh): ?>
            <tr>
              <td><?= e($lh['ngay_tao']) ?></td>
              <td><strong><?= e($lh['ho_ten']) ?></strong></td>
              <td><?= e($lh['email']) ?><br><?= e($lh['sdt']) ?></td>
              <td><?= nl2br(e($lh['noi_dung'])) ?></td>
              <td>
                <?php if (!empty($lh['anh'])): ?>
                  <a href="uploads/<?= e($lh['anh']) ?>" target="_blank" rel="noopener">
                    <img class="anh-thu-nho" src="uploads/<?= e($lh['anh']) ?>" alt="Ảnh đính kèm của <?= e($lh['ho_ten']) ?>">
                  </a>
                <?php else: ?>
                  <span class="chu-nho">Không có</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
