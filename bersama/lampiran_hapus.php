<?php
require_once __DIR__ . '/../includes/init.php';
wajib_login();

if (!is_post()) {
    redirect(url_dashboard('../'));
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$kembali = '../' . kembali_aman(post('kembali'), user_role() . '/dashboard.php');

// Nilai tombol berbentuk "file:12" atau "link:5".
if (!preg_match('/^(file|link):(\d+)$/', post('hapus'), $m)) {
    set_flash('danger', 'Permintaan tidak valid.');
    redirect($kembali);
}
$jenis = $m[1];
$id = (int) $m[2];
$tabel = $jenis === 'file' ? 'lampiran_file' : 'lampiran_link';

$s = $pdo->prepare("SELECT * FROM $tabel WHERE id = ?");
$s->execute(array($id));
$lampiran = $s->fetch();
if (!$lampiran) {
    set_flash('danger', 'Lampiran tidak ditemukan.');
    redirect($kembali);
}

$kelasId = kelas_id_dari_induk($pdo, $lampiran['tipe_induk'], (int) $lampiran['id_induk']);
$kelas = $kelasId ? kelas_boleh_diakses($pdo, $kelasId) : null;
$pemilik = ((int) $lampiran['user_id'] === user_id());
$guruKelas = ($kelas && user_role() === 'guru');

if (!$kelas || (!$pemilik && !$guruKelas)) {
    http_response_code(403);
    exit('Anda tidak boleh menghapus lampiran ini.');
}

// Siswa tidak boleh mengubah pengumpulan yang sudah dinilai.
if ($lampiran['tipe_induk'] === 'pengumpulan' && user_role() === 'siswa') {
    $s = $pdo->prepare('SELECT nilai FROM pengumpulan_tugas WHERE id = ?');
    $s->execute(array($lampiran['id_induk']));
    if ($s->fetchColumn() !== null) {
        set_flash('danger', 'Pengumpulan sudah dinilai, lampiran tidak bisa dihapus.');
        redirect($kembali);
    }
}

$pdo->prepare("DELETE FROM $tabel WHERE id = ?")->execute(array($id));
if ($jenis === 'file') {
    hapus_berkas_fisik(array($lampiran['lokasi_rel']));
}
set_flash('success', 'Lampiran dihapus.');
redirect($kembali);
