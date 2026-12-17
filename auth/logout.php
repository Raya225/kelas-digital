<?php
require_once __DIR__ . '/../includes/init.php';

// Logout memakai POST + token CSRF supaya tidak bisa dipicu dari link/gambar di situs lain.
if (is_post() && csrf_valid(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
    }
    session_destroy();
}
header('Location: login.php');
exit;
