// js/dat-coc.js — Tự động kiểm tra trạng thái thanh toán MB Bank mỗi 3 giây và cập nhật ngay khi tiền về
import { taiJSON } from './api.js';

const khungTheoDoi = document.getElementById('theo-doi-thanh-toan');
if (khungTheoDoi) {
  const cocId = Number(khungTheoDoi.dataset.cocId || 0);
  if (cocId > 0) {
    const timer = setInterval(async () => {
      try {
        const res = await taiJSON(`api/kiem-tra-coc.php?id=${cocId}`);
        if (res.da_thanh_cong || res.trang_thai === 'da_huy') {
          clearInterval(timer);
          window.location.reload();
        }
      } catch {
        // Bỏ qua lỗi mạng tạm thời, thử lại ở chu kỳ sau
      }
    }, 3000);
  }
}
