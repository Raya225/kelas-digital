<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
$kelas = wajib_kelas($pdo, id_post());

hapus_kelas_lengkap($pdo, (int) $kelas['id']);
set_flash('success', 'Kelas "' . $kelas['nama'] . '" berhasil dihapus.');
redirect('dashboard.php');
