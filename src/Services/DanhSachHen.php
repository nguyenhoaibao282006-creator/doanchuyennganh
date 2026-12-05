<?php
/**
 * src/Services/DanhSachHen.php — Bọc $_SESSION['hen'] quản lý danh sách phòng hẹn xem
 */

namespace App\Services;

use App\Data\KhoPhongTro;

class DanhSachHen
{
    public function __construct()
    {
        if (!isset($_SESSION['hen']) || !is_array($_SESSION['hen'])) {
            $_SESSION['hen'] = [];
        }
    }

    public function them(int $id, int $sl = 1): void
    {
        $hienTai = (int) ($_SESSION['hen'][$id] ?? 0);
        $moi = min(10, max(1, $hienTai + $sl));
        $_SESSION['hen'][$id] = $moi;
    }

    public function capNhat(int $id, int $sl): void
    {
        if ($sl <= 0) {
            unset($_SESSION['hen'][$id]);
        } else {
            $_SESSION['hen'][$id] = min(10, $sl);
        }
    }

    public function xoa(int $id): void
    {
        unset($_SESSION['hen'][$id]);
    }

    public function xoaHet(): void
    {
        $_SESSION['hen'] = [];
    }

    public function tatCa(): array
    {
        return $_SESSION['hen'];
    }

    public function soMon(): int
    {
        return count($_SESSION['hen']);
    }

    public function tongTienThue(KhoPhongTro $kho): int
    {
        $ds = $kho->timNhieuId(array_keys($_SESSION['hen']));
        $tong = 0;
        foreach ($_SESSION['hen'] as $id => $sl) {
            if (isset($ds[$id])) {
                $tong += $ds[$id]->gia * (int) $sl;
            }
        }
        return $tong;
    }
}
