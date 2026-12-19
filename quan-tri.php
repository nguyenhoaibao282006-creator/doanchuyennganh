<?php
/**
 * quan-tri.php — Dashboard Chủ trọ & Quản trị viên:
 *  - Thống kê tổng quan (phòng, lượt xem, lượt liên hệ, người dùng, giao dịch đặt cọc, khiếu nại)
 *  - Quản lý phòng trọ (đổi tình trạng thuê, Admin duyệt/từ chối & gắn tích xanh xác thực)
 *  - Xử lý lịch hẹn xem phòng & giao dịch đặt cọc QR
 *  - Admin xử lý báo cáo vi phạm, khóa/mở khóa tài khoản & xem liên hệ
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;
use App\Data\KhoLienHe;

$nd = yeuCauChucNang('quan_ly_phong');
$laAdmin = $nd['vai_tro'] === 'quan_tri';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = chuoi($_POST['hanh_dong'] ?? '');

    // Chủ trọ & Admin: cập nhật nhanh tình trạng thuê (Còn trống / Đã đặt cọc / Đã thuê)
    if ($hanhDong === 'doi_tinh_trang_thue') {
        $pid = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $tt  = chuoi($_POST['tinh_trang_thue'] ?? '');
        if ($pid && in_array($tt, ['con_trong', 'da_coc', 'da_thue'], true)) {
            if ($laAdmin) {
                $st = db()->prepare('UPDATE phong_tro SET tinh_trang_thue = ? WHERE id = ?');
                $st->execute([$tt, $pid]);
            } else {
                $st = db()->prepare('UPDATE phong_tro SET tinh_trang_thue = ? WHERE id = ? AND nguoi_dung_id = ?');
                $st->execute([$tt, $pid, $nd['id']]);
            }
            $_SESSION['flash'] = "Đã cập nhật tình trạng thuê phòng #$pid.";
        }
        header('Location: quan-tri.php');
        exit;
    }

    if ($laAdmin) {
        if ($hanhDong === 'duyet_phong') {
            $pid = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $tt  = chuoi($_POST['trang_thai'] ?? '');
            $lyDo = trim(chuoi($_POST['ly_do_tu_choi'] ?? ''));

            if ($pid && in_array($tt, ['da_duyet', 'tu_choi'], true)) {
                $lyDoLuu = $tt === 'tu_choi' ? ($lyDo !== '' ? mb_substr($lyDo, 0, 500) : 'Thông tin chưa đạt yêu cầu kiểm duyệt.') : null;
                db()->prepare('UPDATE phong_tro SET trang_thai = ?, ly_do_tu_choi = ? WHERE id = ?')
                    ->execute([$tt, $lyDoLuu, $pid]);
                $_SESSION['flash'] = $tt === 'da_duyet'
                    ? "Đã duyệt phòng #$pid hiển thị công khai!"
                    : "Đã từ chối phòng #$pid.";
            }
            header('Location: quan-tri.php' . (chuoi($_POST['quay_ve_tt'] ?? '') ? '?tt=' . urlencode(chuoi($_POST['quay_ve_tt'])) : ''));
            exit;
        }

        // Gắn / bỏ nhãn "Phòng đã xác thực" (tích xanh)
        if ($hanhDong === 'xac_thuc_phong') {
            $pid = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($pid) {
                $st = db()->prepare('SELECT da_xac_thuc FROM phong_tro WHERE id = ?');
                $st->execute([$pid]);
                $cu = $st->fetchColumn();
                if ($cu !== false) {
                    $moi = $cu ? 0 : 1;
                    db()->prepare('UPDATE phong_tro SET da_xac_thuc = ? WHERE id = ?')->execute([$moi, $pid]);
                    $_SESSION['flash'] = $moi ? "Đã gắn tích xanh xác thực cho phòng #$pid!" : "Đã bỏ tích xanh phòng #$pid.";
                }
            }
            header('Location: quan-tri.php' . (chuoi($_POST['quay_ve_tt'] ?? '') ? '?tt=' . urlencode(chuoi($_POST['quay_ve_tt'])) : ''));
            exit;
        }

        // Xử lý báo cáo / khiếu nại từ sinh viên
        if ($hanhDong === 'xu_ly_bao_cao') {
            $bcId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $ttBc = chuoi($_POST['trang_thai'] ?? '');
            $ghiChu = mb_substr(trim(chuoi($_POST['ghi_chu_admin'] ?? '')), 0, 500);
            if ($bcId && in_array($ttBc, ['da_xu_ly', 'bo_qua'], true)) {
                db()->prepare('UPDATE bao_cao SET trang_thai = ?, ghi_chu_admin = ? WHERE id = ?')
                    ->execute([$ttBc, $ghiChu, $bcId]);
                $_SESSION['flash'] = "Đã cập nhật trạng thái báo cáo #$bcId.";
            }
            header('Location: quan-tri.php#bao-cao-vi-pham');
            exit;
        }

        if ($hanhDong === 'khoa_tai_khoan') {
            $uid = filter_var($_POST['uid'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($uid && $uid !== (int) $nd['id']) {
                $stKhoa = db()->prepare('SELECT bi_khoa FROM nguoi_dung WHERE id = ?');
                $stKhoa->execute([$uid]);
                $hienTaiKhoa = $stKhoa->fetchColumn();
                if ($hienTaiKhoa !== false) {
                    $moi = $hienTaiKhoa ? 0 : 1;
                    db()->prepare('UPDATE nguoi_dung SET bi_khoa = ? WHERE id = ?')->execute([$moi, $uid]);
                    $_SESSION['flash'] = $moi ? "Đã khóa tài khoản #$uid." : "Đã mở khóa tài khoản #$uid.";
                }
            } elseif ($uid === (int) $nd['id']) {
                $_SESSION['flash_loi'] = 'Bạn không thể tự khóa tài khoản của chính mình.';
            }
            header('Location: quan-tri.php#quan-ly-nguoi-dung');
            exit;
        }
    }
}

// Thống kê tổng quan phòng
$sqlTk = "SELECT COUNT(*) AS tong,
                 SUM(trang_thai = 'cho_duyet') AS cho_duyet,
                 SUM(trang_thai = 'da_duyet') AS da_duyet,
                 SUM(trang_thai = 'tu_choi') AS tu_choi,
                 SUM(da_xac_thuc = 1) AS xac_thuc,
                 COALESCE(SUM(luot_xem), 0) AS tong_xem,
                 COALESCE(SUM(luot_lien_he), 0) AS tong_lien_he
          FROM phong_tro" . ($laAdmin ? '' : ' WHERE nguoi_dung_id = ?');
$stTk = db()->prepare($sqlTk);
$stTk->execute($laAdmin ? [] : [$nd['id']]);
$tkPhong = $stTk->fetch();

// Lịch hẹn xem phòng
if ($laAdmin) {
    $dsLichHen = db()->query(
        "SELECT lh.*, GROUP_CONCAT(CONCAT(p.tieu_de, ' (x', ct.so_luong, ')') SEPARATOR ' • ') AS ten_phong
         FROM lich_hen lh
         LEFT JOIN chi_tiet_lich_hen ct ON lh.id = ct.lich_hen_id
         LEFT JOIN phong_tro p ON p.id = ct.phong_tro_id
         GROUP BY lh.id
         ORDER BY lh.id DESC
         LIMIT 20"
    )->fetchAll();
} else {
    $stLh = db()->prepare(
        "SELECT lh.*, GROUP_CONCAT(CONCAT(p.tieu_de, ' (x', ct.so_luong, ')') SEPARATOR ' • ') AS ten_phong
         FROM lich_hen lh
         JOIN chi_tiet_lich_hen ct ON lh.id = ct.lich_hen_id
         JOIN phong_tro p ON p.id = ct.phong_tro_id
         WHERE p.nguoi_dung_id = ?
         GROUP BY lh.id
         ORDER BY lh.id DESC
         LIMIT 20"
    );
    $stLh->execute([$nd['id']]);
    $dsLichHen = $stLh->fetchAll();
}
$soLichChoDuyet = count(array_filter($dsLichHen, fn($x) => $x['trang_thai'] === 'cho_duyet'));

// Giao dịch đặt cọc
$sqlCoc = 'SELECT dc.*, p.tieu_de, sv.ho_ten AS ten_sv, sv.sdt AS sdt_sv
           FROM dat_coc dc
           JOIN phong_tro p ON p.id = dc.phong_tro_id
           JOIN nguoi_dung sv ON sv.id = dc.nguoi_dung_id '
        . ($laAdmin ? 'ORDER BY dc.id DESC LIMIT 20' : 'WHERE p.nguoi_dung_id = ? ORDER BY dc.id DESC LIMIT 20');
$stCoc = db()->prepare($sqlCoc);
$stCoc->execute($laAdmin ? [] : [$nd['id']]);
$dsDatCoc = $stCoc->fetchAll();

$tongTienCocDaXacNhan = array_sum(array_map(
    fn($c) => $c['trang_thai'] === 'da_xac_nhan' ? (int) $c['so_tien'] : 0,
    $dsDatCoc
));

// Dữ liệu chỉ của Admin
$tkUser = [];
$dsUser = [];
$dsBaoCao = [];
$dsLienHe = [];
if ($laAdmin) {
    $tkUser = db()->query(
        "SELECT COUNT(*) AS tong,
                SUM(vai_tro = 'khach_hang') AS sinh_vien,
                SUM(vai_tro = 'chu_tro') AS chu_tro,
                SUM(vai_tro = 'quan_tri') AS quan_tri
         FROM nguoi_dung"
    )->fetch();
    $dsUser = db()->query('SELECT id, email, ho_ten, sdt, vai_tro, bi_khoa, ngay_tao FROM nguoi_dung ORDER BY id DESC')->fetchAll();
    $dsBaoCao = db()->query(
        'SELECT bc.*, p.tieu_de, nd.ho_ten AS ten_sv, nd.email AS email_sv
         FROM bao_cao bc
         JOIN phong_tro p ON p.id = bc.phong_tro_id
         JOIN nguoi_dung nd ON nd.id = bc.nguoi_dung_id
         ORDER BY bc.id DESC'
    )->fetchAll();
    $khoLienHe = new KhoLienHe(db());
    $dsLienHe  = $khoLienHe->tatCa();
}
$soBaoCaoCho = count(array_filter($dsBaoCao, fn($b) => $b['trang_thai'] === 'cho_xu_ly'));

// Danh sách phòng
$ttLoc = chuoi($_GET['tt'] ?? 'tat_ca');
$kho = new KhoPhongTro(db());
$loc = ['tat_ca_trang_thai' => true];
if (!$laAdmin) {
    $loc['nguoi_dung_id'] = $nd['id'];
}
if (in_array($ttLoc, ['cho_duyet', 'da_duyet', 'tu_choi'], true)) {
    unset($loc['tat_ca_trang_thai']);
    $loc['trang_thai'] = $ttLoc;
}

$moiTrang = 10;
$tong     = $kho->dem($loc);
$soTrang  = max(1, (int) ceil($tong / $moiTrang));
$hienTai  = filter_var($_GET['trang'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'default' => 1],
]);
$hienTai  = min($hienTai, $soTrang);
$dsPhong  = $kho->trang($loc, 'id-giam', $moiTrang, ($hienTai - 1) * $moiTrang);

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$nhanTrangThai = [
    'cho_duyet' => ['Chờ duyệt', 'nhan--cam'],
    'da_duyet'  => ['Đã duyệt', 'nhan--xanh'],
    'tu_choi'   => ['Bị từ chối', 'nhan--do'],
];
$nhanLichHen = [
    'cho_duyet'     => ['Chờ duyệt', 'nhan--cam'],
    'da_xac_nhan'   => ['Đã xác nhận', 'nhan--xanh'],
    'da_hoan_thanh' => ['Đã xem xong', 'nhan--toi'],
    'da_huy'        => ['Đã hủy', 'nhan--do'],
];
$nhanDatCoc = [
    'cho_thanh_toan'  => ['Chờ sinh viên CK', 'nhan--cam'],
    'da_chuyen_khoan' => ['⏳ Chờ xác nhận nhận tiền', 'nhan--xac-thuc'],
    'da_xac_nhan'     => ['✓ Đã cọc thành công', 'nhan--xanh'],
    'da_huy'          => ['Đã hủy', 'nhan--do'],
];

$tieuDe = $laAdmin ? 'Quản trị hệ thống' : 'Quản lý phòng trọ';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <div class="tieu-de-muc">
    <div>
      <h1><?= $laAdmin ? 'Bảng Quản Trị Hệ Thống (Admin)' : 'Kênh Quản Lý của Chủ Trọ' ?></h1>
      <p class="chu-nho">
        <?= $laAdmin ? 'Quản trị viên' : 'Chủ trọ' ?>: <strong><?= e($nd['ho_ten']) ?></strong>
      </p>
    </div>
    <div class="flex-hang">
      <a class="nut nut--chinh" href="them-phong.php">+ Đăng phòng mới</a>
      <a class="nut nut--vien" href="lich-hen.php"><?= $laAdmin ? '📋 Tất cả lịch hẹn' : '📋 Lịch hẹn khách đặt' ?></a>
      <a class="nut nut--vien" href="dat-coc.php">💳 Giao dịch cọc</a>
      <?php if ($laAdmin): ?>
        <a class="nut nut--vien" href="danh-muc.php">⚙️ Quản lý danh mục</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($tbOk): ?><div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div><?php endif; ?>
  <?php if ($tbLoi): ?><div class="thong-bao thong-bao--loi"><?= e($tbLoi) ?></div><?php endif; ?>

  <!-- Dashboard thống kê -->
  <div class="luoi-so-lieu mb-2">
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $tkPhong['tong'] ?></span>
      <span class="chu-nho">Tổng tin (<?= (int) $tkPhong['cho_duyet'] ?> chờ duyệt)</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $tkPhong['tong_xem'] ?></span>
      <span class="chu-nho">Tổng lượt xem</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $tkPhong['tong_lien_he'] ?></span>
      <span class="chu-nho">Tổng lượt liên hệ</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= $soLichChoDuyet ?></span>
      <span class="chu-nho">Lịch hẹn chờ duyệt</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= count($dsDatCoc) ?></span>
      <span class="chu-nho">Giao dịch đặt cọc</span>
    </div>
  </div>

  <?php if ($laAdmin): ?>
    <div class="luoi-4 mb-2">
      <div class="hop so-lieu">
        <span class="so-lieu__so"><?= (int) $tkUser['tong'] ?></span>
        <span class="chu-nho">Người dùng (<?= (int) $tkUser['sinh_vien'] ?> SV • <?= (int) $tkUser['chu_tro'] ?> Chủ trọ)</span>
      </div>
      <div class="hop so-lieu">
        <span class="so-lieu__so"><?= (int) $tkPhong['xac_thuc'] ?></span>
        <span class="chu-nho">Phòng tích xanh xác thực</span>
      </div>
      <div class="hop so-lieu">
        <span class="so-lieu__so"><?= e(vnd($tongTienCocDaXacNhan)) ?></span>
        <span class="chu-nho">Tổng tiền cọc đã xác nhận</span>
      </div>
      <div class="hop so-lieu">
        <span class="so-lieu__so"><?= $soBaoCaoCho ?></span>
        <span class="chu-nho">Khiếu nại chờ xử lý</span>
      </div>
    </div>
  <?php endif; ?>

  <!-- Lọc trạng thái phòng -->
  <div class="flex-hang mt-2">
    <strong>Danh sách phòng trọ (<?= $tong ?>):</strong>
    <?php foreach (['tat_ca' => 'Tất cả', 'cho_duyet' => 'Chờ duyệt', 'da_duyet' => 'Đã duyệt', 'tu_choi' => 'Từ chối'] as $ma => $nhan): ?>
      <a class="nut nut--nho <?= $ttLoc === $ma ? 'nut--chinh' : 'nut--vien' ?>" href="?tt=<?= e($ma) ?>"><?= e($nhan) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="khung-bang mt-1">
    <table class="bang">
      <thead>
        <tr>
          <th>ID</th>
          <th>Ảnh</th>
          <th>Tiêu đề &amp; Thống kê tin</th>
          <th>Giá / Tình trạng thuê</th>
          <th>Kiểm duyệt</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$dsPhong): ?>
          <tr><td colspan="6">Không có phòng trọ nào trong mục này.</td></tr>
        <?php else: ?>
          <?php foreach ($dsPhong as $p): ?>
            <?php [$nhanTt, $lopTt] = $nhanTrangThai[$p->trangThai] ?? ['Đã duyệt', 'nhan--xanh']; ?>
            <tr>
              <td>#<?= $p->id ?></td>
              <td><img class="anh-thu-nho" src="<?= e($p->urlAnh()) ?>" alt="<?= e($p->tieuDe) ?>"></td>
              <td>
                <a href="chi-tiet.php?id=<?= $p->id ?>"><strong><?= e($p->tieuDe) ?></strong></a>
                <?php if ($p->daXacThuc): ?>
                  <span class="nhan nhan--xac-thuc">✓ Đã xác thực</span>
                <?php endif; ?>
                <div class="chu-nho"><?= e($p->diaChi) ?>, Q. <?= e($p->tenQuan) ?> (<?= e($p->tenDanhMuc) ?>)</div>
                <div class="chu-nho">Chủ trọ: <?= e($p->tenChuTro) ?> • 👁️ <?= $p->luotXem ?> xem • 📞 <?= $p->luotLienHe ?> liên hệ</div>
                <?php if ($p->trangThai === 'tu_choi' && $p->lyDoTuChoi): ?>
                  <div class="loi-o">Lý do từ chối: <?= e($p->lyDoTuChoi) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <strong><?= number_format($p->gia, 0, ',', '.') ?> đ</strong>
                <form method="post" action="quan-tri.php" class="flex-hang mt-1" style="gap:0.25rem">
                  <?= csrfField() ?>
                  <input type="hidden" name="hanh_dong" value="doi_tinh_trang_thue">
                  <input type="hidden" name="id" value="<?= $p->id ?>">
                  <select name="tinh_trang_thue" class="o-nhap" style="width:auto;padding:0.2rem 0.4rem;font-size:0.75rem">
                    <option value="con_trong" <?= $p->tinhTrangThue === 'con_trong' ? 'selected' : '' ?>>Còn trống (<?= $p->soLuongTrong ?>)</option>
                    <option value="da_coc" <?= $p->tinhTrangThue === 'da_coc' ? 'selected' : '' ?>>Đã đặt cọc</option>
                    <option value="da_thue" <?= $p->tinhTrangThue === 'da_thue' ? 'selected' : '' ?>>Đã cho thuê</option>
                  </select>
                  <button type="submit" class="nut nut--vien nut--nho">Lưu</button>
                </form>
              </td>
              <td><span class="nhan <?= e($lopTt) ?>"><?= e($nhanTt) ?></span></td>
              <td>
                <div class="flex-hang">
                  <a class="nut nut--vien nut--nho" href="sua-phong.php?id=<?= $p->id ?>">Sửa</a>
                  <form method="post" action="xoa-phong.php" class="form-xoa-phong">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= $p->id ?>">
                    <button type="submit" class="nut nut--do nut--nho">Xóa</button>
                  </form>
                </div>

                <?php if ($laAdmin): ?>
                  <div class="flex-hang mt-1">
                    <form method="post" action="quan-tri.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="xac_thuc_phong">
                      <input type="hidden" name="id" value="<?= $p->id ?>">
                      <input type="hidden" name="quay_ve_tt" value="<?= e($ttLoc) ?>">
                      <button type="submit" class="nut nut--nho <?= $p->daXacThuc ? 'nut--vien' : 'nut--tim' ?>">
                        <?= $p->daXacThuc ? 'Bỏ tích xanh' : '✓ Gắn tích xanh' ?>
                      </button>
                    </form>
                    <?php if ($p->trangThai !== 'da_duyet'): ?>
                      <form method="post" action="quan-tri.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="hanh_dong" value="duyet_phong">
                        <input type="hidden" name="id" value="<?= $p->id ?>">
                        <input type="hidden" name="trang_thai" value="da_duyet">
                        <input type="hidden" name="quay_ve_tt" value="<?= e($ttLoc) ?>">
                        <button type="submit" class="nut nut--chinh nut--nho">✓ Duyệt</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($p->trangThai !== 'tu_choi'): ?>
                      <form method="post" action="quan-tri.php" class="flex-hang" style="gap:0.3rem">
                        <?= csrfField() ?>
                        <input type="hidden" name="hanh_dong" value="duyet_phong">
                        <input type="hidden" name="id" value="<?= $p->id ?>">
                        <input type="hidden" name="trang_thai" value="tu_choi">
                        <input type="hidden" name="quay_ve_tt" value="<?= e($ttLoc) ?>">
                        <input class="o-nhap" type="text" name="ly_do_tu_choi" placeholder="Lý do từ chối..." style="width:120px;padding:0.2rem 0.4rem;font-size:0.75rem">
                        <button type="submit" class="nut nut--do nut--nho">✕ Từ chối</button>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($soTrang > 1): ?>
    <nav class="phan-trang" aria-label="Phân trang quản trị">
      <?php for ($i = 1; $i <= $soTrang; $i++): ?>
        <?php if ($i === $hienTai): ?>
          <span class="hien-tai"><?= $i ?></span>
        <?php else: ?>
          <a href="?tt=<?= e($ttLoc) ?>&trang=<?= $i ?>"><?= $i ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>

  <!-- Lịch hẹn xem phòng của sinh viên -->
  <h2 class="mt-3" id="lich-hen-sinh-vien">
    <?= $laAdmin ? 'Lịch hẹn xem phòng của sinh viên' : 'Lịch hẹn sinh viên đặt xem phòng của bạn' ?> (<?= count($dsLichHen) ?>)
  </h2>
  <div class="khung-bang mt-1">
    <table class="bang">
      <thead>
        <tr>
          <th>Mã</th>
          <th>Sinh viên &amp; SĐT</th>
          <th>Phòng đặt xem</th>
          <th>Ngày &amp; Giờ</th>
          <th>Trạng thái</th>
          <th>Xử lý nhanh</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$dsLichHen): ?>
          <tr><td colspan="6">Chưa có lịch hẹn xem phòng nào từ sinh viên.</td></tr>
        <?php else: ?>
          <?php foreach ($dsLichHen as $lh): ?>
            <?php [$nhanLh, $lopLh] = $nhanLichHen[$lh['trang_thai']] ?? [$lh['trang_thai'], 'nhan--xanh']; ?>
            <tr>
              <td>#<?= (int) $lh['id'] ?></td>
              <td>
                <strong><?= e($lh['ho_ten_khach']) ?></strong>
                <div class="chu-nho"><?= e($lh['sdt_khach']) ?></div>
              </td>
              <td><?= e($lh['ten_phong'] ?: '—') ?></td>
              <td><?= e($lh['ngay_hen']) ?> (<?= e($lh['gio_hen']) ?>)</td>
              <td><span class="nhan <?= e($lopLh) ?>"><?= e($nhanLh) ?></span></td>
              <td>
                <div class="flex-hang">
                  <a class="nut nut--vien nut--nho" href="lich-hen.php?id=<?= (int) $lh['id'] ?>">Chi tiết / Đổi giờ</a>
                  <?php if ($lh['trang_thai'] === 'cho_duyet'): ?>
                    <form method="post" action="lich-hen.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int) $lh['id'] ?>">
                      <input type="hidden" name="trang_thai" value="da_xac_nhan">
                      <input type="hidden" name="quay_ve" value="quan-tri">
                      <button type="submit" class="nut nut--chinh nut--nho">✓ Xác nhận</button>
                    </form>
                  <?php endif; ?>
                  <?php if (in_array($lh['trang_thai'], ['cho_duyet', 'da_xac_nhan'], true)): ?>
                    <form method="post" action="lich-hen.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int) $lh['id'] ?>">
                      <input type="hidden" name="trang_thai" value="da_huy">
                      <input type="hidden" name="quay_ve" value="quan-tri">
                      <button type="submit" class="nut nut--do nut--nho">✕ Hủy</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Giao dịch đặt cọc giữ phòng -->
  <h2 class="mt-3" id="giao-dich-dat-coc">💳 Giao dịch đặt cọc giữ phòng (<?= count($dsDatCoc) ?>)</h2>
  <div class="khung-bang mt-1">
    <table class="bang">
      <thead>
        <tr>
          <th>Mã GD</th>
          <th>Phòng trọ</th>
          <th>Sinh viên</th>
          <th>Số tiền cọc</th>
          <th>Trạng thái</th>
          <th>Xử lý</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$dsDatCoc): ?>
          <tr><td colspan="6">Chưa có giao dịch đặt cọc nào.</td></tr>
        <?php else: ?>
          <?php foreach ($dsDatCoc as $c): ?>
            <?php [$nCoc, $lCoc] = $nhanDatCoc[$c['trang_thai']] ?? [$c['trang_thai'], 'nhan--xanh']; ?>
            <tr>
              <td><strong><?= e($c['ma_giao_dich']) ?></strong></td>
              <td><a href="chi-tiet.php?id=<?= (int) $c['phong_tro_id'] ?>"><?= e($c['tieu_de']) ?></a></td>
              <td><?= e($c['ten_sv']) ?><div class="chu-nho"><?= e($c['sdt_sv']) ?></div></td>
              <td><strong class="chu-xanh"><?= number_format((int) $c['so_tien'], 0, ',', '.') ?> đ</strong></td>
              <td><span class="nhan <?= e($lCoc) ?>"><?= e($nCoc) ?></span></td>
              <td>
                <div class="flex-hang">
                  <a class="nut nut--vien nut--nho" href="dat-coc.php?id=<?= (int) $c['id'] ?>">Xem QR</a>
                  <?php if (in_array($c['trang_thai'], ['cho_thanh_toan', 'da_chuyen_khoan'], true)): ?>
                    <form method="post" action="dat-coc.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="mo_phong_webhook">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <input type="hidden" name="quay_ve" value="quan-tri">
                      <button type="submit" class="nut nut--tim nut--nho" title="Giả lập ngân hàng MB Bank báo biến động số dư qua Webhook">⚡ Giả lập NH báo tiền</button>
                    </form>
                    <form method="post" action="dat-coc.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="cap_nhat_coc">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <input type="hidden" name="trang_thai" value="da_xac_nhan">
                      <input type="hidden" name="quay_ve" value="quan-tri">
                      <button type="submit" class="nut nut--chinh nut--nho">✓ Đã nhận tiền cọc</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($laAdmin): ?>
    <!-- Xử lý báo cáo / khiếu nại từ sinh viên -->
    <h2 class="mt-3" id="bao-cao-vi-pham">🚩 Báo cáo / Khiếu nại từ sinh viên (<?= count($dsBaoCao) ?>)</h2>
    <div class="khung-bang mt-1">
      <table class="bang">
        <thead>
          <tr>
            <th>Thời gian</th>
            <th>Phòng bị báo cáo</th>
            <th>Người gửi</th>
            <th>Lý do &amp; Nội dung</th>
            <th>Trạng thái</th>
            <th>Xử lý</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$dsBaoCao): ?>
            <tr><td colspan="6">Chưa có báo cáo vi phạm nào.</td></tr>
          <?php else: ?>
            <?php foreach ($dsBaoCao as $bc): ?>
              <tr>
                <td><?= e($bc['ngay_tao']) ?></td>
                <td><a href="chi-tiet.php?id=<?= (int) $bc['phong_tro_id'] ?>"><strong><?= e($bc['tieu_de']) ?></strong></a></td>
                <td><?= e($bc['ten_sv']) ?><div class="chu-nho"><?= e($bc['email_sv']) ?></div></td>
                <td>
                  <strong><?= e($bc['ly_do']) ?></strong>
                  <div class="chu-nho"><?= nl2br(e($bc['chi_tiet'])) ?></div>
                  <?php if ($bc['ghi_chu_admin']): ?>
                    <div class="chu-xanh chu-nho">Admin: <?= e($bc['ghi_chu_admin']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="nhan <?= $bc['trang_thai'] === 'cho_xu_ly' ? 'nhan--cam' : ($bc['trang_thai'] === 'da_xu_ly' ? 'nhan--xanh' : 'nhan--toi') ?>">
                    <?= match ($bc['trang_thai']) {
                        'da_xu_ly' => 'Đã xử lý',
                        'bo_qua'   => 'Bỏ qua',
                        default    => 'Chờ xử lý',
                    } ?>
                  </span>
                </td>
                <td>
                  <?php if ($bc['trang_thai'] === 'cho_xu_ly'): ?>
                    <form method="post" action="quan-tri.php" class="flex-hang" style="gap:0.3rem">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="xu_ly_bao_cao">
                      <input type="hidden" name="id" value="<?= (int) $bc['id'] ?>">
                      <input class="o-nhap" type="text" name="ghi_chu_admin" placeholder="Ghi chú xử lý..." style="width:130px;padding:0.2rem 0.4rem;font-size:0.75rem">
                      <button type="submit" name="trang_thai" value="da_xu_ly" class="nut nut--chinh nut--nho">✓ Đã xử lý</button>
                      <button type="submit" name="trang_thai" value="bo_qua" class="nut nut--vien nut--nho">Bỏ qua</button>
                    </form>
                  <?php else: ?>
                    <span class="chu-nho">Hoàn tất</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h2 class="mt-3" id="quan-ly-nguoi-dung">Quản lý người dùng (<?= count($dsUser) ?>)</h2>
    <div class="khung-bang mt-1">
      <table class="bang">
        <thead>
          <tr>
            <th>ID</th>
            <th>Họ tên &amp; Email</th>
            <th>SĐT</th>
            <th>Vai trò</th>
            <th>Trạng thái</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dsUser as $u): ?>
            <tr>
              <td>#<?= (int) $u['id'] ?></td>
              <td>
                <strong><?= e($u['ho_ten']) ?></strong>
                <div class="chu-nho"><?= e($u['email']) ?></div>
              </td>
              <td><?= e($u['sdt'] ?? '-') ?></td>
              <td><span class="nhan nhan--toi"><?= e($u['vai_tro']) ?></span></td>
              <td>
                <?php if (!empty($u['bi_khoa'])): ?>
                  <span class="nhan nhan--do">Đã khóa</span>
                <?php else: ?>
                  <span class="nhan nhan--xanh">Hoạt động</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int) $u['id'] !== (int) $nd['id']): ?>
                  <form method="post" action="quan-tri.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="hanh_dong" value="khoa_tai_khoan">
                    <input type="hidden" name="uid" value="<?= (int) $u['id'] ?>">
                    <button type="submit" class="nut nut--nho <?= !empty($u['bi_khoa']) ? 'nut--chinh' : 'nut--do' ?>">
                      <?= !empty($u['bi_khoa']) ? 'Mở khóa' : 'Khóa TK' ?>
                    </button>
                  </form>
                <?php else: ?>
                  <span class="chu-nho">Đang đăng nhập</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2 class="mt-3">Liên hệ đã nhận (mới nhất trước)</h2>
    <div class="khung-bang mt-1">
      <table class="bang">
        <thead>
          <tr>
            <th>Thời gian</th>
            <th>Người gửi</th>
            <th>Email / SĐT</th>
            <th>Nội dung</th>
            <th>Ảnh đính kèm</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$dsLienHe): ?>
            <tr><td colspan="5">Chưa có liên hệ nào.</td></tr>
          <?php else: ?>
            <?php foreach ($dsLienHe as $lh): ?>
              <tr>
                <td><?= e($lh['ngay_tao']) ?></td>
                <td><strong><?= e($lh['ho_ten']) ?></strong></td>
                <td><?= e($lh['email']) ?><br><?= e($lh['sdt']) ?></td>
                <td><?= nl2br(e($lh['noi_dung'])) ?></td>
                <td>
                  <?php if (!empty($lh['anh'])): ?>
                    <a href="uploads/<?= e($lh['anh']) ?>" target="_blank" rel="noopener">
                      <img class="anh-thu-nho" src="uploads/<?= e($lh['anh']) ?>" alt="Ảnh đính kèm của <?= e($lh['ho_ten']) ?>">
                    </a>
                  <?php else: ?>
                    <span class="chu-nho">Không có</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
