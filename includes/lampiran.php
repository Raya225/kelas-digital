<?php
/** Gabungan file + link: formulir input, penyimpanan, tampilan, dan pembersihan saat data induk dihapus. */

/**
 * Bagian formulir untuk lampiran. Formulir pembungkusnya WAJIB enctype="multipart/form-data"
 * jika $bolehFile = true.
 */
function form_lampiran($bolehFile = true)
{
    $html = '';
    if ($bolehFile) {
        $html .= '<div class="mb-3"><label class="form-label">Lampiran file <span class="text-muted">(opsional)</span></label>'
            . '<input type="file" name="files[]" class="form-control" multiple>'
            . '<div class="form-text">PDF, Word, PowerPoint, Excel, gambar (JPG/PNG), ZIP, atau TXT. Maksimal '
            . e(ukuran_manusiawi(batas_ukuran_upload())) . ' per file.</div></div>';
    }
    $html .= '<div class="mb-3"><label class="form-label">Link <span class="text-muted">(YouTube, Google Drive, dll. — opsional)</span></label>'
        . '<div class="link-wadah"><div class="row g-2 mb-2 link-baris">'
        . '<div class="col-md-7"><input type="url" name="link_url[]" class="form-control" placeholder="https://..."></div>'
        . '<div class="col-md-5"><input type="text" name="link_judul[]" class="form-control" maxlength="200" placeholder="Judul link (opsional)"></div>'
        . '</div></div>'
        . '<button type="button" class="btn btn-sm btn-outline-secondary btn-tambah-link">+ Tambah link lain</button></div>';
    return $html;
}

/** Simpan file + link dari formulir. Mengembalikan daftar error. */
function simpan_lampiran_dari_post($pdo, $tipe, $idInduk, $bolehFile = true)
{
    $errors = simpan_link_dari_post($pdo, $tipe, $idInduk);
    if ($bolehFile) {
        $errors = array_merge($errors, simpan_file_dari_post($pdo, $tipe, $idInduk));
    }
    return $errors;
}

/** Formulir tersembunyi untuk tombol "Hapus" lampiran. Pasang SEKALI di luar formulir lain. */
function form_hapus_lampiran($kembali)
{
    return '<form id="form-hapus-lampiran" method="post" action="../bersama/lampiran_hapus.php" data-konfirmasi="Hapus lampiran ini?">'
        . input_csrf() . '<input type="hidden" name="kembali" value="' . e($kembali) . '"></form>';
}

/** Tampilkan semua lampiran (file + link) milik satu induk. */
function tampil_lampiran($pdo, $tipe, $idInduk, $bolehHapus = false)
{
    $files = ambil_file_lampiran($pdo, $tipe, $idInduk);
    $links = ambil_link($pdo, $tipe, $idInduk);
    if (!$files && !$links) {
        return '';
    }
    $html = '<div class="lampiran mt-3">';

    if ($files) {
        $html .= '<div class="list-group mb-2">';
        foreach ($files as $f) {
            $html .= '<div class="list-group-item d-flex justify-content-between align-items-center gap-2">'
                . '<a class="text-break" href="../bersama/file.php?id=' . (int) $f['id'] . '">📎 ' . e($f['nama_asli']) . '</a>'
                . '<span class="d-flex align-items-center gap-2"><small class="text-muted text-nowrap">' . e(ukuran_manusiawi($f['ukuran_byte'])) . '</small>';
            if ($bolehHapus) {
                $html .= '<button type="submit" form="form-hapus-lampiran" name="hapus" value="file:' . (int) $f['id'] . '" class="btn btn-sm btn-outline-danger">Hapus</button>';
            }
            $html .= '</span></div>';
        }
        $html .= '</div>';
    }

    foreach ($links as $l) {
        $html .= render_link($l['url'], (string) $l['judul']);
        if ($bolehHapus) {
            $html .= '<div class="mb-3"><button type="submit" form="form-hapus-lampiran" name="hapus" value="link:' . (int) $l['id'] . '" class="btn btn-sm btn-outline-danger">Hapus link di atas</button></div>';
        }
    }
    return $html . '</div>';
}

/* ------------------------------------------------------------------
 * Pembersihan lampiran (tabel lampiran tidak punya foreign key ke induk,
 * jadi harus dihapus manual saat induknya dihapus).
 * ------------------------------------------------------------------ */

/** Hapus baris lampiran milik daftar ID induk; kembalikan daftar lokasi file fisik. */
function hapus_lampiran_untuk($pdo, $tipe, $ids)
{
    $lokasi = array();
    if (!$ids) {
        return $lokasi;
    }
    $tanda = implode(',', array_fill(0, count($ids), '?'));
    $param = array_merge(array($tipe), $ids);

    $s = $pdo->prepare("SELECT lokasi_rel FROM lampiran_file WHERE tipe_induk = ? AND id_induk IN ($tanda)");
    $s->execute($param);
    foreach ($s->fetchAll() as $baris) {
        $lokasi[] = $baris['lokasi_rel'];
    }
    $pdo->prepare("DELETE FROM lampiran_file WHERE tipe_induk = ? AND id_induk IN ($tanda)")->execute($param);
    $pdo->prepare("DELETE FROM lampiran_link WHERE tipe_induk = ? AND id_induk IN ($tanda)")->execute($param);
    return $lokasi;
}

function kolom_id($pdo, $sql, $param)
{
    $s = $pdo->prepare($sql);
    $s->execute($param);
    return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
}

/** Hapus postingan beserta komentar dan semua lampirannya. */
function hapus_postingan_lengkap($pdo, $postId)
{
    $lokasi = array();
    $pdo->beginTransaction();
    try {
        $komentar = kolom_id($pdo, 'SELECT id FROM komentar WHERE postingan_id = ?', array($postId));
        $lokasi = array_merge(
            hapus_lampiran_untuk($pdo, 'komentar', $komentar),
            hapus_lampiran_untuk($pdo, 'postingan', array($postId))
        );
        $pdo->prepare('DELETE FROM postingan WHERE id = ?')->execute(array($postId));
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    hapus_berkas_fisik($lokasi);
}

/** Hapus tugas beserta pengumpulan siswa dan semua lampirannya. */
function hapus_tugas_lengkap($pdo, $tugasId)
{
    $lokasi = array();
    $pdo->beginTransaction();
    try {
        $pengumpulan = kolom_id($pdo, 'SELECT id FROM pengumpulan_tugas WHERE tugas_id = ?', array($tugasId));
        $lokasi = array_merge(
            hapus_lampiran_untuk($pdo, 'pengumpulan', $pengumpulan),
            hapus_lampiran_untuk($pdo, 'tugas', array($tugasId))
        );
        $pdo->prepare('DELETE FROM tugas WHERE id = ?')->execute(array($tugasId));
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    hapus_berkas_fisik($lokasi);
}

/** Hapus kelas beserta seluruh isinya (postingan, komentar, tugas, pengumpulan, lampiran). */
function hapus_kelas_lengkap($pdo, $kelasId)
{
    $lokasi = array();
    $pdo->beginTransaction();
    try {
        $postingan = kolom_id($pdo, 'SELECT id FROM postingan WHERE kelas_id = ?', array($kelasId));
        $tugas = kolom_id($pdo, 'SELECT id FROM tugas WHERE kelas_id = ?', array($kelasId));
        $komentar = kolom_id($pdo, 'SELECT c.id FROM komentar c JOIN postingan p ON p.id = c.postingan_id WHERE p.kelas_id = ?', array($kelasId));
        $pengumpulan = kolom_id($pdo, 'SELECT p.id FROM pengumpulan_tugas p JOIN tugas t ON t.id = p.tugas_id WHERE t.kelas_id = ?', array($kelasId));

        $lokasi = array_merge(
            hapus_lampiran_untuk($pdo, 'komentar', $komentar),
            hapus_lampiran_untuk($pdo, 'pengumpulan', $pengumpulan),
            hapus_lampiran_untuk($pdo, 'postingan', $postingan),
            hapus_lampiran_untuk($pdo, 'tugas', $tugas)
        );
        $pdo->prepare('DELETE FROM kelas WHERE id = ?')->execute(array($kelasId));
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    hapus_berkas_fisik($lokasi);
}
