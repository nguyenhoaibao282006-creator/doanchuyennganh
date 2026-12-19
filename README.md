# Website Tìm kiếm & Đặt lịch Phòng trọ Sinh viên Đà Nẵng

Đồ án Chuyên ngành — **Khoa Tin học, Trường Đại học Sư Phạm – Đại học Đà Nẵng**.
- **Sinh viên thực hiện:** Nguyễn Hoài Bảo (Lớp `24CNTT2`)
- **Giảng viên hướng dẫn:** ThS. Nguyễn Trần Quốc Vinh
- **Website trực tuyến (Render Cloud):** https://doanchuyennganh-zhxi.onrender.com

## Yêu cầu môi trường
- **PHP >= 8.3** (bật extension `pdo_mysql`, `fileinfo`, `mbstring`)
- **MySQL 8.4** (Laragon/XAMPP ở Local hoặc Aiven Cloud với `DB_SSL=true`)
- **Composer** (`vlucas/phpdotenv`, `phpmailer/phpmailer`)

## Cài đặt và chạy Local
```bash
composer install
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
copy .env.example .env
php -S localhost:8000
```
Mở trình duyệt tại: `http://localhost:8000`

*(Để bật gửi mã OTP Quên mật khẩu thật về Gmail, bật Xác minh 2 bước trên tài khoản Google, tạo Mật khẩu ứng dụng 16 ký tự và khai báo `MAIL_USERNAME`, `MAIL_PASSWORD` trong `.env` hoặc Render Environment).*

## Tài khoản kiểm thử (Mật khẩu chung: `matkhau123`)
- **Quản trị viên (`quan_tri`):** `admin@ued.vn` — Dashboard, duyệt tin, gắn tích xanh, xử lý khiếu nại, khóa tài khoản, quản lý danh mục
- **Chủ trọ (`chu_tro`):** `nguyenhoaibao@gmail.com` (Nguyễn Hoài Bảo – SĐT `0799860146`, Zalo/MB Bank `0901150871`) — Đăng/sửa/xóa phòng, xử lý lịch hẹn & đặt cọc (có nút Giả lập Webhook ngân hàng báo tiền về)
- **Sinh viên (`khach_hang`):** `an@ued.vn` (Nguyễn Văn An), `lan@ued.vn` (Trần Thị Lan) — Tìm bán kính km, xem Bản đồ, so sánh phòng, yêu thích, đánh giá, báo cáo, đặt lịch & đặt cọc VietQR

## Bảng Chức năng – URL – Tệp PHP
| STT | Chức năng | URL | Tệp PHP |
|---|---|---|---|
| 1 | Trang chủ + Đã xem gần đây + Thời tiết ĐN | `/index.php` | `index.php` |
| 2 | Tìm kiếm đa tiêu chí, bán kính Haversine & Bản đồ Leaflet | `/danh-sach.php` | `danh-sach.php` |
| 3 | Chi tiết phòng, 5 chi phí phụ, Video, Đánh giá, Báo cáo | `/chi-tiet.php?id=1` | `chi-tiet.php` |
| 4 | So sánh 2–3 phòng cạnh nhau | `/so-sanh.php` | `so-sanh.php` |
| 5 | Phòng yêu thích của sinh viên (MySQL) | `/yeu-thich.php` | `yeu-thich.php` |
| 6 | Đặt lịch hẹn xem phòng (Transaction) & Quản lý lịch hẹn | `/dat-lich.php`, `/lich-hen.php` | `dat-lich.php`, `lich-hen.php` |
| 7 | Đặt cọc VietQR / MoMo + Polling 3s + Giả lập Webhook | `/dat-coc.php` | `dat-coc.php`, `inc/thanh-toan.php` |
| 8 | Đăng ký, Đăng nhập, Hồ sơ & Quên mật khẩu OTP Gmail | `/dang-nhap.php`, `/quen-mat-khau.php` | `dang-ky.php`, `dang-nhap.php`, `quen-mat-khau.php`, `dat-lai-mat-khau.php`, `ho-so.php` |
| 9 | Quản trị Admin & Kênh Chủ trọ (CRUD, duyệt tin, tích xanh, danh mục) | `/quan-tri.php`, `/danh-muc.php` | `quan-tri.php`, `them-phong.php`, `sua-phong.php`, `xoa-phong.php`, `danh-muc.php` |
| 10 | REST API & Webhook JSON (5 endpoints) | `/api/*.php` | `phong-tro.php`, `dat-lich.php`, `dem-lien-he.php`, `kiem-tra-coc.php`, `webhook-thanh-toan.php` |
