<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

if (!is_post()) {
    redirect('dashboard.php');
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$s = $pdo->prepare('SELECT * FROM absensi_sesi WHERE id = ?');
$s->execute(array(id_post('sesi_id')));
$sesi = $s->fetch();
if (!$sesi) {
    http_response_code(404);
    exit('Sesi absensi tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $sesi['kelas_id']);

$s = $pdo->prepare('SELECT siswa_id FROM kelas_anggota WHERE kelas_id = ?');
$s->execute(array($kelas['id']));
$anggota = array();
foreach ($s->fetchAll() as $r) {
    $anggota[(int) $r['siswa_id']] = true;
}

$statusKiriman = (isset($_POST['status']) && is_array($_POST['status'])) ? $_POST['status'] : array();
$ketKiriman = (isset($_POST['ket']) && is_array($_POST['ket'])) ? $_POST['ket'] : array();
$boleh = array('hadir', 'izin', 'sakit', 'alpha');

$simpan = $pdo->prepare(
    'INSERT INTO absensi (sesi_id, siswa_id, status, keterangan, diisi_oleh) VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan), diisi_oleh = VALUES(diisi_oleh), waktu = CURRENT_TIMESTAMP'
);
$hapus = $pdo->prepare('DELETE FROM absensi WHERE sesi_id = ? AND siswa_id = ?');

$pdo->beginTransaction();
try {
    foreach ($statusKiriman as $sidMentah => $st) {
        $sid = (int) $sidMentah;
        if (!isset($anggota[$sid]) || !is_string($st)) {
            continue; // abaikan siswa yang bukan anggota kelas ini
        }
        if ($st === '') {
            $hapus->execute(array($sesi['id'], $sid));
            continue;
        }
        if (!in_array($st, $boleh, true)) {
            continue;
        }
        $ket = (isset($ketKiriman[$sidMentah]) && is_string($ketKiriman[$sidMentah])) ? trim($ketKiriman[$sidMentah]) : '';
        if (panjang_teks($ket) > 255) {
            $ket = pangkas($ket, 255);
        }
        $simpan->execute(array($sesi['id'], $sid, $st, $ket === '' ? null : $ket, 'guru'));
    }
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}

set_flash('success', 'Data kehadiran tersimpan.');
redirect('absen_detail.php?id=' . (int) $sesi['id']);
