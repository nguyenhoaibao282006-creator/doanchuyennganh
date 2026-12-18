// js/tim-kiem.js — Tìm kiếm tức thời (debounce) ở danh-sach.php qua API + textContent an toàn
import { taiJSON } from './api.js';

const oTim = document.getElementById('o-tim-kiem');
const khungDs = document.getElementById('khung-danh-sach');
const thongTinKq = document.getElementById('thong-tin-ket-qua');
const phanTrang = document.getElementById('khung-phan-trang');

if (oTim && khungDs) {
  let timer = null;

  const dinhDangGia = (gia) => {
    if (gia >= 1000000) {
      return `${Number((gia / 1000000).toFixed(2))} triệu`;
    }
    return `${Number(gia).toLocaleString('vi-VN')} đ`;
  };

  const taoThePhong = (p) => {
    const article = document.createElement('article');
    article.className = 'the-phong';

    const khungAnh = document.createElement('div');
    khungAnh.className = 'the-phong__khung-anh';

    const img = document.createElement('img');
    img.className = 'the-phong__anh';
    img.src = p.anh;
    img.alt = p.tieu_de;
    img.loading = 'lazy';
    img.width = 400;
    img.height = 300;
    khungAnh.appendChild(img);

    const nhanTren = document.createElement('div');
    nhanTren.className = 'the-phong__nhan-tren';

    if (p.da_xac_thuc) {
      const spanXt = document.createElement('span');
      spanXt.className = 'nhan nhan--xac-thuc';
      spanXt.textContent = '✓ Đã xác thực';
      nhanTren.appendChild(spanXt);
    }

    const spanDm = document.createElement('span');
    spanDm.className = 'nhan nhan--toi';
    spanDm.textContent = p.danh_muc;
    nhanTren.appendChild(spanDm);

    const spanSl = document.createElement('span');
    if (p.tinh_trang_thue === 'da_coc') {
      spanSl.className = 'nhan nhan--cam';
      spanSl.textContent = 'Đã đặt cọc';
    } else if (p.tinh_trang_thue === 'da_thue' || p.so_luong_trong <= 0) {
      spanSl.className = 'nhan nhan--do';
      spanSl.textContent = 'Đã cho thuê';
    } else {
      spanSl.className = 'nhan nhan--xanh';
      spanSl.textContent = `Còn ${p.so_luong_trong} phòng`;
    }
    nhanTren.appendChild(spanSl);

    khungAnh.appendChild(nhanTren);
    article.appendChild(khungAnh);

    const noiDung = document.createElement('div');
    noiDung.className = 'the-phong__noi-dung';

    const pGia = document.createElement('p');
    pGia.className = 'the-phong__gia';
    pGia.textContent = dinhDangGia(p.gia) + ' ';
    const spanThang = document.createElement('span');
    spanThang.textContent = '/tháng';
    pGia.appendChild(spanThang);
    noiDung.appendChild(pGia);

    const h2 = document.createElement('h2');
    h2.className = 'the-phong__tieu-de';
    const a = document.createElement('a');
    a.href = `chi-tiet.php?id=${p.id}`;
    a.textContent = p.tieu_de;
    h2.appendChild(a);
    noiDung.appendChild(h2);

    const pDc = document.createElement('p');
    pDc.className = 'the-phong__dia-chi';
    pDc.textContent = `📍 ${p.dia_chi}, Q. ${p.quan}`;
    noiDung.appendChild(pDc);

    const pKc = document.createElement('p');
    pKc.className = 'chu-nho';
    pKc.textContent = p.khoang_cach_km != null
      ? `🎓 ${p.khoang_cach} • Cách trường ~${p.khoang_cach_km} km`
      : `🎓 ${p.khoang_cach}`;
    noiDung.appendChild(pKc);

    article.appendChild(noiDung);

    const chan = document.createElement('div');
    chan.className = 'the-phong__chan';
    const spanDt = document.createElement('span');
    spanDt.textContent = `📐 ${p.dien_tich} m² • 👁️ ${p.luot_xem ?? 0}`;
    const aXem = document.createElement('a');
    aXem.className = 'nut nut--chinh nut--nho';
    aXem.href = `chi-tiet.php?id=${p.id}`;
    aXem.textContent = 'Xem chi tiết';
    chan.append(spanDt, aXem);
    article.appendChild(chan);

    return article;
  };

  oTim.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const params = new URLSearchParams();
      params.set('q', oTim.value.trim());
      params.set('dm', document.getElementById('o-danh-muc')?.value || '');
      params.set('qh', document.getElementById('o-quan')?.value || '');
      params.set('truong', document.getElementById('o-truong')?.value || '');
      params.set('bk', document.getElementById('o-ban-kinh')?.value || '');
      params.set('giaTu', document.getElementById('o-gia-tu')?.value || '');
      params.set('giaDen', document.getElementById('o-gia-den')?.value || '');
      params.set('dtTu', document.getElementById('o-dien-tich')?.value || '');
      params.set('sx', document.getElementById('o-sap-xep')?.value || 'moi');
      if (document.querySelector('input[name="xt"]')?.checked) {
        params.set('xt', '1');
      }
      document.querySelectorAll('input[name="ti[]"]:checked').forEach((cb) => {
        params.append('ti[]', cb.value);
      });

      try {
        const kq = await taiJSON(`api/phong-tro.php?${params}`);
        khungDs.replaceChildren();
        if (phanTrang) {
          phanTrang.hidden = true;
        }
        if (thongTinKq) {
          thongTinKq.textContent = `Tìm thấy ${kq.tong} phòng trọ phù hợp (tìm nhanh)`;
        }
        if (!kq.du_lieu || kq.du_lieu.length === 0) {
          const hop = document.createElement('div');
          hop.className = 'hop';
          const p = document.createElement('p');
          p.textContent = 'Không tìm thấy phòng trọ nào khớp với từ khóa của bạn.';
          hop.appendChild(p);
          khungDs.appendChild(hop);
          return;
        }
        kq.du_lieu.forEach((p) => khungDs.appendChild(taoThePhong(p)));
      } catch (err) {
        if (thongTinKq) {
          thongTinKq.textContent = 'Không thể tải tìm kiếm nhanh: ' + err.message;
        }
      }
    }, 300);
  });
}
