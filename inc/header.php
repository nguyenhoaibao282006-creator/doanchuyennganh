<?php
/**
 * inc/header.php — Phần đầu trang dùng chung (Logo, Menu, Danh sách hẹn, Tài khoản)
 * Biến nhận vào: $tieuDe, $trang, $goc (mặc định '')
 */
$goc   ??= '';
$trang ??= '';
$tieuDe ??= 'Tìm phòng trọ sinh viên Đà Nẵng';

$hen = new App\Services\DanhSachHen();
$nd  = nguoiDung();

$menu = [
    'index'      => 'Trang chủ',
    'danh-sach'  => 'Tìm phòng',
    'gioi-thieu' => 'Giới thiệu',
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Website tìm kiếm và đặt lịch xem phòng trọ dành cho sinh viên tại TP. Đà Nẵng — Đồ án CNTT ĐH Sư Phạm Đà Nẵng.">
  <meta name="csrf-token" content="<?= csrfToken() ?>">
  <title><?= e($tieuDe) ?> | Trọ Sinh Viên Đà Nẵng</title>
  <link rel="icon" type="image/svg+xml" href="<?= e($goc) ?>favicon.svg">
  <link rel="shortcut icon" href="<?= e($goc) ?>favicon.svg">
  <link rel="stylesheet" href="<?= e($goc) ?>css/01-bien.css">
  <link rel="stylesheet" href="<?= e($goc) ?>css/02-chuan-hoa.css">
  <link rel="stylesheet" href="<?= e($goc) ?>css/03-bo-cuc.css">
  <link rel="stylesheet" href="<?= e($goc) ?>css/04-thanh-phan.css">
  <link rel="stylesheet" href="<?= e($goc) ?>css/05-tien-ich.css">
  <?php if (!empty($dungBanDo)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <?php endif; ?>
</head>
<body class="trang">
<header class="dau-trang">
  <div class="bao dau-trang__noi-dung">
    <a class="logo" href="<?= e($goc) ?>index.php" aria-label="Về trang chủ Trọ Sinh Viên Đà Nẵng">
      <img class="logo__icon" src="<?= e($goc) ?>favicon.svg" alt="" width="40" height="40">
      <span>
        <span class="logo__ten">Trọ <span>Sinh Viên</span></span>
        <span class="logo__phu">Đại học Đà Nẵng</span>
      </span>
    </a>

    <button type="button" class="nut-menu" id="nut-menu" aria-expanded="false" aria-controls="menu-chinh">
      ☰ Menu
    </button>

    <div class="dieu-huong" id="menu-chinh">
      <nav aria-label="Menu chính">
        <ul class="menu">
          <?php foreach ($menu as $tep => $nhan): ?>
            <li>
              <a class="menu__link"
                 href="<?= e($goc . $tep) ?>.php"
                 <?= $tep === $trang ? 'aria-current="page"' : '' ?>>
                <?= e($nhan) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>

      <div class="hanh-dong-header">
        <?php if (duocDungDanhSachHen($nd)): ?>
          <?php $soSoSanh = is_array($_SESSION['so_sanh'] ?? null) ? count($_SESSION['so_sanh']) : 0; ?>
          <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>so-sanh.php">
            ⚖️ So sánh (<?= $soSoSanh ?>)
          </a>
          <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>dat-lich.php" id="nut-dem-hen">
            📅 Hẹn xem (<span id="so-phong-hen"><?= $hen->soMon() ?></span>)
          </a>
        <?php endif; ?>

        <?php if ($nd !== null): ?>
          <?php if (coQuyen('yeu_thich', $nd)): ?>
            <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>yeu-thich.php">
              ❤️ Yêu thích
            </a>
            <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>dat-coc.php">
              💳 Đặt cọc
            </a>
          <?php endif; ?>
          <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>lich-hen.php">
            <?= match ($nd['vai_tro']) {
                'quan_tri' => '📋 Lịch hẹn',
                'chu_tro'  => '📋 Lịch hẹn khách',
                default    => '📋 Lịch hẹn',
            } ?>
          </a>
          <?php if ($nd['vai_tro'] === 'quan_tri'): ?>
            <a class="nut nut--tim nut--nho" href="<?= e($goc) ?>quan-tri.php">
              🛡️ Quản trị
            </a>
            <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>danh-muc.php">
              ⚙️ Danh mục
            </a>
          <?php elseif ($nd['vai_tro'] === 'chu_tro'): ?>
            <a class="nut nut--cam nut--nho" href="<?= e($goc) ?>them-phong.php">
              + Đăng tin
            </a>
            <a class="nut nut--tim nut--nho" href="<?= e($goc) ?>quan-tri.php">
              🏢 Quản lý phòng
            </a>
          <?php endif; ?>
          <a class="nut nut--vien nut--nho" href="<?= e($goc) ?>ho-so.php">
            👤 <?= e($nd['ho_ten']) ?>
          </a>
          <form method="post" action="<?= e($goc) ?>dang-xuat.php" class="form-noi-tuyen">
            <?= csrfField() ?>
            <button type="submit" class="nut nut--do nut--nho">Đăng xuất</button>
          </form>
        <?php else: ?>
          <a class="nut nut--chinh nut--nho" href="<?= e($goc) ?>dang-nhap.php">Đăng nhập</a>
          <a class="nut nut--cam nut--nho" href="<?= e($goc) ?>dang-ky.php">Đăng ký</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
<main>
