# FlipPlay: Demo Modul 6

## Backend (folder flipplay-api dari Modul 5)
Salin `config/cors.php` ke `flipplay-api/config/`, buat database `flipplay`, lalu:

    composer install
    composer require php-open-source-saver/jwt-auth   # belum tercatat di composer.json
    cp .env.example .env      # sesuaikan DB; lewati jika .env sudah ada
    php artisan key:generate
    php artisan jwt:secret
    php artisan migrate:fresh --seed   # menghapus semua data lama
    php artisan storage:link
    php artisan config:clear
    php artisan serve

## Frontend
    cd flipplay-web
    python -m http.server 5500

Buka http://localhost:5500. URL API diatur terpusat di `config.js`.

## Akun demo (password: password)
- User: nafis@flipplay.test
- Creator: creator@flipplay.test

## Endpoint
| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | /api/auth/register | Tidak | - | Daftar (role user) |
| POST | /api/auth/login | Tidak | - | Login, mendapat token |
| GET | /api/auth/me | Ya | semua | Profil |
| POST | /api/auth/logout | Ya | semua | Logout |
| GET | /api/media, /api/media/{id} | Tidak | - | Katalog |
| GET | /api/users, /api/users/{id} | Ya | semua | Data user |
| GET, POST | /api/users/{id}/collection | Ya | pemilik | Lihat/tambah koleksi |
| DELETE | /api/users/{id}/collection/{media} | Ya | pemilik | Hapus dari koleksi |
| GET, POST | /api/creator/media | Ya | creator | Daftar/tambah konten |
| GET, PATCH, DELETE | /api/creator/media/{id} | Ya | creator | Detail/ubah/hapus |

Postman Collection: `flipplay-api/FlipPlay-Modul5.postman_collection.json`.
