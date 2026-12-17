<?php
/** Mengunduh/menampilkan file lampiran setelah memeriksa hak akses (folder uploads/ tidak bisa dibuka langsung). */
require_once __DIR__ . '/../includes/init.php';
wajib_login();

$s = $pdo->prepare('SELECT * FROM lampiran_file WHERE id = ?');
$s->execute(array(id_get()));
$f = $s->fetch();

if (!$f || !bisa_lihat_induk($pdo, $f['tipe_induk'], (int) $f['id_induk'])) {
    http_response_code(404);
    exit('File tidak ditemukan atau Anda tidak memiliki akses.');
}

$root = realpath(__DIR__ . '/../uploads');
$path = realpath(__DIR__ . '/../' . $f['lokasi_rel']);
if (!$root || !$path || strpos($path, $root . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404);
    exit('File tidak ada di server.');
}

// PDF dan gambar boleh dibuka langsung di browser; tipe lain selalu diunduh.
$ext = strtolower(pathinfo($f['nama_simpan'], PATHINFO_EXTENSION));
$tampilLangsung = array('pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png');
$inline = isset($tampilLangsung[$ext]);
$mime = $inline ? $tampilLangsung[$ext] : 'application/octet-stream';

$namaUnduh = preg_replace('/[^\x20-\x7E]/', '_', $f['nama_asli']);
$namaUnduh = str_replace(array('"', '\\'), '_', $namaUnduh);

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $namaUnduh . '"; filename*=UTF-8\'\'' . rawurlencode($f['nama_asli']));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: private, max-age=0');
while (ob_get_level()) {
    ob_end_clean();
}
readfile($path);
exit;
