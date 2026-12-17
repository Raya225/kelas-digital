<?php
/**
 * Muat koneksi database dan semua helper.
 * Cukup tulis di awal setiap halaman:  require_once __DIR__ . '/../includes/init.php';
 */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/fungsi_kelas.php';
require_once __DIR__ . '/fungsi_link.php';
require_once __DIR__ . '/fungsi_upload.php';
require_once __DIR__ . '/lampiran.php';
require_once __DIR__ . '/forum.php';
require_once __DIR__ . '/fungsi_fitur.php';

// Samakan zona waktu MySQL dengan PHP (WIB) supaya tenggat tidak meleset di hosting.
try {
    $pdo->exec("SET time_zone = '+07:00'");
} catch (Throwable $exception) {
    // Abaikan: tidak semua hosting mengizinkan perintah ini.
}
