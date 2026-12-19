<?php
/**
 * dang-nhap.php — Đăng nhập an toàn (chống brute-force 5 lần / 15 phút -> 429, session_regenerate_id)
 */
require __DIR__ . '/inc/config.php';

if (nguoiDung() !== null) {
    header('Location: index.php');
    exit;
}

// Lưu trang quay lại nếu người dùng bấm từ trang chi tiết phòng
$next = chuoi($_GET['next'] ?? '');
if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//') && !str_contains($next, '\\')) {
    $_SESSION['sau_dang_nhap'] = $next;
}

$loi   = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim(chuoi($_POST['email'] ?? '')));
    $mk    = chuoi($_POST['mat_khau'] ?? '');

    if (soLanSai($email) >= 5) {
        http_response_code(429);
        $loi = 'Sai quá nhiều lần, hãy thử lại sau 15 phút.';
    } else {
        $st = db()->prepare('SELECT id, mat_khau, vai_tro, bi_khoa FROM nguoi_dung WHERE email = ?');
        $st->execute([$email]);
        $nd = $st->fetch();

        if ($nd && password_verify($mk, $nd['mat_khau'])) {
            if (!empty($nd['bi_khoa'])) {
                ghiLogBaoMat('dang_nhap_tai_khoan_khoa', ['email' => $email]);
                $loi = 'Tài khoản của bạn đã bị khóa do vi phạm quy định. Vui lòng liên hệ Ban quản trị.';
            } else {
                if (password_needs_rehash($nd['mat_khau'], PASSWORD_DEFAULT)) {
                    $moi = password_hash($mk, PASSWORD_DEFAULT);
                    db()->prepare('UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?')->execute([$moi, $nd['id']]);
                }
                db()->prepare('DELETE FROM dang_nhap_sai WHERE email = ?')->execute([$email]);
                dangNhap((int) $nd['id']);
                header('Location: ' . trangSauDangNhap($nd));
                exit;
            }
        } else {
            ghiLanSai($email);
            $loi = 'Sai email hoặc mật khẩu.';
        }
    }
}

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDe = 'Đăng nhập';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="hop doan-dai">
    <h1>Đăng nhập hệ thống</h1>
    <p class="chu-nho mb-2">Tài khoản thử (mật khẩu <code>matkhau123</code>): <strong>admin@ued.vn</strong> (Quản trị), <strong>nguyenhoaibao@gmail.com</strong> (Chủ trọ) hoặc <strong>an@ued.vn</strong> / <strong>lan@ued.vn</strong> (Sinh viên).</p>

    <?php if ($tbOk): ?>
      <div class="thong-bao thong-bao--ok" aria-live="polite"><?= e($tbOk) ?></div>
    <?php endif; ?>
    <?php if ($loi || $tbLoi): ?>
      <div class="thong-bao thong-bao--loi" aria-live="polite"><?= e($loi ?: $tbLoi) ?></div>
    <?php endif; ?>

    <form method="post" action="dang-nhap.php">
      <?= csrfField() ?>

      <div class="nhom-o">
        <label for="email">Email đăng nhập</label>
        <input class="o-nhap" type="email" id="email" name="email" value="<?= e($email) ?>" required>
      </div>

      <div class="nhom-o">
        <label for="mat_khau">Mật khẩu</label>
        <input class="o-nhap" type="password" id="mat_khau" name="mat_khau" required>
      </div>

      <div class="flex-hang">
        <button type="submit" class="nut nut--chinh">Đăng nhập</button>
        <a class="nut nut--vien" href="dang-ky.php">Chưa có tài khoản? Đăng ký</a>
        <a class="chu-xanh chu-nho" href="quen-mat-khau.php"><strong>Quên mật khẩu?</strong></a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
