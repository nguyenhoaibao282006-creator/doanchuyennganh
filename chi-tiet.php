<?php
/**
 * chi-tiet.php — Chi tiết phòng trọ (?id=): gallery nhiều ảnh, đếm lượt xem,
 * yêu thích (CSDL), đặt lịch hẹn, và đánh giá / bình luận của sinh viên.
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;
use App\Models\PhongTro;

$kho = new KhoPhongTro(db());
$id  = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$p   = $id ? $kho->timTheoId($id, false) : null;

$nd = nguoiDung();
$duocXemChuaDuyet = $nd !== null && (
    $nd['vai_tro'] === 'quan_tri'
    || ($nd['vai_tro'] === 'chu_tro' && $p !== null && $p->nguoiDungId === (int) $nd['id'])
);

if ($p === null || ($p->trangThai !== 'da_duyet' && !$duocXemChuaDuyet)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Xử lý gửi đánh giá / bình luận
$loiDg = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && chuoi($_POST['hanh_dong'] ?? '') === 'danh_gia') {
    if ($nd === null) {
        $_SESSION['sau_dang_nhap'] = '/chi-tiet.php?id=' . $p->id;
        $_SESSION['flash_loi'] = 'Vui lòng đăng nhập tài khoản sinh viên để gửi đánh giá.';
        header('Location: dang-nhap.php');
        exit;
    }
    $ndDg = yeuCauChucNang('danh_gia');
    if ($p->trangThai !== 'da_duyet') {
        camTruyCap();
    }

    $soSao   = filter_var($_POST['so_sao'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    $noiDung = trim(chuoi($_POST['noi_dung'] ?? ''));

    if ($soSao === false) {
        $loiDg['so_sao'] = 'Vui lòng chọn số sao từ 1 đến 5.';
    }
    if (mb_strlen($noiDung) < 5 || mb_strlen($noiDung) > 1000) {
        $loiDg['noi_dung'] = 'Nội dung đánh giá dài từ 5 – 1000 ký tự.';
    }

    if (!$loiDg) {
        db()->prepare('INSERT INTO danh_gia (phong_tro_id, nguoi_dung_id, so_sao, noi_dung) VALUES (?, ?, ?, ?)')
            ->execute([$p->id, $ndDg['id'], $soSao, $noiDung]);
        $_SESSION['flash'] = 'Cảm ơn bạn đã gửi đánh giá phòng trọ!';
        header('Location: chi-tiet.php?id=' . $p->id . '#danh-gia');
        exit;
    }
}

// Tăng lượt xem cho tin đã duyệt (mỗi phiên 1 lần/phòng)
if ($p->trangThai === 'da_duyet') {
    $_SESSION['da_dem_xem'] ??= [];
    if (empty($_SESSION['da_dem_xem'][$p->id])) {
        db()->prepare('UPDATE phong_tro SET luot_xem = luot_xem + 1 WHERE id = ?')->execute([$p->id]);
        $_SESSION['da_dem_xem'][$p->id] = true;
    }
}

// Cookie "Đã xem gần đây"
if ($p->trangThai === 'da_duyet') {
    $cu  = array_map('intval', explode(',', chuoi($_COOKIE['da_xem'] ?? '')));
    $moi = array_values(array_unique([$p->id, ...array_filter($cu, fn($x) => $x > 0)]));
    setcookie('da_xem', implode(',', array_slice($moi, 0, 4)), [
        'expires'  => time() + 30 * 24 * 3600,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Ảnh gallery (ảnh chính + ảnh phụ)
$stAnh = db()->prepare('SELECT duong_dan FROM anh_phong WHERE phong_tro_id = ? ORDER BY id');
$stAnh->execute([$p->id]);
$dsAnhPhu = $stAnh->fetchAll(PDO::FETCH_COLUMN);
$tatCaAnh = array_values(array_unique([
    $p->urlAnh(),
    ...array_map(fn($a) => PhongTro::chuanHoaAnh($a), $dsAnhPhu),
]));

// Kiểm tra đã lưu yêu thích chưa
$daYeuThich = false;
if ($nd !== null && coQuyen('yeu_thich', $nd)) {
    $stYt = db()->prepare('SELECT 1 FROM yeu_thich WHERE nguoi_dung_id = ? AND phong_tro_id = ?');
    $stYt->execute([$nd['id'], $p->id]);
    $daYeuThich = (bool) $stYt->fetchColumn();
}

// Danh sách đánh giá
$stDg = db()->prepare(
    'SELECT dg.*, nd.ho_ten
     FROM danh_gia dg
     JOIN nguoi_dung nd ON nd.id = dg.nguoi_dung_id
     WHERE dg.phong_tro_id = ?
     ORDER BY dg.id DESC'
);
$stDg->execute([$p->id]);
$dsDanhGia = $stDg->fetchAll();
$diemTb = $dsDanhGia
    ? round(array_sum(array_column($dsDanhGia, 'so_sao')) / count($dsDanhGia), 1)
    : null;

$cungLoai  = $kho->cungDanhMuc($p->danhMucId, $p->id, 3);
$choDatHen = duocDungDanhSachHen($nd);

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDe  = $p->tieuDe;
$trang   = 'danh-sach';
$jsTrang = ['js/dat-lich.js'];
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <p class="mb-2">
    <a class="nut nut--vien nut--nho" href="danh-sach.php">← Quay lại danh sách phòng</a>
  </p>

  <?php if ($tbOk): ?>
    <div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div>
  <?php endif; ?>
  <?php if ($tbLoi): ?>
    <div class="thong-bao thong-bao--loi"><?= e($tbLoi) ?></div>
  <?php endif; ?>

  <?php if ($p->trangThai !== 'da_duyet'): ?>
    <div class="thong-bao thong-bao--loi">
      Tin đăng này đang ở trạng thái:
      <strong><?= $p->trangThai === 'cho_duyet' ? 'Chờ quản trị viên duyệt' : 'Đã bị từ chối' ?></strong>.
      <?= $p->lyDoTuChoi ? ' Lý do: ' . e($p->lyDoTuChoi) : '' ?>
    </div>
  <?php endif; ?>

  <div class="luoi-2">
    <article class="hop">
      <img class="the-phong__anh" id="anh-chinh-phong" src="<?= e($tatCaAnh[0]) ?>" alt="<?= e($p->tieuDe) ?>" width="800" height="500">

      <?php if (count($tatCaAnh) > 1): ?>
        <div class="flex-hang mt-1" id="bo-suu-tap-anh">
          <?php foreach ($tatCaAnh as $idx => $url): ?>
            <button type="button" class="nut nut--vien nut--nho nut-chon-anh" data-src="<?= e($url) ?>" style="padding:0.2rem">
              <img class="anh-thu-nho" src="<?= e($url) ?>" alt="Ảnh <?= $idx + 1 ?>">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="flex-hang mt-2">
        <span class="nhan nhan--toi"><?= e($p->tenDanhMuc) ?></span>
        <span class="nhan nhan--xanh">Quận <?= e($p->tenQuan) ?></span>
        <?php if ($p->soLuongTrong > 0): ?>
          <span class="nhan nhan--xanh">Còn <?= $p->soLuongTrong ?> phòng trống</span>
        <?php else: ?>
          <span class="nhan nhan--do">Đã hết phòng</span>
        <?php endif; ?>
        <span class="chu-nho">👁️ <?= $p->luotXem ?> lượt xem</span>
        <?php if ($diemTb !== null): ?>
          <span class="nhan nhan--cam">⭐ <?= $diemTb ?>/5 (<?= count($dsDanhGia) ?> đánh giá)</span>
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
      <?php
      $sdtLienHe = preg_replace('/\D+/', '', $p->sdtChuTro) ?: '0799860146';
      ?>
      <p class="chu-nho">Điện thoại: <strong><?= e($sdtLienHe) ?></strong></p>
      <div class="flex-hang mt-1">
        <a class="nut nut--chinh nut--nho" href="tel:<?= e($sdtLienHe) ?>">📞 Gọi chủ trọ</a>
        <a class="nut nut--cam nut--nho" href="https://zalo.me/0901150871" target="_blank" rel="noopener noreferrer">💬 Nhắn Zalo</a>
      </div>

      <hr class="mt-2 mb-2">

      <?php if ($p->trangThai !== 'da_duyet'): ?>
        <div class="thong-bao thong-bao--loi">Phòng chưa được duyệt công khai nên tạm chưa thể đặt lịch hẹn.</div>
      <?php elseif ($p->soLuongTrong > 0 && !$choDatHen): ?>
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

      <?php if ($p->trangThai === 'da_duyet' && ($nd === null || coQuyen('yeu_thich', $nd))): ?>
        <form method="post" action="yeu-thich.php" class="mt-2">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= $p->id ?>">
          <input type="hidden" name="quay_ve" value="chi-tiet">
          <button type="submit" class="nut nut--vien">
            <?= $daYeuThich ? '💖 Đã lưu yêu thích (Bấm để bỏ)' : '❤️ Lưu vào yêu thích' ?>
          </button>
        </form>
      <?php endif; ?>
    </aside>
  </div>

  <!-- Đánh giá & Bình luận -->
  <?php if ($p->trangThai === 'da_duyet'): ?>
    <div class="hop mt-3" id="danh-gia">
      <h2>Đánh giá &amp; Bình luận từ sinh viên (<?= count($dsDanhGia) ?>)</h2>

      <?php if ($nd !== null && coQuyen('danh_gia', $nd)): ?>
        <form method="post" action="chi-tiet.php?id=<?= $p->id ?>#danh-gia" class="mt-2">
          <?= csrfField() ?>
          <input type="hidden" name="hanh_dong" value="danh_gia">
          <div class="luoi-2">
            <div class="nhom-o">
              <label for="so_sao">Mức độ hài lòng *</label>
              <select class="o-nhap" id="so_sao" name="so_sao">
                <option value="5">⭐⭐⭐⭐⭐ (5/5 - Rất tốt)</option>
                <option value="4">⭐⭐⭐⭐ (4/5 - Tốt)</option>
                <option value="3">⭐⭐⭐ (3/5 - Bình thường)</option>
                <option value="2">⭐⭐ (2/5 - Chưa ổn)</option>
                <option value="1">⭐ (1/5 - Kém)</option>
              </select>
              <?php if (isset($loiDg['so_sao'])): ?><span class="loi-o"><?= e($loiDg['so_sao']) ?></span><?php endif; ?>
            </div>
            <div class="nhom-o">
              <label for="noi_dung_dg">Nhận xét của bạn *</label>
              <textarea class="o-nhap" id="noi_dung_dg" name="noi_dung" rows="2" placeholder="Chia sẻ trải nghiệm thực tế về phòng trọ, chủ trọ, an ninh..." required><?= e($_POST['noi_dung'] ?? '') ?></textarea>
              <?php if (isset($loiDg['noi_dung'])): ?><span class="loi-o"><?= e($loiDg['noi_dung']) ?></span><?php endif; ?>
            </div>
          </div>
          <button type="submit" class="nut nut--chinh nut--nho">Gửi đánh giá</button>
        </form>
      <?php elseif ($nd === null): ?>
        <p class="chu-nho mt-1">Bạn cần <a class="chu-xanh" href="dang-nhap.php"><strong>đăng nhập tài khoản sinh viên</strong></a> để viết đánh giá.</p>
      <?php endif; ?>

      <div class="mt-2">
        <?php if (!$dsDanhGia): ?>
          <p class="chu-nho">Chưa có đánh giá nào cho phòng này. Hãy là người đầu tiên chia sẻ nhận xét!</p>
        <?php else: ?>
          <?php foreach ($dsDanhGia as $dg): ?>
            <div class="hop mb-2">
              <div class="flex-hang">
                <strong><?= e($dg['ho_ten']) ?></strong>
                <span class="nhan nhan--cam"><?= str_repeat('⭐', (int) $dg['so_sao']) ?></span>
                <span class="chu-nho"><?= e($dg['ngay_tao']) ?></span>
              </div>
              <p class="mt-1 mb-0"><?= nl2br(e($dg['noi_dung'])) ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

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
