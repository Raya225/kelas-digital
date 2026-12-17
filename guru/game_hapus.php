<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$soal = ambil_soal_game($pdo, id_post());
if (!$soal) {
    http_response_code(404);
    exit('Soal tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $soal['kelas_id']);

$pdo->prepare('DELETE FROM soal_game WHERE id = ?')->execute(array($soal['id']));
set_flash('success', 'Soal game dihapus beserta skor siswanya.');
redirect('kelas_detail.php?id=' . (int) $kelas['id'] . '&tab=game');
