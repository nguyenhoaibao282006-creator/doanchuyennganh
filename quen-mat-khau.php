<?php
/**
 * quen-mat-khau.php — Yêu cầu đặt lại mật khẩu (xác minh Email + SĐT, sinh token SHA-256 hết hạn 15 phút)
 */
require __DIR__ . '/inc/config.php';

if (nguoiDung() !== null) {
    header('Location: ho-so.php');
    exit;
}

// Tự đảm bảo bảng dat_lai_mat_khau tồn tại (tránh lỗi 500 trên môi trường chưa chạy lại schema)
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
$sdt   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim(chuoi($_POST['email'] ?? '')));
    $sdt   = preg_replace('/\D+/', '', trim(chuoi($_POST['sdt'] ?? '')));

    if (soLanSai('reset:' . $email) >= 5) {
        http_response_code(429);
        $loi = 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau 15 phút.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^0\d{8,10}$/', $sdt)) {
        $loi = 'Vui lòng nhập đúng định dạng email và số điện thoại đã đăng ký.';
    } else {
        $st = db()->prepare('SELECT id, sdt, bi_khoa FROM nguoi_dung WHERE email = ?');
        $st->execute([$email]);
        $nd = $st->fetch();

        $sdtDb = $nd ? preg_replace('/\D+/', '', (string) ($nd['sdt'] ?? '')) : '';

        if ($nd && $sdtDb !== '' && hash_equals($sdtDb, $sdt)) {
            if (!empty($nd['bi_khoa'])) {
                $loi = 'Tài khoản này đang bị khóa. Vui lòng liên hệ Ban quản trị.';
            } else {
                $token  = bin2hex(random_bytes(32));
                $maHash = hash('sha256', $token);

                $pdo = db();
                $pdo->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE nguoi_dung_id = ? AND da_dung = 0')
                    ->execute([$nd['id']]);
                $pdo->prepare('INSERT INTO dat_lai_mat_khau (nguoi_dung_id, ma_hash, het_han) VALUES (?, ?, NOW() + INTERVAL 15 MINUTE)')
                    ->execute([$nd['id'], $maHash]);
                $pdo->prepare('DELETE FROM dang_nhap_sai WHERE email = ?')->execute(['reset:' . $email]);

                ghiLogBaoMat('yeu_cau_dat_lai_mk', ['email' => $email, 'uid' => (int) $nd['id']]);
                $_SESSION['flash'] = 'Đã xác minh tài khoản thành công! Hãy đặt mật khẩu mới trong vòng 15 phút.';
                header('Location: dat-lai-mat-khau.php?token=' . urlencode($token));
                exit;
            }
        } else {
            ghiLanSai('reset:' . $email);
            $loi = 'Thông tin email hoặc số điện thoại không khớp với tài khoản nào trong hệ thống.';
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
    <p class="chu-nho mb-2">Nhập chính xác <strong>Email</strong> và <strong>Số điện thoại (Zalo)</strong> bạn đã dùng khi đăng ký tài khoản để xác minh và tạo mật khẩu mới.</p>

    <?php if ($loi || $tbLoi): ?>
      <div class="thong-bao thong-bao--loi" aria-live="polite"><?= e($loi ?: $tbLoi) ?></div>
    <?php endif; ?>

    <form method="post" action="quen-mat-khau.php">
      <?= csrfField() ?>

      <div class="nhom-o">
        <label for="email">Email đăng ký *</label>
        <input class="o-nhap" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="VD: an@ued.vn" required>
      </div>

      <div class="nhom-o">
        <label for="sdt">Số điện thoại đã đăng ký *</label>
        <input class="o-nhap" type="tel" id="sdt" name="sdt" value="<?= e($sdt) ?>" placeholder="VD: 0905123456" required>
      </div>

      <div class="flex-hang">
        <button type="submit" class="nut nut--chinh">Xác minh &amp; Đặt lại mật khẩu</button>
        <a class="nut nut--vien" href="dang-nhap.php">← Quay lại đăng nhập</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
