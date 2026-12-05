<?php
/**
 * thanhvien/24CNTT2_bao/gioithieu.php — Trang cá nhân Nguyễn Hoài Bảo (Phần B Bài 5–7)
 * Chức năng PHP + MySQL: (1) Sổ lưu bút tv_luu_but có phân trang & phân quyền chủ trang xóa;
 * (2) Lọc danh sách kỹ năng theo nhóm qua tham số GET ?nhom= + bộ đếm lượt xem phiên.
 * Cách thử: mở ?trang=2, gửi lưu bút, đăng nhập an@ued.vn (matkhau123) để thấy nút Xóa.
 */
require __DIR__ . '/../../inc/config.php';

const MSSV = '24CNTT2001';
$goc = '../../';

$st = db()->prepare('SELECT ho_ten, lop, nguoi_dung_id FROM thanh_vien WHERE mssv = ?');
$st->execute([MSSV]);
$tv = $st->fetch();
$laChuTrang = $tv && (nguoiDung()['id'] ?? 0) === (int) $tv['nguoi_dung_id'];

// Bộ đếm lượt xem theo phiên
if (!isset($_SESSION['luot_xem_bao'])) {
    $_SESSION['luot_xem_bao'] = true;
    $_SESSION['tong_xem_bao'] = ($_SESSION['tong_xem_bao'] ?? 0) + 1;
}

$loi = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $xoa = filter_var($_POST['xoa'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($xoa && $laChuTrang) {
        db()->prepare('DELETE FROM tv_luu_but WHERE id = ? AND mssv = ?')->execute([$xoa, MSSV]);
        $_SESSION['flash'] = 'Đã xóa lời nhắn khỏi sổ lưu bút.';
        header('Location: gioithieu.php');
        exit;
    } elseif ($xoa && !$laChuTrang) {
        ghiLogBaoMat('cam_truy_cap', ['trang' => $_SERVER['REQUEST_URI'] ?? '']);
        http_response_code(403);
        exit('Bạn không có quyền xóa lời nhắn trên trang này.');
    } else {
        $ten  = trim(chuoi($_POST['ten'] ?? ''));
        $nhan = trim(chuoi($_POST['loi_nhan'] ?? ''));
        if ($ten === '' || mb_strlen($ten) > 50) {
            $loi['ten'] = 'Tên dài 1 – 50 ký tự.';
        }
        if ($nhan === '' || mb_strlen($nhan) > 500) {
            $loi['loi_nhan'] = 'Lời nhắn dài 1 – 500 ký tự.';
        }
        if (!$loi) {
            db()->prepare('INSERT INTO tv_luu_but (mssv, ten_khach, loi_nhan) VALUES (?, ?, ?)')
                ->execute([MSSV, $ten, $nhan]);
            $_SESSION['flash'] = 'Cảm ơn bạn đã ghi lưu bút!';
            header('Location: gioithieu.php');
            exit;
        }
    }
}

// Phân trang sổ lưu bút (5 lời nhắn/trang)
$stCount = db()->prepare('SELECT COUNT(*) FROM tv_luu_but WHERE mssv = ?');
$stCount->execute([MSSV]);
$soTrang = max(1, (int) ceil($stCount->fetchColumn() / 5));
$hienTai = filter_var($_GET['trang'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 1]]);
$hienTai = min($hienTai, $soTrang);

$stDs = db()->prepare(
    'SELECT id, ten_khach, loi_nhan, thoi_gian
     FROM tv_luu_but WHERE mssv = ?
     ORDER BY thoi_gian DESC, id DESC
     LIMIT 5 OFFSET ?'
);
$stDs->execute([MSSV, ($hienTai - 1) * 5]);
$dsLoiNhan = $stDs->fetchAll();

// Danh sách kỹ năng lọc theo ?nhom=
$nhom = chuoi($_GET['nhom'] ?? 'tat_ca');
$tatCaKyNang = [
    ['ten' => 'HTML5 ngữ nghĩa & Accessibility', 'nhom' => 'frontend'],
    ['ten' => 'CSS3 Responsive (Grid, Flexbox)', 'nhom' => 'frontend'],
    ['ten' => 'JavaScript ES6+ (Fetch, DOM)', 'nhom' => 'frontend'],
    ['ten' => 'PHP 8.3 & Composer PSR-4', 'nhom' => 'backend'],
    ['ten' => 'MySQL PDO & Bảo mật OWASP', 'nhom' => 'backend'],
];
$kyNangLoc = $nhom === 'tat_ca'
    ? $tatCaKyNang
    : array_filter($tatCaKyNang, fn($k) => $k['nhom'] === $nhom);

$tbOk = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$tieuDe  = 'Nguyễn Hoài Bảo (24CNTT2)';
$trang   = 'gioi-thieu';
$jsTrang = ['thanhvien/24CNTT2_bao/js/canhan.js'];
require __DIR__ . '/../../inc/header.php';
?>
<link rel="stylesheet" href="<?= e($goc) ?>thanhvien/24CNTT2_bao/css/canhan.css">

<section class="bao khoang-muc">
  <p class="mb-2">
    <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>gioi-thieu.php">← Quay lại Giới thiệu nhóm</a>
  </p>

  <div class="luoi-2">
    <article class="hop">
      <span class="nhan nhan--xanh">MSSV: <?= e(MSSV) ?> • Lớp 24CNTT2</span>
      <h1 class="mt-2">Nguyễn Hoài Bảo</h1>
      <p class="chu-nho">Sinh viên Khoa Toán – Tin / CNTT, Trường Đại học Sư Phạm – Đại học Đà Nẵng.</p>
      <p class="mt-1">
        Email: <strong id="email-bao">hoaibao.24cntt2@ued.udn.vn</strong>
        <button type="button" class="nut nut--vien nut--nho" id="nut-copy-email">📋 Sao chép email</button>
        <span id="tb-copy" class="chu-xanh chu-nho" aria-live="polite"></span>
      </p>

      <h2 class="mt-3">Kỹ năng chuyên môn (Lọc GET)</h2>
      <div class="flex-hang mt-1 mb-2">
        <a class="nut nut--nho <?= $nhom === 'tat_ca' ? 'nut--chinh' : 'nut--vien' ?>" href="?nhom=tat_ca">Tất cả</a>
        <a class="nut nut--nho <?= $nhom === 'frontend' ? 'nut--chinh' : 'nut--vien' ?>" href="?nhom=frontend">Frontend</a>
        <a class="nut nut--nho <?= $nhom === 'backend' ? 'nut--chinh' : 'nut--vien' ?>" href="?nhom=backend">Backend</a>
      </div>
      <ul class="ds-ky-nang">
        <?php foreach ($kyNangLoc as $kn): ?>
          <li>✅ <?= e($kn['ten']) ?></li>
        <?php endforeach; ?>
      </ul>

      <h2 class="mt-3">Thời khóa biểu học phần</h2>
      <div class="khung-bang mt-1">
        <table class="bang">
          <thead>
            <tr>
              <th>Thứ</th>
              <th>Môn học</th>
              <th>Phòng</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Thứ 2</td>
              <td>Thiết kế và Lập trình Web</td>
              <td>B3-204</td>
            </tr>
            <tr>
              <td>Thứ 4</td>
              <td>Cơ sở dữ liệu MySQL</td>
              <td>A2-105</td>
            </tr>
          </tbody>
        </table>
      </div>
    </article>

    <aside class="hop">
      <h2>Sổ lưu bút (MySQL: <code>tv_luu_but</code>)</h2>
      <?php if ($tbOk): ?>
        <div class="thong-bao thong-bao--ok mt-1"><?= e($tbOk) ?></div>
      <?php endif; ?>

      <form method="post" action="gioithieu.php" class="mt-2">
        <?= csrfField() ?>
        <div class="nhom-o">
          <label for="ten_khach">Tên của bạn *</label>
          <input class="o-nhap" type="text" id="ten_khach" name="ten" value="<?= e($_POST['ten'] ?? '') ?>" required>
          <?php if (isset($loi['ten'])): ?><span class="loi-o"><?= e($loi['ten']) ?></span><?php endif; ?>
        </div>
        <div class="nhom-o">
          <label for="loi_nhan">Lời nhắn *</label>
          <textarea class="o-nhap" id="loi_nhan" name="loi_nhan" rows="3" required><?= e($_POST['loi_nhan'] ?? '') ?></textarea>
          <?php if (isset($loi['loi_nhan'])): ?><span class="loi-o"><?= e($loi['loi_nhan']) ?></span><?php endif; ?>
        </div>
        <button type="submit" class="nut nut--chinh">Gửi lưu bút</button>
      </form>

      <div class="mt-3">
        <?php foreach ($dsLoiNhan as $ln): ?>
          <div class="hop mb-2">
            <div class="flex-hang">
              <strong><?= e($ln['ten_khach']) ?></strong>
              <span class="chu-nho"><?= e($ln['thoi_gian']) ?></span>
            </div>
            <p class="mt-1"><?= nl2br(e($ln['loi_nhan'])) ?></p>
            <?php if ($laChuTrang): ?>
              <form method="post" action="gioithieu.php" class="mt-1">
                <?= csrfField() ?>
                <input type="hidden" name="xoa" value="<?= (int) $ln['id'] ?>">
                <button type="submit" class="nut nut--do nut--nho">Xóa lời nhắn</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <?php if ($soTrang > 1): ?>
          <div class="phan-trang">
            <?php for ($i = 1; $i <= $soTrang; $i++): ?>
              <?php if ($i === $hienTai): ?>
                <span class="hien-tai"><?= $i ?></span>
              <?php else: ?>
                <a href="?trang=<?= $i ?>"><?= $i ?></a>
              <?php endif; ?>
            <?php endfor; ?>
          </div>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</section>

<?php require __DIR__ . '/../../inc/footer.php'; ?>
