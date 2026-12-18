-- database/nang-cap-v2.sql — Chạy 1 lần trên Aiven/MySQL nếu đã import schema cũ trước đó
SET NAMES utf8mb4;

ALTER TABLE truong_dh
  ADD COLUMN IF NOT EXISTS vi_do DECIMAL(10,7) NULL,
  ADD COLUMN IF NOT EXISTS kinh_do DECIMAL(10,7) NULL;

ALTER TABLE phong_tro
  ADD COLUMN IF NOT EXISTS tien_coc INT UNSIGNED NOT NULL DEFAULT 1000000 AFTER gia,
  ADD COLUMN IF NOT EXISTS vi_do DECIMAL(10,7) NULL AFTER dia_chi,
  ADD COLUMN IF NOT EXISTS kinh_do DECIMAL(10,7) NULL AFTER vi_do,
  ADD COLUMN IF NOT EXISTS phi_wifi INT UNSIGNED NOT NULL DEFAULT 0 AFTER gia_nuoc,
  ADD COLUMN IF NOT EXISTS phi_rac INT UNSIGNED NOT NULL DEFAULT 20000 AFTER phi_wifi,
  ADD COLUMN IF NOT EXISTS phi_gui_xe INT UNSIGNED NOT NULL DEFAULT 0 AFTER phi_rac,
  ADD COLUMN IF NOT EXISTS tinh_trang_thue ENUM('con_trong', 'da_coc', 'da_thue') NOT NULL DEFAULT 'con_trong' AFTER so_luong_trong,
  ADD COLUMN IF NOT EXISTS video_url VARCHAR(255) NULL AFTER anh,
  ADD COLUMN IF NOT EXISTS da_xac_thuc TINYINT(1) NOT NULL DEFAULT 0 AFTER trang_thai,
  ADD COLUMN IF NOT EXISTS luot_lien_he INT UNSIGNED NOT NULL DEFAULT 0 AFTER luot_xem;

CREATE TABLE IF NOT EXISTS dat_coc (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phong_tro_id   INT UNSIGNED NOT NULL,
  nguoi_dung_id  INT UNSIGNED NOT NULL,
  so_tien        INT UNSIGNED NOT NULL,
  ma_giao_dich   VARCHAR(40) NOT NULL UNIQUE,
  phuong_thuc    ENUM('vietqr', 'momo') NOT NULL DEFAULT 'vietqr',
  trang_thai     ENUM('cho_thanh_toan', 'da_chuyen_khoan', 'da_xac_nhan', 'da_huy') NOT NULL DEFAULT 'cho_thanh_toan',
  ghi_chu        VARCHAR(300) NULL,
  ngay_tao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (phong_tro_id) REFERENCES phong_tro(id) ON DELETE CASCADE,
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bao_cao (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phong_tro_id   INT UNSIGNED NOT NULL,
  nguoi_dung_id  INT UNSIGNED NOT NULL,
  ly_do          VARCHAR(150) NOT NULL,
  chi_tiet       VARCHAR(1000) NOT NULL,
  trang_thai     ENUM('cho_xu_ly', 'da_xu_ly', 'bo_qua') NOT NULL DEFAULT 'cho_xu_ly',
  ghi_chu_admin  VARCHAR(500) NULL,
  ngay_tao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (phong_tro_id) REFERENCES phong_tro(id) ON DELETE CASCADE,
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE
) ENGINE=InnoDB;

UPDATE truong_dh SET vi_do = 16.0609000, kinh_do = 108.1592000 WHERE id = 1;
UPDATE truong_dh SET vi_do = 16.0738000, kinh_do = 108.1499000 WHERE id = 2;
UPDATE truong_dh SET vi_do = 16.0472000, kinh_do = 108.2427000 WHERE id = 3;
UPDATE truong_dh SET vi_do = 16.0249000, kinh_do = 108.2102000 WHERE id = 4;
UPDATE truong_dh SET vi_do = 16.0777000, kinh_do = 108.2136000 WHERE id = 5;
UPDATE truong_dh SET vi_do = 15.9752000, kinh_do = 108.2532000 WHERE id = 6;
UPDATE truong_dh SET vi_do = 16.0602000, kinh_do = 108.2098000 WHERE id = 7;
UPDATE truong_dh SET vi_do = 16.0322000, kinh_do = 108.2212000 WHERE id = 8;

UPDATE phong_tro SET
  vi_do = COALESCE(vi_do, CASE quan_huyen_id
    WHEN 1 THEN 16.0650 WHEN 2 THEN 16.0600 WHEN 3 THEN 16.0680
    WHEN 4 THEN 16.0420 WHEN 5 THEN 16.0250 ELSE 16.0640 END + ((id % 7) - 3) * 0.0028),
  kinh_do = COALESCE(kinh_do, CASE quan_huyen_id
    WHEN 1 THEN 108.1550 WHEN 2 THEN 108.2150 WHEN 3 THEN 108.1880
    WHEN 4 THEN 108.2440 WHEN 5 THEN 108.2090 ELSE 108.2360 END + ((id % 5) - 2) * 0.0031),
  tien_coc = IF(gia >= 2500000, gia, ROUND(gia * 0.5 / 100000) * 100000),
  phi_wifi = IF(id % 3 = 0, 50000, 0),
  phi_rac = 20000,
  phi_gui_xe = IF(id % 4 = 0, 100000, 0),
  tinh_trang_thue = IF(so_luong_trong = 0, 'da_thue', 'con_trong'),
  da_xac_thuc = IF(id IN (1, 2, 3, 5, 9, 10, 12, 15, 18, 21), 1, 0);
