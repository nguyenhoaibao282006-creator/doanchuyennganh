<?php
/**
 * dat-lai-mat-khau.php — Đặt mật khẩu mới qua mã xác thực dùng 1 lần (hết hạn sau 15 phút)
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

$token = trim(chuoi($_POST['token'] ?? $_GET['token'] ?? ''));
$banGhi = null;

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $st = db()->prepare(
        'SELECT r.id, r.nguoi_dung_id, u.email, u.ho_ten
         FROM dat_lai_mat_khau r
         JOIN nguoi_dung u ON u.id = r.nguoi_dung_id
         WHERE r.ma_hash = ? AND r.da_dung = 0 AND r.het_han > NOW() AND u.bi_khoa = 0'
    );
    $st->execute([hash('sha256', $token)]);
    $banGhi = $st->fetch() ?: null;
}

$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$banGhi) {
        $_SESSION['flash_loi'] = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.';
        header('Location: quen-mat-khau.php');
        exit;
    }

    $mkMoi = chuoi($_POST['mat_khau_moi'] ?? '');
    $mkXn  = chuoi($_POST['xac_nhan_mk'] ?? '');

    if (mb_strlen($mkMoi) < 8) {
        $loi['mat_khau_moi'] = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
    }
    if ($mkMoi !== $mkXn) {
        $loi['xac_nhan_mk'] = 'Mật khẩu xác nhận không khớp.';
    }

    if (!$loi) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?')
                ->execute([password_hash($mkMoi, PASSWORD_DEFAULT), $banGhi['nguoi_dung_id']]);
            $pdo->prepare('UPDATE dat_lai_mat_khau SET da_dung = 1 WHERE id = ?')
                ->execute([$banGhi['id']]);
            $pdo->prepare('DELETE FROM dang_nhap_sai WHERE email = ?')
                ->execute([$banGhi['email']]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        ghiLogBaoMat('dat_lai_mat_khau_ok', ['email' => $banGhi['email'], 'uid' => (int) $banGhi['nguoi_dung_id']]);
        $_SESSION['flash'] = 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.';
        header('Location: dang-nhap.php');
        exit;
    }
}

$tbOk = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$tieuDe = 'Đặt lại mật khẩu';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="hop doan-dai">
    <h1>🔒 Đặt lại mật khẩu mới</h1>

    <?php if ($tbOk): ?>
      <div class="thong-bao thong-bao--ok mt-2"><?= e($tbOk) ?></div>
    <?php endif; ?>

    <?php if (!$banGhi): ?>
      <div class="thong-bao thong-bao--loi mt-2">
        Liên kết đặt lại mật khẩu không hợp lệ, đã được sử dụng hoặc đã hết hạn (15 phút).
      </div>
      <div class="mt-2">
        <a class="nut nut--chinh" href="quen-mat-khau.php">Yêu cầu đặt lại mật khẩu mới</a>
        <a class="nut nut--vien" href="dang-nhap.php">Về trang đăng nhập</a>
      </div>
    <?php else: ?>
      <p class="chu-nho mb-2">Tài khoản: <strong><?= e($banGhi['ho_ten']) ?></strong> (<?= e($banGhi['email']) ?>)</p>

      <form method="post" action="dat-lai-mat-khau.php">
        <?= csrfField() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">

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
          <button type="submit" class="nut nut--chinh">Lưu mật khẩu mới</button>
          <a class="nut nut--vien" href="dang-nhap.php">Hủy</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
