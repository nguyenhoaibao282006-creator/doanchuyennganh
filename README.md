# Website Tìm kiếm & Đặt lịch Phòng trọ Sinh viên Đà Nẵng — Nguyễn Hoài Bảo

Đồ án học phần **Thiết kế và Lập trình Web** — Khoa Toán – Tin, Trường Đại học Sư Phạm – Đại học Đà Nẵng.

## Yêu cầu môi trường
- **PHP >= 8.1** (bật extension `pdo_mysql`, `fileinfo`, `mbstring`)
- **MySQL 8.0+ / MariaDB 10.4+** (XAMPP hoặc Laragon)
- **Composer**

## Cài đặt và chạy
```bash
composer install
mysql -u root < database/schema.sql
mysql -u root ltweb_nhom05 < database/seed.sql
copy .env.example .env
php -S localhost:8000
```
Mở trình duyệt tại: `http://localhost:8000`

*(Tùy chọn quyền tối thiểu Chương 7: chạy `database/tai-khoan.sql` bằng root rồi sửa `DB_USERNAME=nhom05_app`, `DB_PASSWORD=MatKhauNhom05@2026!` trong `.env`. Lưu ý `.htaccess` chỉ có tác dụng khi chạy trên Apache của XAMPP/Laragon).*

## Tài khoản thử (Mật khẩu chung: `matkhau123`)
- **Quản trị viên (`quan_tri`):** `admin@ued.vn` — truy cập `quan-tri.php`
- **Sinh viên (`khach_hang`):** `an@ued.vn` (Nguyễn Hoài Bảo), `lan@ued.vn` (Nguyễn Thị Lan)
- **Chủ trọ (`chu_tro`):** `nguyenhoaibao@gmail.com`

## Bảng Chức năng – URL – Tệp PHP
| STT | Chức năng | URL | Tệp PHP |
|---|---|---|---|
| 1 | Trang chủ + Đã xem gần đây + Thời tiết ĐN | `/index.php` | `index.php` |
| 2 | Tìm kiếm, lọc, sắp xếp, phân trang | `/danh-sach.php` | `danh-sach.php` |
| 3 | Chi tiết phòng + Cookie `da_xem` | `/chi-tiet.php?id=1` | `chi-tiet.php` |
| 4 | Danh sách hẹn (Session) & Gửi đặt lịch (Transaction) | `/dat-lich.php` | `dat-lich.php` |
| 5 | Lịch hẹn của tôi | `/lich-hen.php` | `lich-hen.php` |
| 6 | Liên hệ + Upload ảnh an toàn | `/lien-he.php` | `lien-he.php` |
| 7 | Đăng ký / Đăng nhập / Đăng xuất | `/dang-nhap.php` | `dang-ky.php`, `dang-nhap.php`, `dang-xuat.php` |
| 8 | Quản trị CRUD phòng trọ & Liên hệ | `/quan-tri.php` | `quan-tri.php`, `them-phong.php`, `sua-phong.php`, `xoa-phong.php` |
| 9 | Trang cá nhân SV + Sổ lưu bút MySQL | `/thanhvien/24CNTT2_bao/gioithieu.php` | `thanhvien/24CNTT2_bao/gioithieu.php` |
| 10 | REST API JSON | `/api/phong-tro.php`, `/api/dat-lich.php` | `api/phong-tro.php`, `api/dat-lich.php` |
