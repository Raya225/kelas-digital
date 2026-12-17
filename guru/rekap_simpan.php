<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$kelas = wajib_kelas($pdo, id_post('kelas_id'));
$kembali = 'rekap.php?kelas_id=' . (int) $kelas['id'];

$nilai = array();
foreach (array('bobot_tugas', 'bobot_game', 'bobot_absen', 'kkm') as $k) {
    $mentah = post($k);
    if ($mentah === '' || !ctype_digit($mentah) || (int) $mentah > 100) {
        set_flash('danger', 'Bobot dan KKM harus berupa bilangan bulat 0–100.');
        redirect($kembali);
    }
    $nilai[$k] = (int) $mentah;
}
if ($nilai['bobot_tugas'] + $nilai['bobot_game'] + $nilai['bobot_absen'] !== 100) {
    set_flash('danger', 'Total bobot tugas + game + kehadiran harus tepat 100.');
    redirect($kembali);
}

$pdo->prepare(
    'INSERT INTO rekap_bobot (kelas_id, bobot_tugas, bobot_game, bobot_absen, kkm) VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE bobot_tugas = VALUES(bobot_tugas), bobot_game = VALUES(bobot_game), bobot_absen = VALUES(bobot_absen), kkm = VALUES(kkm)'
)->execute(array($kelas['id'], $nilai['bobot_tugas'], $nilai['bobot_game'], $nilai['bobot_absen'], $nilai['kkm']));

set_flash('success', 'Bobot rekap tersimpan.');
redirect($kembali);
