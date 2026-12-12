<?php
/**
 * ho-so.php — Quản lý hồ sơ cá nhân & đổi mật khẩu (mọi tài khoản đã đăng nhập)
 */
require __DIR__ . '/inc/config.php';

$nd  = yeuCauDangNhap();
$loi = [];
$loiMk = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = chuoi($_POST['hanh_dong'] ?? '');

    if ($hanhDong === 'cap_nhat_ho_so') {
        $hoTen = trim(chuoi($_POST['ho_ten'] ?? ''));
        $sdt   = trim(chuoi($_POST['sdt'] ?? ''));

        if (mb_strlen($hoTen) < 2 || mb_strlen($hoTen) > 100) {
            $loi['ho_ten'] = 'Họ tên từ 2 – 100 ký tự.';
        }
        if (!preg_match('/^0\d{8,10}$/', $sdt)) {
            $loi['sdt'] = 'Số điện thoại không hợp lệ (bắt đầu bằng 0, 9–11 số).';
        }

        if (!$loi) {
            db()->prepare('UPDATE nguoi_dung SET ho_ten = ?, sdt = ? WHERE id = ?')
                ->execute([$hoTen, $sdt, $nd['id']]);
            $_SESSION['flash'] = 'Đã cập nhật thông tin hồ sơ thành công!';
            header('Location: ho-so.php');
            exit;
        }
    }

    if ($hanhDong === 'doi_mat_khau') {
        $mkCu  = chuoi($_POST['mat_khau_cu'] ?? '');
        $mkMoi = chuoi($_POST['mat_khau_moi'] ?? '');
        $mkXn  = chuoi($_POST['xac_nhan_mk'] ?? '');

        $st = db()->prepare('SELECT mat_khau FROM nguoi_dung WHERE id = ?');
        $st->execute([$nd['id']]);
        $hash = (string) $st->fetchColumn();

        if (!password_verify($mkCu, $hash)) {
            $loiMk['mat_khau_cu'] = 'Mật khẩu hiện tại không đúng.';
        }
        if (mb_strlen($mkMoi) < 8) {
            $loiMk['mat_khau_moi'] = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
        }
        if ($mkMoi !== $mkXn) {
            $loiMk['xac_nhan_mk'] = 'Mật khẩu xác nhận không khớp.';
        }

        if (!$loiMk) {
            db()->prepare('UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?')
                ->execute([password_hash($mkMoi, PASSWORD_DEFAULT), $nd['id']]);
            $_SESSION['flash'] = 'Đã đổi mật khẩu thành công!';
            header('Location: ho-so.php');
            exit;
        }
    }
}

$tbOk = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$vaiTroNhan = match ($nd['vai_tro']) {
    'quan_tri' => 'Quản trị viên',
    'chu_tro'  => 'Chủ trọ',
    default    => 'Sinh viên',
};

$tieuDe = 'Hồ sơ cá nhân';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <h1>Hồ sơ cá nhân</h1>
  <p class="chu-nho">Vai trò: <span class="nhan nhan--xanh"><?= e($vaiTroNhan) ?></span> • Email: <strong><?= e($nd['email']) ?></strong></p>

  <?php if ($tbOk): ?>
    <div class="thong-bao thong-bao--ok mt-2"><?= e($tbOk) ?></div>
  <?php endif; ?>

  <div class="luoi-2 mt-2">
    <form method="post" action="ho-so.php" class="hop">
      <?= csrfField() ?>
      <input type="hidden" name="hanh_dong" value="cap_nhat_ho_so">
      <h2>Thông tin liên hệ</h2>

      <div class="nhom-o mt-2">
        <label for="ho_ten">Họ và tên *</label>
        <input class="o-nhap" type="text" id="ho_ten" name="ho_ten"
               value="<?= e($_POST['ho_ten'] ?? $nd['ho_ten']) ?>" required>
        <?php if (isset($loi['ho_ten'])): ?><span class="loi-o"><?= e($loi['ho_ten']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="sdt">Số điện thoại (Zalo) *</label>
        <input class="o-nhap" type="tel" id="sdt" name="sdt"
               value="<?= e($_POST['sdt'] ?? $nd['sdt'] ?? '') ?>" required>
        <?php if (isset($loi['sdt'])): ?><span class="loi-o"><?= e($loi['sdt']) ?></span><?php endif; ?>
      </div>

      <button type="submit" class="nut nut--chinh">Lưu thông tin</button>
    </form>

    <form method="post" action="ho-so.php" class="hop">
      <?= csrfField() ?>
      <input type="hidden" name="hanh_dong" value="doi_mat_khau">
      <h2>Đổi mật khẩu</h2>

      <div class="nhom-o mt-2">
        <label for="mat_khau_cu">Mật khẩu hiện tại *</label>
        <input class="o-nhap" type="password" id="mat_khau_cu" name="mat_khau_cu" required>
        <?php if (isset($loiMk['mat_khau_cu'])): ?><span class="loi-o"><?= e($loiMk['mat_khau_cu']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="mat_khau_moi">Mật khẩu mới (tối thiểu 8 ký tự) *</label>
        <input class="o-nhap" type="password" id="mat_khau_moi" name="mat_khau_moi" minlength="8" required>
        <?php if (isset($loiMk['mat_khau_moi'])): ?><span class="loi-o"><?= e($loiMk['mat_khau_moi']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="xac_nhan_mk">Xác nhận mật khẩu mới *</label>
        <input class="o-nhap" type="password" id="xac_nhan_mk" name="xac_nhan_mk" minlength="8" required>
        <?php if (isset($loiMk['xac_nhan_mk'])): ?><span class="loi-o"><?= e($loiMk['xac_nhan_mk']) ?></span><?php endif; ?>
      </div>

      <button type="submit" class="nut nut--cam">Đổi mật khẩu</button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
