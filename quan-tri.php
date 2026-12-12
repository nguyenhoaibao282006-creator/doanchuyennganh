<?php
/**
 * quan-tri.php — Dashboard Chủ trọ & Quản trị viên:
 *  - Thống kê tổng quan theo vai trò
 *  - Lọc & quản lý phòng trọ (Admin duyệt/từ chối tin kèm lý do)
 *  - Admin quản lý khóa/mở khóa tài khoản & xem liên hệ
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;
use App\Data\KhoLienHe;

$nd = yeuCauChucNang('quan_ly_phong');
$laAdmin = $nd['vai_tro'] === 'quan_tri';

// Xử lý thao tác POST của Admin (duyệt/từ chối tin, khóa/mở khóa user)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $laAdmin) {
    $hanhDong = chuoi($_POST['hanh_dong'] ?? '');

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

// Thống kê tổng quan
$sqlTk = "SELECT COUNT(*) AS tong,
                 SUM(trang_thai = 'cho_duyet') AS cho_duyet,
                 SUM(trang_thai = 'da_duyet') AS da_duyet,
                 SUM(trang_thai = 'tu_choi') AS tu_choi,
                 COALESCE(SUM(luot_xem), 0) AS tong_xem
          FROM phong_tro" . ($laAdmin ? '' : ' WHERE nguoi_dung_id = ?');
$stTk = db()->prepare($sqlTk);
$stTk->execute($laAdmin ? [] : [$nd['id']]);
$tkPhong = $stTk->fetch();

$tkUser = [];
$dsUser = [];
if ($laAdmin) {
    $tkUser = db()->query(
        "SELECT COUNT(*) AS tong,
                SUM(vai_tro = 'khach_hang') AS sinh_vien,
                SUM(vai_tro = 'chu_tro') AS chu_tro,
                SUM(vai_tro = 'quan_tri') AS quan_tri
         FROM nguoi_dung"
    )->fetch();
    $dsUser = db()->query('SELECT id, email, ho_ten, sdt, vai_tro, bi_khoa, ngay_tao FROM nguoi_dung ORDER BY id DESC')->fetchAll();
}

// Lọc danh sách phòng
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
$dsPhong  = $kho->trang($loc, 'moi', $moiTrang, ($hienTai - 1) * $moiTrang);

$dsLienHe = [];
if (coQuyen('xem_lien_he', $nd)) {
    $khoLienHe = new KhoLienHe(db());
    $dsLienHe  = $khoLienHe->tatCa();
}

// Danh sách lịch hẹn xem phòng (Admin: tất cả; Chủ trọ: lịch có phòng của mình)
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

$nhanLichHen = [
    'cho_duyet'     => ['Chờ duyệt', 'nhan--cam'],
    'da_xac_nhan'   => ['Đã xác nhận', 'nhan--xanh'],
    'da_hoan_thanh' => ['Đã xem xong', 'nhan--toi'],
    'da_huy'        => ['Đã hủy', 'nhan--do'],
];

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$nhanTrangThai = [
    'cho_duyet' => ['Chờ duyệt', 'nhan--cam'],
    'da_duyet'  => ['Đã duyệt', 'nhan--xanh'],
    'tu_choi'   => ['Bị từ chối', 'nhan--do'],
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
      <?php if ($laAdmin): ?>
        <a class="nut nut--vien" href="danh-muc.php">⚙️ Quản lý danh mục</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($tbOk): ?>
    <div class="thong-bao thong-bao--ok"><?= e($tbOk) ?></div>
  <?php endif; ?>
  <?php if ($tbLoi): ?>
    <div class="thong-bao thong-bao--loi"><?= e($tbLoi) ?></div>
  <?php endif; ?>

  <!-- Dashboard thống kê -->
  <div class="luoi-so-lieu mb-2">
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $tkPhong['tong'] ?></span>
      <span class="chu-nho">Tổng tin phòng</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $tkPhong['cho_duyet'] ?></span>
      <span class="chu-nho">Tin chờ duyệt</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $tkPhong['da_duyet'] ?></span>
      <span class="chu-nho">Tin đã duyệt</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= (int) $tkPhong['tu_choi'] ?></span>
      <span class="chu-nho">Tin bị từ chối</span>
    </div>
    <div class="hop so-lieu">
      <span class="so-lieu__so"><?= $soLichChoDuyet ?></span>
      <span class="chu-nho">Lịch hẹn chờ duyệt</span>
    </div>
  </div>

  <?php if ($laAdmin): ?>
    <div class="luoi-3 mb-2">
      <div class="hop so-lieu">
        <span class="so-lieu__so"><?= (int) $tkUser['sinh_vien'] ?></span>
        <span class="chu-nho">Tài khoản Sinh viên</span>
      </div>
      <div class="hop so-lieu">
        <span class="so-lieu__so"><?= (int) $tkUser['chu_tro'] ?></span>
        <span class="chu-nho">Tài khoản Chủ trọ</span>
      </div>
      <div class="hop so-lieu">
        <span class="so-lieu__so"><?= (int) $tkUser['quan_tri'] ?></span>
        <span class="chu-nho">Quản trị viên</span>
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
          <th>Tiêu đề &amp; Địa chỉ</th>
          <th>Giá / Trống</th>
          <th>Trạng thái</th>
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
                <div class="chu-nho"><?= e($p->diaChi) ?>, Q. <?= e($p->tenQuan) ?> (<?= e($p->tenDanhMuc) ?>)</div>
                <div class="chu-nho">Chủ trọ: <?= e($p->tenChuTro) ?> • 👁️ <?= $p->luotXem ?> lượt xem</div>
                <?php if ($p->trangThai === 'tu_choi' && $p->lyDoTuChoi): ?>
                  <div class="loi-o">Lý do từ chối: <?= e($p->lyDoTuChoi) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <strong><?= number_format($p->gia, 0, ',', '.') ?> đ</strong>
                <div class="chu-nho"><?= $p->soLuongTrong > 0 ? "Còn {$p->soLuongTrong} phòng" : 'Đã cho thuê hết' ?></div>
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
                        <input class="o-nhap" type="text" name="ly_do_tu_choi" placeholder="Lý do từ chối..." style="width:140px;padding:0.25rem 0.4rem;font-size:0.75rem">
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
                  <a class="nut nut--vien nut--nho" href="lich-hen.php?id=<?= (int) $lh['id'] ?>">Chi tiết</a>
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

  <?php if ($laAdmin): ?>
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
