<?php
/** Pengaturan session dasar yang dipakai oleh halaman aplikasi. */

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');

    $menggunakanHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $menggunakanHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ));

    session_start();
}

/** Arahkan pengguna yang belum login ke halaman login. */
function wajib_login($urlLogin = '../auth/login.php')
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . $urlLogin);
        exit;
    }
}

/** Pastikan pengguna sudah login dan memiliki peran yang diminta. */
function wajib_role($peran, $urlLogin = '../auth/login.php')
{
    wajib_login($urlLogin);

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $peran) {
        http_response_code(403);
        exit('Maaf, halaman ini hanya dapat diakses oleh pengguna dengan peran yang sesuai.');
    }
}
