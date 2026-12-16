<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::isAdmin() && Auth::validCsrf($_POST['csrf'] ?? '')) {
    $db->deleteArticle((int)($_POST['id'] ?? 0));
}
header('Location: ' . BASE_URL . '/artikel/index');
exit;
