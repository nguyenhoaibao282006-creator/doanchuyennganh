// thanhvien/24CNTT2_bao/js/canhan.js — Tương tác trang cá nhân: sao chép email vào clipboard
const nutCopy = document.getElementById('nut-copy-email');
const emailText = document.getElementById('email-bao');
const tbCopy = document.getElementById('tb-copy');

if (nutCopy && emailText) {
  nutCopy.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(emailText.textContent.trim());
      if (tbCopy) tbCopy.textContent = 'Đã sao chép email!';
    } catch {
      if (tbCopy) tbCopy.textContent = 'Không thể sao chép tự động.';
    }
  });
}
