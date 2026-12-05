// js/dat-lich.js — Thêm phòng vào danh sách hẹn xem không tải lại trang (kèm X-CSRF-Token)
import { taiJSON } from './api.js';

const formThem = document.getElementById('form-them-hen');
const ketQua = document.getElementById('ket-qua-them-hen');
const soPhongHeader = document.getElementById('so-phong-hen');

if (formThem) {
  formThem.addEventListener('submit', async (e) => {
    e.preventDefault();
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const id = Number(formThem.dataset.phongId);
    const sl = Number(document.getElementById('so-luong-phong')?.value || 1);

    try {
      const res = await taiJSON('api/dat-lich.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrf,
        },
        body: JSON.stringify({ id, sl }),
      });

      if (soPhongHeader && res.so_mon !== undefined) {
        soPhongHeader.textContent = String(res.so_mon);
      }
      if (ketQua) {
        ketQua.className = 'chu-xanh mt-1';
        ketQua.textContent = '✅ Đã thêm vào danh sách hẹn xem! Bấm "Danh sách hẹn" trên thanh menu để gửi lịch.';
      }
    } catch (err) {
      if (ketQua) {
        ketQua.className = 'chu-do mt-1';
        ketQua.textContent = '❌ ' + err.message;
      }
    }
  });
}
