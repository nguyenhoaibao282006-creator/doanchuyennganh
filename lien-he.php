<?php
/**
 * lien-he.php — Biểu mẫu liên hệ: kiểm tra phía máy chủ, upload ảnh an toàn (finfo <= 2MB), PRG + flash
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoLienHe;

$du  = ['hoten' => '', 'email' => '', 'sdt' => '', 'noidung' => ''];
$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $du = [
        'hoten'   => trim(chuoi($_POST['hoten'] ?? '')),
        'email'   => trim(chuoi($_POST['email'] ?? '')),
        'sdt'     => trim(chuoi($_POST['sdt'] ?? '')),
        'noidung' => trim(chuoi($_POST['noidung'] ?? '')),
    ];

    if (mb_strlen($du['hoten']) < 2 || mb_strlen($du['hoten']) > 100) {
        $loi['hoten'] = 'Họ tên phải từ 2 đến 100 ký tự.';
    }
    if (!filter_var($du['email'], FILTER_VALIDATE_EMAIL)) {
        $loi['email'] = 'Email không đúng định dạng.';
    }
    if (!preg_match('/^0\d{8,10}$/', $du['sdt'])) {
        $loi['sdt'] = 'Số điện thoại phải bắt đầu bằng 0 (9 – 11 số).';
    }
    if (mb_strlen($du['noidung']) < 5 || mb_strlen($du['noidung']) > 2000) {
        $loi['noidung'] = 'Nội dung liên hệ từ 5 đến 2000 ký tự.';
    }

    // Kiểm tra ảnh tải lên (không bắt buộc)
    $tenAnh = null;
    if (isset($_FILES['anh']) && $_FILES['anh']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['anh'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $loi['anh'] = 'Lỗi khi tải tệp lên máy chủ.';
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $loi['anh'] = 'Ảnh vượt quá kích thước tối đa 2 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($f['tmp_name']);
            $choPhep = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($choPhep[$mime])) {
                $loi['anh'] = 'Chỉ chấp nhận tệp ảnh thật định dạng JPG, PNG hoặc WebP.';
            } elseif (!$loi) {
                $tenAnh = bin2hex(random_bytes(16)) . '.' . $choPhep[$mime];
                move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $tenAnh);
            }
        }
    }

    if (!$loi) {
        $kho = new KhoLienHe(db());
        $kho->them([
            'ho_ten'   => $du['hoten'],
            'email'    => $du['email'],
            'sdt'      => $du['sdt'],
            'noi_dung' => $du['noidung'],
            'anh'      => $tenAnh,
        ]);
        $_SESSION['flash'] = 'Đã gửi liên hệ thành công, cảm ơn bạn!';
        header('Location: lien-he.php');
        exit;
    }
}

$tb = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$tieuDe = 'Liên hệ hỗ trợ';
$trang  = 'lien-he';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <h1>Liên hệ &amp; Góp ý tìm trọ Đà Nẵng</h1>
  <p class="chu-nho mb-2">Mọi thắc mắc về phòng trọ, đăng tin hoặc phản ánh lừa đảo sẽ được phản hồi nhanh chóng.</p>

  <?php if ($tb): ?>
    <div class="thong-bao thong-bao--ok" aria-live="polite"><?= e($tb) ?></div>
  <?php endif; ?>

  <div class="luoi-2">
    <form class="hop" method="post" action="lien-he.php" enctype="multipart/form-data">
      <?= csrfField() ?>

      <div class="nhom-o">
        <label for="hoten">Họ và tên *</label>
        <input class="o-nhap" type="text" id="hoten" name="hoten" value="<?= e($du['hoten']) ?>" required>
        <?php if (isset($loi['hoten'])): ?>
          <span class="loi-o"><?= e($loi['hoten']) ?></span>
        <?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="email">Địa chỉ Email *</label>
        <input class="o-nhap" type="email" id="email" name="email" value="<?= e($du['email']) ?>" required>
        <?php if (isset($loi['email'])): ?>
          <span class="loi-o"><?= e($loi['email']) ?></span>
        <?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="sdt">Số điện thoại (Zalo) *</label>
        <input class="o-nhap" type="tel" id="sdt" name="sdt" value="<?= e($du['sdt']) ?>" required>
        <?php if (isset($loi['sdt'])): ?>
          <span class="loi-o"><?= e($loi['sdt']) ?></span>
        <?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="noidung">Nội dung liên hệ *</label>
        <textarea class="o-nhap" id="noidung" name="noidung" rows="4" required><?= e($du['noidung']) ?></textarea>
        <?php if (isset($loi['noidung'])): ?>
          <span class="loi-o"><?= e($loi['noidung']) ?></span>
        <?php endif; ?>
      </div>

      <div class="nhom-o">
        <label for="anh">Đính kèm ảnh minh họa (JPG/PNG/WebP, ≤ 2 MB, không bắt buộc)</label>
        <input class="o-nhap" type="file" id="anh" name="anh" accept="image/jpeg,image/png,image/webp">
        <?php if (isset($loi['anh'])): ?>
          <span class="loi-o"><?= e($loi['anh']) ?></span>
        <?php endif; ?>
      </div>

      <button type="submit" class="nut nut--chinh">Gửi liên hệ</button>
    </form>

    <aside class="hop">
      <h2>Thông tin Ban quản trị</h2>
      <p class="mt-1"><strong>Trường Đại học Sư Phạm – Đại học Đà Nẵng</strong></p>
      <p class="chu-nho">Địa chỉ: 459 Tôn Đức Thắng, Q. Liên Chiểu, TP. Đà Nẵng</p>
      <p class="chu-nho">Sinh viên thực hiện: Nguyễn Hoài Bảo (Lớp 24CNTT2)</p>
      <p class="chu-nho">Giảng viên hướng dẫn: ThS. Nguyễn Trần Quốc Vinh</p>
      <p class="chu-nho mt-1">Hotline hỗ trợ: <strong>0905 123 456</strong></p>
    </aside>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
