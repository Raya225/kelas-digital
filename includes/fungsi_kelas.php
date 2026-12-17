<?php
/** Helper kelas: ambil kelas, cek hak akses, kode kelas, dan penelusuran induk lampiran. */

/** Ambil satu kelas beserta nama gurunya (null jika tidak ada). */
function ambil_kelas($pdo, $id)
{
    $s = $pdo->prepare('SELECT k.*, u.nama_lengkap AS nama_guru FROM kelas k JOIN users u ON u.id = k.guru_id WHERE k.id = ?');
    $s->execute(array($id));
    $baris = $s->fetch();
    return $baris ? $baris : null;
}

/** Kelas hanya dikembalikan jika pengguna adalah gurunya atau siswa yang sudah bergabung. */
function kelas_boleh_diakses($pdo, $kelasId)
{
    $kelas = ambil_kelas($pdo, $kelasId);
    if (!$kelas) {
        return null;
    }
    if (user_role() === 'guru') {
        return ((int) $kelas['guru_id'] === user_id()) ? $kelas : null;
    }
    if (user_role() === 'siswa') {
        $s = $pdo->prepare('SELECT 1 FROM kelas_anggota WHERE kelas_id = ? AND siswa_id = ?');
        $s->execute(array($kelasId, user_id()));
        return $s->fetchColumn() ? $kelas : null;
    }
    return null;
}

/** Sama seperti di atas, tetapi menghentikan halaman jika tidak boleh. */
function wajib_kelas($pdo, $kelasId)
{
    $kelas = $kelasId ? kelas_boleh_diakses($pdo, $kelasId) : null;
    if (!$kelas) {
        http_response_code(404);
        exit('Kelas tidak ditemukan atau Anda tidak memiliki akses.');
    }
    return $kelas;
}

/** Buat kode kelas 6 karakter yang belum dipakai (tanpa huruf/angka yang mirip). */
function buat_kode_kelas($pdo)
{
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($i = 0; $i < 20; $i++) {
        $kode = '';
        for ($j = 0; $j < 6; $j++) {
            $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
        }
        $s = $pdo->prepare('SELECT 1 FROM kelas WHERE kode_kelas = ?');
        $s->execute(array($kode));
        if (!$s->fetchColumn()) {
            return $kode;
        }
    }
    throw new RuntimeException('Gagal membuat kode kelas yang unik.');
}

/** Cari ID kelas dari induk lampiran (tabel lampiran bersifat polimorfik). */
function kelas_id_dari_induk($pdo, $tipe, $idInduk)
{
    switch ($tipe) {
        case 'postingan':
            $sql = 'SELECT kelas_id FROM postingan WHERE id = ?';
            break;
        case 'tugas':
            $sql = 'SELECT kelas_id FROM tugas WHERE id = ?';
            break;
        case 'pengumpulan':
            $sql = 'SELECT t.kelas_id FROM pengumpulan_tugas p JOIN tugas t ON t.id = p.tugas_id WHERE p.id = ?';
            break;
        case 'komentar':
            $sql = 'SELECT p.kelas_id FROM komentar c JOIN postingan p ON p.id = c.postingan_id WHERE c.id = ?';
            break;
        default:
            return 0;
    }
    $s = $pdo->prepare($sql);
    $s->execute(array($idInduk));
    return (int) $s->fetchColumn();
}

/**
 * Boleh melihat lampiran milik induk tertentu?
 * - postingan/tugas/komentar: semua anggota kelas dan gurunya
 * - pengumpulan: hanya siswa pemilik dan guru kelas (siswa lain tidak boleh)
 */
function bisa_lihat_induk($pdo, $tipe, $idInduk)
{
    $kelasId = kelas_id_dari_induk($pdo, $tipe, $idInduk);
    if (!$kelasId || !kelas_boleh_diakses($pdo, $kelasId)) {
        return false;
    }
    if ($tipe === 'pengumpulan' && user_role() === 'siswa') {
        $s = $pdo->prepare('SELECT 1 FROM pengumpulan_tugas WHERE id = ? AND siswa_id = ?');
        $s->execute(array($idInduk, user_id()));
        return (bool) $s->fetchColumn();
    }
    return true;
}
