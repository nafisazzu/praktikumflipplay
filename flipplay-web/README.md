# FlipPlay

FlipPlay adalah aplikasi katalog konten digital (film, musik, dan sejenisnya) yang dikembangkan selama Praktikum Pemrograman Web. Proyek ini terdiri dari **REST API** (Laravel 12, autentikasi JWT, RBAC) dan **frontend** (HTML, CSS, JavaScript murni). Pengunjung bisa melihat katalog, user bisa mendaftar, login, dan menyimpan koleksi, sedangkan creator bisa mengelola kontennya sendiri lewat Creator Studio, termasuk upload thumbnail.

## Teknologi

- Backend: Laravel 12, MySQL, `php-open-source-saver/jwt-auth`
- Frontend: HTML, CSS, JavaScript (Fetch API), tanpa framework
- Tools: Composer, XAMPP (Apache dan MySQL), VS Code + Live Server, Postman

## Struktur Folder

```
flipplay-api/
├── app/                      # controller, middleware (CheckRole), request, resource
├── config/cors.php           # pengaturan CORS (origin frontend)
├── routes/api.php            # daftar endpoint
├── frontend/                 # aplikasi frontend
│   ├── config.js             # URL API terpusat (API_BASE_URL)
│   ├── index.html            # beranda / katalog
│   ├── login.html
│   ├── register.html
│   ├── studio.html           # Creator Studio
│   ├── css/style.css
│   └── js/                   # api.js, ui.js, home.js, login.js, register.js, studio.js
├── .env.example
├── API.md                    # dokumentasi endpoint lengkap
└── FlipPlay.postman_collection.json
```

## Instalasi dan Menjalankan

### Prasyarat

PHP 8.2+ (ekstensi `sodium` aktif), Composer, MySQL, VS Code dengan ekstensi Live Server.

### 1. Backend

Nyalakan MySQL di XAMPP dan buat database kosong bernama `flipplay`. Lalu jalankan:

```bash
composer install
cp .env.example .env          # lewati jika .env sudah ada, lalu sesuaikan DB_*
php artisan key:generate
php artisan jwt:secret
php artisan migrate:fresh --seed   # PERINGATAN: menghapus semua data lama
php artisan storage:link
php artisan config:clear
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

Jika paket JWT belum terpasang (`composer install` tidak memasangnya), jalankan:
`composer require php-open-source-saver/jwt-auth`

### 2. Frontend

1. Buka folder proyek di VS Code.
2. Klik kanan `frontend/index.html`, lalu pilih **Open with Live Server** (port 5500).
3. Buka `http://127.0.0.1:5500/frontend/index.html`.

### 3. Konfigurasi

- **URL API** diatur di satu tempat, yaitu `frontend/config.js`:
  ```js
  const API_BASE_URL = 'http://127.0.0.1:8000/api';
  ```
- **CORS**: origin frontend yang diizinkan diatur lewat `.env`. Ubah jika port Live Server Anda bukan 5500:
  ```
  CORS_ALLOWED_ORIGINS=http://127.0.0.1:5500,http://localhost:5500
  ```
  Setelah mengubah `.env`, jalankan `php artisan config:clear`.
- Variabel penting lain di `.env`: `DB_*`, `JWT_SECRET`, `JWT_TTL`, `CACHE_STORE=database` (dipakai untuk blacklist token saat logout).

## Akun Demo

Semua akun memakai password `password`.

| Role | Email |
|---|---|
| creator | creator@flipplay.test |
| user | nafis@flipplay.test |
| user | budi@flipplay.test |
| user | citra@flipplay.test |

## Fitur dan Cara Penggunaan

| Fitur | Cara menggunakan |
|---|---|
| Katalog publik | Buka beranda. Konten tampil dari API. Gunakan kotak pencarian, filter tipe, dan pagination. Tombol **Coba lagi** muncul jika gagal memuat. |
| Registrasi | Menu **Daftar**, isi nama, email, dan password. Error validasi tampil per kolom. Setelah berhasil, Anda otomatis login sebagai role `user`. |
| Login | Menu **Login**. Token dan role disimpan di browser, lalu Anda diarahkan ke beranda. Email atau password salah akan menampilkan pesan yang jelas. |
| Logout | Klik **Logout** di navbar. Aplikasi memanggil endpoint logout (token di-blacklist), lalu menghapus token dari browser. |
| Koleksi | Saat login, klik **+ Koleksi** pada kartu konten. Jika sudah ada di koleksi, muncul pemberitahuan (409). Jika belum login, Anda diarahkan ke halaman login. |
| Menu berdasarkan role | Menu **Creator Studio** hanya muncul untuk role `creator`. Tamu dan user biasa tidak melihatnya. |
| Route guard | Membuka `studio.html` tanpa login atau sebagai user biasa akan dialihkan ke halaman login dengan pesan penjelasan. |
| Tambah konten (creator) | Di Creator Studio, isi form (judul, genre, dan lainnya), pilih thumbnail, lalu **Simpan**. Konten baru muncul di daftar studio dan di beranda. |
| Upload thumbnail | Form memakai `FormData`. Hanya gambar yang diterima, maksimal 2 MB. Setelah berhasil, URL file ditampilkan dan gambar bisa dibuka lewat URL API. |
| Ubah konten (creator) | Klik **Edit** pada daftar, ubah data atau ganti thumbnail, lalu simpan. File lama otomatis dihapus. |
| Hapus konten (creator) | Klik **Hapus**, lalu konfirmasi. Konten dan filenya dihapus. |
| Loading dan error | Setiap fetch dan submit menampilkan status loading, dan tombol submit nonaktif selama request berjalan. Error 422 tampil per kolom. Error 401 mengarahkan ke login dengan pesan "Sesi berakhir". Error 403 menampilkan pesan akses ditolak tanpa membuat halaman crash. |

### Alur uji manual singkat

1. Buka beranda sebagai tamu: katalog tampil, menu Creator Studio tidak ada.
2. Buka `studio.html` langsung: dialihkan ke login.
3. Login sebagai `nafis@flipplay.test`: menu Creator Studio tidak muncul, dan `studio.html` tetap ditolak.
4. Logout, lalu login sebagai `creator@flipplay.test`: menu Creator Studio muncul.
5. Tambah konten dengan thumbnail, ubah, lalu hapus.
6. Kosongkan form lalu simpan untuk melihat error 422 per kolom.

## Ringkasan Endpoint

Prefix semua endpoint: `/api`. Dokumentasi lengkap beserta contoh request dan response ada di [`API.md`](API.md).

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | /auth/register | Tidak | - | Daftar akun baru (role `user`) |
| POST | /auth/login | Tidak | - | Login, mendapat token JWT |
| GET | /auth/me | Ya | semua | Profil user yang sedang login |
| POST | /auth/logout | Ya | semua | Logout (token di-blacklist) |
| GET | /media | Tidak | - | Daftar konten (search, filter, pagination) |
| GET | /media/{id} | Tidak | - | Detail konten |
| GET | /users | Ya | semua | Daftar user |
| GET | /users/{id} | Ya | semua | Detail user |
| GET | /users/{id}/collection | Ya | pemilik | Lihat koleksi |
| POST | /users/{id}/collection | Ya | pemilik | Tambah konten ke koleksi |
| DELETE | /users/{id}/collection/{media} | Ya | pemilik | Hapus konten dari koleksi |
| GET | /creator/media | Ya | creator | Daftar konten milik Creator Studio |
| POST | /creator/media | Ya | creator | Tambah konten (multipart, ada thumbnail) |
| GET | /creator/media/{id} | Ya | creator | Detail konten |
| PATCH | /creator/media/{id} | Ya | creator | Ubah konten (dari frontend: POST + `_method=PATCH`) |
| DELETE | /creator/media/{id} | Ya | creator | Hapus konten |

Kode status yang dipakai: 401 (token tidak ada atau tidak valid), 403 (role salah atau bukan pemilik), 404, 409 (duplikat koleksi), 422 (validasi).

## Postman

Import file `FlipPlay.postman_collection.json` ke Postman. Jalankan **Login** terlebih dahulu, dan token akan dipakai otomatis oleh request lain. Contoh file uji upload ada di folder `postman-samples/`.

## Pemecahan Masalah

- **CORS error di browser**: pastikan `CORS_ALLOWED_ORIGINS` di `.env` sama dengan alamat Live Server, lalu jalankan `php artisan config:clear`.
- **Gambar tidak tampil**: jalankan `php artisan storage:link`.
- **Error 1049 Unknown database**: buat database `flipplay` di MySQL terlebih dahulu.
- **Token selalu dianggap tidak valid**: jalankan `php artisan jwt:secret`, lalu login ulang.
- **Class JWT tidak ditemukan**: aktifkan `extension=sodium` di `php.ini`, restart Apache, lalu jalankan `composer install`.
