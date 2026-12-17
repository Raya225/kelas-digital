<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$pid = id_post('pengumpulan_id');
$s = $pdo->prepare('SELECT p.*, t.kelas_id FROM pengumpulan_tugas p JOIN tugas t ON t.id = p.tugas_id WHERE p.id = ?');
$s->execute(array($pid));
$pengumpulan = $s->fetch();
if (!$pengumpulan) {
    http_response_code(404);
    exit('Pengumpulan tidak ditemukan.');
}
wajib_kelas($pdo, (int) $pengumpulan['kelas_id']); // pastikan ini kelas milik guru yang login

$kembali = 'tugas_detail.php?id=' . (int) $pengumpulan['tugas_id'] . '#siswa-' . (int) $pengumpulan['siswa_id'];
$nilaiMentah = post('nilai');

if ($nilaiMentah === '' || !is_numeric($nilaiMentah) || (float) $nilaiMentah < 0 || (float) $nilaiMentah > 100) {
    set_flash('danger', 'Nilai harus berupa angka 0–100.');
    redirect($kembali);
}
$umpan = post('umpan_balik');
if (panjang_teks($umpan) > 2000) {
    set_flash('danger', 'Umpan balik maksimal 2000 karakter.');
    redirect($kembali);
}

$pdo->prepare('UPDATE pengumpulan_tugas SET nilai = ?, umpan_balik = ?, dinilai_oleh = ?, dinilai_pada = NOW() WHERE id = ?')
    ->execute(array(round((float) $nilaiMentah, 2), $umpan === '' ? null : $umpan, user_id(), $pid));

set_flash('success', 'Nilai tersimpan.');
redirect($kembali);
