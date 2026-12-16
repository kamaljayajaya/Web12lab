# Lab10Web - Praktikum 12: Integrasi API dan Web Dinamis
LAPORAN PRAKTIKUM 12
PEMROGRAMAN WEB
INTEGRASI API DAN WEB DINAMIS

Nama: kamal jaya
Nim:312510074
Kelas:I251A


1. Tujuan
Membangun REST API pada project Lab10Web, menghasilkan respons JSON dengan status HTTP yang sesuai, mengakses dan mengirim data memakai Fetch API tanpa reload, serta menerapkan validasi dan autentikasi.
2. Dasar Teori
API adalah antarmuka komunikasi antarperangkat lunak. REST API merancang API berbasis resource dan HTTP. Endpoint adalah alamat resource penerima request. JSON adalah format pertukaran data berbentuk teks. Fetch API mengirim request HTTP secara asynchronous dari JavaScript.
3. Struktur Project
Lab10Web/
  api/artikel.php  (baru)
  assets/js/artikel-api.js  (baru)
  class/  Database.php, Auth.php, Form.php
  module/  artikel/, auth/, dashboard/
  template/layout.php
  config.php, index.php, .htaccess, database.sql, README.md
4. Langkah Pengerjaan
Langkah 1 - Menyiapkan project
Cadangkan folder Lab10Web lama. Salin folder Lab10Web ke C:\xampp\htdocs, lalu jalankan Apache dan MySQL.










Gambar 1. Apache dan MySQL berjalan
<img width="537" height="340" alt="image" src="https://github.com/user-attachments/assets/17bf13b1-4ea8-4d8e-8d63-68be34dc56d0" />

Langkah 2 - Menyiapkan database
Buka http://localhost/phpmyadmin, pilih Import, pilih database.sql, klik Go. Sesuaikan config.php bila user, password, atau nama database berbeda.
database.sql
CREATE DATABASE IF NOT EXISTS latihan_oop CHARACTER SET utf8mb4;
USE latihan_oop;
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user'
);
CREATE TABLE IF NOT EXISTS artikel (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  isi TEXT NOT NULL
);
INSERT IGNORE INTO users (username,password,role) VALUES
('admin','$2y$10$T4qBLllC/tIwke6F8KvBY.41KfvdUr8cAy1yZOBvxZ91xtuBbaC7y','admin'),
('user','$2y$10$o6GohCM92VPIMoUJ40O2VexSjBq5ABuFeVHJvK1g5ivZqC/TAEBuS','user');
INSERT INTO artikel (judul,isi) VALUES ('Belajar API','REST API mengirim data dalam format JSON.');
config.php
<?php
// Sesuaikan dengan server lokal Anda (default XAMPP)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'latihan_oop');
define('BASE_URL', '/Lab10Web'); // samakan dengan nama folder di htdocs

 
Gambar 2. Tabel users dan artikel
<img width="940" height="441" alt="image" src="https://github.com/user-attachments/assets/8ae6e12f-2111-4e04-8e82-31062315acdc" />

Langkah 3 - Melengkapi class Database
Properti koneksi tetap private. Endpoint memakai method publik dengan prepared statement.
class/Database.php
<?php
class Database
{
    private mysqli $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $this->conn->set_charset('utf8mb4');
    }

    private function run(string $sql, string $types = '', array $params = []): mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    public function getAllArticles(): array
    {
        return $this->run('SELECT id, judul, isi FROM artikel ORDER BY id DESC')
            ->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getArticle(int $id): ?array
    {
        return $this->run('SELECT id, judul, isi FROM artikel WHERE id = ?', 'i', [$id])
            ->get_result()->fetch_assoc();
    }

    public function insertArticle(string $judul, string $isi): int
    {
        return $this->run('INSERT INTO artikel (judul, isi) VALUES (?, ?)', 'ss', [$judul, $isi])->insert_id;
    }

    public function updateArticle(int $id, string $judul, string $isi): void
    {
        $this->run('UPDATE artikel SET judul = ?, isi = ? WHERE id = ?', 'ssi', [$judul, $isi, $id]);
    }

    public function deleteArticle(int $id): int
    {
        return $this->run('DELETE FROM artikel WHERE id = ?', 'i', [$id])->affected_rows;
    }

    public function findUser(string $username): ?array
    {
        return $this->run('SELECT * FROM users WHERE username = ?', 's', [$username])
            ->get_result()->fetch_assoc();
    }
}
Langkah 4 - Autentikasi, CSRF, dan routing
Auth menangani session, role, dan token CSRF. Route api-demo didaftarkan pada whitelist index.php.
class/Auth.php
<?php
class Auth
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function login(Database $db, string $username, string $password): bool
    {
        $user = $db->findUser($username);
        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']];
        return true;
    }

    public static function check(): bool { return isset($_SESSION['user']); }

    public static function isAdmin(): bool { return ($_SESSION['user']['role'] ?? '') === 'admin'; }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function validCsrf(string $token): bool
    {
        return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
index.php
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/class/Database.php';
require_once __DIR__ . '/class/Auth.php';
require_once __DIR__ . '/class/Form.php';

Auth::start();
$page = trim($_GET['page'] ?? 'dashboard/index', '/');

// Whitelist route
$routes = [
    'dashboard/index', 'auth/login', 'auth/logout',
    'artikel/index', 'artikel/tambah', 'artikel/ubah', 'artikel/hapus',
    'artikel/api-demo',
];
if (!in_array($page, $routes, true)) {
    http_response_code(404);
    exit('404 - Halaman tidak ditemukan');
}
if (!in_array($page, ['dashboard/index', 'auth/login', 'artikel/api-demo'], true)) {
    Auth::requireLogin();
}

try {
    $db = new Database();
    ob_start();
    require __DIR__ . "/module/$page.php";
    $content = ob_get_clean();
} catch (Throwable $ex) {
    ob_end_clean();
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Terjadi kesalahan pada server');
}
require __DIR__ . '/template/layout.php';

 
Gambar 3. Halaman login berhasil diakses
<img width="940" height="299" alt="image" src="https://github.com/user-attachments/assets/d96a7adc-7e8c-4cb1-8074-50e5ce71c086" />

Langkah 5 - Membuat endpoint API
Endpoint mendukung GET, POST, PUT, PATCH, dan DELETE serta selalu mengirim JSON.
api/artikel.php
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../class/Database.php';
require_once __DIR__ . '/../class/Auth.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

function kirim(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function gagal(int $status, string $pesan): never
{
    kirim($status, ['success' => false, 'message' => $pesan]);
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, PATCH, DELETE');
    gagal(405, 'Method tidak diizinkan');
}

try {
    // Operasi tulis: wajib login, CSRF, dan (untuk DELETE) role admin
    if ($method !== 'GET') {
        Auth::start();
        if (!Auth::check()) gagal(401, 'Silakan login terlebih dahulu');
        if (!Auth::validCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) gagal(403, 'Token CSRF tidak valid');
        if ($method === 'DELETE' && !Auth::isAdmin()) gagal(403, 'Hanya admin yang boleh menghapus');
    }

    $db = new Database();

    if ($method === 'GET') {
        kirim(200, ['success' => true, 'data' => $db->getAllArticles()]);
    }

    $id = 0;
    $lama = null;
    if ($method !== 'POST') {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) gagal(400, 'ID tidak valid');
        $lama = $db->getArticle($id);
        if (!$lama) gagal(404, 'Artikel tidak ditemukan');
    }

    if ($method === 'DELETE') {
        $db->deleteArticle($id);
        kirim(200, ['success' => true, 'message' => 'Artikel berhasil dihapus']);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) gagal(400, 'Body harus berupa JSON');
    if ($method === 'PATCH') $input += $lama;   // field yang tidak dikirim tetap

    $judul = is_string($input['judul'] ?? null) ? trim($input['judul']) : '';
    $isi = is_string($input['isi'] ?? null) ? trim($input['isi']) : '';
    if ($judul === '' || $isi === '') gagal(400, 'Judul dan isi wajib diisi');
    if (mb_strlen($judul) > 200) gagal(400, 'Judul maksimal 200 karakter');

    if ($method === 'POST') {
        $baru = $db->insertArticle($judul, $isi);
        kirim(201, ['success' => true, 'message' => 'Artikel berhasil ditambahkan', 'id' => $baru]);
    }
    $db->updateArticle($id, $judul, $isi);
    kirim(200, ['success' => true, 'message' => 'Artikel berhasil diperbarui']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    gagal(500, 'Terjadi kesalahan pada server');
}

 
Gambar 4. Respons JSON endpoint GET

Langkah 6 - Membuat halaman demo
Halaman ini memuat form dan wadah daftar artikel.
module/artikel/api-demo.php
<h2>Daftar Artikel dari API</h2>
<?php if (Auth::check()): ?>
<form id="form-artikel">
    <input type="hidden" id="artikel-id">
    <label>Judul</label><input type="text" id="judul" maxlength="200" required>
    <label>Isi</label><textarea id="isi" required></textarea>
    <button type="submit">Simpan Artikel</button>
    <button type="reset">Batal</button>
</form>
<?php else: ?>
<p>Login untuk menambah data.</p>
<?php endif; ?>
<p id="pesan-api" aria-live="polite"></p>
<div id="daftar-artikel" aria-live="polite"
     data-api="<?= BASE_URL ?>/api/artikel.php"
     data-csrf="<?= Auth::check() ? Auth::csrf() : '' ?>"
     data-login="<?= Auth::check() ? '1' : '' ?>"
     data-admin="<?= Auth::isAdmin() ? '1' : '' ?>">Data akan dimuat...</div>
<script src="<?= BASE_URL ?>/assets/js/artikel-api.js" defer></script>
Langkah 7 - Membuat JavaScript Fetch
Script menangani loading, empty state, error state, serta tambah, ubah, dan hapus tanpa reload.
assets/js/artikel-api.js
const container = document.getElementById('daftar-artikel');
const form = document.getElementById('form-artikel');
const pesan = document.getElementById('pesan-api');
const { api, csrf, login, admin } = container.dataset;

async function request(url, method = 'GET', payload) {
  const options = { method, headers: {} };
  if (method !== 'GET') options.headers['X-CSRF-Token'] = csrf;
  if (payload) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(payload);
  }
  const response = await fetch(url, options);
  const result = await response.json();
  if (!response.ok || !result.success) {
    throw new Error(result.message || `HTTP ${response.status}`);
  }
  return result;
}

function tombol(teks, aksi) {
  const b = document.createElement('button');
  b.textContent = teks;
  b.addEventListener('click', aksi);
  return b;
}

async function loadArtikel() {
  container.textContent = 'Memuat data...';           // loading state
  try {
    const { data } = await request(api);
    container.replaceChildren();
    data.forEach((artikel) => {
      const item = document.createElement('article');
      const judul = document.createElement('h3');
      const isi = document.createElement('p');
      judul.textContent = artikel.judul;              // textContent: aman dari XSS
      isi.textContent = artikel.isi;
      item.append(judul, isi);
      if (login) item.append(tombol('Ubah', () => {
        document.getElementById('artikel-id').value = artikel.id;
        document.getElementById('judul').value = artikel.judul;
        document.getElementById('isi').value = artikel.isi;
        window.scrollTo(0, 0);
      }));
      if (admin) item.append(' ', tombol('Hapus', async () => {
        if (!confirm('Hapus artikel ini?')) return;
        try {
          pesan.textContent = (await request(`${api}?id=${artikel.id}`, 'DELETE')).message;
          await loadArtikel();
        } catch (error) {
          pesan.textContent = 'Gagal: ' + error.message;
        }
      }));
      container.appendChild(item);
    });
    if (data.length === 0) container.textContent = 'Belum ada artikel.';  // empty state
  } catch (error) {
    container.textContent = 'Gagal memuat data: ' + error.message;        // error state
    console.error(error);
  }
}

if (form) {
  form.addEventListener('reset', () => { document.getElementById('artikel-id').value = ''; });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const id = document.getElementById('artikel-id').value;
    const payload = {
      judul: document.getElementById('judul').value.trim(),
      isi: document.getElementById('isi').value.trim()
    };
    pesan.textContent = 'Mengirim data...';
    try {
      const result = await request(id ? `${api}?id=${id}` : api, id ? 'PUT' : 'POST', payload);
      pesan.textContent = result.message;
      form.reset();
      await loadArtikel();
    } catch (error) {
      pesan.textContent = 'Gagal: ' + error.message;
    }
  });
}

loadArtikel();

 
Gambar 5. Data artikel tampil melalui Fetch
<img width="940" height="659" alt="image" src="https://github.com/user-attachments/assets/9be6e23d-584e-443a-853b-531329a0068f" />





Langkah 8 - Pengujian
Buka DevTools (F12), tab Network, centang Preserve log. Lakukan setiap skenario di bawah dan ambil screenshot.
 
Gambar 6. POST valid setelah login (201)
<img width="940" height="454" alt="image" src="https://github.com/user-attachments/assets/ba591e84-b0d1-41e0-8bcd-27682f4c759c" />

 
Gambar 7. Data tersimpan di database
<img width="940" height="453" alt="image" src="https://github.com/user-attachments/assets/a4ac1a59-b2c0-48da-8e33-3519186a66a9" />

 Gambar 8. Validasi input ditolak (400)
 <img width="940" height="426" alt="image" src="https://github.com/user-attachments/assets/1c56f0be-988e-4d33-870c-3f9018ca4e9d" />

 
Gambar 9. POST tanpa login (401)
<img width="940" height="402" alt="image" src="https://github.com/user-attachments/assets/058dec6c-bea4-44bb-90d6-6918dba80bb7" />

 
Gambar 10. Method tidak didukung (405)
<img width="940" height="450" alt="image" src="https://github.com/user-attachments/assets/dec97db7-6e0b-4e6d-bc12-7c8e045e15bd" />


 
Gambar 11. Ubah data dengan PUT (200)
<img width="940" height="433" alt="image" src="https://github.com/user-attachments/assets/1bf26f50-5ff7-4c17-988e-9d4d77f93987" />

 
Gambar 12. Hapus data dengan DELETE (200)
<img width="940" height="462" alt="image" src="https://github.com/user-attachments/assets/d3e5ca63-2054-4251-962e-160e110516fa" />

 
Gambar 13. Empty state (array kosong)
<img width="940" height="416" alt="image" src="https://github.com/user-attachments/assets/680de847-cf41-4de7-afee-f779fefdcd2c" />

 
Gambar 14. Database tidak tersedia (500)
<img width="758" height="224" alt="image" src="https://github.com/user-attachments/assets/b5850ae0-d919-4710-8b12-4231550a408f" />

 
Gambar 15. Fetch gagal jaringan
<img width="940" height="432" alt="image" src="https://github.com/user-attachments/assets/f6778e88-be95-4051-b5a5-204409ade969" />

 
Gambar 16. Karakter HTML tampil sebagai teks
<img width="940" height="455" alt="image" src="https://github.com/user-attachments/assets/710653dd-20b8-4f1d-ad46-106c1ce3f6cb" />






 
Gambar 17. CRUD Praktikum 10-11 tetap berjalan
<img width="940" height="315" alt="image" src="https://github.com/user-attachments/assets/b06b6824-b972-45b6-8a0c-6a554bca2b46" />

5. Hasil Pengujian
Isi kolom Hasil sesuai pengujian di komputer Anda.
No	Skenario	Hasil
1	POST valid setelah login (201)	
2	Data tersimpan di database	
3	Validasi input ditolak (400)	
4	POST tanpa login (401)	
5	Method tidak didukung (405)	
6	Ubah data dengan PUT (200)	
7	Hapus data dengan DELETE (200)	
8	Empty state (array kosong)	
9	Database tidak tersedia (500)	
10	Fetch gagal jaringan	
11	Karakter HTML tampil sebagai teks	
12	CRUD Praktikum 10-11 tetap berjalan	
6. Dokumentasi Request dan Response
Method	Request	Sukses
GET	/api/artikel.php	200, success dan data
POST	Body {judul, isi}, header X-CSRF-Token	201, message dan id
PUT/PATCH	?id=1, body JSON, header X-CSRF-Token	200, message
DELETE	?id=1, header X-CSRF-Token, role admin	200, message
7. Jawaban Pertanyaan Pemahaman
1. Perbedaan API dan REST API?
API adalah antarmuka komunikasi antarperangkat lunak secara umum. REST API adalah API dengan gaya REST: berbasis resource, memakai method dan status HTTP, serta stateless.
2. Fungsi endpoint?
Alamat resource yang menerima request dari client dan mengembalikan response.
3. Perbedaan GET, POST, PUT/PATCH, DELETE?
GET membaca, POST membuat, PUT mengganti seluruh resource, PATCH mengubah sebagian, DELETE menghapus.
4. Mengapa API sering memakai JSON?
Ringan, mudah dibaca, dan didukung hampir semua bahasa pemrograman.
5. Perbedaan body JSON dan form-urlencoded?
JSON berupa teks terstruktur yang mendukung objek dan array, dibaca PHP lewat php://input. Form-urlencoded berupa pasangan key=value yang otomatis masuk ke $_POST.
6. Mengapa response.ok diperiksa?
Fetch tidak menganggap status 4xx atau 5xx sebagai error, sehingga harus diperiksa sendiri.
7. Fungsi JSON.stringify() dan response.json()?
JSON.stringify() mengubah objek JavaScript menjadi teks JSON. response.json() membaca body response menjadi objek.
8. Mengapa POST divalidasi di server?
Validasi di browser dapat dilewati, misalnya dengan Postman.
9. Mengapa session cookie perlu mempertimbangkan CSRF?
Browser mengirim cookie otomatis, sehingga situs lain dapat memicu request atas nama pengguna. Token CSRF mencegahnya.
10. Perbedaan 401, 403, 404, 500?
401 belum terautentikasi, 403 tidak diizinkan, 404 resource tidak ditemukan, 500 kesalahan server.
8. Kendala yang Mungkin dan Langkah Debugging
Kendala	Solusi
404 pada endpoint atau script	Samakan nama folder dengan BASE_URL
Unexpected token saat response.json()	Respons berupa HTML; periksa tab Response dan error PHP
Status 500	Periksa MySQL, config.php, dan log error Apache
Status 403	Muat ulang halaman agar token CSRF terbaru
URL seperti /auth/login 404	Aktifkan mod_rewrite dan AllowOverride All
9. Kesimpulan
Project Lab10Web telah dilengkapi REST API artikel dan antarmuka Fetch. Data dapat dibaca, ditambah, diubah, dan dihapus tanpa memuat ulang halaman, dengan status HTTP yang sesuai serta perlindungan login, role, CSRF, dan validasi input.
Repository GitHub: ........................................
