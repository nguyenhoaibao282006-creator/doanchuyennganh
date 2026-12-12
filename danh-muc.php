<?php
/**
 * danh-muc.php — Quản lý danh mục dùng chung (Quận/Huyện, Loại phòng, Tiện ích) cho Admin
 */
require __DIR__ . '/inc/config.php';

$nd = yeuCauChucNang('quan_ly_danh_muc');

function taoSlug(string $ten): string
{
    $s = mb_strtolower(trim($ten));
    $bang = [
        'a' => 'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
        'd' => 'đ',
        'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
        'i' => 'í|ì|ỉ|ĩ|ị',
        'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
        'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
        'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
    ];
    foreach ($bang as $k => $v) {
        $s = preg_replace("/($v)/u", $k, $s);
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string) $s, '-') ?: 'muc-' . time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loai = chuoi($_POST['loai'] ?? '');
    $hd   = chuoi($_POST['hanh_dong'] ?? '');
    $ten  = trim(chuoi($_POST['ten'] ?? ''));
    $id   = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    $bangHopLe = ['quan_huyen', 'danh_muc', 'tien_ich'];
    if (!in_array($loai, $bangHopLe, true)) {
        $_SESSION['flash_loi'] = 'Loại danh mục không hợp lệ.';
        header('Location: danh-muc.php');
        exit;
    }

    try {
        if ($hd === 'them') {
            if (mb_strlen($ten) < 2 || mb_strlen($ten) > 80) {
                $_SESSION['flash_loi'] = 'Tên mục dài từ 2 – 80 ký tự.';
            } elseif ($loai === 'danh_muc') {
                db()->prepare('INSERT INTO danh_muc (ten, slug) VALUES (?, ?)')->execute([$ten, taoSlug($ten)]);
                $_SESSION['flash'] = "Đã thêm loại phòng \"$ten\".";
            } else {
                db()->prepare("INSERT INTO $loai (ten) VALUES (?)")->execute([$ten]);
                $_SESSION['flash'] = "Đã thêm \"$ten\".";
            }
        } elseif ($hd === 'sua' && $id) {
            if (mb_strlen($ten) < 2 || mb_strlen($ten) > 80) {
                $_SESSION['flash_loi'] = 'Tên mục dài từ 2 – 80 ký tự.';
            } elseif ($loai === 'danh_muc') {
                db()->prepare('UPDATE danh_muc SET ten = ?, slug = ? WHERE id = ?')->execute([$ten, taoSlug($ten), $id]);
                $_SESSION['flash'] = "Đã cập nhật loại phòng #$id.";
            } else {
                db()->prepare("UPDATE $loai SET ten = ? WHERE id = ?")->execute([$ten, $id]);
                $_SESSION['flash'] = "Đã cập nhật mục #$id.";
            }
        } elseif ($hd === 'xoa' && $id) {
            db()->prepare("DELETE FROM $loai WHERE id = ?")->execute([$id]);
            $_SESSION['flash'] = "Đã xóa mục #$id.";
        }
    } catch (PDOException $e) {
        $ma = $e->errorInfo[1] ?? 0;
        if ($ma === 1062) {
            $_SESSION['flash_loi'] = "Tên \"$ten\" đã tồn tại.";
        } elseif ($ma === 1451) {
            $_SESSION['flash_loi'] = 'Không thể xóa mục này vì đang có phòng trọ sử dụng.';
        } else {
            throw $e;
        }
    }

    header('Location: danh-muc.php');
    exit;
}

$dsQuan    = db()->query('SELECT * FROM quan_huyen ORDER BY id')->fetchAll();
$dsDanhMuc = db()->query('SELECT * FROM danh_muc ORDER BY id')->fetchAll();
$dsTienIch = db()->query('SELECT * FROM tien_ich ORDER BY id')->fetchAll();

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDe = 'Quản lý danh mục';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h1>⚙️ Quản lý Danh mục dùng chung</h1>
      <p class="chu-nho">Đồng bộ trực tiếp với bộ lọc của Sinh viên và biểu mẫu đăng tin của Chủ trọ</p>
    </div>
    <a class="nut nut--vien" href="quan-tri.php">← Quay lại Quản trị</a>
  </div>

  <?php if ($tbOk): ?><div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div><?php endif; ?>
  <?php if ($tbLoi): ?><div class="thong-bao thong-bao--loi"><?= e($tbLoi) ?></div><?php endif; ?>

  <div class="luoi-3">
    <?php
    $cacNhom = [
        ['loai' => 'quan_huyen', 'tieu_de' => 'Quận / Huyện', 'ds' => $dsQuan],
        ['loai' => 'danh_muc',   'tieu_de' => 'Loại phòng',   'ds' => $dsDanhMuc],
        ['loai' => 'tien_ich',   'tieu_de' => 'Tiện ích',     'ds' => $dsTienIch],
    ];
    foreach ($cacNhom as $nhom):
    ?>
      <div class="hop">
        <h2><?= e($nhom['tieu_de']) ?> (<?= count($nhom['ds']) ?>)</h2>

        <form method="post" action="danh-muc.php" class="flex-hang mt-2 mb-2">
          <?= csrfField() ?>
          <input type="hidden" name="loai" value="<?= e($nhom['loai']) ?>">
          <input type="hidden" name="hanh_dong" value="them">
          <input class="o-nhap" type="text" name="ten" placeholder="Tên mới..." required style="flex:1">
          <button type="submit" class="nut nut--chinh nut--nho">+ Thêm</button>
        </form>

        <?php foreach ($nhom['ds'] as $item): ?>
          <div class="flex-hang mt-1" style="justify-content:space-between;border-bottom:1px solid var(--vien);padding-bottom:0.4rem">
            <form method="post" action="danh-muc.php" class="flex-hang" style="flex:1;gap:0.35rem">
              <?= csrfField() ?>
              <input type="hidden" name="loai" value="<?= e($nhom['loai']) ?>">
              <input type="hidden" name="hanh_dong" value="sua">
              <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
              <input class="o-nhap" type="text" name="ten" value="<?= e($item['ten']) ?>" required style="flex:1;padding:0.25rem 0.5rem;font-size:0.82rem">
              <button type="submit" class="nut nut--vien nut--nho">Lưu</button>
            </form>
            <form method="post" action="danh-muc.php" data-xac-nhan="Xóa mục này?">
              <?= csrfField() ?>
              <input type="hidden" name="loai" value="<?= e($nhom['loai']) ?>">
              <input type="hidden" name="hanh_dong" value="xoa">
              <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
              <button type="submit" class="nut nut--do nut--nho">Xóa</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
