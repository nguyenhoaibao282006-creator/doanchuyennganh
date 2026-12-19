<?php
/**
 * inc/thanh-toan.php — Engine đối soát biến động số dư ngân hàng (dùng chung cho Webhook thật & nút Giả lập Demo)
 */

/**
 * Tìm mã giao dịch COC... trong nội dung chuyển khoản, đối chiếu số tiền >= tiền cọc,
 * cập nhật trạng thái 'da_xac_nhan' và trừ 1 phòng trống trong PDO Transaction.
 * Trả về mã giao dịch nếu khớp & xác nhận thành công, ngược lại trả null.
 */
function xuLyBienDongThanhToan(PDO $pdo, string $noiDung, int $soTien, bool $moPhong = false): ?string
{
    if ($soTien <= 0 || !preg_match('/\b(COC[0-9A-Z]{6,20})\b/i', $noiDung, $m)) {
        return null;
    }
    $maGd = strtoupper($m[1]);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM dat_coc WHERE ma_giao_dich = ? FOR UPDATE');
        $st->execute([$maGd]);
        $row = $st->fetch();

        if ($row
            && in_array($row['trang_thai'], ['cho_thanh_toan', 'da_chuyen_khoan'], true)
            && $soTien >= (int) $row['so_tien']
        ) {
            $pdo->prepare("UPDATE dat_coc SET trang_thai = 'da_xac_nhan' WHERE id = ?")
                ->execute([$row['id']]);
            $pdo->prepare(
                "UPDATE phong_tro
                 SET so_luong_trong = IF(so_luong_trong > 0, so_luong_trong - 1, 0),
                     tinh_trang_thue = IF(so_luong_trong <= 1, 'da_coc', 'con_trong')
                 WHERE id = ?"
            )->execute([$row['phong_tro_id']]);

            $pdo->commit();
            ghiLogBaoMat(
                $moPhong ? 'webhook_mo_phong_ok' : 'webhook_coc_thanh_cong',
                ['ma_gd' => $maGd, 'so_tien' => $soTien, 'mo_phong' => $moPhong]
            );
            return $maGd;
        }

        $pdo->rollBack();
        return null;
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[WEBHOOK_ERROR] ' . $e->getMessage());
        return null;
    }
}
