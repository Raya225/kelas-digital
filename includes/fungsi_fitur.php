<?php
/** Helper fitur tambahan: game susun kode, absensi, dan rekap nilai. */

/* ---------------------------------------------------------------- Umum */

/** Angka rapi untuk tampilan: null jadi "-", selain itu maksimal $desimal angka di belakang koma. */
function angka($nilai, $desimal = 1)
{
    if ($nilai === null || $nilai === '') {
        return '-';
    }
    $teks = number_format((float) $nilai, $desimal, '.', '');
    if (strpos($teks, '.') !== false) {
        $teks = rtrim(rtrim($teks, '0'), '.');
    }
    return $teks;
}

/** Ubah "2026-12-17 08:00:00" jadi nilai untuk <input type="datetime-local">. */
function untuk_input_waktu($waktu)
{
    $t = strtotime((string) $waktu);
    return $t ? date('Y-m-d\TH:i', $t) : '';
}

/** Baca nilai <input type="datetime-local"> jadi "Y-m-d H:i:00", atau null jika tidak valid. */
function dari_input_waktu($teks)
{
    $d = DateTime::createFromFormat('Y-m-d\TH:i', (string) $teks);
    if (!$d || $d->format('Y-m-d\TH:i') !== $teks) {
        return null;
    }
    return $d->format('Y-m-d H:i:00');
}

/* ------------------------------------------------------- Game susun kode */

/** Semua level game, berurutan. */
function daftar_level_game($pdo)
{
    return $pdo->query('SELECT * FROM level_game ORDER BY urutan, id')->fetchAll();
}

/** Rapikan teks kode jadi array baris: tab jadi 4 spasi, baris kosong dan spasi di ujung kanan dibuang. */
function pecah_baris_kode($teks)
{
    $teks = str_replace(array("\r\n", "\r"), "\n", (string) $teks);
    $teks = str_replace("\t", '    ', $teks);
    $hasil = array();
    foreach (explode("\n", $teks) as $baris) {
        $baris = rtrim($baris);
        if ($baris !== '') {
            $hasil[] = $baris;
        }
    }
    return $hasil;
}

/** Ambil satu soal game beserta nama levelnya (null jika tidak ada). */
function ambil_soal_game($pdo, $id)
{
    $s = $pdo->prepare('SELECT s.*, l.nama AS nama_level FROM soal_game s JOIN level_game l ON l.id = s.level_id WHERE s.id = ?');
    $s->execute(array($id));
    $baris = $s->fetch();
    return $baris ? $baris : null;
}

/** Buat urutan acak yang pasti berbeda dari urutan asli (jika baris lebih dari satu). */
function urutan_acak($jumlah)
{
    $asli = range(0, $jumlah - 1);
    $acak = $asli;
    for ($coba = 0; $coba < 20; $coba++) {
        for ($i = $jumlah - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $tmp = $acak[$i];
            $acak[$i] = $acak[$j];
            $acak[$j] = $tmp;
        }
        if ($acak !== $asli || $jumlah < 2) {
            break;
        }
    }
    return $acak;
}

/* -------------------------------------------------------------- Absensi */

/** Status jendela waktu sesi: belum (belum dibuka), buka, atau tutup. */
function status_sesi_absen($sesi, $sekarang = null)
{
    $t = ($sekarang === null) ? time() : $sekarang;
    if ($t < strtotime($sesi['mulai'])) {
        return 'belum';
    }
    if ($t > strtotime($sesi['selesai'])) {
        return 'tutup';
    }
    return 'buka';
}

function label_status_absen($status)
{
    $peta = array('hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpha' => 'Alpha');
    return isset($peta[$status]) ? $peta[$status] : '-';
}

/** Lencana HTML untuk status kehadiran. */
function badge_status_absen($status)
{
    $kelas = array('hadir' => 'success', 'izin' => 'info', 'sakit' => 'warning', 'alpha' => 'danger');
    if (!isset($kelas[$status])) {
        return '<span class="badge text-bg-secondary">-</span>';
    }
    return '<span class="badge text-bg-' . $kelas[$status] . '">' . e(label_status_absen($status)) . '</span>';
}

/** Lencana HTML untuk status jendela sesi. */
function badge_sesi_absen($status)
{
    if ($status === 'buka') {
        return '<span class="badge text-bg-success">Sedang dibuka</span>';
    }
    if ($status === 'belum') {
        return '<span class="badge text-bg-warning">Belum dibuka</span>';
    }
    return '<span class="badge text-bg-secondary">Ditutup</span>';
}

/** Satu sesi absensi milik kelas yang boleh diakses (guru pemilik atau siswa anggota); null jika tidak ada. */
function ambil_sesi_absen($pdo, $sesiId)
{
    $s = $pdo->prepare('SELECT * FROM absensi_sesi WHERE id = ?');
    $s->execute(array($sesiId));
    $sesi = $s->fetch();
    if (!$sesi || !kelas_boleh_diakses($pdo, (int) $sesi['kelas_id'])) {
        return null;
    }
    return $sesi;
}

/* ---------------------------------------------------------- Rekap nilai */

/** Bobot rekap kelas; jika guru belum mengatur, pakai nilai bawaan. */
function ambil_bobot($pdo, $kelasId)
{
    $s = $pdo->prepare('SELECT bobot_tugas, bobot_game, bobot_absen, kkm FROM rekap_bobot WHERE kelas_id = ?');
    $s->execute(array($kelasId));
    $baris = $s->fetch();
    if (!$baris) {
        return array('bobot_tugas' => 40, 'bobot_game' => 40, 'bobot_absen' => 20, 'kkm' => 75);
    }
    return array(
        'bobot_tugas' => (int) $baris['bobot_tugas'],
        'bobot_game' => (int) $baris['bobot_game'],
        'bobot_absen' => (int) $baris['bobot_absen'],
        'kkm' => (int) $baris['kkm'],
    );
}

/**
 * Hitung rekap nilai seluruh siswa satu kelas (atau satu siswa jika $hanyaSiswaId diisi).
 *
 * Aturan:
 * - Nilai tugas   : rata-rata tugas yang sudah dinilai. Tugas lewat tenggat yang tidak dikumpulkan dihitung 0.
 *                   Tugas yang masih terbuka atau menunggu penilaian tidak dihitung dulu.
 * - Nilai game    : rata-rata skor TERBAIK tiap soal. Soal yang belum dikerjakan dihitung 0.
 * - Kehadiran     : Hadir / (Hadir + Izin + Sakit + Alpha) x 100, hanya dari sesi yang sudah ditutup
 *                   atau sudah diisi siswa. Sesi tertutup tanpa isian dihitung Alpha.
 * - Nilai akhir   : rata-rata berbobot. Komponen yang belum punya data dilewati dan bobotnya dibagi ulang.
 */
function hitung_rekap($pdo, $kelasId, $hanyaSiswaId = 0)
{
    $bobot = ambil_bobot($pdo, $kelasId);

    $sql = 'SELECT u.id, u.nama_lengkap, u.email FROM kelas_anggota a JOIN users u ON u.id = a.siswa_id WHERE a.kelas_id = ?';
    $param = array($kelasId);
    if ($hanyaSiswaId) {
        $sql .= ' AND u.id = ?';
        $param[] = $hanyaSiswaId;
    }
    $s = $pdo->prepare($sql . ' ORDER BY u.nama_lengkap');
    $s->execute($param);
    $daftarSiswa = $s->fetchAll();

    $s = $pdo->prepare('SELECT id, judul, tenggat_waktu FROM tugas WHERE kelas_id = ? ORDER BY dibuat_pada, id');
    $s->execute(array($kelasId));
    $daftarTugas = $s->fetchAll();

    $s = $pdo->prepare('SELECT p.tugas_id, p.siswa_id, p.nilai FROM pengumpulan_tugas p JOIN tugas t ON t.id = p.tugas_id WHERE t.kelas_id = ?');
    $s->execute(array($kelasId));
    $petaTugas = array();
    foreach ($s->fetchAll() as $r) {
        $petaTugas[(int) $r['siswa_id']][(int) $r['tugas_id']] = ($r['nilai'] === null) ? false : (float) $r['nilai'];
    }

    $s = $pdo->prepare(
        'SELECT s.id, s.judul, l.nama AS nama_level FROM soal_game s JOIN level_game l ON l.id = s.level_id
         WHERE s.kelas_id = ? ORDER BY l.urutan, s.id'
    );
    $s->execute(array($kelasId));
    $daftarSoal = $s->fetchAll();

    $s = $pdo->prepare(
        'SELECT k.soal_id, k.siswa_id, MAX(k.nilai) AS terbaik, COUNT(*) AS jml FROM skor_game k
         JOIN soal_game s ON s.id = k.soal_id WHERE s.kelas_id = ? GROUP BY k.soal_id, k.siswa_id'
    );
    $s->execute(array($kelasId));
    $petaSkor = array();
    foreach ($s->fetchAll() as $r) {
        $petaSkor[(int) $r['siswa_id']][(int) $r['soal_id']] = array((float) $r['terbaik'], (int) $r['jml']);
    }

    $s = $pdo->prepare('SELECT * FROM absensi_sesi WHERE kelas_id = ? ORDER BY mulai, id');
    $s->execute(array($kelasId));
    $daftarSesi = $s->fetchAll();

    $s = $pdo->prepare('SELECT a.sesi_id, a.siswa_id, a.status FROM absensi a JOIN absensi_sesi z ON z.id = a.sesi_id WHERE z.kelas_id = ?');
    $s->execute(array($kelasId));
    $petaAbsen = array();
    foreach ($s->fetchAll() as $r) {
        $petaAbsen[(int) $r['siswa_id']][(int) $r['sesi_id']] = $r['status'];
    }

    $baris = array();
    foreach ($daftarSiswa as $sw) {
        $sid = (int) $sw['id'];

        // Tugas
        $selTugas = array();
        $jumlahTugas = 0.0;
        $banyakTugas = 0;
        foreach ($daftarTugas as $t) {
            $tid = (int) $t['id'];
            if (isset($petaTugas[$sid][$tid])) {
                $n = $petaTugas[$sid][$tid];
                if ($n === false) {
                    $selTugas[$tid] = array('nilai' => null, 'ket' => 'menunggu');
                } else {
                    $selTugas[$tid] = array('nilai' => $n, 'ket' => 'dinilai');
                    $jumlahTugas += $n;
                    $banyakTugas++;
                }
            } elseif (lewat_tenggat($t['tenggat_waktu'])) {
                $selTugas[$tid] = array('nilai' => 0.0, 'ket' => 'kosong');
                $banyakTugas++;
            } else {
                $selTugas[$tid] = array('nilai' => null, 'ket' => 'belum');
            }
        }
        $rataTugas = $banyakTugas > 0 ? $jumlahTugas / $banyakTugas : null;

        // Game
        $selSoal = array();
        $jumlahGame = 0.0;
        $percobaan = 0;
        foreach ($daftarSoal as $so) {
            $oid = (int) $so['id'];
            if (isset($petaSkor[$sid][$oid])) {
                $selSoal[$oid] = array('nilai' => $petaSkor[$sid][$oid][0], 'jml' => $petaSkor[$sid][$oid][1]);
                $jumlahGame += $petaSkor[$sid][$oid][0];
                $percobaan += $petaSkor[$sid][$oid][1];
            } else {
                $selSoal[$oid] = array('nilai' => null, 'jml' => 0);
            }
        }
        $rataGame = count($daftarSoal) > 0 ? $jumlahGame / count($daftarSoal) : null;

        // Kehadiran
        $hitung = array('hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0);
        foreach ($daftarSesi as $z) {
            $zid = (int) $z['id'];
            if (isset($petaAbsen[$sid][$zid])) {
                $hitung[$petaAbsen[$sid][$zid]]++;
            } elseif (status_sesi_absen($z) === 'tutup') {
                $hitung['alpha']++;
            }
        }
        $totalSesi = array_sum($hitung);
        $persenHadir = $totalSesi > 0 ? $hitung['hadir'] / $totalSesi * 100 : null;

        // Nilai akhir (rata-rata berbobot, komponen kosong dilewati)
        $komponen = array(
            array($bobot['bobot_tugas'], $rataTugas),
            array($bobot['bobot_game'], $rataGame),
            array($bobot['bobot_absen'], $persenHadir),
        );
        $atas = 0.0;
        $bawah = 0;
        foreach ($komponen as $k) {
            if ($k[1] !== null && $k[0] > 0) {
                $atas += $k[0] * $k[1];
                $bawah += $k[0];
            }
        }
        $akhir = $bawah > 0 ? round($atas / $bawah, 2) : null;

        $baris[] = array(
            'id' => $sid,
            'nama' => $sw['nama_lengkap'],
            'email' => $sw['email'],
            'tugas' => $selTugas,
            'rata_tugas' => $rataTugas,
            'soal' => $selSoal,
            'rata_game' => $rataGame,
            'percobaan' => $percobaan,
            'absen' => $hitung,
            'persen_hadir' => $persenHadir,
            'akhir' => $akhir,
            'tuntas' => ($akhir !== null && $akhir >= $bobot['kkm']),
        );
    }

    return array(
        'bobot' => $bobot,
        'tugas' => $daftarTugas,
        'soal' => $daftarSoal,
        'sesi' => $daftarSesi,
        'baris' => $baris,
    );
}
