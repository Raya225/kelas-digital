<?php
/** Helper umum untuk keamanan dan formulir. */
require_once __DIR__ . '/session.php';

/** Escape teks sebelum dimasukkan ke HTML agar tidak menjalankan kode. */
function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Buat atau ambil token CSRF untuk formulir yang mengubah data. */
function token_csrf()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Periksa token CSRF yang dikirim dari formulir. */
function csrf_valid($token)
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Hentikan proses jika formulir tidak membawa token CSRF yang benar. */
function wajib_csrf($token)
{
    if (!csrf_valid($token)) {
        http_response_code(419);
        exit('Formulir kedaluwarsa, tidak valid, atau ukuran file melebihi batas server. Kembali ke halaman sebelumnya, muat ulang, lalu coba lagi.');
    }
}

/* ------------------------------------------------------------------
 * Helper tambahan (Tahap 4+)
 * ------------------------------------------------------------------ */

date_default_timezone_set('Asia/Jakarta');

/** Pindahkan pengguna ke URL lain lalu hentikan skrip. */
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Simpan pesan sementara (flash) untuk ditampilkan di halaman berikutnya. */
function set_flash($tipe, $pesan)
{
    $_SESSION['flash'][] = array('tipe' => $tipe, 'pesan' => $pesan);
}

/** Ambil semua pesan flash lalu kosongkan. */
function ambil_flash()
{
    $flash = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);
    return $flash;
}

function user_id()
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}

function user_role()
{
    return isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
}

function user_nama()
{
    return isset($_SESSION['nama']) ? (string) $_SESSION['nama'] : '';
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Ambil nilai teks dari $_POST (sudah di-trim). */
function post($kunci, $bawaan = '')
{
    return (isset($_POST[$kunci]) && is_string($_POST[$kunci])) ? trim($_POST[$kunci]) : $bawaan;
}

/** Ambil ID angka positif dari $_GET; 0 jika tidak valid. */
function id_get($kunci = 'id')
{
    return (isset($_GET[$kunci]) && is_string($_GET[$kunci]) && ctype_digit($_GET[$kunci])) ? (int) $_GET[$kunci] : 0;
}

/** Ambil ID angka positif dari $_POST; 0 jika tidak valid. */
function id_post($kunci = 'id')
{
    return (isset($_POST[$kunci]) && is_string($_POST[$kunci]) && ctype_digit($_POST[$kunci])) ? (int) $_POST[$kunci] : 0;
}

/** Input hidden berisi token CSRF untuk dipasang di setiap formulir POST. */
function input_csrf()
{
    return '<input type="hidden" name="csrf_token" value="' . e(token_csrf()) . '">';
}

/** Escape lalu ubah baris baru menjadi <br>. */
function teks_html($teks)
{
    return nl2br(e($teks));
}

function panjang_teks($teks)
{
    return function_exists('mb_strlen') ? mb_strlen($teks, 'UTF-8') : strlen($teks);
}

function pangkas($teks, $maks)
{
    if (panjang_teks($teks) <= $maks) {
        return $teks;
    }
    return function_exists('mb_substr') ? mb_substr($teks, 0, $maks, 'UTF-8') . '…' : substr($teks, 0, $maks) . '...';
}

/** Format tanggal Indonesia, contoh: 2 Des 2026, 14:30 */
function tgl($waktu, $denganJam = true)
{
    if (empty($waktu)) {
        return '-';
    }
    $t = strtotime($waktu);
    if ($t === false) {
        return '-';
    }
    $bulan = array('', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
    $hasil = date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
    if ($denganJam) {
        $hasil .= ', ' . date('H:i', $t);
    }
    return $hasil;
}

/** True jika waktu pembanding (default: sekarang) sudah melewati tenggat. */
function lewat_tenggat($tenggat, $pembanding = null)
{
    if (empty($tenggat)) {
        return false;
    }
    $batas = strtotime($tenggat);
    if ($batas === false) {
        return false;
    }
    return ($pembanding === null ? time() : $pembanding) > $batas;
}

/** Alamat dashboard sesuai peran pengguna. */
function url_dashboard($base)
{
    if (user_role() === 'guru') {
        return $base . 'guru/dashboard.php';
    }
    if (user_role() === 'siswa') {
        return $base . 'siswa/dashboard.php';
    }
    return $base . 'index.php';
}

/**
 * Pastikan alamat "kembali" dari formulir aman (hanya halaman guru/ atau siswa/
 * di aplikasi ini), supaya tidak bisa dipakai untuk mengalihkan ke situs lain.
 * Hasilnya relatif terhadap root aplikasi.
 */
function kembali_aman($url, $bawaan = 'index.php')
{
    if (is_string($url) && preg_match('#^(guru|siswa)/[a-z_]+\.php(\?[A-Za-z0-9=&_]*)?(\#[A-Za-z0-9_-]+)?$#', $url)) {
        return $url;
    }
    return $bawaan;
}
