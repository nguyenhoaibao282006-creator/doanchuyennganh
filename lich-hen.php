<?php
/**
 * lich-hen.php — Lịch hẹn xem phòng, phân quyền theo vai trò:
 *  - khach_hang: xem lịch của mình, tự hủy khi lịch còn "Chờ duyệt"
 *  - chu_tro   : xem & xử lý các lịch hẹn có phòng của mình
 *  - quan_tri  : xem & xử lý tất cả lịch hẹn
 * Hủy lịch hẹn => hoàn trả số phòng trống trong cùng một transaction.
 */
require __DIR__ . '/inc/config.php';

$nd        = yeuCauDangNhap();
$laAdmin   = $nd['vai_tro'] === 'quan_tri';
$laChuTro  = $nd['vai_tro'] === 'chu_tro';
$coTheXuLy = coQuyen('xu_ly_lich_hen', $nd);

$trangThaiChoPhep = [
    'cho_duyet'     => 'Chờ chủ trọ duyệt',
    'da_xac_nhan'   => 'Đã xác nhận',
    'da_hoan_thanh' => 'Đã xem xong',
    'da_huy'        => 'Đã hủy',
];

// Luồng trạng thái hợp lệ (đã xem xong / đã hủy là trạng thái cuối)
$chuyenTiep = [
    'cho_duyet'     => ['da_xac_nhan', 'da_huy'],
    'da_xac_nhan'   => ['da_hoan_thanh', 'da_huy'],
    'da_hoan_thanh' => [],
    'da_huy'        => [],
];

/** Lấy lịch hẹn nếu người dùng hiện tại có quyền với nó, ngược lại trả null */
function timLichCoQuyen(int $id, array $nd): ?array
{
    $sql = 'SELECT lh.* FROM lich_hen lh WHERE lh.id = ?';
    $ts  = [$id];
    if ($nd['vai_tro'] === 'chu_tro') {
        $sql .= ' AND EXISTS (SELECT 1 FROM chi_tiet_lich_hen ct
                              JOIN phong_tro p ON p.id = ct.phong_tro_id
                              WHERE ct.lich_hen_id = lh.id AND p.nguoi_dung_id = ?)';
        $ts[] = $nd['id'];
    } elseif ($nd['vai_tro'] !== 'quan_tri') {
        $sql .= ' AND lh.nguoi_dung_id = ?';
        $ts[] = $nd['id'];
    }
    $st = db()->prepare($sql);
    $st->execute($ts);
    return $st->fetch() ?: null;
}

// Xử lý POST: Đổi giờ hẹn hoặc Đổi trạng thái lịch hẹn
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $hd   = chuoi($_POST['hanh_dong'] ?? 'doi_trang_thai');
    $lich = $id ? timLichCoQuyen($id, $nd) : null;
    if ($lich === null) {
        camTruyCap();
    }

    if ($hd === 'doi_gio' && $coTheXuLy) {
        if (!in_array($lich['trang_thai'], ['cho_duyet', 'da_xac_nhan'], true)) {
            $_SESSION['flash_loi'] = 'Không thể đổi giờ cho lịch hẹn đã hoàn thành hoặc đã hủy.';
        } else {
            $ngayMoi = trim(chuoi($_POST['ngay_hen'] ?? ''));
            $gioMoi  = trim(chuoi($_POST['gio_hen'] ?? ''));
            $lyDoDoi = trim(chuoi($_POST['ly_do_doi'] ?? ''));
            $dtMoi   = DateTimeImmutable::createFromFormat('!Y-m-d', $ngayMoi);
            $homNay  = new DateTimeImmutable('today');

            if (!$dtMoi || $dtMoi->format('Y-m-d') !== $ngayMoi || $dtMoi < $homNay) {
                $_SESSION['flash_loi'] = 'Ngày hẹn mới phải hợp lệ và từ hôm nay trở đi.';
            } elseif (!in_array($gioMoi, ['08:30', '09:30', '14:00', '15:30', '17:00'], true)) {
                $_SESSION['flash_loi'] = 'Khung giờ hẹn mới không hợp lệ.';
            } else {
                $ghiChuMoi = trim((string) $lich['ghi_chu']);
                if ($lyDoDoi !== '') {
                    $ghiChuMoi = mb_substr(trim($ghiChuMoi . "\n[Đổi giờ hẹn]: " . $lyDoDoi), 0, 500);
                }
                db()->prepare('UPDATE lich_hen SET ngay_hen = ?, gio_hen = ?, ghi_chu = ? WHERE id = ?')
                    ->execute([$ngayMoi, $gioMoi, $ghiChuMoi, $id]);
                $_SESSION['flash'] = "Đã đổi lịch hẹn #$id sang $ngayMoi lúc $gioMoi.";
            }
        }
        header('Location: lich-hen.php?id=' . $id);
        exit;
    }

    $tt = chuoi($_POST['trang_thai'] ?? '');

    $hopLe = in_array($tt, $chuyenTiep[$lich['trang_thai']] ?? [], true);
    if (!$coTheXuLy) {
        // Sinh viên chỉ được tự hủy lịch đang chờ duyệt
        $hopLe = $hopLe && $tt === 'da_huy' && $lich['trang_thai'] === 'cho_duyet';
    }

    if (!$hopLe) {
        ghiLogBaoMat('doi_trang_thai_sai', ['lich_hen' => $id, 'trang_thai' => $tt]);
        $_SESSION['flash_loi'] = 'Không thể chuyển lịch hẹn sang trạng thái này.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Khóa dòng và kiểm tra lại trạng thái (tránh hai người xử lý cùng lúc)
            $st = $pdo->prepare('SELECT trang_thai FROM lich_hen WHERE id = ? FOR UPDATE');
            $st->execute([$id]);
            if ($st->fetchColumn() !== $lich['trang_thai']) {
                throw new RuntimeException('Lịch hẹn vừa được cập nhật bởi người khác, hãy tải lại trang.');
            }

            $pdo->prepare('UPDATE lich_hen SET trang_thai = ? WHERE id = ?')->execute([$tt, $id]);

            if ($tt === 'da_huy') {
                // Hoàn trả số phòng đã giữ khi đặt lịch
                $pdo->prepare(
                    'UPDATE phong_tro p
                     JOIN chi_tiet_lich_hen ct ON ct.phong_tro_id = p.id
                     SET p.so_luong_trong = p.so_luong_trong + ct.so_luong
                     WHERE ct.lich_hen_id = ?'
                )->execute([$id]);
            }

            $pdo->commit();
            $_SESSION['flash'] = "Đã cập nhật lịch hẹn #$id: {$trangThaiChoPhep[$tt]}.";
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log((string) $e);
            $_SESSION['flash_loi'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Không thể cập nhật lịch hẹn. Vui lòng thử lại.';
        }
    }
    $quayVe = chuoi($_POST['quay_ve'] ?? '');
    if ($quayVe === 'quan-tri') {
        header('Location: quan-tri.php#lich-hen-sinh-vien');
    } else {
        header('Location: lich-hen.php?id=' . $id);
    }
    exit;
}

// Chi tiết một lịch hẹn
$idXem = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$chiTiet = null;
$dsPhongHen = [];

if ($idXem) {
    $chiTiet = timLichCoQuyen($idXem, $nd);
    if (!$chiTiet) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        exit;
    }

    // Chủ trọ chỉ thấy các phòng của mình trong lịch hẹn
    $sqlCt = 'SELECT ct.*, p.tieu_de, p.dia_chi
              FROM chi_tiet_lich_hen ct
              JOIN phong_tro p ON ct.phong_tro_id = p.id
              WHERE ct.lich_hen_id = ?';
    $tsCt = [$idXem];
    if ($laChuTro) {
        $sqlCt .= ' AND p.nguoi_dung_id = ?';
        $tsCt[] = $nd['id'];
    }
    $stCt = db()->prepare($sqlCt);
    $stCt->execute($tsCt);
    $dsPhongHen = $stCt->fetchAll();
}

// Danh sách lịch hẹn theo vai trò
$chonDs = "SELECT lh.*, COUNT(ct.phong_tro_id) AS so_phong,
                  COALESCE(SUM(ct.don_gia * ct.so_luong), 0) AS tong_gia,
                  GROUP_CONCAT(p.tieu_de SEPARATOR ' • ') AS ten_phong
           FROM lich_hen lh ";
if ($laAdmin) {
    $st = db()->prepare($chonDs . 'LEFT JOIN chi_tiet_lich_hen ct ON lh.id = ct.lich_hen_id
                                   LEFT JOIN phong_tro p ON p.id = ct.phong_tro_id
                                   GROUP BY lh.id ORDER BY lh.id DESC');
    $st->execute();
} elseif ($laChuTro) {
    $st = db()->prepare($chonDs . 'JOIN chi_tiet_lich_hen ct ON lh.id = ct.lich_hen_id
                                   JOIN phong_tro p ON p.id = ct.phong_tro_id
                                   WHERE p.nguoi_dung_id = ?
                                   GROUP BY lh.id ORDER BY lh.id DESC');
    $st->execute([$nd['id']]);
} else {
    $st = db()->prepare($chonDs . 'LEFT JOIN chi_tiet_lich_hen ct ON lh.id = ct.lich_hen_id
                                   LEFT JOIN phong_tro p ON p.id = ct.phong_tro_id
                                   WHERE lh.nguoi_dung_id = ?
                                   GROUP BY lh.id ORDER BY lh.id DESC');
    $st->execute([$nd['id']]);
}
$dsLich = $st->fetchAll();

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$tieuDeTrang = match (true) {
    $laAdmin  => 'Quản lý tất cả lịch hẹn xem phòng',
    $laChuTro => 'Lịch hẹn sinh viên đặt xem phòng của bạn',
    default   => 'Lịch hẹn xem phòng của tôi',
};
$tieuDe = $chiTiet ? "Chi tiết lịch hẹn #{$chiTiet['id']}" : $tieuDeTrang;
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <h1><?= e($tieuDeTrang) ?></h1>

  <?php if ($tbOk): ?>
    <div class="thong-bao thong-bao--ok mt-2"><?= e($tbOk) ?></div>
  <?php endif; ?>
  <?php if ($tbLoi): ?>
    <div class="thong-bao thong-bao--loi mt-2"><?= e($tbLoi) ?></div>
  <?php endif; ?>

  <?php if ($chiTiet): ?>
    <?php $buocTiep = $chuyenTiep[$chiTiet['trang_thai']] ?? []; ?>
    <div class="hop mt-2 mb-2">
      <p><a class="nut nut--vien nut--nho" href="lich-hen.php">← Tất cả lịch hẹn</a></p>
      <h2 class="mt-2">Lịch hẹn #<?= (int) $chiTiet['id'] ?> — <?= e($trangThaiChoPhep[$chiTiet['trang_thai']] ?? $chiTiet['trang_thai']) ?></h2>
      <p>Khách hẹn: <strong><?= e($chiTiet['ho_ten_khach']) ?></strong> (SĐT: <?= e($chiTiet['sdt_khach']) ?>)</p>
      <p>Thời gian hẹn: <strong><?= e($chiTiet['ngay_hen']) ?> lúc <?= e($chiTiet['gio_hen']) ?></strong></p>
      <?php if ($chiTiet['ghi_chu']): ?>
        <p class="chu-nho">Ghi chú: <?= e($chiTiet['ghi_chu']) ?></p>
      <?php endif; ?>

      <div class="khung-bang mt-2">
        <table class="bang">
          <thead>
            <tr>
              <th>Phòng trọ</th>
              <th>Địa chỉ</th>
              <th>Số lượng</th>
              <th>Giá thuê lúc đặt</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($dsPhongHen as $row): ?>
              <tr>
                <td><a href="chi-tiet.php?id=<?= (int) $row['phong_tro_id'] ?>"><strong><?= e($row['tieu_de']) ?></strong></a></td>
                <td><?= e($row['dia_chi']) ?></td>
                <td><?= (int) $row['so_luong'] ?></td>
                <td><?= number_format((int) $row['don_gia'], 0, ',', '.') ?> đ</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($coTheXuLy && $buocTiep): ?>
        <form method="post" action="lich-hen.php" class="flex-hang mt-2">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
          <label for="trang_thai" class="chu-nho">Chuyển sang:</label>
          <select id="trang_thai" name="trang_thai" class="o-nhap o-nhap--tu-dong">
            <?php foreach ($buocTiep as $k): ?>
              <option value="<?= e($k) ?>"><?= e($trangThaiChoPhep[$k]) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="nut nut--chinh">Cập nhật trạng thái</button>
        </form>

        <form method="post" action="lich-hen.php" class="hop mt-2">
          <?= csrfField() ?>
          <input type="hidden" name="hanh_dong" value="doi_gio">
          <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
          <strong>🕒 Đổi ngày / giờ hẹn xem phòng</strong>
          <div class="luoi-3 mt-1">
            <div class="nhom-o mb-0">
              <label for="ngay_hen_moi">Ngày hẹn mới</label>
              <input class="o-nhap" type="date" id="ngay_hen_moi" name="ngay_hen" min="<?= date('Y-m-d') ?>" value="<?= e($chiTiet['ngay_hen']) ?>" required>
            </div>
            <div class="nhom-o mb-0">
              <label for="gio_hen_moi">Giờ hẹn mới</label>
              <select class="o-nhap" id="gio_hen_moi" name="gio_hen">
                <?php foreach (['08:30', '09:30', '14:00', '15:30', '17:00'] as $g): ?>
                  <option value="<?= $g ?>" <?= $chiTiet['gio_hen'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="nhom-o mb-0">
              <label for="ly_do_doi">Ghi chú cho sinh viên</label>
              <input class="o-nhap" type="text" id="ly_do_doi" name="ly_do_doi" placeholder="VD: Chủ trọ bận sáng, dời sang chiều...">
            </div>
          </div>
          <button type="submit" class="nut nut--cam nut--nho mt-1">Lưu giờ hẹn mới</button>
        </form>
      <?php elseif (!$coTheXuLy && $chiTiet['trang_thai'] === 'cho_duyet'): ?>
        <form method="post" action="lich-hen.php" class="mt-2" data-xac-nhan="Bạn chắc chắn muốn hủy lịch hẹn này?">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int) $chiTiet['id'] ?>">
          <input type="hidden" name="trang_thai" value="da_huy">
          <button type="submit" class="nut nut--do">Hủy lịch hẹn</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="khung-bang mt-2">
    <table class="bang">
      <thead>
        <tr>
          <th>Mã hẹn</th>
          <th>Người hẹn</th>
          <th>Ngày &amp; Giờ</th>
          <th>Số phòng</th>
          <th>Tổng giá thuê</th>
          <th>Trạng thái</th>
          <th>Chi tiết</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$dsLich): ?>
          <tr>
            <td colspan="7"><?= $laChuTro || $laAdmin ? 'Chưa có lịch hẹn nào.' : 'Bạn chưa có lịch hẹn xem phòng nào.' ?></td>
          </tr>
        <?php else: ?>
          <?php foreach ($dsLich as $lh): ?>
            <tr>
              <td>#<?= (int) $lh['id'] ?></td>
              <td>
                <?= e($lh['ho_ten_khach']) ?>
                <?php if ($coTheXuLy): ?><div class="chu-nho"><?= e($lh['sdt_khach']) ?></div><?php endif; ?>
                <?php if (!empty($lh['ten_phong'])): ?><div class="chu-nho">🏠 <?= e($lh['ten_phong']) ?></div><?php endif; ?>
              </td>
              <td><?= e($lh['ngay_hen']) ?> (<?= e($lh['gio_hen']) ?>)</td>
              <td><?= (int) $lh['so_phong'] ?></td>
              <td><?= number_format((int) $lh['tong_gia'], 0, ',', '.') ?> đ</td>
              <td><span class="nhan <?= $lh['trang_thai'] === 'da_huy' ? 'nhan--do' : 'nhan--xanh' ?>"><?= e($trangThaiChoPhep[$lh['trang_thai']] ?? $lh['trang_thai']) ?></span></td>
              <td>
                <div class="flex-hang">
                  <a class="nut nut--vien nut--nho" href="lich-hen.php?id=<?= (int) $lh['id'] ?>">Xem</a>
                  <?php if ($coTheXuLy && $lh['trang_thai'] === 'cho_duyet'): ?>
                    <form method="post" action="lich-hen.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int) $lh['id'] ?>">
                      <input type="hidden" name="trang_thai" value="da_xac_nhan">
                      <button type="submit" class="nut nut--chinh nut--nho">✓ Xác nhận</button>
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
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
