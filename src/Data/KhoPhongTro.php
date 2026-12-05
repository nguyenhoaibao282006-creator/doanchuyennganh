<?php
/**
 * src/Data/KhoPhongTro.php — Lớp truy cập dữ liệu Phòng trọ qua PDO (mọi câu SQL nằm ở đây)
 */

namespace App\Data;

use App\Models\PhongTro;
use PDO;

class KhoPhongTro
{
    private const BASE_SELECT = 'SELECT p.*, dm.ten AS ten_danh_muc, qh.ten AS ten_quan,
                                        nd.ho_ten AS ten_chu_tro, nd.sdt AS sdt_chu_tro
                                 FROM phong_tro p
                                 JOIN danh_muc dm ON p.danh_muc_id = dm.id
                                 JOIN quan_huyen qh ON p.quan_huyen_id = qh.id
                                 LEFT JOIN nguoi_dung nd ON p.nguoi_dung_id = nd.id';

    public function __construct(private PDO $db) {}

    public function tatCa(int $gioiHan = 50): array
    {
        $st = $this->db->prepare(self::BASE_SELECT . ' ORDER BY p.id DESC LIMIT ?');
        $st->execute([$gioiHan]);
        return array_map(fn($d) => PhongTro::tuMang($d), $st->fetchAll());
    }

    public function timTheoId(int $id): ?PhongTro
    {
        $st = $this->db->prepare(self::BASE_SELECT . ' WHERE p.id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? PhongTro::tuMang($row) : null;
    }

    /**
     * Lấy nhiều phòng chỉ bằng 1 câu SQL WHERE id IN (?, ...) — tránh lỗi N+1
     */
    public function timNhieuId(array $ids): array
    {
        $sach = array_values(array_unique(array_filter(array_map('intval', $ids), fn($x) => $x > 0)));
        if (!$sach) {
            return [];
        }
        $dau = implode(',', array_fill(0, count($sach), '?'));
        $st = $this->db->prepare(self::BASE_SELECT . " WHERE p.id IN ($dau)");
        $st->execute($sach);
        $ketQua = [];
        foreach ($st->fetchAll() as $row) {
            $p = PhongTro::tuMang($row);
            $ketQua[$p->id] = $p;
        }
        return $ketQua;
    }

    public function cungDanhMuc(int $danhMucId, int $truId, int $soLuong = 4): array
    {
        $st = $this->db->prepare(
            self::BASE_SELECT . ' WHERE p.danh_muc_id = ? AND p.id <> ? ORDER BY p.id DESC LIMIT ?'
        );
        $st->execute([$danhMucId, $truId, $soLuong]);
        return array_map(fn($d) => PhongTro::tuMang($d), $st->fetchAll());
    }

    private function dieuKien(array $loc): array
    {
        $dk = [];
        $ts = [];

        if (($loc['q'] ?? '') !== '') {
            $dk[] = '(p.tieu_de LIKE ? OR p.dia_chi LIKE ?)';
            $tu = '%' . addcslashes($loc['q'], '%_\\') . '%';
            $ts[] = $tu;
            $ts[] = $tu;
        }
        if (!empty($loc['dm'])) {
            $dk[] = 'p.danh_muc_id = ?';
            $ts[] = (int) $loc['dm'];
        }
        if (!empty($loc['qh'])) {
            $dk[] = 'p.quan_huyen_id = ?';
            $ts[] = (int) $loc['qh'];
        }
        if (!empty($loc['giaToiDa'])) {
            $dk[] = 'p.gia <= ?';
            $ts[] = (int) $loc['giaToiDa'];
        }
        if (!empty($loc['nguoi_dung_id'])) {
            $dk[] = 'p.nguoi_dung_id = ?';
            $ts[] = (int) $loc['nguoi_dung_id'];
        }

        $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
        return [$where, $ts];
    }

    public function dem(array $loc): int
    {
        [$where, $ts] = $this->dieuKien($loc);
        $st = $this->db->prepare("SELECT COUNT(*) FROM phong_tro p $where");
        $st->execute($ts);
        return (int) $st->fetchColumn();
    }

    public function trang(array $loc, string $sx, int $soDong, int $boQua): array
    {
        [$where, $ts] = $this->dieuKien($loc);
        $orderBy = match ($sx) {
            'gia-tang' => 'p.gia ASC, p.id DESC',
            'gia-giam' => 'p.gia DESC, p.id DESC',
            'ten'      => 'p.tieu_de ASC, p.id DESC',
            default    => 'p.id DESC',
        };
        $st = $this->db->prepare(
            self::BASE_SELECT . " $where ORDER BY $orderBy LIMIT ? OFFSET ?"
        );
        $st->execute([...$ts, $soDong, $boQua]);
        return array_map(fn($d) => PhongTro::tuMang($d), $st->fetchAll());
    }
}
