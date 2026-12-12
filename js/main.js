// js/main.js — Nạp ở mọi trang: menu thu gọn mobile (progressive enhancement), xác nhận xóa, yêu thích localStorage
document.documentElement.classList.add('js');

const nutMenu = document.getElementById('nut-menu');
const menuChinh = document.getElementById('menu-chinh');

if (nutMenu && menuChinh) {
  nutMenu.addEventListener('click', () => {
    const dangMo = menuChinh.classList.toggle('mo');
    nutMenu.setAttribute('aria-expanded', String(dangMo));
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menuChinh.classList.contains('mo')) {
      menuChinh.classList.remove('mo');
      nutMenu.setAttribute('aria-expanded', 'false');
      nutMenu.focus();
    }
  });
}

// Xác nhận trước khi xóa phòng ở trang quản trị
document.querySelectorAll('.form-xoa-phong').forEach((form) => {
  form.addEventListener('submit', (e) => {
    if (!window.confirm('Bạn có chắc chắn muốn xóa phòng trọ này?')) {
      e.preventDefault();
    }
  });
});

// Hộp xác nhận chung cho form có data-xac-nhan (CSP không cho onclick inline)
document.querySelectorAll('form[data-xac-nhan]').forEach((form) => {
  form.addEventListener('submit', (e) => {
    if (!window.confirm(form.dataset.xacNhan)) {
      e.preventDefault();
    }
  });
});

// Chuyển ảnh chính trong gallery trang chi tiết phòng
const anhChinh = document.getElementById('anh-chinh-phong');
if (anhChinh) {
  document.querySelectorAll('.nut-chon-anh').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (btn.dataset.src) {
        anhChinh.src = btn.dataset.src;
      }
    });
  });
}
