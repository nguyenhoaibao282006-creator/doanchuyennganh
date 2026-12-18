<?php
/**
 * src/Data/KhoPhongTro.php — Lớp truy cập dữ liệu Phòng trọ qua PDO
 * Hỗ trợ lọc đa tiêu chí, tích xanh xác thực và lọc theo bán kính km (Haversine) quanh trường ĐH.
 */

namespace App\Data;

use App\Models\PhongTro;
use PDO;

class KhoPhongTro
{
    private const BASE_SELECT = 'SELECT p.*, dm.ten AS ten_danh_muc, qh.ten AS ten_quan,
                                        nd.ho_ten AS ten_chu_tro, nd.sdt AS sdt_chu_tro';
    private const BASE_FROM   = ' FROM phong_tro p
                                  JOIN danh_muc dm ON p.danh_muc_id = dm.id
                                  JOIN quan_huyen qh ON p.quan_huyen_id = qh.id
                                  LEFT JOIN nguoi_dung nd ON p.nguoi_dung_id = nd.id';

    public function __construct(private PDO $db) {}

    public function tatCa(int $gioiHan = 50, bool $chiDaDuyet = true): array
    {
        $where = $chiDaDuyet ? " WHERE p.trang_thai = 'da_duyet'" : '';
        $st = $this->db->prepare(self::BASE_SELECT . self::BASE_FROM . $where . ' ORDER BY p.da_xac_thuc DESC, p.id DESC LIMIT ?');
        $st->execute([$gioiHan]);
        return array_map(fn($d) => PhongTro::tuMang($d), $st->fetchAll());
    }

    public function timTheoId(int $id, bool $chiDaDuyet = false): ?PhongTro
    {
        $where = $chiDaDuyet ? " WHERE p.id = ? AND p.trang_thai = 'da_duyet'" : ' WHERE p.id = ?';
        $st = $this->db->prepare(self::BASE_SELECT . self::BASE_FROM . $where);
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? PhongTro::tuMang($row) : null;
    }

    public function timNhieuId(array $ids, bool $chiDaDuyet = true): array
    {
        $sach = array_values(array_unique(array_filter(array_map('intval', $ids), fn($x) => $x > 0)));
        if (!$sach) {
            return [];
        }
        $dau = implode(',', array_fill(0, count($sach), '?'));
        $extra = $chiDaDuyet ? " AND p.trang_thai = 'da_duyet'" : '';
        $st = $this->db->prepare(self::BASE_SELECT . self::BASE_FROM . " WHERE p.id IN ($dau)$extra");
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
            self::BASE_SELECT . self::BASE_FROM . " WHERE p.danh_muc_id = ? AND p.id <> ? AND p.trang_thai = 'da_duyet' ORDER BY p.da_xac_thuc DESC, p.id DESC LIMIT ?"
        );
        $st->execute([$danhMucId, $truId, $soLuong]);
        return array_map(fn($d) => PhongTro::tuMang($d), $st->fetchAll());
    }

    private function toaDoTruong(int $truongId): ?array
    {
        $st = $this->db->prepare('SELECT vi_do, kinh_do FROM truong_dh WHERE id = ?');
        $st->execute([$truongId]);
        $r = $st->fetch();
        if ($r && $r['vi_do'] !== null && $r['kinh_do'] !== null) {
            return [(float) $r['vi_do'], (float) $r['kinh_do']];
        }
        return null;
    }

    private function bieuThucHaversine(): string
    {
        return '(6371 * ACOS(LEAST(1.0, COS(RADIANS(?)) * COS(RADIANS(p.vi_do)) * COS(RADIANS(p.kinh_do) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(p.vi_do)))))';
    }

    private function dieuKien(array $loc): array
    {
        $dk = [];
        $ts = [];
        $selectExtra = '';
        $selectTs = [];

        if (empty($loc['tat_ca_trang_thai'])) {
            $tt = $loc['trang_thai'] ?? 'da_duyet';
            if (in_array($tt, ['cho_duyet', 'da_duyet', 'tu_choi'], true)) {
                $dk[] = 'p.trang_thai = ?';
                $ts[] = $tt;
            }
        }
        if (($loc['q'] ?? '') !== '') {
            $dk[] = '(p.tieu_de LIKE ? OR p.dia_chi LIKE ? OR qh.ten LIKE ?)';
            $tu = '%' . addcslashes($loc['q'], '%_\\') . '%';
            $ts[] = $tu;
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
        if (!empty($loc['giaTu'])) {
            $dk[] = 'p.gia >= ?';
            $ts[] = (int) $loc['giaTu'];
        }
        $giaDen = $loc['giaDen'] ?? $loc['giaToiDa'] ?? null;
        if (!empty($giaDen)) {
            $dk[] = 'p.gia <= ?';
            $ts[] = (int) $giaDen;
        }
        if (!empty($loc['dtTu'])) {
            $dk[] = 'p.dien_tich >= ?';
            $ts[] = (float) $loc['dtTu'];
        }
        if (!empty($loc['xacThuc'])) {
            $dk[] = 'p.da_xac_thuc = 1';
        }
        if (!empty($loc['truong'])) {
            $banKinh = !empty($loc['banKinh']) ? (float) $loc['banKinh'] : 0.0;
            $td = $this->toaDoTruong((int) $loc['truong']);
            if ($banKinh > 0 && $td !== null) {
                [$lat, $lng] = $td;
                $hav = $this->bieuThucHaversine();
                $selectExtra = ", $hav AS khoang_cach_km";
                $selectTs = [$lat, $lng, $lat];
                $dk[] = "p.vi_do IS NOT NULL AND p.kinh_do IS NOT NULL AND $hav <= ?";
                $ts[] = $lat;
                $ts[] = $lng;
                $ts[] = $lat;
                $ts[] = $banKinh;
            } else {
                $dk[] = 'EXISTS (SELECT 1 FROM phong_truong pt WHERE pt.phong_tro_id = p.id AND pt.truong_dh_id = ?)';
                $ts[] = (int) $loc['truong'];
                if ($td !== null) {
                    [$lat, $lng] = $td;
                    $selectExtra = ', ' . $this->bieuThucHaversine() . ' AS khoang_cach_km';
                    $selectTs = [$lat, $lng, $lat];
                }
            }
        }
        if (!empty($loc['ti'])) {
            $dsTi = is_array($loc['ti']) ? $loc['ti'] : [$loc['ti']];
            foreach ($dsTi as $ti) {
                $ti = trim((string) $ti);
                if ($ti !== '') {
                    $dk[] = 'p.tien_ich LIKE ?';
                    $ts[] = '%' . addcslashes($ti, '%_\\') . '%';
                }
            }
        }
        if (!empty($loc['nguoi_dung_id'])) {
            $dk[] = 'p.nguoi_dung_id = ?';
            $ts[] = (int) $loc['nguoi_dung_id'];
        }

        $where = $dk ? 'WHERE ' . implode(' AND ', $dk) : '';
        return [$where, $ts, $selectExtra, $selectTs];
    }

    public function dem(array $loc): int
    {
        [$where, $ts] = $this->dieuKien($loc);
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM phong_tro p JOIN quan_huyen qh ON p.quan_huyen_id = qh.id $where"
        );
        $st->execute($ts);
        return (int) $st->fetchColumn();
    }

    public function trang(array $loc, string $sx, int $soDong, int $boQua): array
    {
        [$where, $ts, $selectExtra, $selectTs] = $this->dieuKien($loc);
        $orderBy = match ($sx) {
            'gia-tang'  => 'p.gia ASC, p.id DESC',
            'gia-giam'  => 'p.gia DESC, p.id DESC',
            'ten'       => 'p.tieu_de ASC, p.id DESC',
            'xem-nhieu' => 'p.luot_xem DESC, p.id DESC',
            'gan-nhat'  => $selectExtra !== '' ? 'khoang_cach_km ASC, p.id DESC' : 'p.id DESC',
            'id-giam'   => 'p.id DESC',
            default     => 'p.da_xac_thuc DESC, p.id DESC',
        };
        $st = $this->db->prepare(
            self::BASE_SELECT . $selectExtra . self::BASE_FROM . " $where ORDER BY $orderBy LIMIT ? OFFSET ?"
        );
        $st->execute([...$selectTs, ...$ts, $soDong, $boQua]);
        return array_map(fn($d) => PhongTro::tuMang($d), $st->fetchAll());
    }
}
