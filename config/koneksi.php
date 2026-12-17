<?php
/**
 * Koneksi PDO ke MySQL/MariaDB.
 * Nilai bawaan cocok untuk XAMPP baru; ubah jika pengaturan lokal berbeda.
 */

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'kelas_digital';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ));
} catch (PDOException $exception) {
    // Detail teknis dicatat di log server, bukan ditampilkan kepada pengunjung.
    error_log('Koneksi database Kelas Digital gagal: ' . $exception->getMessage());
    throw new RuntimeException(
        'Koneksi database gagal. Periksa layanan MySQL dan pengaturan di config/koneksi.php.'
    );
}
