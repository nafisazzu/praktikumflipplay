# FlipPlay REST API — Demo Modul 5 (JWT, RBAC, File Upload)

Lanjutan FlipPlay Modul 4 (Laravel 12 + MySQL). Modul ini menambahkan:

- **Autentikasi JWT**: register, login, me, logout (token yang sudah di-logout masuk blacklist).
- **Middleware & proteksi route**: public vs protected dipisah dengan route group (`auth:api`).
- **RBAC**: role `user` (default) dan `creator` (hanya dari seeder) + middleware `role`.
- **Creator Studio**: CRUD konten khusus role `creator`.
- **File upload**: thumbnail konten, disimpan di disk `public`, dibuka lewat URL publik.

## Setup

```bash
composer install
composer require php-open-source-saver/jwt-auth        # paket JWT (Codelab 1)
php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider"
cp .env.example .env                                   # sesuaikan DB_DATABASE / DB_USERNAME / DB_PASSWORD
php artisan key:generate
php artisan jwt:secret                                 # menambahkan JWT_SECRET ke .env
# buat database "flipplay" dulu di HeidiSQL / phpMyAdmin
php artisan migrate:fresh --seed
php artisan storage:link                               # symlink public/storage -> storage/app/public
php artisan serve
```

Akun dari seeder (password semuanya `password`):

| Email | Role | id |
|---|---|---|
| nafis@flipplay.test | user | 1 |
| budi@flipplay.test | user | 2 |
| citra@flipplay.test | user | 3 |
| creator@flipplay.test | **creator** | 4 |

## Endpoint

Auth header untuk route protected: `Authorization: Bearer <access_token>`.

| Method | Endpoint | Akses | Sukses |
|---|---|---|---|
| POST | `/api/auth/register` | Public (role selalu `user`, field `role` diabaikan) | 201 |
| POST | `/api/auth/login` | Public | 200 |
| GET | `/api/auth/me` | Login | 200 |
| POST | `/api/auth/logout` | Login | 200 |
| GET | `/api/media`, `/api/media/{id}` | **Public** (tanpa daftar pengoleksi) | 200 |
| GET | `/api/users`, `/api/users/{id}` | Login | 200 |
| GET/POST | `/api/users/{id}/collection` | Login + **pemilik koleksi** | 200 / 201 |
| DELETE | `/api/users/{id}/collection/{media_id}` | Login + **pemilik koleksi** | 200 |
| GET | `/api/creator/media`, `/api/creator/media/{id}` | **creator** (detail memuat `collected_by`) | 200 |
| POST | `/api/creator/media` | **creator** (multipart bila ada `thumbnail`) | 201 |
| PATCH | `/api/creator/media/{id}` | **creator** | 200 |
| DELETE | `/api/creator/media/{id}` | **creator** (file thumbnail ikut terhapus) | 200 |

### Kode status error

| Status | Kapan |
|---|---|
| 401 | Token tidak ada / tidak valid / sudah di-logout / login gagal |
| 403 | Login tetapi role bukan `creator`, atau mengakses koleksi milik user lain |
| 404 | Data tidak ditemukan |
| 409 | Media sudah ada di koleksi |
| 422 | Validasi gagal (termasuk upload: bukan gambar, bukan jpg/jpeg/png/webp, atau > 2 MB) |

## Keputusan desain (untuk sesi tanya jawab)

- **Role tidak bisa diisi dari request**: `role` tidak ada di `$fillable`, tidak ada di `RegisterRequest`, dan controller hanya memakai `validated()`. Kolom `role` default `user`; creator dibuat `CreatorSeeder` dengan `forceFill`.
- **401 vs 403**: `auth:api` menolak yang belum login (401); `CheckRole` menolak role yang salah (403). Urutan middleware wajib `auth:api` lalu `role:creator`, karena role dibaca dari user yang sudah dikenali.
- **Logout**: `auth('api')->logout()` memasukkan token ke blacklist (disimpan di cache), jadi token lama tidak bisa dipakai lagi.
- **Upload aman**: rule `image` + `mimes:jpg,jpeg,png,webp` memeriksa **isi file** (bukan ekstensi), jadi skrip PHP berekstensi `.png` ditolak. Maksimal 2 MB. Nama file di disk di-random oleh Laravel; database hanya menyimpan path (`thumbnail_path`), API mengembalikan `thumbnail_url`.
- **Ganti thumbnail**: PHP tidak mem-parsing multipart pada method PATCH, jadi kirim `POST` + field `_method=PATCH`. File lama dihapus setelah file baru tersimpan.
- **Koleksi pribadi**: `UserPolicy@manageCollection` dipanggil di controller; user hanya boleh mengakses koleksinya sendiri.
- **Detail media publik tidak membuka siapa yang mengoleksi** (privasi); hanya Creator Studio yang melihat `collected_by`.

## Struktur file baru / berubah

```
app/Http/Controllers/AuthController.php          register, login, me, logout
app/Http/Controllers/CreatorMediaController.php  CRUD + upload (role creator)
app/Http/Controllers/MediaController.php         tinggal read-only (public)
app/Http/Controllers/UserController.php          + Gate::authorize (pemilik koleksi)
app/Http/Middleware/CheckRole.php                role:creator
app/Http/Requests/RegisterRequest.php, LoginRequest.php, StoreMediaRequest.php (+thumbnail)
app/Http/Resources/MediaResource.php (+thumbnail_url), UserResource.php (+role)
app/Models/User.php                              implements JWTSubject, konstanta role
app/Policies/UserPolicy.php
config/auth.php                                  guard `api` (driver jwt)
bootstrap/app.php                                alias `role`, error API selalu JSON
database/migrations/2026_12_10_*                 kolom users.role, media.thumbnail_path
database/seeders/CreatorSeeder.php
routes/api.php                                   public vs protected vs creator (route group)
postman-samples/                                 file contoh untuk request upload
FlipPlay-Modul5.postman_collection.json
```

## Pengujian Postman

1. `php artisan migrate:fresh --seed`, `php artisan storage:link`, `php artisan serve`.
2. Import `FlipPlay-Modul5.postman_collection.json`.
3. Jalankan folder berurutan **1 sampai 7**. Folder 4 dan 5 memakai upload file: di setiap request yang punya field `thumbnail`, klik **Select Files** lalu pilih file dari `postman-samples/` (nama file ada di kolom Description).
4. Ulangi `migrate:fresh --seed` sebelum menjalankan collection untuk kedua kalinya.
