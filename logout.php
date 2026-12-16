<?php
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/auth/login');
exit;
