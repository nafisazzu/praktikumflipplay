# FlipPlay

FlipPlay adalah aplikasi katalog konten digital (film, musik, dan sejenisnya) yang dikembangkan selama satu semester Praktikum Pemrograman Web. Proyek ini terdiri dari **REST API** (Laravel 12, MySQL) dan **frontend** (HTML, CSS, JavaScript murni).

- **Pengunjung** dapat melihat katalog tanpa login.
- **User** dapat mendaftar, login, dan menyimpan konten ke koleksi pribadi.
- **Creator** dapat mengelola kontennya lewat Creator Studio (tambah, ubah, hapus, upload thumbnail).

## Teknologi

- Backend: Laravel 12, MySQL, `php-open-source-saver/jwt-auth` (JWT)
- Frontend: HTML, CSS, JavaScript (Fetch API), tanpa framework
- Tools: Composer, XAMPP, VS Code + Live Server, Postman

## Struktur Folder

```
app/Http/Controllers/AuthController.php          register, login, me, logout
app/Http/Controllers/CreatorMediaController.php  CRUD + upload (role creator)
app/Http/Controllers/MediaController.php         read-only (publik)
app/Http/Controllers/UserController.php          user dan koleksi (hanya pemilik)
app/Http/Middleware/CheckRole.php                middleware role:creator
app/Http/Requests/                               validasi (Register, Login, StoreMedia)
app/Http/Resources/                              MediaResource (+thumbnail_url), UserResource
app/Models/User.php                              implements JWTSubject
app/Policies/UserPolicy.php
config/auth.php                                  guard `api` (driver jwt)
config/cors.php                                  origin frontend yang diizinkan
bootstrap/app.php                                alias `role`, error API selalu JSON
database/migrations/, database/seeders/
routes/api.php                                   public / protected / creator
frontend/                                        aplikasi frontend
  ├── config.js                                  URL API terpusat (API_BASE_URL)
  ├── index.html  login.html  register.html  studio.html
  ├── css/style.css
  └── js/ (api.js, ui.js, home.js, login.js, register.js, studio.js)
postman-samples/                                 file contoh untuk request upload
.env.example
API.md                                           dokumentasi endpoint lengkap
FlipPlay.postman_collection.json
```

## Instalasi dan Menjalankan

### Prasyarat

PHP 8.2+ (ekstensi `sodium` aktif di `php.ini`), Composer, MySQL, VS Code dengan ekstensi Live Server.

### 1. Backend

Nyalakan MySQL dan buat database kosong bernama `flipplay` (HeidiSQL atau phpMyAdmin). Lalu jalankan:

```bash
composer install
composer require php-open-source-saver/jwt-auth        # lewati jika sudah ada di composer.json
php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider"
cp .env.example .env                                   # lewati jika .env sudah ada; sesuaikan DB_*
php artisan key:generate
php artisan jwt:secret                                 # menambahkan JWT_SECRET ke .env
php artisan migrate:fresh --seed                       # PERINGATAN: menghapus semua data lama
php artisan storage:link                               # public/storage -> storage/app/public
php artisan config:clear
php artisan serve
```

Backend berjalan di `http://127.0.0.1:8000`.

### 2. Frontend

1. Buka folder proyek di VS Code.
2. Klik kanan `frontend/index.html`, lalu pilih **Open with Live Server** (port 5500).
3. Buka `http://127.0.0.1:5500/frontend/index.html`.

### 3. Konfigurasi

- **URL API** diatur di satu tempat, yaitu `frontend/config.js`:
  ```js
  const API_BASE_URL = 'http://127.0.0.1:8000/api';
  ```
- **CORS**: origin frontend yang diizinkan diatur di `.env`. Ubah jika port Live Server Anda bukan 5500, lalu jalankan `php artisan config:clear`:
  ```
  CORS_ALLOWED_ORIGINS=http://127.0.0.1:5500,http://localhost:5500
  ```
- Variabel penting lain di `.env`: `DB_*`, `JWT_SECRET`, `JWT_TTL`, `CACHE_STORE=database` (blacklist token logout disimpan di cache).

## Akun Demo

Semua akun memakai password `password`.

| Email | Role | id |
|---|---|---|
| nafis@flipplay.test | user | 1 |
| budi@flipplay.test | user | 2 |
| citra@flipplay.test | user | 3 |
| creator@flipplay.test | **creator** | 4 |

## Fitur dan Cara Penggunaan

| Fitur | Cara menggunakan |
|---|---|
| Katalog publik | Buka beranda. Konten tampil dari API. Gunakan pencarian, filter tipe, dan pagination. Tombol **Coba lagi** muncul jika gagal memuat. |
| Registrasi | Menu **Daftar**, isi nama, email, dan password. Error validasi tampil per kolom. Setelah berhasil, Anda otomatis login sebagai role `user`. |
| Login | Menu **Login**. Token dan role disimpan di browser, lalu Anda diarahkan ke beranda. Email atau password salah menampilkan pesan yang jelas. |
| Logout | Klik **Logout** di navbar. Aplikasi memanggil endpoint logout (token masuk blacklist), lalu menghapus token dari browser. |
| Koleksi | Saat login, klik **+ Koleksi** pada kartu konten. Jika sudah ada di koleksi, muncul pemberitahuan (409). Jika belum login, Anda diarahkan ke login. |
| Menu sesuai role | Menu **Creator Studio** hanya muncul untuk role `creator`. |
| Route guard | Membuka `studio.html` tanpa login atau sebagai user biasa dialihkan ke login dengan pesan penjelasan. |
| Tambah konten | Di Creator Studio, isi form, pilih thumbnail, lalu **Simpan**. Konten muncul di daftar studio dan di beranda. |
| Upload thumbnail | Form memakai `FormData`. Hanya gambar jpg, jpeg, png, atau webp, maksimal 2 MB. Setelah berhasil, URL file ditampilkan dan gambar bisa dibuka lewat URL API. |
| Ubah konten | Klik **Edit**, ubah data atau ganti thumbnail, lalu simpan. File lama otomatis dihapus. |
| Hapus konten | Klik **Hapus**, lalu konfirmasi. Konten dan filenya dihapus. |
| Loading dan error | Setiap fetch dan submit menampilkan loading, dan tombol submit nonaktif selama request berjalan. 422 tampil per kolom. 401 mengarahkan ke login dengan pesan "Sesi berakhir". 403 menampilkan pesan akses ditolak tanpa membuat halaman crash. |

### Alur uji manual singkat

1. Buka beranda sebagai tamu: katalog tampil, menu Creator Studio tidak ada.
2. Buka `studio.html` langsung: dialihkan ke login.
3. Login sebagai `nafis@flipplay.test`: menu Creator Studio tidak muncul, dan `studio.html` tetap ditolak.
4. Logout, lalu login sebagai `creator@flipplay.test`: menu Creator Studio muncul.
5. Tambah konten dengan thumbnail, ubah, lalu hapus.
6. Kosongkan form lalu simpan untuk melihat error 422 per kolom.

## Endpoint

Prefix: `/api`. Header untuk route yang dilindungi: `Authorization: Bearer <access_token>`. Contoh request dan response lengkap ada di [`API.md`](API.md).

| Method | Endpoint | Auth | Role | Deskripsi | Sukses |
|---|---|---|---|---|---|
| POST | /auth/register | Tidak | - | Daftar akun (role selalu `user`, field `role` diabaikan) | 201 |
| POST | /auth/login | Tidak | - | Login, mendapat token JWT | 200 |
| GET | /auth/me | Ya | semua | Profil user yang login | 200 |
| POST | /auth/logout | Ya | semua | Logout (token di-blacklist) | 200 |
| GET | /media, /media/{id} | Tidak | - | Katalog publik (tanpa daftar pengoleksi) | 200 |
| GET | /users, /users/{id} | Ya | semua | Data user | 200 |
| GET, POST | /users/{id}/collection | Ya | pemilik | Lihat dan tambah koleksi | 200 / 201 |
| DELETE | /users/{id}/collection/{media_id} | Ya | pemilik | Hapus dari koleksi | 200 |
| GET | /creator/media, /creator/media/{id} | Ya | creator | Daftar dan detail (detail memuat `collected_by`) | 200 |
| POST | /creator/media | Ya | creator | Tambah konten (multipart bila ada `thumbnail`) | 201 |
| PATCH | /creator/media/{id} | Ya | creator | Ubah konten | 200 |
| DELETE | /creator/media/{id} | Ya | creator | Hapus konten (file thumbnail ikut terhapus) | 200 |

### Kode status error

| Status | Kapan |
|---|---|
| 401 | Token tidak ada, tidak valid, sudah di-logout, atau login gagal |
| 403 | Login tetapi role bukan `creator`, atau mengakses koleksi milik user lain |
| 404 | Data tidak ditemukan |
| 409 | Media sudah ada di koleksi |
| 422 | Validasi gagal (termasuk upload: bukan gambar, format tidak didukung, atau lebih dari 2 MB) |

## Keputusan Desain

- **Role tidak bisa diisi dari request**: `role` tidak ada di `$fillable`, tidak ada di `RegisterRequest`, dan controller hanya memakai `validated()`. Kolom `role` default `user`, sedangkan creator dibuat oleh `CreatorSeeder` dengan `forceFill`.
- **401 vs 403**: `auth:api` menolak yang belum login (401). `CheckRole` menolak role yang salah (403). Urutan middleware wajib `auth:api` lalu `role:creator`, karena role dibaca dari user yang sudah dikenali.
- **Logout**: `auth('api')->logout()` memasukkan token ke blacklist (disimpan di cache), sehingga token lama tidak bisa dipakai lagi.
- **Upload aman**: rule `image` dan `mimes:jpg,jpeg,png,webp` memeriksa isi file, bukan ekstensi, jadi skrip PHP berekstensi `.png` ditolak. Nama file di disk di-random oleh Laravel. Database hanya menyimpan path (`thumbnail_path`), dan API mengembalikan `thumbnail_url`.
- **Ganti thumbnail**: PHP tidak mem-parsing multipart pada method PATCH, jadi frontend mengirim `POST` dengan field `_method=PATCH`. File lama dihapus setelah file baru tersimpan.
- **Koleksi pribadi**: `UserPolicy@manageCollection` dipanggil di controller, sehingga user hanya boleh mengakses koleksinya sendiri.
- **Privasi**: detail media publik tidak membuka siapa yang mengoleksi. Hanya Creator Studio yang melihat `collected_by`.
- **Frontend**: semua request lewat satu fungsi `apiFetch` yang menempelkan token otomatis dan menangani 401 secara terpusat. Konten dari API dirender dengan `textContent` agar aman dari XSS.

## Postman

Import `FlipPlay.postman_collection.json`, lalu jalankan folder berurutan **1 sampai 7**. Folder 4 dan 5 memakai upload file: di setiap request yang punya field `thumbnail`, klik **Select Files** dan pilih file dari `postman-samples/` (nama file ada di kolom Description). Ulangi `php artisan migrate:fresh --seed` sebelum menjalankan collection untuk kedua kalinya.

## Pemecahan Masalah

- **CORS error di browser**: samakan `CORS_ALLOWED_ORIGINS` di `.env` dengan alamat Live Server, lalu `php artisan config:clear`.
- **Gambar tidak tampil**: jalankan `php artisan storage:link`.
- **Error 1049 Unknown database**: buat database `flipplay` terlebih dahulu.
- **Token selalu dianggap tidak valid**: jalankan `php artisan jwt:secret`, lalu login ulang.
- **Class JWT tidak ditemukan**: aktifkan `extension=sodium` di `php.ini`, restart Apache, lalu `composer install`.
