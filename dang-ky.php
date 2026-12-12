<?php
/**
 * dang-ky.php — Đăng ký tài khoản mới (luôn gán vai_tro = 'khach_hang', bắt lỗi trùng email 1062)
 */
require __DIR__ . '/inc/config.php';

if (nguoiDung() !== null) {
    header('Location: index.php');
    exit;
}

$du  = ['ho_ten' => '', 'email' => '', 'sdt' => ''];
$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $du['ho_ten'] = trim(chuoi($_POST['ho_ten'] ?? ''));
    $du['email']  = mb_strtolower(trim(chuoi($_POST['email'] ?? '')));
    $du['sdt']    = trim(chuoi($_POST['sdt'] ?? ''));
    $mk           = chuoi($_POST['mat_khau'] ?? '');
    $mk2          = chuoi($_POST['xac_nhan_mk'] ?? '');

    if (mb_strlen($du['ho_ten']) < 2 || mb_strlen($du['ho_ten']) > 100) {
        $loi['ho_ten'] = 'Họ tên từ 2 – 100 ký tự.';
    }
    if (!filter_var($du['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($du['email']) > 150) {
        $loi['email'] = 'Email không đúng định dạng hoặc quá dài.';
    }
    if (!preg_match('/^0\d{8,10}$/', $du['sdt'])) {
        $loi['sdt'] = 'Số điện thoại không hợp lệ (bắt đầu bằng 0, 9–11 số).';
    }
    if (mb_strlen($mk) < 8) {
        $loi['mat_khau'] = 'Mật khẩu phải có ít nhất 8 ký tự.';
    }
    if ($mk !== $mk2) {
        $loi['xac_nhan_mk'] = 'Mật khẩu xác nhận không khớp.';
    }

    if (!$loi) {
        try {
            $st = db()->prepare(
                'INSERT INTO nguoi_dung (email, ho_ten, sdt, mat_khau, vai_tro)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $st->execute([
                $du['email'],
                $du['ho_ten'],
                $du['sdt'],
                password_hash($mk, PASSWORD_DEFAULT),
                'khach_hang', // Không bao giờ nhận vai_tro từ form
            ]);
            dangNhap((int) db()->lastInsertId());
            $_SESSION['flash'] = 'Đăng ký tài khoản thành công!';
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $loi['email'] = 'Email này đã được đăng ký trước đó.';
            } else {
                throw $e;
            }
        }
    }
}

$tieuDe = 'Đăng ký tài khoản';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="hop doan-dai">
    <h1>Đăng ký tài khoản Sinh viên</h1>
    <p class="chu-nho mb-2">Tạo tài khoản để đặt lịch hẹn xem phòng trọ trực tiếp với chủ trọ Đà Nẵng.</p>

    <form method="post" action="dang-ky.php">
      <?= csrfField() ?>

      <div class="nhom-o">
        <label for="ho_ten">Họ và tên *</label>
        <input class="o-nhap" type="text" id="ho_ten" name="ho_ten" value="<?= e($du['ho_ten']) ?>" required>
        <?php if (isset($loi['ho_ten'])): ?><span class="loi-o"><?= e($loi['ho_ten']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="email">Email *</label>
        <input class="o-nhap" type="email" id="email" name="email" value="<?= e($du['email']) ?>" required>
        <?php if (isset($loi['email'])): ?><span class="loi-o"><?= e($loi['email']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="sdt">Số điện thoại *</label>
        <input class="o-nhap" type="tel" id="sdt" name="sdt" value="<?= e($du['sdt']) ?>" required>
        <?php if (isset($loi['sdt'])): ?><span class="loi-o"><?= e($loi['sdt']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="mat_khau">Mật khẩu (tối thiểu 8 ký tự) *</label>
        <input class="o-nhap" type="password" id="mat_khau" name="mat_khau" minlength="8" required>
        <?php if (isset($loi['mat_khau'])): ?><span class="loi-o"><?= e($loi['mat_khau']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="xac_nhan_mk">Xác nhận mật khẩu *</label>
        <input class="o-nhap" type="password" id="xac_nhan_mk" name="xac_nhan_mk" minlength="8" required>
        <?php if (isset($loi['xac_nhan_mk'])): ?><span class="loi-o"><?= e($loi['xac_nhan_mk']) ?></span><?php endif; ?>
      </div>

      <button type="submit" class="nut nut--chinh">Đăng ký ngay</button>
      <a class="nut nut--vien" href="dang-nhap.php">Đã có tài khoản? Đăng nhập</a>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
