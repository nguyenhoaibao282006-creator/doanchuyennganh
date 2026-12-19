<?php
/**
 * quen-mat-khau.php — Nhập Email để nhận mã OTP 6 số gửi về Gmail (hết hạn 10 phút)
 */
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/mail.php';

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

$loi   = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim(chuoi($_POST['email'] ?? '')));

    if (soLanSai('otp_send:' . $email) >= 5) {
        http_response_code(429);
        $loi = 'Bạn đã yêu cầu gửi mã quá nhiều lần. Vui lòng thử lại sau 15 phút.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loi = 'Vui lòng nhập đúng định dạng địa chỉ email.';
    } else {
        $st = db()->prepare('SELECT id, ho_ten, bi_khoa FROM nguoi_dung WHERE email = ?');
        $st->execute([$email]);
        $nd = $st->fetch();

        if (!$nd) {
            ghiLanSai('otp_send:' . $email);
            $loi = 'Không tìm thấy tài khoản nào đăng ký với email này.';
        } elseif (!empty($nd['bi_khoa'])) {
            $loi = 'Tài khoản này đang bị khóa. Vui lòng liên hệ Ban quản trị.';
        } else {
            $otp    = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $maHash = hash('sha256', $email . '|' . $otp);

            [$daGui, $loiMail] = guiEmailOtp($email, $nd['ho_ten'], $otp);
            if (!$daGui) {
                $loi = $loiMail;
            } else {
                $pdo = db();
                $pdo->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE nguoi_dung_id = ? AND da_dung = 0')
                    ->execute([$nd['id']]);
                $pdo->prepare('INSERT INTO dat_lai_mat_khau (nguoi_dung_id, ma_hash, het_han) VALUES (?, ?, NOW() + INTERVAL 10 MINUTE)')
                    ->execute([$nd['id'], $maHash]);

                ghiLanSai('otp_send:' . $email);
                ghiLogBaoMat('gui_otp_gmail', ['email' => $email, 'uid' => (int) $nd['id']]);

                $_SESSION['reset_email'] = $email;
                $_SESSION['flash'] = "Đã gửi mã xác thực 6 số về Gmail $email! Vui lòng kiểm tra hộp thư đến (hoặc mục Spam).";
                header('Location: dat-lai-mat-khau.php');
                exit;
            }
        }
    }
}

$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash_loi']);

$tieuDe = 'Quên mật khẩu';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="hop doan-dai">
    <h1>🔑 Quên mật khẩu</h1>
    <p class="chu-nho mb-2">Nhập địa chỉ <strong>Gmail / Email</strong> đã đăng ký. Hệ thống sẽ gửi mã xác thực gồm <strong>6 chữ số</strong> (hiệu lực 10 phút) về hộp thư của bạn.</p>

    <?php if ($loi || $tbLoi): ?>
      <div class="thong-bao thong-bao--loi" aria-live="polite"><?= e($loi ?: $tbLoi) ?></div>
    <?php endif; ?>

    <form method="post" action="quen-mat-khau.php">
      <?= csrfField() ?>

      <div class="nhom-o">
        <label for="email">Địa chỉ Email / Gmail đã đăng ký *</label>
        <input class="o-nhap" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="VD: nguyenhoaibao@gmail.com" required>
      </div>

      <div class="flex-hang">
        <button type="submit" class="nut nut--chinh">📧 Gửi mã xác thực về Gmail</button>
        <a class="nut nut--vien" href="dat-lai-mat-khau.php">Đã có mã? Nhập mã ngay</a>
        <a class="chu-nho" href="dang-nhap.php">← Quay lại đăng nhập</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
