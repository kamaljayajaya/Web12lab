<?php
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (Auth::validCsrf($_POST['csrf'] ?? '')
        && Auth::login($db, trim($_POST['username'] ?? ''), $_POST['password'] ?? '')) {
        header('Location: ' . BASE_URL . '/artikel/api-demo');
        exit;
    }
    $error = 'Email atau password salah';
}
?>
<h2>Login</h2>
<p><?= $error ?></p>
<form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <label>Email</label><input type="text" name="username" required>
    <label>Password</label><input type="password" name="password" required>
    <button type="submit">Masuk</button>
</form>