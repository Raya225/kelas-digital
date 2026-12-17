<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$s = $pdo->prepare('SELECT * FROM absensi_sesi WHERE id = ?');
$s->execute(array(id_post()));
$sesi = $s->fetch();
if (!$sesi) {
    http_response_code(404);
    exit('Sesi absensi tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $sesi['kelas_id']);

$pdo->prepare('DELETE FROM absensi_sesi WHERE id = ?')->execute(array($sesi['id']));
set_flash('success', 'Sesi absensi dihapus.');
redirect('kelas_detail.php?id=' . (int) $kelas['id'] . '&tab=absensi');
