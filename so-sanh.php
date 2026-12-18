<?php
/**
 * so-sanh.php — So sánh tối đa 3 phòng trọ cạnh nhau (chi phí thuê, cọc, điện/nước/wifi/rác/xe, tiện ích, đánh giá)
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;

$_SESSION['so_sanh'] ??= [];
if (!is_array($_SESSION['so_sanh'])) {
    $_SESSION['so_sanh'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hd = chuoi($_POST['hanh_dong'] ?? 'them');
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($hd === 'xoa_het') {
        $_SESSION['so_sanh'] = [];
        $_SESSION['flash'] = 'Đã xóa danh sách so sánh.';
    } elseif ($hd === 'xoa' && $id) {
        $_SESSION['so_sanh'] = array_values(array_filter($_SESSION['so_sanh'], fn($x) => (int) $x !== $id));
        $_SESSION['flash'] = 'Đã bỏ phòng khỏi bảng so sánh.';
    } elseif ($hd === 'them' && $id) {
        if (in_array($id, $_SESSION['so_sanh'], true)) {
            $_SESSION['flash'] = 'Phòng này đã có sẵn trong bảng so sánh.';
        } elseif (count($_SESSION['so_sanh']) >= 3) {
            $_SESSION['flash_loi'] = 'Chỉ so sánh tối đa 3 phòng cùng lúc. Hãy bỏ bớt 1 phòng trước.';
        } else {
            $_SESSION['so_sanh'][] = $id;
            $_SESSION['flash'] = 'Đã thêm phòng vào bảng so sánh (' . count($_SESSION['so_sanh']) . '/3).';
        }
    }

    $quayVeUrl = chuoi($_POST['quay_ve_url'] ?? '');
    $quayVe    = chuoi($_POST['quay_ve'] ?? '');
    if ($quayVeUrl !== '' && str_starts_with($quayVeUrl, '/') && !str_starts_with($quayVeUrl, '//') && !str_contains($quayVeUrl, '\\')) {
        header('Location: ' . $quayVeUrl);
    } elseif ($quayVe === 'chi-tiet' && $id) {
        header('Location: chi-tiet.php?id=' . $id);
    } elseif ($quayVe === 'danh-sach') {
        header('Location: danh-sach.php');
    } else {
        header('Location: so-sanh.php');
    }
    exit;
}

$kho = new KhoPhongTro(db());
$ids = array_values(array_unique(array_map('intval', $_SESSION['so_sanh'])));
$map = $kho->timNhieuId($ids, true);
$ds  = [];
foreach ($ids as $pid) {
    if (isset($map[$pid])) {
        $ds[] = $map[$pid];
    }
}

// Tính điểm đánh giá trung bình cho các phòng trong bảng so sánh
$diemMap = [];
if ($ds) {
    $in = implode(',', array_fill(0, count($ds), '?'));
    $st = db()->prepare("SELECT phong_tro_id, ROUND(AVG(so_sao), 1) AS tb, COUNT(*) AS dem FROM danh_gia WHERE phong_tro_id IN ($in) GROUP BY phong_tro_id");
    $st->execute(array_map(fn($p) => $p->id, $ds));
    foreach ($st->fetchAll() as $r) {
        $diemMap[(int) $r['phong_tro_id']] = $r;
    }
}

$giaThapNhat = $ds ? min(array_map(fn($p) => $p->gia, $ds)) : null;
$dtLonNhat   = $ds ? max(array_map(fn($p) => $p->dienTich, $ds)) : null;

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDe = 'So sánh phòng trọ';
$trang  = 'so-sanh';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h1>⚖️ So sánh phòng trọ (<?= count($ds) ?>/3)</h1>
      <p class="chu-nho">Đặt cạnh nhau 2–3 phòng để đối chiếu giá thuê, tiền cọc, chi phí phụ và tiện ích</p>
    </div>
    <div class="flex-hang">
      <a class="nut nut--vien" href="danh-sach.php">+ Chọn thêm phòng</a>
      <?php if ($ds): ?>
        <form method="post" action="so-sanh.php">
          <?= csrfField() ?>
          <input type="hidden" name="hanh_dong" value="xoa_het">
          <button type="submit" class="nut nut--do nut--nho">Xóa bảng so sánh</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($tbOk): ?><div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div><?php endif; ?>
  <?php if ($tbLoi): ?><div class="thong-bao thong-bao--loi"><?= e($tbLoi) ?></div><?php endif; ?>

  <?php if (!$ds): ?>
    <div class="hop">
      <p><strong>Bạn chưa chọn phòng nào để so sánh.</strong></p>
      <p class="chu-nho">Vào danh sách hoặc chi tiết phòng trọ rồi bấm nút "⚖️ So sánh" để thêm tối đa 3 phòng.</p>
      <div class="mt-2"><a class="nut nut--chinh" href="danh-sach.php">Tìm phòng để so sánh</a></div>
    </div>
  <?php else: ?>
    <div class="khung-bang">
      <table class="bang">
        <thead>
          <tr>
            <th>Tiêu chí so sánh</th>
            <?php foreach ($ds as $p): ?>
              <th>
                <img class="anh-thu-nho mb-1" src="<?= e($p->urlAnh()) ?>" alt="<?= e($p->tieuDe) ?>" style="width:140px;height:95px">
                <div><a href="chi-tiet.php?id=<?= $p->id ?>"><?= e($p->tieuDe) ?></a></div>
                <form method="post" action="so-sanh.php" class="mt-1">
                  <?= csrfField() ?>
                  <input type="hidden" name="hanh_dong" value="xoa">
                  <input type="hidden" name="id" value="<?= $p->id ?>">
                  <button type="submit" class="nut nut--do nut--nho">Bỏ khỏi bảng</button>
                </form>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>Xác thực tin đăng</strong></td>
            <?php foreach ($ds as $p): ?>
              <td><?= $p->daXacThuc ? '<span class="nhan nhan--xac-thuc">✓ Đã xác thực</span>' : '<span class="chu-nho">Chưa xác thực</span>' ?></td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Giá thuê / tháng</strong></td>
            <?php foreach ($ds as $p): ?>
              <td>
                <strong class="chu-xanh"><?= number_format($p->gia, 0, ',', '.') ?> đ</strong>
                <?php if (count($ds) > 1 && $p->gia === $giaThapNhat): ?>
                  <div><span class="nhan nhan--xanh">Giá tốt nhất</span></div>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Tiền cọc</strong></td>
            <?php foreach ($ds as $p): ?>
              <td><?= number_format($p->tienCoc, 0, ',', '.') ?> đ</td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Diện tích</strong></td>
            <?php foreach ($ds as $p): ?>
              <td>
                <?= e($p->dienTich) ?> m²
                <?php if (count($ds) > 1 && $p->dienTich === $dtLonNhat): ?>
                  <span class="nhan nhan--xanh">Rộng nhất</span>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Tình trạng phòng</strong></td>
            <?php foreach ($ds as $p): ?>
              <?php [$nhanTt, $lopTt] = $p->nhanTinhTrang(); ?>
              <td><span class="nhan <?= e($lopTt) ?>"><?= e($nhanTt) ?></span></td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Giá điện / nước</strong></td>
            <?php foreach ($ds as $p): ?>
              <td>Điện: <?= number_format($p->giaDien, 0, ',', '.') ?> đ/kWh<br>Nước: <?= number_format($p->giaNuoc, 0, ',', '.') ?> đ/người</td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Chi phí phụ (Wifi / Rác / Xe)</strong></td>
            <?php foreach ($ds as $p): ?>
              <td>
                Wifi: <?= $p->phiWifi > 0 ? number_format($p->phiWifi, 0, ',', '.') . ' đ' : 'Miễn phí' ?><br>
                Rác: <?= $p->phiRac > 0 ? number_format($p->phiRac, 0, ',', '.') . ' đ' : 'Miễn phí' ?><br>
                Gửi xe: <?= $p->phiGuiXe > 0 ? number_format($p->phiGuiXe, 0, ',', '.') . ' đ' : 'Miễn phí' ?>
              </td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Khu vực &amp; Khoảng cách</strong></td>
            <?php foreach ($ds as $p): ?>
              <td>Q. <?= e($p->tenQuan) ?><div class="chu-nho">🎓 <?= e($p->khoangCach) ?></div></td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Tiện ích</strong></td>
            <?php foreach ($ds as $p): ?>
              <td><?= e($p->tienIch ?: 'Đang cập nhật') ?></td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Đánh giá sinh viên</strong></td>
            <?php foreach ($ds as $p): ?>
              <td>
                <?php if (isset($diemMap[$p->id])): ?>
                  ⭐ <strong><?= e($diemMap[$p->id]['tb']) ?>/5</strong> (<?= (int) $diemMap[$p->id]['dem'] ?> lượt)
                <?php else: ?>
                  <span class="chu-nho">Chưa có đánh giá</span>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
          <tr>
            <td><strong>Hành động</strong></td>
            <?php foreach ($ds as $p): ?>
              <td><a class="nut nut--chinh nut--nho" href="chi-tiet.php?id=<?= $p->id ?>">Xem &amp; Đặt lịch →</a></td>
            <?php endforeach; ?>
          </tr>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
