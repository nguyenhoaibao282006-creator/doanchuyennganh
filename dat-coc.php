<?php
/**
 * dat-coc.php — Đặt cọc giữ phòng trực tuyến qua VietQR / MoMo
 *  - Sinh viên: tạo giao dịch cọc, quét mã QR, báo đã chuyển khoản hoặc tự hủy
 *  - Chủ trọ / Admin: xác nhận đã nhận tiền cọc (tự đổi tình trạng phòng sang 'da_coc') hoặc hủy
 */
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/thanh-toan.php';

use App\Data\KhoPhongTro;

$nd = yeuCauDangNhap();
$laAdmin   = $nd['vai_tro'] === 'quan_tri';
$laChuTro  = $nd['vai_tro'] === 'chu_tro';
$coTheDuyet = coQuyen('xu_ly_dat_coc', $nd);

$trangThaiCoc = [
    'cho_thanh_toan'  => ['Chờ sinh viên chuyển khoản', 'nhan--cam'],
    'da_chuyen_khoan' => ['⏳ Chờ chủ trọ xác nhận đã nhận tiền', 'nhan--xac-thuc'],
    'da_xac_nhan'     => ['✓ Đã cọc thành công', 'nhan--xanh'],
    'da_huy'          => ['Đã hủy', 'nhan--do'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hd = chuoi($_POST['hanh_dong'] ?? '');

    if ($hd === 'tao_coc') {
        $ndSv = yeuCauChucNang('dat_coc');
        $pid = filter_var($_POST['phong_tro_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $pt  = chuoi($_POST['phuong_thuc'] ?? 'vietqr');
        if (!in_array($pt, ['vietqr', 'momo'], true)) {
            $pt = 'vietqr';
        }
        $ghiChu = mb_substr(trim(chuoi($_POST['ghi_chu'] ?? '')), 0, 300);

        $kho = new KhoPhongTro(db());
        $p = $pid ? $kho->timTheoId($pid, true) : null;
        if (!$p || $p->soLuongTrong <= 0 || $p->tinhTrangThue === 'da_thue') {
            $_SESSION['flash_loi'] = 'Phòng hiện không còn trống để đặt cọc.';
            header('Location: ' . ($pid ? "chi-tiet.php?id=$pid" : 'danh-sach.php'));
            exit;
        }

        // Tránh tạo trùng giao dịch nếu sinh viên đã có mã đặt cọc đang chờ thanh toán cho đúng phòng này
        $stTrung = db()->prepare(
            "SELECT id, ma_giao_dich FROM dat_coc
             WHERE phong_tro_id = ? AND nguoi_dung_id = ? AND trang_thai = 'cho_thanh_toan'
             ORDER BY id DESC LIMIT 1"
        );
        $stTrung->execute([$p->id, $ndSv['id']]);
        if ($cu = $stTrung->fetch()) {
            $_SESSION['flash'] = "Bạn đã có mã đặt cọc #{$cu['ma_giao_dich']} đang chờ thanh toán cho phòng này.";
            header('Location: dat-coc.php?id=' . (int) $cu['id']);
            exit;
        }

        $soTien = $p->tienCoc > 0 ? $p->tienCoc : 500000;
        $maGd   = 'COC' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));

        db()->prepare(
            'INSERT INTO dat_coc (phong_tro_id, nguoi_dung_id, so_tien, ma_giao_dich, phuong_thuc, ghi_chu)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$p->id, $ndSv['id'], $soTien, $maGd, $pt, $ghiChu]);
        $cocId = (int) db()->lastInsertId();

        db()->prepare('UPDATE phong_tro SET luot_lien_he = luot_lien_he + 1 WHERE id = ?')->execute([$p->id]);

        $_SESSION['flash'] = "Đã tạo mã đặt cọc #$maGd! Hãy quét mã QR bên dưới để giữ phòng.";
        header('Location: dat-coc.php?id=' . $cocId);
        exit;
    }

    // Chỉ Chủ trọ (của phòng đó) hoặc Admin mới được bấm nút Giả lập Webhook ngân hàng báo tiền về (Demo)
    if ($hd === 'mo_phong_webhook') {
        $ndDuyet = yeuCauChucNang('xu_ly_dat_coc');
        $cid = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $st = db()->prepare(
            'SELECT dc.*, p.nguoi_dung_id AS chu_tro_id
             FROM dat_coc dc
             JOIN phong_tro p ON p.id = dc.phong_tro_id
             WHERE dc.id = ?'
        );
        $st->execute([$cid ?: 0]);
        $gd = $st->fetch();
        $laChuPhong = $ndDuyet['vai_tro'] === 'chu_tro' && $gd && (int) $gd['chu_tro_id'] === (int) $ndDuyet['id'];

        if (!$gd || (!$laAdmin && !$laChuPhong)) {
            camTruyCap();
        }

        $noiDungGiaLap = 'MBVCB CHUYEN KHOAN ' . $gd['ma_giao_dich'] . ' DAT COC PHONG TRO';
        $khop = xuLyBienDongThanhToan(db(), $noiDungGiaLap, (int) $gd['so_tien'], true);
        if ($khop !== null) {
            $_SESSION['flash'] = "⚡ Đã giả lập tín hiệu Webhook MB Bank cho mã #$khop (" . number_format((int) $gd['so_tien'], 0, ',', '.') . " đ) — hệ thống đã tự động xác nhận thành công!";
        } else {
            $_SESSION['flash_loi'] = 'Giao dịch này đã được xử lý hoặc đã hủy trước đó.';
        }

        $quayVe = chuoi($_POST['quay_ve'] ?? '');
        header('Location: ' . ($quayVe === 'quan-tri' ? 'quan-tri.php#giao-dich-dat-coc' : "dat-coc.php?id=$cid"));
        exit;
    }

    if ($hd === 'cap_nhat_coc') {
        $cid = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ttMoi = chuoi($_POST['trang_thai'] ?? '');

        $st = db()->prepare(
            'SELECT dc.*, p.nguoi_dung_id AS chu_tro_id
             FROM dat_coc dc
             JOIN phong_tro p ON p.id = dc.phong_tro_id
             WHERE dc.id = ?'
        );
        $st->execute([$cid ?: 0]);
        $gd = $st->fetch();
        if (!$gd) {
            camTruyCap();
        }

        $laChuPhong = $laChuTro && (int) $gd['chu_tro_id'] === (int) $nd['id'];
        $laNguoiCoc = (int) $gd['nguoi_dung_id'] === (int) $nd['id'];

        $hopLe = false;
        if ($laNguoiCoc && !$coTheDuyet) {
            if ($gd['trang_thai'] === 'cho_thanh_toan' && in_array($ttMoi, ['da_chuyen_khoan', 'da_huy'], true)) {
                $hopLe = true;
            }
        } elseif ($laAdmin || $laChuPhong) {
            if (in_array($gd['trang_thai'], ['cho_thanh_toan', 'da_chuyen_khoan'], true)
                && in_array($ttMoi, ['da_xac_nhan', 'da_huy'], true)) {
                $hopLe = true;
            }
        }

        if (!$hopLe) {
            $_SESSION['flash_loi'] = 'Bạn không có quyền hoặc không thể chuyển sang trạng thái này.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE dat_coc SET trang_thai = ? WHERE id = ?')->execute([$ttMoi, $cid]);
                // Chỉ khi Chủ trọ / Admin xác nhận đã nhận tiền mới trừ phòng & hoàn tất đặt cọc
                if ($ttMoi === 'da_xac_nhan' && $gd['trang_thai'] !== 'da_xac_nhan') {
                    $pdo->prepare(
                        "UPDATE phong_tro
                         SET so_luong_trong = IF(so_luong_trong > 0, so_luong_trong - 1, 0),
                             tinh_trang_thue = IF(so_luong_trong <= 1, 'da_coc', 'con_trong')
                         WHERE id = ?"
                    )->execute([$gd['phong_tro_id']]);
                }
                $pdo->commit();
                $_SESSION['flash'] = match ($ttMoi) {
                    'da_chuyen_khoan' => 'Đã gửi thông báo chuyển khoản! Hệ thống sẽ hiển thị "Đã cọc thành công" ngay sau khi chủ trọ kiểm tra và xác nhận đã nhận tiền.',
                    'da_xac_nhan'     => '🎉 Đã xác nhận nhận tiền — giao dịch chuyển sang Đã cọc thành công!',
                    default           => 'Đã hủy giao dịch đặt cọc.',
                };
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        }

        $quayVe = chuoi($_POST['quay_ve'] ?? '');
        header('Location: ' . ($quayVe === 'quan-tri' ? 'quan-tri.php#giao-dich-dat-coc' : "dat-coc.php?id=$cid"));
        exit;
    }
}

$idXem = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$chiTiet = null;

$baseSql = 'SELECT dc.*, p.tieu_de, p.dia_chi, p.nguoi_dung_id AS chu_tro_id,
                   sv.ho_ten AS ten_sv, sv.sdt AS sdt_sv
            FROM dat_coc dc
            JOIN phong_tro p ON p.id = dc.phong_tro_id
            JOIN nguoi_dung sv ON sv.id = dc.nguoi_dung_id ';

if ($idXem) {
    $st = db()->prepare($baseSql . 'WHERE dc.id = ?');
    $st->execute([$idXem]);
    $row = $st->fetch();
    $duocXem = $row && (
        $laAdmin
        || ($laChuTro && (int) $row['chu_tro_id'] === (int) $nd['id'])
        || ((int) $row['nguoi_dung_id'] === (int) $nd['id'])
    );
    if (!$duocXem) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        exit;
    }
    $chiTiet = $row;
}

if ($laAdmin) {
    $dsCoc = db()->query($baseSql . 'ORDER BY dc.id DESC')->fetchAll();
} elseif ($laChuTro) {
    $st = db()->prepare($baseSql . 'WHERE p.nguoi_dung_id = ? ORDER BY dc.id DESC');
    $st->execute([$nd['id']]);
    $dsCoc = $st->fetchAll();
} else {
    $st = db()->prepare($baseSql . 'WHERE dc.nguoi_dung_id = ? ORDER BY dc.id DESC');
    $st->execute([$nd['id']]);
    $dsCoc = $st->fetchAll();
}

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDe  = 'Đặt cọc giữ phòng trực tuyến';
$trang   = '';
$jsTrang = ($chiTiet && in_array($chiTiet['trang_thai'], ['cho_thanh_toan', 'da_chuyen_khoan'], true))
    ? ['js/dat-coc.js']
    : [];
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <h1>💳 <?= $coTheDuyet ? 'Quản lý giao dịch đặt cọc giữ phòng' : 'Giao dịch đặt cọc giữ phòng của tôi' ?></h1>

  <?php if ($tbOk): ?><div class="thong-bao thong-bao--ok mt-2"><?= e($tbOk) ?></div><?php endif; ?>
  <?php if ($tbLoi): ?><div class="thong-bao thong-bao--loi mt-2"><?= e($tbLoi) ?></div><?php endif; ?>

  <?php if ($chiTiet): ?>
    <?php
    [$nhanTt, $lopTt] = $trangThaiCoc[$chiTiet['trang_thai']] ?? [$chiTiet['trang_thai'], 'nhan--xanh'];
    $urlQr = 'https://img.vietqr.io/image/MB-0901150871-compact2.png?' . http_build_query([
        'amount'      => (int) $chiTiet['so_tien'],
        'addInfo'     => $chiTiet['ma_giao_dich'],
        'accountName' => 'NGUYEN HOAI BAO',
    ]);
    ?>
    <div class="hop mt-2 mb-2">
      <div class="luoi-2">
        <div>
          <span class="nhan <?= e($lopTt) ?>"><?= e($nhanTt) ?></span>
          <h2 class="mt-2">Mã giao dịch: <?= e($chiTiet['ma_giao_dich']) ?></h2>
          <p class="mt-1">Phòng trọ: <a href="chi-tiet.php?id=<?= (int) $chiTiet['phong_tro_id'] ?>"><strong><?= e($chiTiet['tieu_de']) ?></strong></a></p>
          <p class="chu-nho">Địa chỉ: <?= e($chiTiet['dia_chi']) ?></p>
          <p class="mt-1">Sinh viên: <strong><?= e($chiTiet['ten_sv']) ?></strong> (<?= e($chiTiet['sdt_sv']) ?>)</p>
          <p>Số tiền đặt cọc: <strong class="chu-xanh"><?= number_format((int) $chiTiet['so_tien'], 0, ',', '.') ?> đ</strong></p>
          <p>Phương thức: <strong><?= $chiTiet['phuong_thuc'] === 'momo' ? 'Ví MoMo (0901150871)' : 'Chuyển khoản MB Bank – STK: 0901150871 (NGUYEN HOAI BAO)' ?></strong></p>
          <?php if ($chiTiet['ghi_chu']): ?>
            <p class="chu-nho">Ghi chú: <?= e($chiTiet['ghi_chu']) ?></p>
          <?php endif; ?>

          <div class="flex-hang mt-2">
            <?php if (!$coTheDuyet && $chiTiet['trang_thai'] === 'cho_thanh_toan'): ?>
              <form method="post" action="dat-coc.php">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="cap_nhat_coc">
                <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
                <input type="hidden" name="trang_thai" value="da_chuyen_khoan">
                <button type="submit" class="nut nut--chinh">✅ Tôi đã chuyển khoản</button>
              </form>
              <form method="post" action="dat-coc.php" data-xac-nhan="Hủy yêu cầu đặt cọc này?">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="cap_nhat_coc">
                <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
                <input type="hidden" name="trang_thai" value="da_huy">
                <button type="submit" class="nut nut--do">Hủy đặt cọc</button>
              </form>
            <?php elseif ($coTheDuyet && in_array($chiTiet['trang_thai'], ['cho_thanh_toan', 'da_chuyen_khoan'], true)): ?>
              <form method="post" action="dat-coc.php">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="mo_phong_webhook">
                <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
                <button type="submit" class="nut nut--tim">⚡ Giả lập NH báo tiền về (Demo Webhook)</button>
              </form>
              <form method="post" action="dat-coc.php">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="cap_nhat_coc">
                <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
                <input type="hidden" name="trang_thai" value="da_xac_nhan">
                <button type="submit" class="nut nut--chinh">✓ Xác nhận đã nhận tiền cọc</button>
              </form>
              <form method="post" action="dat-coc.php">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="cap_nhat_coc">
                <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
                <input type="hidden" name="trang_thai" value="da_huy">
                <button type="submit" class="nut nut--do">✕ Hủy giao dịch</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <div class="hop" style="text-align:center">
          <?php if ($chiTiet['trang_thai'] === 'da_xac_nhan'): ?>
            <div class="thong-bao thong-bao--ok mt-2">
              <h3 class="chu-xanh">🎉 ĐÃ CHUYỂN KHOẢN &amp; ĐẶT CỌC THÀNH CÔNG</h3>
              <p class="mt-1">Hệ thống đã xác nhận nhận đủ <strong><?= number_format((int) $chiTiet['so_tien'], 0, ',', '.') ?> đ</strong> cho mã giao dịch <strong><?= e($chiTiet['ma_giao_dich']) ?></strong>.</p>
              <p class="chu-nho mt-1">Phòng trọ đã chính thức được giữ cho bạn!</p>
            </div>
          <?php elseif ($chiTiet['trang_thai'] === 'da_chuyen_khoan'): ?>
            <div class="hop mt-2" id="theo-doi-thanh-toan" data-coc-id="<?= (int) $chiTiet['id'] ?>" style="background-color:var(--mau-cam-nen);border-color:#fed7aa">
              <h3>⏳ Đang tự động đối soát chuyển khoản...</h3>
              <p class="chu-nho mt-1">Trang đang tự động kiểm tra giao dịch <strong><?= e($chiTiet['ma_giao_dich']) ?></strong> (<strong><?= number_format((int) $chiTiet['so_tien'], 0, ',', '.') ?> đ</strong>) vào MB Bank <strong>0901150871</strong> mỗi 3 giây.</p>
              <p class="chu-nho mt-1">Ngay khi tiền về tài khoản (hoặc chủ trọ xác nhận), màn hình sẽ tự động chuyển thành <strong>Đã chuyển khoản &amp; Đặt cọc thành công</strong>!</p>
            </div>
          <?php elseif ($chiTiet['trang_thai'] === 'da_huy'): ?>
            <div class="thong-bao thong-bao--loi mt-2">
              <h3>Giao dịch đã bị hủy</h3>
            </div>
          <?php else: ?>
            <div id="theo-doi-thanh-toan" data-coc-id="<?= (int) $chiTiet['id'] ?>">
              <h3>Quét mã QR để đặt cọc</h3>
              <?php if ($chiTiet['phuong_thuc'] === 'vietqr'): ?>
                <img src="<?= e($urlQr) ?>" alt="Mã VietQR MB Bank 0901150871" style="max-width:260px;margin:0.75rem auto;border-radius:0.75rem">
                <p class="chu-nho">Ngân hàng: <strong>MB Bank</strong> • STK: <strong>0901150871</strong></p>
                <p class="chu-nho">Chủ TK: <strong>NGUYEN HOAI BAO</strong></p>
                <p class="chu-nho">Nội dung CK: <strong><?= e($chiTiet['ma_giao_dich']) ?></strong></p>
              <?php else: ?>
                <p class="mt-2">Chuyển khoản Ví <strong>MoMo</strong> tới số:</p>
                <p class="the-phong__gia">0901 150 871</p>
                <p class="chu-nho">Chủ tài khoản: <strong>Nguyễn Hoài Bảo</strong></p>
                <p class="chu-nho">Số tiền: <strong><?= number_format((int) $chiTiet['so_tien'], 0, ',', '.') ?> đ</strong></p>
                <p class="chu-nho">Lời nhắn: <strong><?= e($chiTiet['ma_giao_dich']) ?></strong></p>
              <?php endif; ?>
              <p class="chu-xanh chu-nho mt-1">🔄 Đang chờ thanh toán — hệ thống tự động cập nhật ngay khi tiền vào tài khoản...</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="khung-bang mt-2">
    <table class="bang">
      <thead>
        <tr>
          <th>Mã GD</th>
          <th>Phòng trọ</th>
          <th>Sinh viên</th>
          <th>Số tiền cọc</th>
          <th>Phương thức</th>
          <th>Trạng thái</th>
          <th>Chi tiết</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$dsCoc): ?>
          <tr><td colspan="7">Chưa có giao dịch đặt cọc nào.</td></tr>
        <?php else: ?>
          <?php foreach ($dsCoc as $c): ?>
            <?php [$nTt, $lTt] = $trangThaiCoc[$c['trang_thai']] ?? [$c['trang_thai'], 'nhan--xanh']; ?>
            <tr>
              <td><strong><?= e($c['ma_giao_dich']) ?></strong></td>
              <td><a href="chi-tiet.php?id=<?= (int) $c['phong_tro_id'] ?>"><?= e($c['tieu_de']) ?></a></td>
              <td><?= e($c['ten_sv']) ?><div class="chu-nho"><?= e($c['sdt_sv']) ?></div></td>
              <td><strong class="chu-xanh"><?= number_format((int) $c['so_tien'], 0, ',', '.') ?> đ</strong></td>
              <td><?= $c['phuong_thuc'] === 'momo' ? 'Ví MoMo' : 'VietQR' ?></td>
              <td><span class="nhan <?= e($lTt) ?>"><?= e($nTt) ?></span></td>
              <td><a class="nut nut--vien nut--nho" href="dat-coc.php?id=<?= (int) $c['id'] ?>">Xem QR / Xử lý</a></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
