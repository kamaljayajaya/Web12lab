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
