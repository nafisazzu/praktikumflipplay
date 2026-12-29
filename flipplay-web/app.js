const view = document.querySelector('#view');
const nav = document.querySelector('#nav');
const notice = document.querySelector('#notice');
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

function flash(text, isError = false) {
  notice.textContent = text;
  notice.className = isError ? 'error' : 'ok';
  notice.hidden = !text;
}

// Nonaktifkan tombol selama request berjalan (cegah double submit)
async function busy(button, label, task) {
  const old = button.textContent;
  button.disabled = true;
  button.textContent = label;
  try { await task(); } finally { button.disabled = false; button.textContent = old; }
}

function showErrors(form, err) {
  form.querySelectorAll('small').forEach((s) => (s.textContent = ''));
  for (const [field, messages] of Object.entries(err.errors || {})) {
    const slot = form.querySelector(`[data-error="${field}"]`);
    if (slot) slot.textContent = messages[0];
  }
  flash(err.message, true);
}

const field = (name, label, type = 'text', extra = '') =>
  `<label>${label}<input name="${name}" type="${type}" ${extra}><small data-error="${name}"></small></label>`;

const card = (m, actions = '') => `<article>
  ${m.thumbnail_url ? `<a href="${esc(m.thumbnail_url)}" target="_blank" rel="noopener"><img src="${esc(m.thumbnail_url)}" alt="Cover ${esc(m.title)}"></a>` : '<div class="noimg">Belum ada cover</div>'}
  <h3>${esc(m.title)}</h3>
  <p>${esc(m.type)}, ${esc(m.genre)}${m.release_year ? `, ${esc(m.release_year)}` : ''}</p>
  ${m.rating != null ? `<p>Rating ${esc(m.rating)}</p>` : ''}${actions}</article>`;

// Daftar berhalaman, dipakai halaman utama dan Creator Studio
async function loadList(box, path, page, actions = () => '') {
  box.innerHTML = '<p>Memuat konten…</p>';
  try {
    const auth = path.startsWith('/creator');
    const { data, meta } = await apiFetch(`${path}?page=${page}&per_page=8`, { auth });
    box.innerHTML = `<div class="grid">${data.map((m) => card(m, actions(m))).join('') || '<p>Belum ada konten.</p>'}</div>
      <div class="pager"><button data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>Sebelumnya</button>
      <span>Halaman ${meta.current_page} dari ${meta.last_page}</span>
      <button data-page="${page + 1}" ${page >= meta.last_page ? 'disabled' : ''}>Berikutnya</button></div>`;
    fillCovers(box, data);
  } catch (err) {
    box.innerHTML = `<p class="error">${esc(err.message)}</p><button data-page="${page}">Coba lagi</button>`;
  }
}

function home() {
  view.innerHTML = '<h1>Katalog FlipPlay</h1><div id="list"></div>';
  const box = view.querySelector('#list');
  box.onclick = (e) => e.target.dataset.page && loadList(box, '/media', +e.target.dataset.page);
  loadList(box, '/media', 1);
}

function authPage(isRegister) {
  view.innerHTML = `<form class="panel" novalidate><h1>${isRegister ? 'Daftar akun' : 'Login'}</h1>
    ${isRegister ? field('name', 'Nama') : ''}${field('email', 'Email', 'email')}${field('password', 'Password', 'password')}
    <button>${isRegister ? 'Daftar' : 'Login'}</button></form>`;
  const form = view.querySelector('form');
  form.onsubmit = (e) => {
    e.preventDefault();
    flash('');
    busy(e.submitter, 'Memproses…', async () => {
      try {
        const body = Object.fromEntries(new FormData(form));
        const res = await apiFetch(`/auth/${isRegister ? 'register' : 'login'}`, { method: 'POST', body, auth: false });
        if (isRegister) flash('Registrasi berhasil. Silakan login.');
        else { session.save(res.access_token, res.user); flash(`Halo, ${res.user.name}.`); }
        location.hash = isRegister ? '#/login' : '#/';
      } catch (err) { showErrors(form, err); }
    });
  };
}

function studio() {
  view.innerHTML = `<h1>Creator Studio</h1>
  <form class="panel" novalidate><h2 id="formTitle">Tambah konten</h2>
    ${field('title', 'Judul')}
    <label>Jenis<select name="type">${['anime', 'manga', 'movie', 'series'].map((t) => `<option>${t}</option>`).join('')}</select><small data-error="type"></small></label>
    ${field('genre', 'Genre')}${field('aura', 'Aura')}${field('episodes', 'Jumlah episode', 'number')}
    ${field('release_year', 'Tahun rilis', 'number')}${field('rating', 'Rating (0 sampai 10)', 'number', 'step="0.1"')}
    <label>Sinopsis<textarea name="synopsis"></textarea><small data-error="synopsis"></small></label>
    ${field('thumbnail', 'Cover (jpg, png, webp, maks. 2 MB)', 'file', 'accept="image/jpeg,image/png,image/webp"')}
    <button>Simpan konten</button> <button type="button" id="cancel" hidden>Batal ubah</button></form>
  <div id="list"></div>`;
  const form = view.querySelector('form');
  const box = view.querySelector('#list');
  const cancel = view.querySelector('#cancel');
  let editId = null;
  let page = 1;
  const actions = (m) => `<button data-edit="${m.id}">Ubah</button> <button data-delete="${m.id}" class="danger">Hapus</button>`;
  const load = (p) => loadList(box, '/creator/media', (page = p), actions);
  const reset = () => {
    editId = null; form.reset(); cancel.hidden = true;
    form.querySelectorAll('small').forEach((s) => (s.textContent = ''));
    view.querySelector('#formTitle').textContent = 'Tambah konten';
  };
  cancel.onclick = reset;

  form.onsubmit = (e) => {
    e.preventDefault();
    flash('');
    const body = new FormData(form);
    if (!body.get('thumbnail').size) body.delete('thumbnail');
    // PHP tidak membaca multipart pada PATCH: kirim POST + _method
    if (editId) body.append('_method', 'PATCH');
    busy(e.submitter, 'Menyimpan…', async () => {
      try {
        const res = await apiFetch(`/creator/media${editId ? `/${editId}` : ''}`, { method: 'POST', body });
        flash(res.message);
        const target = editId ? page : 1;
        reset();
        await load(target);
      } catch (err) { showErrors(form, err); }
    });
  };

  box.onclick = (e) => {
    const { page: p, edit, delete: del } = e.target.dataset;
    if (p) load(+p);
    if (edit) busy(e.target, 'Memuat…', async () => {
      try {
        const { data } = await apiFetch(`/creator/media/${edit}`);
        reset();
        editId = data.id;
        for (const el of form.elements) if (el.name && el.type !== 'file') el.value = data[el.name] ?? '';
        cancel.hidden = false;
        view.querySelector('#formTitle').textContent = `Ubah: ${data.title}`;
        form.scrollIntoView();
      } catch (err) { flash(err.message, true); }
    });
    if (del && confirm('Hapus konten ini?')) busy(e.target, 'Menghapus…', async () => {
      try {
        flash((await apiFetch(`/creator/media/${del}`, { method: 'DELETE' })).message);
        if (editId == del) reset();
        await load(page);
      } catch (err) { flash(err.message, true); }
    });
  };
  load(1);
}

async function logout(e) {
  await busy(e.target, 'Keluar…', async () => {
    try {
      await apiFetch('/auth/logout', { method: 'POST' });
      session.clear();
      flash('Logout berhasil.');
      location.hash = '#/login';
    } catch (err) { if (err.status !== 401) flash(err.message, true); }
  });
}

// Router sederhana + route guard
function render() {
  const route = location.hash || '#/';
  const user = session.token ? session.user : null;
  nav.innerHTML = `<a href="#/">Katalog</a>${user?.role === 'creator' ? '<a href="#/studio">Creator Studio</a>' : ''}
    ${user ? `<span>${esc(user.name)} (${esc(user.role)})</span><button id="logout">Logout</button>` : '<a href="#/login">Login</a><a href="#/register">Daftar</a>'}`;
  nav.querySelector('#logout')?.addEventListener('click', logout);

  if (route === '#/studio') {
    if (!session.token && session.user) return sessionExpired(); // token hilang
    if (user?.role !== 'creator') {
      flash(user ? 'Creator Studio hanya untuk creator.' : 'Silakan login dulu.', true);
      location.hash = '#/login';
      return;
    }
    return studio();
  }
  if (route === '#/login' || route === '#/register') return authPage(route === '#/register');
  home();
}

// Cadangan: ambil cover dari AniList jika belum ada upload.
// Hasil disimpan di localStorage agar tidak diminta berulang (batas AniList -> 429).
let aniPauseUntil = 0;

async function coverFromAniList(m) {
  const key = `cover:${m.type}:${m.title}`;
  const saved = localStorage.getItem(key);
  if (saved !== null) return saved;
  if (Date.now() < aniPauseUntil) return '';
  try {
    const res = await fetch('https://graphql.anilist.co', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        query: 'query($s:String,$t:MediaType){Media(search:$s,type:$t){coverImage{large}}}',
        variables: { s: m.title, t: m.type === 'manga' ? 'MANGA' : 'ANIME' },
      }),
    });
    if (res.status === 429) throw new Error('limit');
    const url = (await res.json()).data?.Media?.coverImage?.large || '';
    if (res.ok || res.status === 404) localStorage.setItem(key, url);
    return url;
  } catch {
    aniPauseUntil = Date.now() + 60000; // berhenti mencoba selama 1 menit
    return '';
  }
}

async function fillCovers(box, items) {
  const slots = box.querySelectorAll('.noimg');
  const missing = items.filter((m) => !m.thumbnail_url);
  for (const [i, m] of missing.entries()) {
    const url = await coverFromAniList(m);
    if (url) slots[i].outerHTML = `<img src="${esc(url)}" alt="Cover ${esc(m.title)}">`;
  }
}

// Pesan tetap tampil setelah redirect, lalu hilang saat pindah halaman berikutnya
let shown = '';
window.addEventListener('hashchange', () => {
  if (notice.textContent === shown) flash('');
  render();
  shown = notice.textContent;
});
render();
shown = notice.textContent;