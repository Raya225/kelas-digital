<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$s = $pdo->prepare('SELECT * FROM postingan WHERE id = ?');
$s->execute(array(id_post()));
$post = $s->fetch();
if (!$post) {
    http_response_code(404);
    exit('Postingan tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $post['kelas_id']);

hapus_postingan_lengkap($pdo, (int) $post['id']);
set_flash('success', 'Postingan dihapus.');
redirect('kelas_detail.php?id=' . (int) $kelas['id']);
