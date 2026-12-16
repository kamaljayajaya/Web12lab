<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::validCsrf($_POST['csrf'] ?? '')) {
    $judul = trim($_POST['judul'] ?? '');
    $isi = trim($_POST['isi'] ?? '');
    if ($judul !== '' && $isi !== '') {
        $db->insertArticle($judul, $isi);
        header('Location: ' . BASE_URL . '/artikel/index');
        exit;
    }
}
echo '<h2>Tambah Artikel</h2>';
Form::artikel();
