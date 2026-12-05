// js/api.js — Hàm dùng chung gọi fetch và kiểm tra HTTP status
export async function taiJSON(url, options = {}) {
  const res = await fetch(url, options);
  const data = await res.json().catch(() => null);
  if (!res.ok) {
    const msg = data && data.loi ? data.loi : `HTTP ${res.status}`;
    throw new Error(msg);
  }
  return data;
}
