<?php
/**
 * dat-lich.php — Quản lý danh sách hẹn xem phòng (Session) & Gửi đặt lịch (PDO Transaction)
 */
require __DIR__ . '/inc/config.php';

use App\Data\KhoPhongTro;
use App\Services\DanhSachHen;

$kho = new KhoPhongTro(db());
$hen = new DanhSachHen();
$loiDat = [];

// Chỉ sinh viên (hoặc khách chưa đăng nhập) mới dùng danh sách hẹn
if (!duocDungDanhSachHen()) {
    camTruyCap();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = chuoi($_POST['hanh_dong'] ?? '');

    if ($hanhDong === 'them' || $hanhDong === 'cap_nhat') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sl = filter_var($_POST['sl'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
        $phong = $id ? $kho->timTheoId($id, true) : null;
        $daCo  = $phong ? (int) ($hen->tatCa()[$phong->id] ?? 0) : 0;
        $tongSl = $hanhDong === 'them' ? ($daCo + ($sl ?: 0)) : ($sl ?: 0);

        if ($phong === null || $sl === false || $tongSl > $phong->soLuongTrong) {
            $_SESSION['flash_loi'] = 'Số lượng phòng không hợp lệ hoặc vượt quá số phòng còn trống.';
        } else {
            if ($hanhDong === 'them') {
                $hen->them($phong->id, $sl);
                $_SESSION['flash'] = 'Đã thêm phòng vào danh sách hẹn xem!';
            } else {
                $hen->capNhat($phong->id, $sl);
                $_SESSION['flash'] = 'Đã cập nhật số lượng phòng hẹn.';
            }
        }
        header('Location: dat-lich.php');
        exit;
    }

    if ($hanhDong === 'xoa') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id) {
            $hen->xoa($id);
            $_SESSION['flash'] = 'Đã bỏ phòng khỏi danh sách hẹn.';
        }
        header('Location: dat-lich.php');
        exit;
    }

    if ($hanhDong === 'xoa_het') {
        $hen->xoaHet();
        $_SESSION['flash'] = 'Đã làm trống danh sách hẹn.';
        header('Location: dat-lich.php');
        exit;
    }

    if ($hanhDong === 'dat_lich') {
        $nd = yeuCauChucNang('dat_lich_hen');
        $dsId = array_keys($hen->tatCa());
        if (!$dsId) {
            $_SESSION['flash_loi'] = 'Danh sách hẹn đang trống.';
            header('Location: dat-lich.php');
            exit;
        }

        $hoTen  = trim(chuoi($_POST['ho_ten_khach'] ?? ''));
        $sdt    = trim(chuoi($_POST['sdt_khach'] ?? ''));
        $ngay   = trim(chuoi($_POST['ngay_hen'] ?? ''));
        $gio    = trim(chuoi($_POST['gio_hen'] ?? '09:00'));
        $ghiChu = trim(chuoi($_POST['ghi_chu'] ?? ''));

        if (mb_strlen($hoTen) < 2 || mb_strlen($hoTen) > 100) {
            $loiDat['ho_ten_khach'] = 'Vui lòng nhập họ tên hợp lệ (2 – 100 ký tự).';
        }
        if (!preg_match('/^0\d{8,10}$/', $sdt)) {
            $loiDat['sdt_khach'] = 'Số điện thoại bắt đầu bằng 0 (9 – 11 chữ số).';
        }
        $dtHen  = DateTimeImmutable::createFromFormat('!Y-m-d', $ngay);
        $homNay = new DateTimeImmutable('today');
        if (!$dtHen || $dtHen->format('Y-m-d') !== $ngay) {
            $loiDat['ngay_hen'] = 'Ngày hẹn không hợp lệ.';
        } elseif ($dtHen < $homNay) {
            $loiDat['ngay_hen'] = 'Ngày hẹn phải từ hôm nay trở đi.';
        }
        if (!in_array($gio, ['08:30', '09:30', '14:00', '15:30', '17:00'], true)) {
            $loiDat['gio_hen'] = 'Khung giờ hẹn không hợp lệ.';
        }
        if (mb_strlen($ghiChu) > 500) {
            $loiDat['ghi_chu'] = 'Ghi chú tối đa 500 ký tự.';
        }

        if (!$loiDat) {
            $pdo = db();
            $dsPhong = $kho->timNhieuId($dsId);
            $pdo->beginTransaction();
            try {
                // Giữ phòng trống ngay trong giao dịch (UPDATE ... WHERE so_luong_trong >= ?)
                $stTru = $pdo->prepare(
                    'UPDATE phong_tro SET so_luong_trong = so_luong_trong - ?
                     WHERE id = ? AND so_luong_trong >= ?'
                );
                foreach ($hen->tatCa() as $pid => $sl) {
                    $stTru->execute([(int) $sl, (int) $pid, (int) $sl]);
                    if ($stTru->rowCount() !== 1) {
                        throw new RuntimeException('Một trong các phòng bạn chọn vừa hết chỗ hoặc không đủ số lượng trống.');
                    }
                }

                $stHen = $pdo->prepare(
                    'INSERT INTO lich_hen (nguoi_dung_id, ho_ten_khach, sdt_khach, ngay_hen, gio_hen, ghi_chu, tong_tien_coc)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stHen->execute([$nd['id'], $hoTen, $sdt, $ngay, $gio, $ghiChu, 500000]);
                $lichHenId = (int) $pdo->lastInsertId();

                $stCt = $pdo->prepare(
                    'INSERT INTO chi_tiet_lich_hen (lich_hen_id, phong_tro_id, so_luong, don_gia)
                     VALUES (?, ?, ?, ?)'
                );
                foreach ($hen->tatCa() as $pid => $sl) {
                    $gia = isset($dsPhong[$pid]) ? $dsPhong[$pid]->gia : 0;
                    $stCt->execute([$lichHenId, (int) $pid, (int) $sl, $gia]);
                    $pdo->prepare('UPDATE phong_tro SET luot_lien_he = luot_lien_he + 1 WHERE id = ?')->execute([(int) $pid]);
                }

                $pdo->commit();
                $hen->xoaHet();
                $_SESSION['flash'] = "Đặt lịch hẹn #$lichHenId thành công! Chủ trọ sẽ liên hệ xác nhận.";
                header('Location: lich-hen.php?id=' . $lichHenId);
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $_SESSION['flash_loi'] = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Không thể hoàn tất đặt lịch. Vui lòng thử lại.';
                header('Location: dat-lich.php');
                exit;
            }
        }
    }
}

$dsId = array_keys($hen->tatCa());
$dsPhong = $kho->timNhieuId($dsId);
$tongTien = $hen->tongTienThue($kho);

$tbOk  = $_SESSION['flash'] ?? '';
$tbLoi = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_loi']);

$nd = nguoiDung();
// Khách chưa đăng nhập: đăng nhập xong quay lại đúng trang này để gửi lịch
if ($nd === null && $dsId) {
    $_SESSION['sau_dang_nhap'] = $_SERVER['REQUEST_URI'] ?? '';
}
$tieuDe = 'Danh sách hẹn xem phòng';
$trang  = '';
require __DIR__ . '/inc/header.php';
?>

<section class="bao khoang-muc">
  <h1>Danh sách phòng hẹn xem</h1>

  <?php if ($tbOk): ?>
    <div class="thong-bao thong-bao--ok mt-2"><?= e($tbOk) ?></div>
  <?php endif; ?>
  <?php if ($tbLoi): ?>
    <div class="thong-bao thong-bao--loi mt-2"><?= e($tbLoi) ?></div>
  <?php endif; ?>

  <?php if (!$dsId): ?>
    <div class="hop mt-2">
      <p><strong>Danh sách hẹn của bạn đang trống.</strong></p>
      <p class="chu-nho">Hãy tìm phòng trọ phù hợp quanh trường ĐH và nhấn "Thêm vào danh sách hẹn xem".</p>
      <div class="mt-2">
        <a class="nut nut--chinh" href="danh-sach.php">Tìm phòng trọ ngay</a>
      </div>
    </div>
  <?php else: ?>
    <div class="luoi-2 mt-2">
      <div>
        <div class="khung-bang">
          <table class="bang">
            <thead>
              <tr>
                <th>Phòng trọ</th>
                <th>Giá thuê/tháng</th>
                <th>Số phòng</th>
                <th>Thành tiền</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($hen->tatCa() as $pid => $sl): ?>
                <?php if (!isset($dsPhong[$pid])) continue; $p = $dsPhong[$pid]; ?>
                <tr>
                  <td>
                    <a href="chi-tiet.php?id=<?= $p->id ?>"><strong><?= e($p->tieuDe) ?></strong></a>
                    <div class="chu-nho"><?= e($p->diaChi) ?></div>
                  </td>
                  <td><?= number_format($p->gia, 0, ',', '.') ?> đ</td>
                  <td>
                    <form method="post" action="dat-lich.php" class="flex-hang">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="cap_nhat">
                      <input type="hidden" name="id" value="<?= $p->id ?>">
                      <input class="o-nhap" type="number" name="sl" value="<?= (int) $sl ?>" min="1" max="<?= max(1, $p->soLuongTrong) ?>" aria-label="Số lượng">
                      <button type="submit" class="nut nut--vien nut--nho">Lưu</button>
                    </form>
                  </td>
                  <td><strong><?= number_format($p->gia * (int) $sl, 0, ',', '.') ?> đ</strong></td>
                  <td>
                    <form method="post" action="dat-lich.php">
                      <?= csrfField() ?>
                      <input type="hidden" name="hanh_dong" value="xoa">
                      <input type="hidden" name="id" value="<?= $p->id ?>">
                      <button type="submit" class="nut nut--do nut--nho">Xóa</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="flex-hang mt-2">
          <form method="post" action="dat-lich.php">
            <?= csrfField() ?>
            <input type="hidden" name="hanh_dong" value="xoa_het">
            <button type="submit" class="nut nut--do nut--nho">Xóa tất cả</button>
          </form>
          <span>Tổng tiền thuê dự kiến: <strong class="chu-xanh"><?= number_format($tongTien, 0, ',', '.') ?> đ/tháng</strong></span>
        </div>
      </div>

      <aside class="hop">
        <h2>Xác nhận lịch hẹn xem phòng</h2>
        <?php if ($nd === null): ?>
          <p class="chu-nho mt-1">Bạn cần đăng nhập để gửi lịch hẹn xem phòng trực tiếp tới chủ trọ.</p>
          <a class="nut nut--chinh mt-2" href="dang-nhap.php">Đăng nhập ngay</a>
        <?php else: ?>
          <form method="post" action="dat-lich.php" class="mt-2">
            <?= csrfField() ?>
            <input type="hidden" name="hanh_dong" value="dat_lich">
            <div class="nhom-o">
              <label for="ho_ten_khach">Họ tên sinh viên *</label>
              <input class="o-nhap" type="text" id="ho_ten_khach" name="ho_ten_khach"
                     value="<?= e($_POST['ho_ten_khach'] ?? $nd['ho_ten']) ?>" required>
              <?php if (isset($loiDat['ho_ten_khach'])): ?>
                <span class="loi-o"><?= e($loiDat['ho_ten_khach']) ?></span>
              <?php endif; ?>
            </div>
            <div class="nhom-o">
              <label for="sdt_khach">Số điện thoại Zalo *</label>
              <input class="o-nhap" type="tel" id="sdt_khach" name="sdt_khach"
                     value="<?= e($_POST['sdt_khach'] ?? $nd['sdt'] ?? '') ?>" required>
              <?php if (isset($loiDat['sdt_khach'])): ?>
                <span class="loi-o"><?= e($loiDat['sdt_khach']) ?></span>
              <?php endif; ?>
            </div>
            <div class="nhom-o">
              <label for="ngay_hen">Ngày muốn đến xem *</label>
              <input class="o-nhap" type="date" id="ngay_hen" name="ngay_hen"
                     min="<?= date('Y-m-d') ?>"
                     value="<?= e($_POST['ngay_hen'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" required>
              <?php if (isset($loiDat['ngay_hen'])): ?>
                <span class="loi-o"><?= e($loiDat['ngay_hen']) ?></span>
              <?php endif; ?>
            </div>
            <div class="nhom-o">
              <label for="gio_hen">Giờ hẹn</label>
              <select class="o-nhap" id="gio_hen" name="gio_hen">
                <?php foreach (['08:30', '09:30', '14:00', '15:30', '17:00'] as $g): ?>
                  <option value="<?= $g ?>"><?= $g ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="nhom-o">
              <label for="ghi_chu">Ghi chú cho chủ trọ</label>
              <textarea class="o-nhap" id="ghi_chu" name="ghi_chu" rows="2" placeholder="VD: Em đi xem sau giờ học chiều..."><?= e($_POST['ghi_chu'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="nut nut--chinh">Gửi lịch hẹn xem phòng</button>
          </form>
        <?php endif; ?>
      </aside>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
