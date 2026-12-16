<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lab10Web - Praktikum 12</title>
<style>
body{font-family:Arial,sans-serif;max-width:760px;margin:20px auto;padding:0 16px}
nav{background:#1f4e79;padding:10px}nav a{color:#fff;margin-right:14px}
label{display:block;margin-top:10px}input,textarea{width:100%;padding:8px;box-sizing:border-box}
button{margin-top:10px;padding:7px 14px}article{border-bottom:1px solid #ccc;padding:8px 0}
</style>
</head>
<body>
<nav>
<a href="<?= BASE_URL ?>/">Home</a>
<a href="<?= BASE_URL ?>/artikel/index">Artikel</a>
<a href="<?= BASE_URL ?>/artikel/api-demo">API Demo</a>
<?php if (Auth::check()): ?>
<a href="<?= BASE_URL ?>/auth/logout">Logout (<?= htmlspecialchars($_SESSION['user']['username']) ?>)</a>
<?php else: ?>
<a href="<?= BASE_URL ?>/auth/login">Login</a>
<?php endif; ?>
</nav>
<main><?= $content ?></main>
</body>
</html>
