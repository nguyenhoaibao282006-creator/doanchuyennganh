// js/trang-chu.js — Lấy thời tiết hiện tại tại TP. Đà Nẵng từ Open-Meteo (không cần API key)
import { taiJSON } from './api.js';

const khungThoiTiet = document.getElementById('thoi-tiet-da-nang');

async function taiThoiTietDaNang() {
  if (!khungThoiTiet) return;
  try {
    const params = new URLSearchParams({
      latitude: '16.0544',
      longitude: '108.2022',
      current: 'temperature_2m',
      timezone: 'auto',
    });
    const data = await taiJSON('https://api.open-meteo.com/v1/forecast?' + params);
    const nhietDo = data?.current?.temperature_2m;
    if (nhietDo !== undefined) {
      khungThoiTiet.textContent = `🌤️ Đà Nẵng hiện tại: ${nhietDo}°C`;
    }
  } catch {
    khungThoiTiet.textContent = '🌤️ TP. Đà Nẵng — Môi trường học tập lý tưởng';
  }
}

taiThoiTietDaNang();
