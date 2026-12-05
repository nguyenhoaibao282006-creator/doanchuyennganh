<?php
/**
 * src/Data/KhoLienHe.php — Lưu và đọc dữ liệu liên hệ từ bảng lien_he của MySQL
 */

namespace App\Data;

use PDO;

class KhoLienHe
{
    public function __construct(private PDO $db) {}

    public function them(array $lh): void
    {
        $st = $this->db->prepare(
            'INSERT INTO lien_he (ho_ten, email, sdt, noi_dung, anh)
             VALUES (:ho_ten, :email, :sdt, :noi_dung, :anh)'
        );
        $st->execute([
            ':ho_ten'   => $lh['ho_ten'],
            ':email'    => $lh['email'],
            ':sdt'      => $lh['sdt'],
            ':noi_dung' => $lh['noi_dung'],
            ':anh'      => $lh['anh'],
        ]);
    }

    public function tatCa(): array
    {
        $st = $this->db->query('SELECT * FROM lien_he ORDER BY id DESC');
        return $st->fetchAll();
    }
}
