<?php
/**
 * 500.php — Trang báo lỗi máy chủ (HTTP 500 Internal Server Error)
 * Lưu ý: KHÔNG truy vấn CSDL và không gọi header.php có nguoiDung() ở đây
 */
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>500 - Lỗi máy chủ | Trọ Sinh Viên Đà Nẵng</title>
  <link rel="stylesheet" href="css/01-bien.css">
  <link rel="stylesheet" href="css/02-chuan-hoa.css">
  <link rel="stylesheet" href="css/03-bo-cuc.css">
  <link rel="stylesheet" href="css/04-thanh-phan.css">
</head>
<body class="trang">
  <main class="bao khoang-muc">
    <div class="hop">
      <span class="nhan nhan--do">Lỗi 500</span>
      <h1 class="mt-2">Xin lỗi, có sự cố xảy ra ở máy chủ</h1>
      <p class="chu-nho">Hệ thống đang gặp gián đoạn tạm thời. Vui lòng thử tải lại trang sau ít phút.</p>
      <div class="mt-2">
        <a class="nut nut--chinh" href="index.php">Thử về trang chủ</a>
      </div>
    </div>
  </main>
</body>
</html>
