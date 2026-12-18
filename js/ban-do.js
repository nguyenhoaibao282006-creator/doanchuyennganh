// js/ban-do.js — Bản đồ trực quan Leaflet + OpenStreetMap cho danh-sach.php và chi-tiet.php
const khungBanDo = document.getElementById('ban-do-phong');
const nutBatBanDo = document.getElementById('nut-bat-ban-do');
const khungDsPhong = document.getElementById('khung-danh-sach');

function khoiTaoBanDo(el) {
  if (!el || el.dataset.daKhoiTao === '1' || typeof window.L === 'undefined') {
    return;
  }
  el.dataset.daKhoiTao = '1';

  let duLieu = { phong: [], truong: null, banKinhKm: 0 };
  try {
    duLieu = JSON.parse(el.dataset.banDo || '{}');
  } catch {
    return;
  }

  const dsPhong = Array.isArray(duLieu.phong) ? duLieu.phong : [];
  const truong = duLieu.truong || null;
  const banKinhKm = Number(duLieu.banKinhKm || 0);

  let tam = [16.0544, 108.2022];
  let zoom = 12;
  if (truong && truong.vi_do && truong.kinh_do) {
    tam = [Number(truong.vi_do), Number(truong.kinh_do)];
    zoom = 14;
  } else if (dsPhong.length === 1 && dsPhong[0].vi_do && dsPhong[0].kinh_do) {
    tam = [Number(dsPhong[0].vi_do), Number(dsPhong[0].kinh_do)];
    zoom = 15;
  }

  const map = window.L.map(el).setView(tam, zoom);
  window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap',
  }).addTo(map);

  const bounds = [];

  if (truong && truong.vi_do && truong.kinh_do) {
    const posTr = [Number(truong.vi_do), Number(truong.kinh_do)];
    bounds.push(posTr);
    window.L.circleMarker(posTr, {
      radius: 9,
      color: '#1d4ed8',
      fillColor: '#2563eb',
      fillOpacity: 0.9,
    }).addTo(map).bindPopup(`🎓 <strong>${truong.ten}</strong>`);

    if (banKinhKm > 0) {
      window.L.circle(posTr, {
        radius: banKinhKm * 1000,
        color: '#059669',
        fillColor: '#10b981',
        fillOpacity: 0.12,
      }).addTo(map);
    }
  }

  dsPhong.forEach((p) => {
    if (!p.vi_do || !p.kinh_do) return;
    const pos = [Number(p.vi_do), Number(p.kinh_do)];
    bounds.push(pos);
    const giaTr = p.gia >= 1000000
      ? `${Number((p.gia / 1000000).toFixed(2))} triệu/tháng`
      : `${Number(p.gia).toLocaleString('vi-VN')} đ/tháng`;

    const popup = document.createElement('div');
    const title = document.createElement('strong');
    title.textContent = p.tieu_de;
    const price = document.createElement('div');
    price.textContent = `💰 ${giaTr}${p.da_xac_thuc ? ' • ✓ Đã xác thực' : ''}`;
    const addr = document.createElement('div');
    addr.textContent = `📍 ${p.dia_chi}`;
    const link = document.createElement('a');
    link.href = `chi-tiet.php?id=${p.id}`;
    link.textContent = 'Xem chi tiết →';
    popup.append(title, price, addr, link);

    window.L.marker(pos).addTo(map).bindPopup(popup);
  });

  if (bounds.length > 1) {
    map.fitBounds(bounds, { padding: [30, 30] });
  }
}

if (khungBanDo && !nutBatBanDo) {
  // Trang chi tiết: hiển thị bản đồ ngay
  khoiTaoBanDo(khungBanDo);
}

if (khungBanDo && nutBatBanDo) {
  nutBatBanDo.addEventListener('click', () => {
    const dangAn = khungBanDo.hidden;
    khungBanDo.hidden = !dangAn;
    if (khungDsPhong) {
      khungDsPhong.hidden = dangAn;
    }
    nutBatBanDo.textContent = dangAn ? '📋 Xem dạng danh sách' : '🗺️ Xem trên bản đồ (Map View)';
    if (dangAn) {
      khoiTaoBanDo(khungBanDo);
    }
  });
}
