<?php
$id = (int)($_GET['id'] ?? 0);
$a = $db->getArticle($id);
if (!$a) {
    echo '<p>Artikel tidak ditemukan.</p>';
    return;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::validCsrf($_POST['csrf'] ?? '')) {
    $judul = trim($_POST['judul'] ?? '');
    $isi = trim($_POST['isi'] ?? '');
    if ($judul !== '' && $isi !== '') {
        $db->updateArticle($id, $judul, $isi);
        header('Location: ' . BASE_URL . '/artikel/index');
        exit;
    }
}
echo '<h2>Ubah Artikel</h2>';
Form::artikel($a['judul'], $a['isi']);
