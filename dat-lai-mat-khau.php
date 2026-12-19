<?php
/**
 * dat-lai-mat-khau.php — Xác thực mã OTP 6 số gửi qua Gmail & đặt mật khẩu mới
 */
require __DIR__ . '/inc/config.php';

if (nguoiDung() !== null) {
    header('Location: ho-so.php');
    exit;
}

db()->exec(
    'CREATE TABLE IF NOT EXISTS dat_lai_mat_khau (
        id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nguoi_dung_id  INT UNSIGNED NOT NULL,
        ma_hash        CHAR(64) NOT NULL UNIQUE,
        het_han        DATETIME NOT NULL,
        da_dung        TINYINT(1) NOT NULL DEFAULT 0,
        ngay_tao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE
    ) ENGINE=InnoDB'
);

$email = mb_strtolower(trim(chuoi($_POST['email'] ?? $_SESSION['reset_email'] ?? '')));
$otp   = trim(chuoi($_POST['otp'] ?? ''));
$loi   = [];
$loiChung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mkMoi = chuoi($_POST['mat_khau_moi'] ?? '');
    $mkXn  = chuoi($_POST['xac_nhan_mk'] ?? '');

    if (soLanSai('otp_verify:' . $email) >= 5) {
        http_response_code(429);
        $loiChung = 'Bạn đã nhập sai mã OTP quá 5 lần. Vui lòng thử lại sau 15 phút.';
    } else {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $loi['email'] = 'Email không hợp lệ.';
        }
        if (!preg_match('/^\d{6}$/', $otp)) {
            $loi['otp'] = 'Mã xác thực phải gồm đúng 6 chữ số.';
        }
        if (mb_strlen($mkMoi) < 8) {
            $loi['mat_khau_moi'] = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
        }
        if ($mkMoi !== $mkXn) {
            $loi['xac_nhan_mk'] = 'Mật khẩu xác nhận không khớp.';
        }

        if (!$loi) {
            $st = db()->prepare(
                'SELECT r.id, r.nguoi_dung_id, u.email
                 FROM dat_lai_mat_khau r
                 JOIN nguoi_dung u ON u.id = r.nguoi_dung_id
                 WHERE u.email = ? AND r.ma_hash = ? AND r.da_dung = 0 AND r.het_han > NOW() AND u.bi_khoa = 0'
            );
            $st->execute([$email, hash('sha256', $email . '|' . $otp)]);
            $banGhi = $st->fetch();

            if (!$banGhi) {
                ghiLanSai('otp_verify:' . $email);
                $loi['otp'] = 'Mã xác thực không đúng, đã được sử dụng hoặc đã hết hạn (10 phút).';
            } else {
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $pdo->prepare('UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?')
                        ->execute([password_hash($mkMoi, PASSWORD_DEFAULT), $banGhi['nguoi_dung_id']]);
                    $pdo->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE id = ?')
                        ->execute([$banGhi['id']]);
                    $pdo->prepare('DELETE FROM dang_nhap_sai WHERE email IN (?, ?, ?)')
                        ->execute([$email, 'otp_verify:' . $email, 'otp_send:' . $email]);
                    $pdo->commit();
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }

                unset($_SESSION['reset_email']);
                ghiLogBaoMat('dat_lai_mat_khau_otp_ok', ['email' => $email, 'uid' => (int) $banGhi['nguoi_dung_id']]);
                $_SESSION['flash'] = 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.';
                header('Location: dang-nhap.php');
                exit;
            }
        }
    }
}

$tbOk = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$tieuDe = 'Xác thực OTP & Đặt lại mật khẩu';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="hop doan-dai">
    <h1>🔒 Nhập mã OTP &amp; Đặt lại mật khẩu</h1>
    <p class="chu-nho mb-2">Nhập mã 6 chữ số đã được gửi về Gmail của bạn để tạo mật khẩu mới.</p>

    <?php if ($tbOk): ?>
      <div class="thong-bao thong-bao--ok mt-2"><?= e($tbOk) ?></div>
    <?php endif; ?>
    <?php if ($loiChung): ?>
      <div class="thong-bao thong-bao--loi mt-2"><?= e($loiChung) ?></div>
    <?php endif; ?>

    <form method="post" action="dat-lai-mat-khau.php">
      <?= csrfField() ?>

      <div class="nhom-o">
        <label for="email">Email tài khoản *</label>
        <input class="o-nhap" type="email" id="email" name="email" value="<?= e($email) ?>" required>
        <?php if (isset($loi['email'])): ?><span class="loi-o"><?= e($loi['email']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="otp">Mã xác thực OTP (6 chữ số từ Gmail) *</label>
        <input class="o-nhap" type="text" id="otp" name="otp" inputmode="numeric" pattern="\d{6}" maxlength="6"
               value="<?= e($otp) ?>" placeholder="VD: 482910" required>
        <?php if (isset($loi['otp'])): ?><span class="loi-o"><?= e($loi['otp']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="mat_khau_moi">Mật khẩu mới (tối thiểu 8 ký tự) *</label>
        <input class="o-nhap" type="password" id="mat_khau_moi" name="mat_khau_moi" minlength="8" required>
        <?php if (isset($loi['mat_khau_moi'])): ?><span class="loi-o"><?= e($loi['mat_khau_moi']) ?></span><?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="xac_nhan_mk">Xác nhận mật khẩu mới *</label>
        <input class="o-nhap" type="password" id="xac_nhan_mk" name="xac_nhan_mk" minlength="8" required>
        <?php if (isset($loi['xac_nhan_mk'])): ?><span class="loi-o"><?= e($loi['xac_nhan_mk']) ?></span><?php endif; ?>
      </div>

      <div class="flex-hang">
        <button type="submit" class="nut nut--chinh">Xác nhận đổi mật khẩu</button>
        <a class="nut nut--vien" href="quen-mat-khau.php">Gửi lại mã OTP</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
