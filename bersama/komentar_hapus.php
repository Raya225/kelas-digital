<?php
require_once __DIR__ . '/../includes/init.php';
wajib_login();

if (!is_post()) {
    redirect(url_dashboard('../'));
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$s = $pdo->prepare('SELECT c.*, p.kelas_id FROM komentar c JOIN postingan p ON p.id = c.postingan_id WHERE c.id = ?');
$s->execute(array(id_post()));
$komentar = $s->fetch();
if (!$komentar || !kelas_boleh_diakses($pdo, (int) $komentar['kelas_id'])) {
    http_response_code(403);
    exit('Anda tidak memiliki akses ke komentar ini.');
}
// Hanya pemilik komentar atau guru kelas (kelas_boleh_diakses sudah memastikan guru = pemilik kelas).
if ((int) $komentar['user_id'] !== user_id() && user_role() !== 'guru') {
    http_response_code(403);
    exit('Anda tidak boleh menghapus komentar ini.');
}

$lokasi = array();
$pdo->beginTransaction();
try {
    $lokasi = hapus_lampiran_untuk($pdo, 'komentar', array((int) $komentar['id']));
    $pdo->prepare('DELETE FROM komentar WHERE id = ?')->execute(array($komentar['id']));
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
hapus_berkas_fisik($lokasi);

set_flash('success', 'Komentar dihapus.');
redirect('../' . kembali_aman(post('kembali'), user_role() . '/dashboard.php'));
