// Sesi disimpan di localStorage: token JWT + data user (termasuk role)
const session = {
  get token() { return localStorage.getItem('token'); },
  get user() { try { return JSON.parse(localStorage.getItem('user')); } catch { return null; } },
  save(token, user) { localStorage.setItem('token', token); localStorage.setItem('user', JSON.stringify(user)); },
  clear() { localStorage.removeItem('token'); localStorage.removeItem('user'); },
};

function sessionExpired() {
  session.clear();
  flash('Sesi berakhir. Silakan login kembali.', true);
  location.hash = '#/login';
}

// Satu-satunya pintu ke backend: base URL, token, dan cek response.ok
async function apiFetch(path, { method = 'GET', body, auth = true } = {}) {
  const headers = { Accept: 'application/json' };
  if (auth && session.token) headers.Authorization = `Bearer ${session.token}`;
  // FormData: jangan set Content-Type, browser yang mengisi boundary
  if (body && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(body);
  }
  let res;
  try {
    res = await fetch(CONFIG.API_URL + path, { method, headers, body });
  } catch {
    throw { message: 'Tidak bisa terhubung ke server. Cek backend dan CORS.' };
  }
  const data = await res.json().catch(() => ({}));
  if (res.ok) return data;
  if (res.status === 401 && auth) sessionExpired();
  const message = res.status === 403 ? 'Akses ditolak: akun ini bukan creator.'
    : data.message || `Permintaan gagal (${res.status})`;
  throw { status: res.status, message, errors: data.errors };
}
