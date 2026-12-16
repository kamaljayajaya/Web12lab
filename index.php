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
