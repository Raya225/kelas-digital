<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$s = $pdo->prepare('SELECT * FROM tugas WHERE id = ?');
$s->execute(array(id_post()));
$tugas = $s->fetch();
if (!$tugas) {
    http_response_code(404);
    exit('Tugas tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $tugas['kelas_id']);

hapus_tugas_lengkap($pdo, (int) $tugas['id']);
set_flash('success', 'Tugas dihapus.');
redirect('kelas_detail.php?id=' . (int) $kelas['id'] . '&tab=tugas');
