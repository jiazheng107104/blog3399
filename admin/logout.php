<?php
require __DIR__ . '/_common.php';
// 通过 GET + csrf token 校验，防 CSRF 强制登出
if (!isset($_GET['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', (string)$_GET['csrf'])) {
    redirect('admin/index.php');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
redirect('admin/login.php');
