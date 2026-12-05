<?php
/**
 * sua-phong.php — Chỉnh sửa thông tin phòng trọ theo ?id= (yeuCauQuyen('quan_tri'))
 */
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/kiem-tra.php';

$nd = yeuCauChucNang('quan_ly_phong');

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$st = db()->prepare('SELECT * FROM phong_tro WHERE id = ?');
$st->execute([$id ?: 0]);
$cu = $st->fetch();

if (!$cu) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

if ($nd['vai_tro'] === 'chu_tro' && (int) $cu['nguoi_dung_id'] !== (int) $nd['id']) {
    camTruyCap();
}

$dsDanhMuc = db()->query('SELECT id, ten FROM danh_muc ORDER BY id')->fetchAll();
$dsQuan    = db()->query('SELECT id, ten FROM quan_huyen ORDER BY id')->fetchAll();
$idDanhMuc = array_map('intval', array_column($dsDanhMuc, 'id'));
$idQuan    = array_map('intval', array_column($dsQuan, 'id'));

$loi = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$du, $loi] = kiemTraPhong($_POST, $idDanhMuc, $idQuan);
    if (!$loi) {
        $stUp = db()->prepare(
            'UPDATE phong_tro
             SET danh_muc_id = :danh_muc_id,
                 quan_huyen_id = :quan_huyen_id,
                 tieu_de = :tieu_de,
                 gia = :gia,
                 dien_tich = :dien_tich,
                 dia_chi = :dia_chi,
                 gia_dien = :gia_dien,
                 gia_nuoc = :gia_nuoc,
                 khoang_cach = :khoang_cach,
                 so_luong_trong = :so_luong_trong,
                 mo_ta = :mo_ta,
                 tien_ich = :tien_ich
             WHERE id = :id'
        );
        $stUp->execute($du + ['id' => $id]);
        $_SESSION['flash'] = "Đã cập nhật phòng trọ #$id.";
        header('Location: quan-tri.php');
        exit;
    }
}

$f = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $cu;

$tieuDe = "Sửa phòng #$id";
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <p class="mb-2"><a class="nut nut--vien nut--nho" href="quan-tri.php">← Quay lại Quản trị</a></p>
  <div class="hop doan-dai">
    <h1>Chỉnh sửa phòng trọ #<?= (int) $id ?></h1>
    <form method="post" action="sua-phong.php?id=<?= (int) $id ?>" class="mt-2">
      <?= csrfField() ?>

      <div class="nhom-o">
        <label for="tieu_de">Tiêu đề tin đăng *</label>
        <input class="o-nhap" type="text" id="tieu_de" name="tieu_de" value="<?= e($f['tieu_de'] ?? '') ?>" required>
        <?php if (isset($loi['tieu_de'])): ?><span class="loi-o"><?= e($loi['tieu_de']) ?></span><?php endif; ?>
      </div>

      <div class="luoi-2">
        <div class="nhom-o">
          <label for="danh_muc_id">Loại phòng *</label>
          <select class="o-nhap" id="danh_muc_id" name="danh_muc_id">
            <?php foreach ($dsDanhMuc as $dm): ?>
              <option value="<?= (int) $dm['id'] ?>" <?= (int) ($f['danh_muc_id'] ?? 0) === (int) $dm['id'] ? 'selected' : '' ?>>
                <?= e($dm['ten']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="nhom-o">
          <label for="quan_huyen_id">Quận tại Đà Nẵng *</label>
          <select class="o-nhap" id="quan_huyen_id" name="quan_huyen_id">
            <?php foreach ($dsQuan as $q): ?>
              <option value="<?= (int) $q['id'] ?>" <?= (int) ($f['quan_huyen_id'] ?? 0) === (int) $q['id'] ? 'selected' : '' ?>>
                <?= e($q['ten']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="luoi-3">
        <div class="nhom-o">
          <label for="gia">Giá thuê (VNĐ) *</label>
          <input class="o-nhap" type="number" id="gia" name="gia" value="<?= e($f['gia'] ?? '') ?>" required>
          <?php if (isset($loi['gia'])): ?><span class="loi-o"><?= e($loi['gia']) ?></span><?php endif; ?>
        </div>
        <div class="nhom-o">
          <label for="dien_tich">Diện tích (m²) *</label>
          <input class="o-nhap" type="number" step="0.5" id="dien_tich" name="dien_tich" value="<?= e($f['dien_tich'] ?? '') ?>" required>
          <?php if (isset($loi['dien_tich'])): ?><span class="loi-o"><?= e($loi['dien_tich']) ?></span><?php endif; ?>
        </div>
        <div class="nhom-o">
          <label for="so_luong_trong">Số phòng trống *</label>
          <input class="o-nhap" type="number" id="so_luong_trong" name="so_luong_trong" value="<?= e($f['so_luong_trong'] ?? 0) ?>" required>
        </div>
      </div>

      <div class="nhom-o">
        <label for="dia_chi">Địa chỉ chi tiết *</label>
        <input class="o-nhap" type="text" id="dia_chi" name="dia_chi" value="<?= e($f['dia_chi'] ?? '') ?>" required>
        <?php if (isset($loi['dia_chi'])): ?><span class="loi-o"><?= e($loi['dia_chi']) ?></span><?php endif; ?>
      </div>

      <div class="luoi-2">
        <div class="nhom-o">
          <label for="gia_dien">Giá điện (đ/kWh)</label>
          <input class="o-nhap" type="number" id="gia_dien" name="gia_dien" value="<?= e($f['gia_dien'] ?? 3500) ?>">
        </div>
        <div class="nhom-o">
          <label for="gia_nuoc">Giá nước (đ/người/tháng)</label>
          <input class="o-nhap" type="number" id="gia_nuoc" name="gia_nuoc" value="<?= e($f['gia_nuoc'] ?? 50000) ?>">
        </div>
      </div>

      <div class="nhom-o">
        <label for="khoang_cach">Khoảng cách tới trường ĐH</label>
        <input class="o-nhap" type="text" id="khoang_cach" name="khoang_cach" value="<?= e($f['khoang_cach'] ?? '') ?>">
      </div>

      <div class="nhom-o">
        <label for="tien_ich">Tiện ích</label>
        <input class="o-nhap" type="text" id="tien_ich" name="tien_ich" value="<?= e($f['tien_ich'] ?? '') ?>">
      </div>

      <div class="nhom-o">
        <label for="mo_ta">Mô tả chi tiết</label>
        <textarea class="o-nhap" id="mo_ta" name="mo_ta" rows="3"><?= e($f['mo_ta'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="nut nut--chinh">Lưu thay đổi</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
