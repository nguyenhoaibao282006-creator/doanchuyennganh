<?php
/**
 * them-phong.php — Đăng tin phòng trọ mới (Chủ trọ đăng -> 'cho_duyet', Admin đăng -> 'da_duyet')
 * Hỗ trợ upload nhiều ảnh cùng lúc, chọn tiện ích & trường ĐH lân cận.
 */
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/kiem-tra.php';

$nd = yeuCauChucNang('quan_ly_phong');

$dsDanhMuc = db()->query('SELECT id, ten FROM danh_muc ORDER BY id')->fetchAll();
$dsQuan    = db()->query('SELECT id, ten FROM quan_huyen ORDER BY id')->fetchAll();
$dsTruong  = db()->query('SELECT id, ten FROM truong_dh ORDER BY id')->fetchAll();
$dsTienIch = db()->query('SELECT ten FROM tien_ich ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

$idDanhMuc = array_map('intval', array_column($dsDanhMuc, 'id'));
$idQuan    = array_map('intval', array_column($dsQuan, 'id'));
$idTruong  = array_map('intval', array_column($dsTruong, 'id'));

$loi = [];
$f = [
    'tieu_de'         => '',
    'gia'             => 2000000,
    'tien_coc'        => 1000000,
    'dien_tich'       => 22,
    'dia_chi'         => '',
    'vi_do'           => '',
    'kinh_do'         => '',
    'danh_muc_id'     => $idDanhMuc[0] ?? 1,
    'quan_huyen_id'   => $idQuan[0] ?? 1,
    'gia_dien'        => 3500,
    'gia_nuoc'        => 50000,
    'phi_wifi'        => 0,
    'phi_rac'         => 20000,
    'phi_gui_xe'      => 0,
    'so_luong_trong'  => 2,
    'tinh_trang_thue' => 'con_trong',
    'video_url'       => '',
    'khoang_cach'     => '300m đến ĐH Sư Phạm',
    'tien_ich'        => ['WC riêng', 'Có gác lửng', 'Wifi miễn phí'],
    'truong_dh'       => [],
    'mo_ta'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$du, $loi] = kiemTraPhong($_POST, $idDanhMuc, $idQuan);
    $f = $_POST;

    $truongChon = array_values(array_intersect(
        array_map('intval', (array) ($_POST['truong_dh'] ?? [])),
        $idTruong
    ));

    $anhDaLuu = [];
    if (!$loi) {
        [$anhDaLuu, $loiAnh] = luuNhieuAnhUpload($_FILES['anh'] ?? [], __DIR__ . '/uploads', 6);
        if ($loiAnh !== null) {
            $loi['anh'] = $loiAnh;
        }
    }

    if (!$loi) {
        $anhChinh = $anhDaLuu[0] ?? 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80';
        $trangThai = $nd['vai_tro'] === 'quan_tri' ? 'da_duyet' : 'cho_duyet';

        // Tự gán tọa độ tâm quận nếu chủ trọ để trống
        if ($du['vi_do'] === null || $du['kinh_do'] === null) {
            $tamQuan = [
                1 => [16.0650, 108.1550], 2 => [16.0600, 108.2150], 3 => [16.0680, 108.1880],
                4 => [16.0420, 108.2440], 5 => [16.0250, 108.2090], 6 => [16.0640, 108.2360],
            ];
            [$du['vi_do'], $du['kinh_do']] = $tamQuan[$du['quan_huyen_id']] ?? [16.0544, 108.2022];
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'INSERT INTO phong_tro
                 (danh_muc_id, quan_huyen_id, nguoi_dung_id, tieu_de, gia, tien_coc, dien_tich, dia_chi,
                  vi_do, kinh_do, gia_dien, gia_nuoc, phi_wifi, phi_rac, phi_gui_xe, khoang_cach,
                  so_luong_trong, tinh_trang_thue, anh, video_url, mo_ta, tien_ich, trang_thai)
                 VALUES
                 (:danh_muc_id, :quan_huyen_id, :nguoi_dung_id, :tieu_de, :gia, :tien_coc, :dien_tich, :dia_chi,
                  :vi_do, :kinh_do, :gia_dien, :gia_nuoc, :phi_wifi, :phi_rac, :phi_gui_xe, :khoang_cach,
                  :so_luong_trong, :tinh_trang_thue, :anh, :video_url, :mo_ta, :tien_ich, :trang_thai)'
            );
            $st->execute($du + [
                'nguoi_dung_id' => $nd['id'],
                'anh'           => $anhChinh,
                'trang_thai'    => $trangThai,
            ]);
            $newId = (int) $pdo->lastInsertId();

            if (count($anhDaLuu) > 1) {
                $stAnh = $pdo->prepare('INSERT INTO anh_phong (phong_tro_id, duong_dan) VALUES (?, ?)');
                foreach (array_slice($anhDaLuu, 1) as $tenFile) {
                    $stAnh->execute([$newId, $tenFile]);
                }
            }

            if ($truongChon) {
                $stTr = $pdo->prepare('INSERT INTO phong_truong (phong_tro_id, truong_dh_id) VALUES (?, ?)');
                foreach ($truongChon as $tid) {
                    $stTr->execute([$newId, $tid]);
                }
            }

            $pdo->commit();
            $_SESSION['flash'] = $trangThai === 'cho_duyet'
                ? "Đã đăng phòng #$newId! Tin đang ở trạng thái Chờ quản trị viên duyệt."
                : "Đã thêm phòng trọ mới #$newId thành công!";
            header('Location: quan-tri.php');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

$tiChon = is_array($f['tien_ich'] ?? null)
    ? $f['tien_ich']
    : array_filter(array_map('trim', explode(',', (string) ($f['tien_ich'] ?? ''))));
$trChon = array_map('intval', (array) ($f['truong_dh'] ?? []));

$tieuDe = 'Thêm phòng trọ mới';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <p class="mb-2"><a class="nut nut--vien nut--nho" href="quan-tri.php">← Quay lại Quản lý phòng</a></p>
  <div class="hop doan-dai">
    <h1>Đăng tin phòng trọ mới</h1>
    <?php if ($nd['vai_tro'] === 'chu_tro'): ?>
      <p class="chu-nho">Tin đăng mới của chủ trọ sẽ ở trạng thái <strong>Chờ duyệt</strong> cho đến khi Quản trị viên phê duyệt.</p>
    <?php endif; ?>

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
          <label for="phi_wifi">Phí Wifi (đ/tháng, 0 = Miễn phí)</label>
          <input class="o-nhap" type="number" id="phi_wifi" name="phi_wifi" value="<?= e($f['phi_wifi'] ?? 0) ?>">
        </div>
        <div class="nhom-o">
          <label for="phi_rac">Phí rác / vệ sinh (đ/tháng)</label>
          <input class="o-nhap" type="number" id="phi_rac" name="phi_rac" value="<?= e($f['phi_rac'] ?? 20000) ?>">
        </div>
        <div class="nhom-o">
          <label for="phi_gui_xe">Phí gửi xe (đ/tháng, 0 = Miễn phí)</label>
          <input class="o-nhap" type="number" id="phi_gui_xe" name="phi_gui_xe" value="<?= e($f['phi_gui_xe'] ?? 0) ?>">
        </div>
      </div>
      <?php if (isset($loi['phi_phu'])): ?><p class="loi-o mb-2"><?= e($loi['phi_phu']) ?></p><?php endif; ?>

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

      <div class="nhom-o">
        <label for="anh">Ảnh phòng trọ (JPG/PNG/WebP, ≤ 2 MB/ảnh, chọn tối đa 6 ảnh)</label>
        <input class="o-nhap" type="file" id="anh" name="anh[]" accept="image/jpeg,image/png,image/webp" multiple>
        <?php if (isset($loi['anh'])): ?><span class="loi-o"><?= e($loi['anh']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="mo_ta">Mô tả chi tiết</label>
        <textarea class="o-nhap" id="mo_ta" name="mo_ta" rows="3"><?= e($f['mo_ta'] ?? '') ?></textarea>
        <?php if (isset($loi['mo_ta'])): ?><span class="loi-o"><?= e($loi['mo_ta']) ?></span><?php endif; ?>
      </div>

      <button type="submit" class="nut nut--chinh">Lưu phòng mới</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
