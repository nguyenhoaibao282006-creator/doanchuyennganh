-- database/schema.sql — Tạo lại CSDL ltweb_nhom05 từ đầu (chạy lại được nhiều lần)
-- Đồ án: Website Tìm kiếm và Đặt lịch xem Phòng trọ Sinh viên Đà Nẵng
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS ltweb_nhom05;
CREATE DATABASE ltweb_nhom05
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ltweb_nhom05;

-- 1. Bảng người dùng (phân quyền quan_tri, chu_tro, khach_hang)
CREATE TABLE nguoi_dung (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL UNIQUE,
  ho_ten     VARCHAR(100) NOT NULL,
  sdt        VARCHAR(20) NULL,
  mat_khau   VARCHAR(255) NOT NULL,
  vai_tro    ENUM('quan_tri', 'chu_tro', 'khach_hang') NOT NULL DEFAULT 'khach_hang',
  bi_khoa    TINYINT(1) NOT NULL DEFAULT 0,
  ngay_tao   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Bảng danh mục loại phòng
CREATE TABLE danh_muc (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten   VARCHAR(100) NOT NULL,
  slug  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 3. Bảng quận / huyện Đà Nẵng
CREATE TABLE quan_huyen (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten   VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 4. Bảng trường đại học tại Đà Nẵng
CREATE TABLE truong_dh (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ma_truong     VARCHAR(20) NOT NULL UNIQUE,
  ten           VARCHAR(150) NOT NULL,
  quan_huyen_id INT UNSIGNED NULL,
  vi_do         DECIMAL(10,7) NULL,
  kinh_do       DECIMAL(10,7) NULL,
  FOREIGN KEY (quan_huyen_id) REFERENCES quan_huyen(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Bảng thực thể chính: Phòng trọ
CREATE TABLE phong_tro (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  danh_muc_id     INT UNSIGNED NOT NULL,
  quan_huyen_id   INT UNSIGNED NOT NULL,
  nguoi_dung_id   INT UNSIGNED NULL,
  tieu_de         VARCHAR(200) NOT NULL,
  gia             INT UNSIGNED NOT NULL CHECK (gia >= 100000),
  tien_coc        INT UNSIGNED NOT NULL DEFAULT 1000000,
  dien_tich       DECIMAL(5,1) NOT NULL CHECK (dien_tich >= 5),
  dia_chi         VARCHAR(255) NOT NULL,
  vi_do           DECIMAL(10,7) NULL,
  kinh_do         DECIMAL(10,7) NULL,
  gia_dien        INT UNSIGNED NOT NULL DEFAULT 3500,
  gia_nuoc        INT UNSIGNED NOT NULL DEFAULT 50000,
  phi_wifi        INT UNSIGNED NOT NULL DEFAULT 0,
  phi_rac         INT UNSIGNED NOT NULL DEFAULT 20000,
  phi_gui_xe      INT UNSIGNED NOT NULL DEFAULT 0,
  khoang_cach     VARCHAR(100) NOT NULL DEFAULT 'Gần trường ĐH',
  so_luong_trong  INT UNSIGNED NOT NULL DEFAULT 1,
  tinh_trang_thue ENUM('con_trong', 'da_coc', 'da_thue') NOT NULL DEFAULT 'con_trong',
  anh             VARCHAR(255) NULL,
  video_url       VARCHAR(255) NULL,
  mo_ta           TEXT NULL,
  tien_ich        VARCHAR(255) NULL,
  trang_thai      ENUM('cho_duyet', 'da_duyet', 'tu_choi') NOT NULL DEFAULT 'da_duyet',
  da_xac_thuc     TINYINT(1) NOT NULL DEFAULT 0,
  ly_do_tu_choi   VARCHAR(500) NULL,
  luot_xem        INT UNSIGNED NOT NULL DEFAULT 0,
  luot_lien_he    INT UNSIGNED NOT NULL DEFAULT 0,
  ngay_tao        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Không ghi ON DELETE: cấm xóa danh mục còn phòng (bắt lỗi 1451)
  FOREIGN KEY (danh_muc_id) REFERENCES danh_muc(id),
  FOREIGN KEY (quan_huyen_id) REFERENCES quan_huyen(id),
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL,
  INDEX idx_dm_gia (danh_muc_id, gia)
) ENGINE=InnoDB;

-- 6. Bảng trung gian n-n: Phòng trọ gần Trường ĐH (khóa chính ghép)
CREATE TABLE phong_truong (
  phong_tro_id  INT UNSIGNED NOT NULL,
  truong_dh_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (phong_tro_id, truong_dh_id),
  FOREIGN KEY (phong_tro_id) REFERENCES phong_tro(id) ON DELETE CASCADE,
  FOREIGN KEY (truong_dh_id) REFERENCES truong_dh(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Bảng lịch hẹn xem phòng (tương đương don_hang)
CREATE TABLE lich_hen (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nguoi_dung_id   INT UNSIGNED NOT NULL,
  ho_ten_khach    VARCHAR(100) NOT NULL,
  sdt_khach       VARCHAR(20) NOT NULL,
  ngay_hen        DATE NOT NULL,
  gio_hen         VARCHAR(10) NOT NULL DEFAULT '09:00',
  ghi_chu         VARCHAR(500) NULL,
  tong_tien_coc   INT UNSIGNED NOT NULL DEFAULT 0,
  trang_thai      ENUM('cho_duyet', 'da_xac_nhan', 'da_hoan_thanh', 'da_huy') NOT NULL DEFAULT 'cho_duyet',
  ngay_tao        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Bảng chi tiết lịch hẹn (tương đương chi_tiet_don)
CREATE TABLE chi_tiet_lich_hen (
  lich_hen_id   INT UNSIGNED NOT NULL,
  phong_tro_id  INT UNSIGNED NOT NULL,
  so_luong      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  don_gia       INT UNSIGNED NOT NULL, -- Lưu lặp giá tại thời điểm đặt hẹn
  PRIMARY KEY (lich_hen_id, phong_tro_id),
  FOREIGN KEY (lich_hen_id) REFERENCES lich_hen(id) ON DELETE CASCADE,
  -- Không ghi ON DELETE CASCADE cho phong_tro_id để test lỗi 1451 khi xóa phòng đã có lịch hẹn
  FOREIGN KEY (phong_tro_id) REFERENCES phong_tro(id)
) ENGINE=InnoDB;

-- 9. Bảng liên hệ từ sinh viên / chủ trọ
CREATE TABLE lien_he (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ho_ten     VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  sdt        VARCHAR(20) NOT NULL,
  noi_dung   TEXT NOT NULL,
  anh        VARCHAR(255) NULL,
  ngay_tao   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 10. Bảng chống đoán mật khẩu (Chương 7)
CREATE TABLE dang_nhap_sai (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(255) NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  thoi_gian  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_time (email, thoi_gian)
) ENGINE=InnoDB;

-- 11. Phần B: Thành viên nhóm & bảng riêng tv_luu_but
CREATE TABLE thanh_vien (
  mssv          CHAR(10) PRIMARY KEY,
  ho_ten        VARCHAR(100) NOT NULL,
  lop           VARCHAR(30) NOT NULL,
  nguoi_dung_id INT UNSIGNED NULL UNIQUE,
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE tv_luu_but (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mssv       CHAR(10) NOT NULL,
  ten_khach  VARCHAR(50) NOT NULL,
  loi_nhan   VARCHAR(500) NOT NULL,
  thoi_gian  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (mssv) REFERENCES thanh_vien(mssv) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Ảnh phụ của phòng trọ (upload nhiều ảnh)
CREATE TABLE anh_phong (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phong_tro_id INT UNSIGNED NOT NULL,
  duong_dan    VARCHAR(255) NOT NULL,
  ngay_tao     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (phong_tro_id) REFERENCES phong_tro(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 13. Đánh giá / Bình luận phòng trọ của sinh viên
CREATE TABLE danh_gia (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phong_tro_id  INT UNSIGNED NOT NULL,
  nguoi_dung_id INT UNSIGNED NOT NULL,
  so_sao        TINYINT UNSIGNED NOT NULL CHECK (so_sao BETWEEN 1 AND 5),
  noi_dung      VARCHAR(1000) NOT NULL,
  ngay_tao      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (phong_tro_id) REFERENCES phong_tro(id) ON DELETE CASCADE,
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 14. Phòng yêu thích của sinh viên
CREATE TABLE yeu_thich (
  nguoi_dung_id INT UNSIGNED NOT NULL,
  phong_tro_id  INT UNSIGNED NOT NULL,
  ngay_tao      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (nguoi_dung_id, phong_tro_id),
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE,
  FOREIGN KEY (phong_tro_id) REFERENCES phong_tro(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 15. Danh mục tiện ích dùng chung
CREATE TABLE tien_ich (
  id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 16. Giao dịch đặt cọc giữ phòng trực tuyến (VietQR / MoMo)
CREATE TABLE dat_coc (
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

-- 17. Báo cáo / Khiếu nại tin đăng vi phạm từ sinh viên
CREATE TABLE bao_cao (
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

-- 18. Mã đặt lại mật khẩu dùng 1 lần (hết hạn sau 15 phút, lưu bản băm SHA-256)
CREATE TABLE dat_lai_mat_khau (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nguoi_dung_id  INT UNSIGNED NOT NULL,
  ma_hash        CHAR(64) NOT NULL UNIQUE,
  het_han        DATETIME NOT NULL,
  da_dung        TINYINT(1) NOT NULL DEFAULT 0,
  ngay_tao       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE
) ENGINE=InnoDB;
