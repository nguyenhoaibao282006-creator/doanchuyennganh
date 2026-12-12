<?php
/**
 * src/Models/PhongTro.php — Lớp thực thể Phòng Trọ (readonly + JsonSerializable)
 */

namespace App\Models;

use JsonSerializable;

class PhongTro implements JsonSerializable
{
    public function __construct(
        public readonly int $id,
        public readonly int $danhMucId,
        public readonly int $quanHuyenId,
        public readonly string $tieuDe,
        public readonly int $gia,
        public readonly float $dienTich,
        public readonly string $diaChi,
        public readonly int $giaDien,
        public readonly int $giaNuoc,
        public readonly string $khoangCach,
        public readonly int $soLuongTrong,
        public readonly ?string $anh,
        public readonly ?string $moTa,
        public readonly ?string $tienIch,
        public readonly string $tenDanhMuc = '',
        public readonly string $tenQuan = '',
        public readonly string $tenChuTro = 'Chủ trọ',
        public readonly string $sdtChuTro = '0799860146',
        public readonly ?int $nguoiDungId = null,
        public readonly string $trangThai = 'da_duyet',
        public readonly ?string $lyDoTuChoi = null,
        public readonly int $luotXem = 0,
    ) {}

    public static function tuMang(array $d): self
    {
        return new self(
            id:           (int) $d['id'],
            danhMucId:    (int) $d['danh_muc_id'],
            quanHuyenId:  (int) $d['quan_huyen_id'],
            tieuDe:       (string) $d['tieu_de'],
            gia:          (int) $d['gia'],
            dienTich:     (float) $d['dien_tich'],
            diaChi:       (string) $d['dia_chi'],
            giaDien:      (int) ($d['gia_dien'] ?? 3500),
            giaNuoc:      (int) ($d['gia_nuoc'] ?? 50000),
            khoangCach:   (string) ($d['khoang_cach'] ?? 'Gần trường ĐH'),
            soLuongTrong: (int) ($d['so_luong_trong'] ?? 0),
            anh:          $d['anh'] ?? null,
            moTa:         $d['mo_ta'] ?? null,
            tienIch:      $d['tien_ich'] ?? null,
            tenDanhMuc:   (string) ($d['ten_danh_muc'] ?? ''),
            tenQuan:      (string) ($d['ten_quan'] ?? ''),
            tenChuTro:    (string) ($d['ten_chu_tro'] ?? 'Nguyễn Hoài Bảo'),
            sdtChuTro:    (string) ($d['sdt_chu_tro'] ?: '0799860146'),
            nguoiDungId:  isset($d['nguoi_dung_id']) ? (int) $d['nguoi_dung_id'] : null,
            trangThai:    (string) ($d['trang_thai'] ?? 'da_duyet'),
            lyDoTuChoi:   $d['ly_do_tu_choi'] ?? null,
            luotXem:      (int) ($d['luot_xem'] ?? 0),
        );
    }

    public static function chuanHoaAnh(?string $duongDan, string $goc = ''): string
    {
        if (!$duongDan) {
            return 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=900&q=80';
        }
        if (str_starts_with($duongDan, 'http://') || str_starts_with($duongDan, 'https://')) {
            return $duongDan;
        }
        return $goc . 'uploads/' . ltrim($duongDan, '/');
    }

    public function urlAnh(string $goc = ''): string
    {
        return self::chuanHoaAnh($this->anh, $goc);
    }

    public function jsonSerialize(): array
    {
        return [
            'id'             => $this->id,
            'tieu_de'        => $this->tieuDe,
            'gia'            => $this->gia,
            'dien_tich'      => $this->dienTich,
            'dia_chi'        => $this->diaChi,
            'quan'           => $this->tenQuan,
            'danh_muc'       => $this->tenDanhMuc,
            'khoang_cach'    => $this->khoangCach,
            'so_luong_trong' => $this->soLuongTrong,
            'luot_xem'       => $this->luotXem,
            'anh'            => $this->urlAnh(),
        ];
    }
}
