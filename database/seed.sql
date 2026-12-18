
SET NAMES utf8mb4;
USE ltweb_nhom05;

INSERT INTO nguoi_dung (id, email, ho_ten, sdt, mat_khau, vai_tro) VALUES
(1, 'admin@ued.vn', 'Quản trị viên', '0905999888', '$2y$10$HIzSJbpGvrZH/ERkz0y4EujutY10fgK.EmCDQ0zLAgNLgw4WsE0yG', 'quan_tri'),
(2, 'lan@ued.vn', 'Nguyễn Thị Lan', '0905111222', '$2y$10$HIzSJbpGvrZH/ERkz0y4EujutY10fgK.EmCDQ0zLAgNLgw4WsE0yG', 'khach_hang'),
(3, 'an@ued.vn', 'Nguyễn Hoài Bảo', '0905123456', '$2y$10$HIzSJbpGvrZH/ERkz0y4EujutY10fgK.EmCDQ0zLAgNLgw4WsE0yG', 'khach_hang'),
(4, 'nguyenhoaibao@gmail.com', 'Nguyễn Hoài Bảo', '0799860146', '$2y$10$HIzSJbpGvrZH/ERkz0y4EujutY10fgK.EmCDQ0zLAgNLgw4WsE0yG', 'chu_tro');

INSERT INTO danh_muc (id, ten, slug) VALUES
(1, 'Phòng trọ tự quản', 'phong-tro'),
(2, 'Chung cư mini', 'chung-cu-mini'),
(3, 'Ký túc xá / Sleepbox', 'ky-tuc-xa'),
(4, 'Tìm người ở ghép', 'o-ghep'),
(5, 'Nhà nguyên căn', 'nha-nguyen-can'); -- Danh mục chưa có dữ liệu để kiểm thử

INSERT INTO quan_huyen (id, ten) VALUES
(1, 'Liên Chiểu'),
(2, 'Hải Châu'),
(3, 'Thanh Khê'),
(4, 'Ngũ Hành Sơn'),
(5, 'Cẩm Lệ'),
(6, 'Sơn Trà');

INSERT INTO truong_dh (id, ma_truong, ten, quan_huyen_id, vi_do, kinh_do) VALUES
(1, 'UED', 'ĐH Sư Phạm - ĐHĐN', 1, 16.0609000, 108.1592000),
(2, 'DUT', 'ĐH Bách Khoa - ĐHĐN', 1, 16.0738000, 108.1499000),
(3, 'DUE', 'ĐH Kinh tế - ĐHĐN', 4, 16.0472000, 108.2427000),
(4, 'UFL', 'ĐH Ngoại ngữ - ĐHĐN', 5, 16.0249000, 108.2102000),
(5, 'UTE', 'ĐH Sư phạm Kỹ thuật - ĐHĐN', 2, 16.0777000, 108.2136000),
(6, 'VKU', 'ĐH CNTT & TT Việt - Hàn (VKU)', 4, 15.9752000, 108.2532000),
(7, 'DTU', 'ĐH Duy Tân', 2, 16.0602000, 108.2098000),
(8, 'DAU', 'ĐH Kiến trúc Đà Nẵng', 2, 16.0322000, 108.2212000);

-- 32 phòng trọ thực tế tại TP. Đà Nẵng (bao gồm phòng hết chỗ, phòng có dấu nháy đơn, phòng có 50%)
INSERT INTO phong_tro (id, danh_muc_id, quan_huyen_id, nguoi_dung_id, tieu_de, gia, dien_tich, dia_chi, gia_dien, gia_nuoc, khoang_cach, so_luong_trong, anh, mo_ta, tien_ich) VALUES
(1, 1, 1, 4, 'Phòng trọ gác lửng đúc sát cổng ĐH Sư Phạm Đà Nẵng', 1800000, 22.0, 'K459 Tôn Đức Thắng, P. Hòa Khánh Nam', 3500, 50000, '250m đến ĐH Sư Phạm', 3, 'https://images.unsplash.com/photo-1702014857653-dcea938d51f0?auto=format&fit=crop&w=1000&q=80', 'Dãy trọ sinh viên mới xây sạch đẹp, cách cổng chính Trường ĐH Sư Phạm - ĐHĐN chỉ 250m đi bộ. Có gác lửng đúc, WC riêng, camera an ninh 24/7.', 'WC riêng, Có gác lửng, Giờ tự do, Wifi miễn phí'),
(2, 2, 1, 4, 'Studio full nội thất hiện đại gần ĐH Bách Khoa', 2500000, 28.0, '38 Ngô Thì Nhậm, P. Hòa Khánh Bắc', 3800, 60000, '400m đến ĐH Bách Khoa', 2, 'https://images.unsplash.com/photo-1585128792103-0b591f96512e?auto=format&fit=crop&w=1000&q=80', 'Căn hộ mini trang bị sẵn máy lạnh inverter, tủ lạnh, máy giặt, giường nệm. Ra cổng ĐH Bách Khoa chỉ 400m, sát chợ đêm Hòa Khánh.', 'Máy lạnh, Máy giặt, Ban công, Khóa vân tay'),
(3, 2, 4, 4, 'Chung cư mini thang máy cao cấp gần ĐH Kinh Tế (DUE)', 3200000, 32.0, '85 Bà Huyện Thanh Quan, P. Mỹ An', 3800, 80000, '350m đến ĐH Kinh Tế', 1, 'https://images.unsplash.com/photo-1737305473724-896a66064a68?auto=format&fit=crop&w=1000&q=80', 'Tòa CCMN 6 tầng mới tinh, có thang máy tốc độ cao, hệ thống PCCC đạt chuẩn. Đầy đủ nội thất cao cấp.', 'Thang máy, Máy lạnh, Bếp riêng, Khóa vân tay'),
(4, 1, 1, 4, 'Phòng trọ bình dân cho sinh viên gần ĐH Sư Phạm', 1300000, 18.0, '15 Nam Cao, P. Hòa Khánh Nam', 3200, 40000, '500m đến ĐH Sư Phạm', 4, 'https://images.unsplash.com/photo-1702014859908-d48b9b844240?auto=format&fit=crop&w=1000&q=80', 'Phòng trọ tiết kiệm dành cho tân sinh viên. Có gác lửng ngủ, toilet riêng trong phòng, để xe tầng trệt miễn phí.', 'Có gác lửng, WC riêng, Wifi miễn phí'),
(5, 2, 5, 4, 'Căn hộ mini ban công rộng gần ĐH Ngoại Ngữ', 2700000, 27.0, '128 Lương Nhữ Hộc, P. Khuê Trung', 3800, 60000, '300m đến ĐH Ngoại Ngữ', 2, 'https://images.unsplash.com/photo-1774311237295-a65a4c1ff38a?auto=format&fit=crop&w=1000&q=80', 'Vị trí đắc địa ngay ngã tư Lương Nhữ Hộc - Xô Viết Nghệ Tĩnh. Có ban công thoáng sáng, máy giặt riêng.', 'Máy lạnh, Máy giặt, Ban công, Bếp riêng'),
(6, 3, 2, 4, 'Ký túc xá Sleepbox bao trọn gói gần ĐH Sư Phạm Kỹ Thuật', 1500000, 12.0, '24 Cao Thắng, P. Thanh Bình', 0, 0, '150m đến ĐH SP Kỹ Thuật', 5, 'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=1000&q=80', 'Mô hình Sleepbox riêng tư, đã bao gồm trọn gói điện nước, điều hòa 24/24, máy giặt sấy.', 'Máy lạnh, Wifi miễn phí, Giờ tự do, Máy giặt'),
(7, 4, 4, 4, 'Tìm bạn nam ở ghép căn hộ 2PN gần VKU', 900000, 40.0, 'Đường Nam Kỳ Khởi Nghĩa, Làng ĐH Đà Nẵng', 3500, 50000, '600m đến VKU', 1, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80', 'Căn hộ 2 phòng ngủ thoáng mát, sạch sẽ, cần tìm 1 bạn nam ở ghép chia tiền phòng chỉ 900k/tháng.', 'Bếp riêng, Máy giặt, Máy lạnh, Wifi miễn phí'),
(8, 1, 2, 4, 'Phòng trọ mới xây khép kín gần ĐH Kiến Trúc', 2100000, 25.0, '56 Tiểu La, P. Hòa Cường Bắc', 3800, 50000, '400m đến ĐH Kiến Trúc', 0, 'https://images.unsplash.com/photo-1791138961286-a9f5845171e4?auto=format&fit=crop&w=1000&q=80', 'Phòng trọ trung tâm quận Hải Châu (hiện đã hết phòng trống).', 'Máy lạnh, WC riêng, Giờ tự do'),
(9, 1, 1, 4, 'Phòng trọ Levi''s House cổng sau ĐH Sư Phạm Đà Nẵng', 1900000, 24.0, '82 Phạm Như Xương, P. Hòa Khánh Nam', 3500, 50000, '180m đến cổng sau ĐH Sư Phạm', 2, 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?auto=format&fit=crop&w=1000&q=80', 'Phòng trọ Levi''s House cực kỳ gần ĐH Sư Phạm, đi bộ 2 phút tới giảng đường. Đồng hồ điện nước riêng.', 'WC riêng, Có gác lửng, Giờ tự do'),
(10, 2, 4, 4, 'Phòng giảm 50% cọc tháng đầu phố Phan Tứ gần ĐH Kinh Tế', 2600000, 26.0, '42 Phan Tứ, P. Mỹ An', 3800, 60000, '200m đến ĐH Kinh Tế', 3, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80', 'Ưu đãi giảm 50% tiền cọc cho tân sinh viên! Nằm ngay phố ẩm thực Phan Tứ sầm uất.', 'Máy lạnh, Bếp riêng, WC riêng, Khóa vân tay'),
(11, 1, 3, 4, 'Phòng trọ giá tốt Thanh Khê gần CĐ Thương Mại', 1700000, 22.0, '105 Dũng Sĩ Thanh Khê, P. Thanh Khê Tây', 3500, 50000, '250m đến CĐ Thương Mại', 2, 'https://images.unsplash.com/photo-1702014859908-d48b9b844240?auto=format&fit=crop&w=1000&q=80', 'Khu vực an ninh tốt, gần biển Nguyễn Tất Thành lộng gió.', 'WC riêng, Wifi miễn phí, Giờ tự do'),
(12, 2, 6, 4, 'Căn hộ mini ban công gần Cầu Rồng & Biển Mỹ Khê', 2900000, 28.0, '15 Võ Văn Kiệt, P. An Hải Đông', 3800, 70000, '1.2km đến ĐH Kinh Tế', 2, 'https://images.unsplash.com/photo-1702014862053-946a122b920d?auto=format&fit=crop&w=1000&q=80', 'Trục đường Võ Văn Kiệt nối thẳng ra biển Mỹ Khê, ban công đón gió biển.', 'Máy lạnh, Ban công, Máy giặt, Thang máy'),
(13, 1, 1, 4, 'Phòng trọ sạch đẹp đường Mẹ Suốt gần ĐH Sư Phạm', 1600000, 20.0, '112 Mẹ Suốt, P. Hòa Khánh Nam', 3500, 50000, '600m đến ĐH Sư Phạm', 3, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80', 'Phòng thoáng mát, không chung chủ, phù hợp 2 sinh viên.', 'WC riêng, Giờ tự do, Có chỗ để xe'),
(14, 1, 1, 4, 'Phòng trọ sinh viên đường Phạm Như Xương', 1750000, 21.0, '140 Phạm Như Xương, P. Hòa Khánh Nam', 3500, 50000, '300m đến ĐH Sư Phạm', 2, 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?auto=format&fit=crop&w=1000&q=80', 'Khu trọ yên tĩnh, nhiều sinh viên Sư Phạm đang ở.', 'WC riêng, Có gác lửng, Wifi miễn phí'),
(15, 2, 1, 4, 'Chung cư mini mới xây gần Nguyễn Lương Bằng', 2400000, 25.0, '210 Nguyễn Lương Bằng, P. Hòa Khánh Bắc', 3800, 60000, '350m đến ĐH Bách Khoa', 2, 'https://images.unsplash.com/photo-1585128792103-0b591f96512e?auto=format&fit=crop&w=1000&q=80', 'Phòng mới 100%, thang máy, cửa khóa từ an toàn.', 'Thang máy, Máy lạnh, Khóa vân tay'),
(16, 3, 1, 4, 'Ký túc xá cao cấp Hòa Khánh Bắc gần Bách Khoa', 1200000, 14.0, '48 Âu Cơ, P. Hòa Khánh Bắc', 0, 0, '500m đến ĐH Bách Khoa', 6, 'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=1000&q=80', 'Giường tầng có rèm riêng tư, điều hòa và máy giặt chung.', 'Máy lạnh, Wifi miễn phí, Máy giặt'),
(17, 1, 1, 4, 'Phòng trọ có ban công đường Ngô Sĩ Liên', 2000000, 24.0, '66 Ngô Sĩ Liên, P. Hòa Khánh Bắc', 3500, 50000, '450m đến ĐH Sư Phạm', 1, 'https://images.unsplash.com/photo-1702014857653-dcea938d51f0?auto=format&fit=crop&w=1000&q=80', 'Ban công phơi đồ rộng rãi, sát chợ Hòa Khánh.', 'Ban công, WC riêng, Máy lạnh'),
(18, 2, 2, 4, 'Studio trung tâm Hải Châu gần ĐH Duy Tân', 3100000, 29.0, '190 Nguyễn Văn Linh, P. Thạc Gián', 3800, 70000, '200m đến ĐH Duy Tân', 2, 'https://images.unsplash.com/photo-1737305473724-896a66064a68?auto=format&fit=crop&w=1000&q=80', 'Vị trí trung tâm, đi bộ sang ĐH Duy Tân 2 phút.', 'Máy lạnh, Thang máy, Bếp riêng'),
(19, 1, 2, 4, 'Phòng trọ đường Ông Ích Khiêm gần ĐH SP Kỹ Thuật', 1850000, 20.0, '75 Ông Ích Khiêm, P. Thanh Bình', 3500, 50000, '300m đến ĐH SP Kỹ Thuật', 3, 'https://images.unsplash.com/photo-1702014859908-d48b9b844240?auto=format&fit=crop&w=1000&q=80', 'Phòng sạch sẽ trung tâm Hải Châu, đi học cực tiện.', 'WC riêng, Giờ tự do, Wifi miễn phí'),
(20, 4, 2, 4, 'Tìm nữ ở ghép phòng khép kín gần ĐH Kiến Trúc', 1000000, 26.0, '33 Núi Thành, P. Hòa Thuận Đông', 3500, 50000, '400m đến ĐH Kiến Trúc', 1, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80', 'Cần 1 bạn nữ hiền lành, ngăn nắp ở ghép chia đôi chi phí.', 'Máy lạnh, WC riêng, Wifi miễn phí'),
(21, 1, 4, 4, 'Phòng trọ sinh viên An Thượng gần ĐH Kinh Tế', 2200000, 23.0, '18 An Thượng 12, P. Mỹ An', 3800, 60000, '500m đến ĐH Kinh Tế', 2, 'https://images.unsplash.com/photo-1774311237295-a65a4c1ff38a?auto=format&fit=crop&w=1000&q=80', 'Khu phố văn minh, gần biển Mỹ Khê và ĐH Kinh Tế.', 'Máy lạnh, WC riêng, Ban công'),
(22, 2, 4, 4, 'Căn hộ mini đường Lê Văn Hiến gần Ngũ Hành Sơn', 2500000, 26.0, '345 Lê Văn Hiến, P. Khuê Mỹ', 3800, 60000, '700m đến ĐH Kinh Tế', 3, 'https://images.unsplash.com/photo-1585128792103-0b591f96512e?auto=format&fit=crop&w=1000&q=80', 'Phòng rộng rãi có chỗ nấu ăn riêng và máy lạnh.', 'Máy lạnh, Bếp riêng, Giờ tự do'),
(23, 3, 4, 4, 'Sleepbox Làng Đại Học Đà Nẵng gần VKU', 1100000, 10.0, 'Khu Đô Thị ĐH Đà Nẵng, P. Hòa Quý', 0, 0, '300m đến VKU', 8, 'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=1000&q=80', 'KTX sạch đẹp, giá cực rẻ cho sinh viên năm nhất VKU.', 'Wifi miễn phí, Máy lạnh, Giờ tự do'),
(24, 1, 5, 4, 'Phòng trọ đường Xô Viết Nghệ Tĩnh gần ĐH Ngoại Ngữ', 1950000, 22.0, '220 Xô Viết Nghệ Tĩnh, P. Khuê Trung', 3500, 50000, '400m đến ĐH Ngoại Ngữ', 2, 'https://images.unsplash.com/photo-1702014862053-946a122b920d?auto=format&fit=crop&w=1000&q=80', 'Gần ngã tư Cẩm Lệ, thuận tiện đi ĐH Ngoại Ngữ và Đông Á.', 'WC riêng, Có gác lửng, Wifi miễn phí'),
(25, 1, 5, 4, 'Phòng trọ mới sơn sửa đường Cách Mạng Tháng 8', 1650000, 20.0, '88 Cách Mạng Tháng 8, P. Khuê Trung', 3500, 50000, '800m đến ĐH Ngoại Ngữ', 3, 'https://images.unsplash.com/photo-1791138961286-a9f5845171e4?auto=format&fit=crop&w=1000&q=80', 'Hẻm rộng thoáng, xe máy ra vào thoải mái.', 'WC riêng, Có chỗ để xe, Giờ tự do'),
(26, 2, 3, 4, 'Chung cư mini đường Điện Biên Phủ gần Công viên 29/3', 2800000, 27.0, '310 Điện Biên Phủ, P. Chính Gián', 3800, 60000, '900m đến ĐH Duy Tân', 1, 'https://images.unsplash.com/photo-1737305473724-896a66064a68?auto=format&fit=crop&w=1000&q=80', 'Mặt tiền đường lớn, gần siêu thị Coopmart Thanh Khê.', 'Thang máy, Máy lạnh, Khóa vân tay'),
(27, 1, 3, 4, 'Phòng trọ đường Trần Cao Vân gần Biển Thanh Khê', 1550000, 19.0, '412 Trần Cao Vân, P. Xuân Hà', 3500, 50000, '500m đến CĐ Thương Mại', 2, 'https://images.unsplash.com/photo-1702014859908-d48b9b844240?auto=format&fit=crop&w=1000&q=80', 'Gió biển mát mẻ cả ngày, giá rất phù hợp sinh viên.', 'WC riêng, Wifi miễn phí'),
(28, 1, 6, 4, 'Phòng trọ đường Ngô Quyền gần Cầu Sông Hàn', 2000000, 23.0, '245 Ngô Quyền, P. An Hải Bắc', 3500, 50000, '1.5km đến ĐH SP Kỹ Thuật', 2, 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?auto=format&fit=crop&w=1000&q=80', 'An ninh tốt, gần chợ Phước Mỹ, thuận tiện qua cầu Sông Hàn.', 'WC riêng, Máy lạnh, Giờ tự do'),
(29, 4, 1, 4, 'Tìm nam sinh viên ở ghép gần ĐH Bách Khoa Đà Nẵng', 850000, 28.0, '19 Nguyễn Chánh, P. Hòa Minh', 3500, 50000, '600m đến ĐH Bách Khoa', 1, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80', 'Phòng rộng, mình là SV năm 3 Bách Khoa cần tìm 1 bạn ở ghép.', 'Wifi miễn phí, Có gác lửng, Giờ tự do'),
(30, 1, 1, 4, 'Phòng trọ khép kín đường Kinh Dương Vương sát biển', 1900000, 22.0, '125 Kinh Dương Vương, P. Hòa Minh', 3500, 50000, '700m đến ĐH Sư Phạm', 2, 'https://images.unsplash.com/photo-1702014857653-dcea938d51f0?auto=format&fit=crop&w=1000&q=80', 'Sát biển Nguyễn Tất Thành, chiều đi bộ hóng gió cực thích.', 'WC riêng, Máy lạnh, Ban công'),
(31, 2, 1, 4, 'Studio gác lửng đường Hoàng Thị Loan', 2300000, 26.0, '54 Hoàng Thị Loan, P. Hòa Minh', 3800, 60000, '800m đến ĐH Sư Phạm', 3, 'https://images.unsplash.com/photo-1585128792103-0b591f96512e?auto=format&fit=crop&w=1000&q=80', 'Khu đô thị mới Hòa Minh đường rộng đẹp, an ninh tuyệt đối.', 'Có gác lửng, Máy lạnh, Khóa vân tay'),
(32, 1, 1, 4, 'Phòng trọ mới xây gần Ngã ba Huế - Tôn Đức Thắng', 1750000, 21.0, '88 Tôn Đức Thắng, P. Hòa Minh', 3500, 50000, '900m đến ĐH Sư Phạm', 0, 'https://images.unsplash.com/photo-1774311237295-a65a4c1ff38a?auto=format&fit=crop&w=1000&q=80', 'Gần bến xe trung tâm và ĐH Sư Phạm (hiện vừa cho thuê hết).', 'WC riêng, Wifi miễn phí');

INSERT INTO phong_truong (phong_tro_id, truong_dh_id) VALUES
(1, 1), (1, 2),
(2, 2), (2, 1),
(3, 3), (3, 4),
(4, 1), (4, 2),
(5, 4), (5, 8),
(6, 5), (6, 7),
(7, 6),
(8, 8),
(9, 1), (9, 2),
(10, 3),
(13, 1), (14, 1), (15, 2), (16, 2), (17, 1);

-- Lịch hẹn mẫu cho lan@ued.vn (id=2) và an@ued.vn (id=3)
INSERT INTO lich_hen (id, nguoi_dung_id, ho_ten_khach, sdt_khach, ngay_hen, gio_hen, ghi_chu, tong_tien_coc, trang_thai) VALUES
(1, 2, 'Nguyễn Thị Lan', '0905111222', '2026-12-10', '09:00', 'Em muốn xem phòng vào sáng thứ 5 ạ.', 500000, 'cho_duyet'),
(2, 3, 'Nguyễn Hoài Bảo', '0905123456', '2026-12-11', '14:30', 'Em là sinh viên 24CNTT2 ĐH Sư Phạm muốn xem phòng gần cổng trường.', 500000, 'da_xac_nhan');

INSERT INTO chi_tiet_lich_hen (lich_hen_id, phong_tro_id, so_luong, don_gia) VALUES
(1, 1, 1, 1800000),
(2, 1, 1, 1800000),
(2, 9, 1, 1900000);

INSERT INTO lien_he (ho_ten, email, sdt, noi_dung, anh) VALUES
('Trần Minh Tuấn', 'tuan@ued.vn', '0905444555', 'Cho mình hỏi dãy trọ K459 Tôn Đức Thắng còn phòng tầng 2 không ạ?', NULL);

-- Phần B: Thành viên & Sổ lưu bút
INSERT INTO thanh_vien (mssv, ho_ten, lop, nguoi_dung_id) VALUES
('24CNTT2001', 'Nguyễn Hoài Bảo', '24CNTT2', 3);

INSERT INTO tien_ich (ten) VALUES
('WC riêng'), ('Có gác lửng'), ('Wifi miễn phí'), ('Máy lạnh'),
('Máy giặt'), ('Ban công'), ('Bếp riêng'), ('Giờ tự do'),
('Không chung chủ'), ('Có chỗ để xe'), ('Khóa vân tay'), ('Thang máy');

-- Cập nhật tọa độ mẫu, chi phí phụ, tình trạng thuê & tích xanh xác thực cho 32 phòng mẫu
UPDATE phong_tro SET
  vi_do = CASE quan_huyen_id
    WHEN 1 THEN 16.0650 WHEN 2 THEN 16.0600 WHEN 3 THEN 16.0680
    WHEN 4 THEN 16.0420 WHEN 5 THEN 16.0250 ELSE 16.0640 END + ((CAST(id AS SIGNED) % 7) - 3) * 0.0028,
  kinh_do = CASE quan_huyen_id
    WHEN 1 THEN 108.1550 WHEN 2 THEN 108.2150 WHEN 3 THEN 108.1880
    WHEN 4 THEN 108.2440 WHEN 5 THEN 108.2090 ELSE 108.2360 END + ((CAST(id AS SIGNED) % 5) - 2) * 0.0031,
  tien_coc = IF(gia >= 2500000, gia, ROUND(gia * 0.5 / 100000) * 100000),
  phi_wifi = IF(id % 3 = 0, 50000, 0),
  phi_rac = 20000,
  phi_gui_xe = IF(id % 4 = 0, 100000, 0),
  tinh_trang_thue = IF(so_luong_trong = 0, 'da_thue', 'con_trong'),
  da_xac_thuc = IF(id IN (1, 2, 3, 5, 9, 10, 12, 15, 18, 21), 1, 0);

INSERT INTO tv_luu_but (mssv, ten_khach, loi_nhan) VALUES
('24CNTT2001', 'ThS. Nguyễn Trần Quốc Vinh', 'Giao diện website tìm trọ Đà Nẵng rất trực quan và hữu ích cho sinh viên!'),
('24CNTT2001', 'Nguyễn Thị Lan', 'Trang giới thiệu cá nhân đẹp và đầy đủ chức năng PHP + MySQL.');
