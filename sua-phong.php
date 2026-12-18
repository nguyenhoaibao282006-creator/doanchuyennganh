<?php
/**
 * sua-phong.php — Chỉnh sửa phòng trọ theo ?id= (hỗ trợ thêm/xóa ảnh, tiện ích, trường ĐH)
 */
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/kiem-tra.php';

use App\Models\PhongTro;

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
$dsTruong  = db()->query('SELECT id, ten FROM truong_dh ORDER BY id')->fetchAll();
$dsTienIch = db()->query('SELECT ten FROM tien_ich ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

$idDanhMuc = array_map('intval', array_column($dsDanhMuc, 'id'));
$idQuan    = array_map('intval', array_column($dsQuan, 'id'));
$idTruong  = array_map('intval', array_column($dsTruong, 'id'));

$stAnhCu = db()->prepare('SELECT id, duong_dan FROM anh_phong WHERE phong_tro_id = ? ORDER BY id');
$stAnhCu->execute([$id]);
$dsAnhPhu = $stAnhCu->fetchAll();

$stTrCu = db()->prepare('SELECT truong_dh_id FROM phong_truong WHERE phong_tro_id = ?');
$stTrCu->execute([$id]);
$trChonCu = array_map('intval', $stTrCu->fetchAll(PDO::FETCH_COLUMN));

$loi = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$du, $loi] = kiemTraPhong($_POST, $idDanhMuc, $idQuan);
    $truongChon = array_values(array_intersect(
        array_map('intval', (array) ($_POST['truong_dh'] ?? [])),
        $idTruong
    ));

    $anhMoi = [];
    if (!$loi) {
        [$anhMoi, $loiAnh] = luuNhieuAnhUpload($_FILES['anh'] ?? [], __DIR__ . '/uploads', 6);
        if ($loiAnh !== null) {
            $loi['anh'] = $loiAnh;
        }
    }

    if (!$loi) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Xóa ảnh phụ được chọn
            $xoaAnhIds = array_map('intval', (array) ($_POST['xoa_anh'] ?? []));
            if ($xoaAnhIds) {
                $placeholders = implode(',', array_fill(0, count($xoaAnhIds), '?'));
                $stLay = $pdo->prepare("SELECT duong_dan FROM anh_phong WHERE phong_tro_id = ? AND id IN ($placeholders)");
                $stLay->execute([$id, ...$xoaAnhIds]);
                foreach ($stLay->fetchAll(PDO::FETCH_COLUMN) as $fileXoa) {
                    $duongDan = __DIR__ . '/uploads/' . basename($fileXoa);
                    if (is_file($duongDan)) {
                        @unlink($duongDan);
                    }
                }
                $pdo->prepare("DELETE FROM anh_phong WHERE phong_tro_id = ? AND id IN ($placeholders)")
                    ->execute([$id, ...$xoaAnhIds]);
            }

            // Nếu có ảnh mới: cập nhật ảnh chính nếu đang dùng ảnh mặc định, phần còn lại lưu anh_phong
            $anhChinhMoi = $cu['anh'];
            if ($anhMoi) {
                if (!$cu['anh'] || str_starts_with((string) $cu['anh'], 'https://images.unsplash.com/')) {
                    $anhChinhMoi = array_shift($anhMoi);
                }
                if ($anhMoi) {
                    $stInsAnh = $pdo->prepare('INSERT INTO anh_phong (phong_tro_id, duong_dan) VALUES (?, ?)');
                    foreach ($anhMoi as $fAnh) {
                        $stInsAnh->execute([$id, $fAnh]);
                    }
                }
            }

            // Chủ trọ sửa lại tin bị từ chối -> chuyển lại Chờ duyệt
            $trangThaiMoi = $cu['trang_thai'];
            $lyDoMoi      = $cu['ly_do_tu_choi'];
            if ($nd['vai_tro'] === 'chu_tro' && $cu['trang_thai'] === 'tu_choi') {
                $trangThaiMoi = 'cho_duyet';
                $lyDoMoi      = null;
            }

            $stUp = $pdo->prepare(
                'UPDATE phong_tro
                 SET danh_muc_id = :danh_muc_id,
                     quan_huyen_id = :quan_huyen_id,
                     tieu_de = :tieu_de,
                     gia = :gia,
                     tien_coc = :tien_coc,
                     dien_tich = :dien_tich,
                     dia_chi = :dia_chi,
                     vi_do = COALESCE(:vi_do, vi_do),
                     kinh_do = COALESCE(:kinh_do, kinh_do),
                     gia_dien = :gia_dien,
                     gia_nuoc = :gia_nuoc,
                     phi_wifi = :phi_wifi,
                     phi_rac = :phi_rac,
                     phi_gui_xe = :phi_gui_xe,
                     khoang_cach = :khoang_cach,
                     so_luong_trong = :so_luong_trong,
                     tinh_trang_thue = :tinh_trang_thue,
                     anh = :anh,
                     video_url = :video_url,
                     mo_ta = :mo_ta,
                     tien_ich = :tien_ich,
                     trang_thai = :trang_thai,
                     ly_do_tu_choi = :ly_do_tu_choi
                 WHERE id = :id'
            );
            $stUp->execute($du + [
                'anh'           => $anhChinhMoi,
                'trang_thai'    => $trangThaiMoi,
                'ly_do_tu_choi' => $lyDoMoi,
                'id'            => $id,
            ]);

            $pdo->prepare('DELETE FROM phong_truong WHERE phong_tro_id = ?')->execute([$id]);
            if ($truongChon) {
                $stTr = $pdo->prepare('INSERT INTO phong_truong (phong_tro_id, truong_dh_id) VALUES (?, ?)');
                foreach ($truongChon as $tid) {
                    $stTr->execute([$id, $tid]);
                }
            }

            $pdo->commit();
            $_SESSION['flash'] = "Đã cập nhật phòng trọ #$id.";
            header('Location: quan-tri.php');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

$f = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $cu;
$tiChon = is_array($f['tien_ich'] ?? null)
    ? $f['tien_ich']
    : array_filter(array_map('trim', explode(',', (string) ($f['tien_ich'] ?? ''))));
$trChon = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? array_map('intval', (array) ($_POST['truong_dh'] ?? []))
    : $trChonCu;

$tieuDe = "Sửa phòng #$id";
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <p class="mb-2"><a class="nut nut--vien nut--nho" href="quan-tri.php">← Quay lại Quản lý phòng</a></p>
  <div class="hop doan-dai">
    <h1>Chỉnh sửa phòng trọ #<?= (int) $id ?></h1>
    <form method="post" action="sua-phong.php?id=<?= (int) $id ?>" enctype="multipart/form-data" class="mt-2">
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
          <label for="so_luong_trong">Số phòng trống (0 = Đã cho thuê) *</label>
          <input class="o-nhap" type="number" id="so_luong_trong" name="so_luong_trong" value="<?= e($f['so_luong_trong'] ?? 0) ?>" required>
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
          <label for="tien_coc">Tiền cọc giữ phòng (VNĐ)</label>
          <input class="o-nhap" type="number" id="tien_coc" name="tien_coc" value="<?= e($f['tien_coc'] ?? 1000000) ?>">
          <?php if (isset($loi['tien_coc'])): ?><span class="loi-o"><?= e($loi['tien_coc']) ?></span><?php endif; ?>
        </div>
        <div class="nhom-o">
          <label for="tinh_trang_thue">Tình trạng phòng</label>
          <select class="o-nhap" id="tinh_trang_thue" name="tinh_trang_thue">
            <option value="con_trong" <?= ($f['tinh_trang_thue'] ?? '') === 'con_trong' ? 'selected' : '' ?>>Còn trống</option>
            <option value="da_coc" <?= ($f['tinh_trang_thue'] ?? '') === 'da_coc' ? 'selected' : '' ?>>Đã đặt cọc</option>
            <option value="da_thue" <?= ($f['tinh_trang_thue'] ?? '') === 'da_thue' ? 'selected' : '' ?>>Đã cho thuê</option>
          </select>
        </div>
      </div>

      <div class="luoi-2">
        <div class="nhom-o">
          <label for="gia_dien">Giá điện (đ/kWh)</label>
          <input class="o-nhap" type="number" id="gia_dien" name="gia_dien" value="<?= e($f['gia_dien'] ?? 3500) ?>">
          <?php if (isset($loi['gia_dien'])): ?><span class="loi-o"><?= e($loi['gia_dien']) ?></span><?php endif; ?>
        </div>
        <div class="nhom-o">
          <label for="gia_nuoc">Giá nước (đ/người/tháng)</label>
          <input class="o-nhap" type="number" id="gia_nuoc" name="gia_nuoc" value="<?= e($f['gia_nuoc'] ?? 50000) ?>">
          <?php if (isset($loi['gia_nuoc'])): ?><span class="loi-o"><?= e($loi['gia_nuoc']) ?></span><?php endif; ?>
        </div>
      </div>

      <div class="luoi-3">
        <div class="nhom-o">
          <label for="phi_wifi">Phí Wifi (đ/tháng)</label>
          <input class="o-nhap" type="number" id="phi_wifi" name="phi_wifi" value="<?= e($f['phi_wifi'] ?? 0) ?>">
        </div>
        <div class="nhom-o">
          <label for="phi_rac">Phí rác / vệ sinh (đ/tháng)</label>
          <input class="o-nhap" type="number" id="phi_rac" name="phi_rac" value="<?= e($f['phi_rac'] ?? 20000) ?>">
        </div>
        <div class="nhom-o">
          <label for="phi_gui_xe">Phí gửi xe (đ/tháng)</label>
          <input class="o-nhap" type="number" id="phi_gui_xe" name="phi_gui_xe" value="<?= e($f['phi_gui_xe'] ?? 0) ?>">
        </div>
      </div>

      <div class="nhom-o">
        <label for="video_url">Link Video thực tế YouTube (không bắt buộc)</label>
        <input class="o-nhap" type="url" id="video_url" name="video_url" value="<?= e($f['video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
        <?php if (isset($loi['video_url'])): ?><span class="loi-o"><?= e($loi['video_url']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="khoang_cach">Khoảng cách tới trường ĐH</label>
        <input class="o-nhap" type="text" id="khoang_cach" name="khoang_cach" value="<?= e($f['khoang_cach'] ?? '') ?>">
        <?php if (isset($loi['khoang_cach'])): ?><span class="loi-o"><?= e($loi['khoang_cach']) ?></span><?php endif; ?>
      </div>

      <?php if ($dsTruong): ?>
        <div class="nhom-o">
          <label>Gần các trường ĐH</label>
          <div class="flex-hang">
            <?php foreach ($dsTruong as $tr): ?>
              <label class="chu-nho flex-hang" style="gap:0.3rem;font-weight:600;cursor:pointer">
                <input type="checkbox" name="truong_dh[]" value="<?= (int) $tr['id'] ?>" <?= in_array((int) $tr['id'], $trChon, true) ? 'checked' : '' ?>>
                <?= e($tr['ten']) ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="nhom-o">
        <label>Tiện ích phòng</label>
        <div class="flex-hang">
          <?php foreach ($dsTienIch as $ti): ?>
            <label class="chu-nho flex-hang" style="gap:0.3rem;font-weight:600;cursor:pointer">
              <input type="checkbox" name="tien_ich[]" value="<?= e($ti) ?>" <?= in_array($ti, $tiChon, true) ? 'checked' : '' ?>>
              <?= e($ti) ?>
            </label>
          <?php endforeach; ?>
        </div>
        <?php if (isset($loi['tien_ich'])): ?><span class="loi-o"><?= e($loi['tien_ich']) ?></span><?php endif; ?>
      </div>

      <?php if ($dsAnhPhu): ?>
        <div class="nhom-o">
          <label>Ảnh phụ hiện tại (tích để xóa bớt)</label>
          <div class="flex-hang">
            <?php foreach ($dsAnhPhu as $ap): ?>
              <label class="flex-hang chu-nho" style="flex-direction:column;gap:0.25rem;cursor:pointer">
                <img class="anh-thu-nho" src="<?= e(PhongTro::chuanHoaAnh($ap['duong_dan'])) ?>" alt="Ảnh phụ">
                <span><input type="checkbox" name="xoa_anh[]" value="<?= (int) $ap['id'] ?>"> Xóa</span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="nhom-o">
        <label for="anh">Thêm ảnh mới (JPG/PNG/WebP, ≤ 2 MB/ảnh)</label>
        <input class="o-nhap" type="file" id="anh" name="anh[]" accept="image/jpeg,image/png,image/webp" multiple>
        <?php if (isset($loi['anh'])): ?><span class="loi-o"><?= e($loi['anh']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="mo_ta">Mô tả chi tiết</label>
        <textarea class="o-nhap" id="mo_ta" name="mo_ta" rows="3"><?= e($f['mo_ta'] ?? '') ?></textarea>
        <?php if (isset($loi['mo_ta'])): ?><span class="loi-o"><?= e($loi['mo_ta']) ?></span><?php endif; ?>
      </div>

      <button type="submit" class="nut nut--chinh">Lưu thay đổi</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
