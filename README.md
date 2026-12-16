# Lab10Web - Praktikum 12: Integrasi API dan Web Dinamis

Nama: Kamal Jaya | NIM: 312510074 | Kelas: 1251A
Teknik Informatika, Universitas Pelita Bangsa

## Cara Menjalankan
1. Salin folder `Lab10Web` ke `htdocs`.
2. Jalankan Apache dan MySQL di XAMPP.
3. Impor `database.sql` lewat phpMyAdmin.
4. Sesuaikan `config.php`, lalu buka http://localhost/Lab10Web/

Akun uji: `admin` / `admin123` dan `user` / `user123` (hanya untuk latihan).

## Endpoint: `/Lab10Web/api/artikel.php`
| Method | URL | Autentikasi | Body | Sukses |
|---|---|---|---|---|
| GET | artikel.php | Tidak | - | 200 |
| POST | artikel.php | Login + CSRF | {"judul","isi"} | 201 |
| PUT | artikel.php?id=1 | Login + CSRF | {"judul","isi"} | 200 |
| PATCH | artikel.php?id=1 | Login + CSRF | {"judul"} dan/atau {"isi"} | 200 |
| DELETE | artikel.php?id=1 | Admin + CSRF | - | 200 |

Token CSRF dikirim lewat header `X-CSRF-Token`.

Contoh response GET:
```json
{"success":true,"data":[{"id":1,"judul":"Belajar API","isi":"..."}]}
```
Contoh response gagal:
```json
{"success":false,"message":"Silakan login terlebih dahulu"}
```
Status gagal: 400 input tidak valid, 401 belum login, 403 CSRF/role, 404 tidak ditemukan, 405 method salah, 500 error server.
