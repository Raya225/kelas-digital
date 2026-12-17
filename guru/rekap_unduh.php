<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$kelas = wajib_kelas($pdo, id_get('kelas_id'));
$rekap = hitung_rekap($pdo, (int) $kelas['id']);
$bobot = $rekap['bobot'];

/** Cegah "formula injection" saat CSV dibuka di Excel: sel teks yang diawali = + - @ diberi tanda petik. */
function sel_aman($teks)
{
    $teks = (string) $teks;
    if ($teks !== '' && strpos('=+-@', $teks[0]) !== false) {
        return "'" . $teks;
    }
    return $teks;
}

$nama = preg_replace('/[^A-Za-z0-9]+/', '_', $kelas['nama']);
$nama = trim($nama, '_') ?: 'kelas';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="rekap_nilai_' . $nama . '_' . date('Ymd') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8

$kepala = array('No', 'Nama', 'Email');
foreach ($rekap['tugas'] as $t) {
    $kepala[] = sel_aman('Tugas: ' . $t['judul']);
}
$kepala[] = 'Rata-rata Tugas';
foreach ($rekap['soal'] as $so) {
    $kepala[] = sel_aman('Game: ' . $so['judul']);
}
$kepala = array_merge($kepala, array('Rata-rata Game', 'Percobaan Game', 'Hadir', 'Izin', 'Sakit', 'Alpha', '% Kehadiran', 'Nilai Akhir', 'Keterangan (KKM ' . $bobot['kkm'] . ')'));
fputcsv($out, $kepala, ';');

foreach ($rekap['baris'] as $i => $r) {
    $baris = array($i + 1, sel_aman($r['nama']), sel_aman($r['email']));
    foreach ($rekap['tugas'] as $t) {
        $c = $r['tugas'][(int) $t['id']];
        $baris[] = ($c['nilai'] === null) ? ($c['ket'] === 'menunggu' ? 'menunggu nilai' : 'belum') : angka($c['nilai'], 2);
    }
    $baris[] = angka($r['rata_tugas'], 2);
    foreach ($rekap['soal'] as $so) {
        $c = $r['soal'][(int) $so['id']];
        $baris[] = ($c['nilai'] === null) ? 'belum' : angka($c['nilai'], 2);
    }
    $baris[] = angka($r['rata_game'], 2);
    $baris[] = $r['percobaan'];
    $baris[] = $r['absen']['hadir'];
    $baris[] = $r['absen']['izin'];
    $baris[] = $r['absen']['sakit'];
    $baris[] = $r['absen']['alpha'];
    $baris[] = ($r['persen_hadir'] === null) ? '-' : angka($r['persen_hadir'], 1);
    $baris[] = angka($r['akhir'], 2);
    $baris[] = ($r['akhir'] === null) ? 'Belum ada data' : ($r['tuntas'] ? 'Tuntas' : 'Belum tuntas');
    // Excel berbahasa Indonesia memakai koma sebagai pemisah desimal
    foreach ($baris as $k => $v) {
        if (is_string($v) && preg_match('/^\d+\.\d+$/', $v)) {
            $baris[$k] = str_replace('.', ',', $v);
        }
    }
    fputcsv($out, $baris, ';');
}
fclose($out);
exit;
