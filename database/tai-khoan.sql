-- database/tai-khoan.sql — Chạy MỘT lần bằng tài khoản root (phpMyAdmin → SQL)
-- Tạo tài khoản quyền tối thiểu cho ứng dụng web (Chương 7)
CREATE USER IF NOT EXISTS 'nhom05_app'@'localhost'
  IDENTIFIED BY 'MatKhauNhom05@2026!';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON ltweb_nhom05.* TO 'nhom05_app'@'localhost';

FLUSH PRIVILEGES;
