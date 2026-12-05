<?php
/**
 * them-phong.php — Thêm phòng trọ mới (yeuCauQuyen('quan_tri'), dùng chung kiemTraPhong)
 */
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/kiem-tra.php';

$nd = yeuCauChucNang('quan_ly_phong');

$dsDanhMuc = db()->query('SELECT id, ten FROM danh_muc ORDER BY id')->fetchAll();
$dsQuan    = db()->query('SELECT id, ten FROM quan_huyen ORDER BY id')->fetchAll();
$idDanhMuc = array_map('intval', array_column($dsDanhMuc, 'id'));
$idQuan    = array_map('intval', array_column($dsQuan, 'id'));

$loi = [];
$f = [
    'tieu_de'        => '',
    'gia'            => 2000000,
    'dien_tich'      => 22,
    'dia_chi'        => '',
    'danh_muc_id'    => $idDanhMuc[0] ?? 1,
    'quan_huyen_id'  => $idQuan[0] ?? 1,
    'gia_dien'       => 3500,
    'gia_nuoc'       => 50000,
    'so_luong_trong' => 2,
    'khoang_cach'    => '300m đến ĐH Sư Phạm',
    'tien_ich'       => 'WC riêng, Có gác lửng, Wifi miễn phí',
    'mo_ta'          => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$du, $loi] = kiemTraPhong($_POST, $idDanhMuc, $idQuan);
    $f = $_POST;

    $tenAnh = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80';
    if (isset($_FILES['anh']) && $_FILES['anh']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['anh'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
            $loi['anh'] = 'Ảnh tải lên không hợp lệ hoặc vượt quá 2 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            $map   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($map[$mime])) {
                $loi['anh'] = 'Chỉ nhận ảnh JPG, PNG, WebP.';
            } elseif (!$loi) {
                $tenAnh = bin2hex(random_bytes(16)) . '.' . $map[$mime];
                move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $tenAnh);
            }
        }
    }

    if (!$loi) {
        $st = db()->prepare(
            'INSERT INTO phong_tro
             (danh_muc_id, quan_huyen_id, nguoi_dung_id, tieu_de, gia, dien_tich, dia_chi,
              gia_dien, gia_nuoc, khoang_cach, so_luong_trong, anh, mo_ta, tien_ich)
             VALUES
             (:danh_muc_id, :quan_huyen_id, :nguoi_dung_id, :tieu_de, :gia, :dien_tich, :dia_chi,
              :gia_dien, :gia_nuoc, :khoang_cach, :so_luong_trong, :anh, :mo_ta, :tien_ich)'
        );
        $st->execute($du + [
            'nguoi_dung_id' => $nd['id'],
            'anh'           => $tenAnh,
        ]);
        $newId = (int) db()->lastInsertId();
        $_SESSION['flash'] = "Đã thêm phòng trọ mới #$newId thành công!";
        header('Location: quan-tri.php');
        exit;
    }
}

$tieuDe = 'Thêm phòng trọ mới';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <p class="mb-2"><a class="nut nut--vien nut--nho" href="quan-tri.php">← Quay lại Quản trị</a></p>
  <div class="hop doan-dai">
    <h1>Thêm phòng trọ mới</h1>
    <form method="post" action="them-phong.php" enctype="multipart/form-data" class="mt-2">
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
          <?php if (isset($loi['danh_muc_id'])): ?><span class="loi-o"><?= e($loi['danh_muc_id']) ?></span><?php endif; ?>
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
          <?php if (isset($loi['quan_huyen_id'])): ?><span class="loi-o"><?= e($loi['quan_huyen_id']) ?></span><?php endif; ?>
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
          <input class="o-nhap" type="number" id="so_luong_trong" name="so_luong_trong" value="<?= e($f['so_luong_trong'] ?? 1) ?>" required>
          <?php if (isset($loi['so_luong_trong'])): ?><span class="loi-o"><?= e($loi['so_luong_trong']) ?></span><?php endif; ?>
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
        <label for="anh">Ảnh phòng trọ (JPG/PNG/WebP, ≤ 2 MB)</label>
        <input class="o-nhap" type="file" id="anh" name="anh" accept="image/jpeg,image/png,image/webp">
        <?php if (isset($loi['anh'])): ?><span class="loi-o"><?= e($loi['anh']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="mo_ta">Mô tả chi tiết</label>
        <textarea class="o-nhap" id="mo_ta" name="mo_ta" rows="3"><?= e($f['mo_ta'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="nut nut--chinh">Lưu phòng mới</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
