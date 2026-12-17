<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('siswa');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$sesi = ambil_sesi_absen($pdo, id_post('sesi_id')); // sekaligus memastikan siswa anggota kelasnya
if (!$sesi) {
    http_response_code(404);
    exit('Sesi absensi tidak ditemukan atau Anda tidak memiliki akses.');
}
$kembali = 'kelas_detail.php?id=' . (int) $sesi['kelas_id'] . '&tab=absensi';

if (status_sesi_absen($sesi) !== 'buka') {
    set_flash('danger', 'Absensi ini sedang tidak dibuka.');
    redirect($kembali);
}

$s = $pdo->prepare('SELECT 1 FROM absensi WHERE sesi_id = ? AND siswa_id = ?');
$s->execute(array($sesi['id'], user_id()));
if ($s->fetchColumn()) {
    set_flash('warning', 'Anda sudah mengisi absensi ini. Hubungi guru jika perlu mengubahnya.');
    redirect($kembali);
}

$status = post('status');
if (!in_array($status, array('hadir', 'izin', 'sakit'), true)) {
    set_flash('danger', 'Pilih status kehadiran: Hadir, Izin, atau Sakit.');
    redirect($kembali);
}
$ket = post('keterangan');
if (panjang_teks($ket) > 255) {
    set_flash('danger', 'Keterangan maksimal 255 karakter.');
    redirect($kembali);
}
if ($status !== 'hadir' && $ket === '') {
    set_flash('danger', 'Isi keterangan singkat untuk izin atau sakit.');
    redirect($kembali);
}
if ($status === 'hadir' && $sesi['kode_absen'] && !hash_equals(strtoupper($sesi['kode_absen']), strtoupper(post('kode')))) {
    set_flash('danger', 'Kode absen salah. Tanyakan kode yang benar kepada guru.');
    redirect($kembali);
}

try {
    $pdo->prepare('INSERT INTO absensi (sesi_id, siswa_id, status, keterangan, diisi_oleh) VALUES (?, ?, ?, ?, ?)')
        ->execute(array($sesi['id'], user_id(), $status, $ket === '' ? null : $ket, 'siswa'));
    set_flash('success', 'Absensi tersimpan: ' . label_status_absen($status) . '.');
} catch (PDOException $exception) {
    set_flash('warning', 'Anda sudah mengisi absensi ini.'); // klik ganda
}
redirect($kembali);
