<?php
/**
 * danh-sach.php — Tìm kiếm, lọc đa tiêu chí, sắp xếp và phân trang phòng trọ
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;

$kho = new KhoPhongTro(db());
$duong = ['options' => ['min_range' => 1]];

$giaTu  = filter_var($_GET['giaTu'] ?? '', FILTER_VALIDATE_INT, $duong);
$giaDen = filter_var($_GET['giaDen'] ?? ($_GET['gia'] ?? ''), FILTER_VALIDATE_INT, $duong);
if ($giaTu !== false && $giaDen !== false && $giaTu > $giaDen) {
    [$giaTu, $giaDen] = [$giaDen, $giaTu];
}

$tiRaw = $_GET['ti'] ?? [];
$tiChon = is_array($tiRaw)
    ? array_values(array_filter(array_map(fn($x) => trim(chuoi($x)), $tiRaw), fn($x) => $x !== ''))
    : (trim(chuoi($tiRaw)) !== '' ? [trim(chuoi($tiRaw))] : []);

$loc = [
    'q'      => trim(chuoi($_GET['q'] ?? '')),
    'dm'     => filter_var($_GET['dm'] ?? '', FILTER_VALIDATE_INT, $duong),
    'qh'     => filter_var($_GET['qh'] ?? '', FILTER_VALIDATE_INT, $duong),
    'truong' => filter_var($_GET['truong'] ?? '', FILTER_VALIDATE_INT, $duong),
    'giaTu'  => $giaTu,
    'giaDen' => $giaDen,
    'dtTu'   => filter_var($_GET['dtTu'] ?? '', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 5]]),
    'ti'     => $tiChon,
];

$sx = chuoi($_GET['sx'] ?? 'moi');
$kieuSx = [
    'moi'      => 'Mới nhất',
    'xem-nhieu'=> 'Xem nhiều nhất',
    'gia-tang' => 'Giá tăng dần',
    'gia-giam' => 'Giá giảm dần',
    'ten'      => 'Tên A–Z',
];
if (!array_key_exists($sx, $kieuSx)) {
    $sx = 'moi';
}

$moiTrang = 9;
$tong     = $kho->dem($loc);
$soTrang  = max(1, (int) ceil($tong / $moiTrang));
$hienTai  = filter_var($_GET['trang'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'default' => 1],
]);
$hienTai  = min($hienTai, $soTrang);

$ds = $kho->trang($loc, $sx, $moiTrang, ($hienTai - 1) * $moiTrang);

$dsDanhMuc = db()->query('SELECT id, ten FROM danh_muc ORDER BY id')->fetchAll();
$dsQuan    = db()->query('SELECT id, ten FROM quan_huyen ORDER BY id')->fetchAll();
$dsTruong  = db()->query('SELECT id, ten FROM truong_dh ORDER BY id')->fetchAll();
$dsTienIch = db()->query('SELECT ten FROM tien_ich ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

function lienKetTrang(int $so): string
{
    $params = [];
    foreach (['q', 'dm', 'qh', 'truong', 'giaTu', 'giaDen', 'dtTu', 'sx'] as $k) {
        if (isset($_GET[$k]) && is_string($_GET[$k]) && $_GET[$k] !== '') {
            $params[$k] = $_GET[$k];
        }
    }
    if (!empty($_GET['ti']) && is_array($_GET['ti'])) {
        $params['ti'] = array_values(array_filter($_GET['ti'], 'is_string'));
    }
    $params['trang'] = $so;
    return '?' . http_build_query($params);
}

$tieuDe  = 'Danh sách phòng trọ';
$trang   = 'danh-sach';
$jsTrang = ['js/tim-kiem.js'];
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h1>Tìm phòng trọ sinh viên tại Đà Nẵng</h1>
      <p class="chu-nho" id="thong-tin-ket-qua" aria-live="polite">
        Tìm thấy <strong><?= $tong ?></strong> phòng trọ phù hợp (Trang <?= $hienTai ?>/<?= $soTrang ?>)
      </p>
    </div>
  </div>

  <!-- Bộ lọc GET chia sẻ được URL -->
  <form class="hop mb-2" method="get" action="danh-sach.php" id="form-loc-phong">
    <div class="luoi-3">
      <div class="nhom-o">
        <label for="o-tim-kiem">Từ khóa (tên phòng, tên đường, quận)</label>
        <input class="o-nhap" type="search" id="o-tim-kiem" name="q" value="<?= e($loc['q']) ?>" placeholder="VD: Tôn Đức Thắng, Hòa Khánh...">
      </div>

      <div class="nhom-o">
        <label for="o-danh-muc">Loại phòng</label>
        <select class="o-nhap" id="o-danh-muc" name="dm">
          <option value="">Tất cả loại phòng</option>
          <?php foreach ($dsDanhMuc as $dm): ?>
            <option value="<?= (int) $dm['id'] ?>" <?= (int) $loc['dm'] === (int) $dm['id'] ? 'selected' : '' ?>>
              <?= e($dm['ten']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="nhom-o">
        <label for="o-quan">Quận / Khu vực</label>
        <select class="o-nhap" id="o-quan" name="qh">
          <option value="">Tất cả quận</option>
          <?php foreach ($dsQuan as $q): ?>
            <option value="<?= (int) $q['id'] ?>" <?= (int) $loc['qh'] === (int) $q['id'] ? 'selected' : '' ?>>
              <?= e($q['ten']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="nhom-o">
        <label for="o-truong">Gần trường ĐH</label>
        <select class="o-nhap" id="o-truong" name="truong">
          <option value="">Tất cả trường ĐH</option>
          <?php foreach ($dsTruong as $tr): ?>
            <option value="<?= (int) $tr['id'] ?>" <?= (int) $loc['truong'] === (int) $tr['id'] ? 'selected' : '' ?>>
              <?= e($tr['ten']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="nhom-o">
        <label for="o-gia-tu">Giá từ (VNĐ/tháng)</label>
        <select class="o-nhap" id="o-gia-tu" name="giaTu">
          <option value="">Không giới hạn</option>
          <?php foreach ([800000 => 'Từ 800.000 đ', 1000000 => 'Từ 1 triệu', 1500000 => 'Từ 1.5 triệu', 2000000 => 'Từ 2 triệu', 2500000 => 'Từ 2.5 triệu'] as $muc => $nhan): ?>
            <option value="<?= $muc ?>" <?= (int) $loc['giaTu'] === $muc ? 'selected' : '' ?>>
              <?= e($nhan) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="nhom-o">
        <label for="o-gia-den">Giá đến (VNĐ/tháng)</label>
        <select class="o-nhap" id="o-gia-den" name="giaDen">
          <option value="">Tất cả mức giá</option>
          <?php foreach ([1500000 => 'Dưới 1.5 triệu', 2000000 => 'Dưới 2 triệu', 2500000 => 'Dưới 2.5 triệu', 3000000 => 'Dưới 3 triệu', 4000000 => 'Dưới 4 triệu'] as $muc => $nhan): ?>
            <option value="<?= $muc ?>" <?= (int) $loc['giaDen'] === $muc ? 'selected' : '' ?>>
              <?= e($nhan) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="nhom-o">
        <label for="o-dien-tich">Diện tích tối thiểu</label>
        <select class="o-nhap" id="o-dien-tich" name="dtTu">
          <option value="">Tất cả diện tích</option>
          <?php foreach ([15 => 'Từ 15 m²', 20 => 'Từ 20 m²', 25 => 'Từ 25 m²', 30 => 'Từ 30 m²'] as $dt => $nhan): ?>
            <option value="<?= $dt ?>" <?= (float) $loc['dtTu'] === (float) $dt ? 'selected' : '' ?>>
              <?= e($nhan) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="nhom-o">
        <label for="o-sap-xep">Sắp xếp theo</label>
        <select class="o-nhap" id="o-sap-xep" name="sx">
          <?php foreach ($kieuSx as $ma => $nhan): ?>
            <option value="<?= e($ma) ?>" <?= $sx === $ma ? 'selected' : '' ?>>
              <?= e($nhan) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="nhom-o">
        <label>&nbsp;</label>
        <div class="flex-hang">
          <button type="submit" class="nut nut--chinh">Lọc kết quả</button>
          <a href="danh-sach.php" class="nut nut--vien">Đặt lại</a>
        </div>
      </div>
    </div>

    <?php if ($dsTienIch): ?>
      <div class="nhom-o mb-0 mt-1">
        <label>Tiện ích mong muốn</label>
        <div class="flex-hang">
          <?php foreach ($dsTienIch as $ti): ?>
            <label class="chu-nho flex-hang" style="gap:0.3rem;font-weight:600;cursor:pointer">
              <input type="checkbox" name="ti[]" value="<?= e($ti) ?>" <?= in_array($ti, $tiChon, true) ? 'checked' : '' ?>>
              <?= e($ti) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </form>

  <!-- Kết quả danh sách phòng -->
  <div id="khung-danh-sach" class="luoi-phong">
    <?php if (!$ds): ?>
      <div class="hop">
        <p><strong>Không tìm thấy phòng trọ nào khớp với bộ lọc của bạn.</strong></p>
        <p class="chu-nho">Hãy thử xóa bớt điều kiện lọc hoặc bấm "Đặt lại".</p>
      </div>
    <?php else: ?>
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
            <span>📐 <?= e($p->dienTich) ?> m² • 👁️ <?= $p->luotXem ?></span>
            <a class="nut nut--chinh nut--nho" href="chi-tiet.php?id=<?= $p->id ?>">Xem chi tiết</a>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Phân trang -->
  <?php if ($soTrang > 1): ?>
    <nav class="phan-trang" id="khung-phan-trang" aria-label="Phân trang danh sách phòng">
      <?php if ($hienTai > 1): ?>
        <a href="<?= e(lienKetTrang($hienTai - 1)) ?>">« Trước</a>
      <?php endif; ?>
      <?php for ($i = 1; $i <= $soTrang; $i++): ?>
        <?php if ($i === $hienTai): ?>
          <span class="hien-tai" aria-current="page"><?= $i ?></span>
        <?php else: ?>
          <a href="<?= e(lienKetTrang($i)) ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
      <?php if ($hienTai < $soTrang): ?>
        <a href="<?= e(lienKetTrang($hienTai + 1)) ?>">Sau »</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
