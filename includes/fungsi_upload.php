<?php
/** Helper upload file: validasi ekstensi, ukuran, isi file (signature), lalu simpan di folder uploads/. */

function batas_ukuran_upload()
{
    return 10 * 1024 * 1024; // 10 MB per file
}

function ekstensi_upload_diizinkan()
{
    return array('pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip', 'txt');
}

/** Cocokkan isi file dengan ekstensinya, bukan hanya percaya nama/MIME dari browser. */
function signature_cocok($path, $ext)
{
    $awal = file_get_contents($path, false, null, 0, 4096);
    if ($awal === false || $awal === '') {
        return false;
    }
    switch ($ext) {
        case 'pdf':
            return strpos(substr($awal, 0, 1024), '%PDF') !== false;
        case 'docx':
        case 'pptx':
        case 'xlsx':
        case 'zip':
            return substr($awal, 0, 2) === 'PK';
        case 'doc':
        case 'ppt':
        case 'xls':
            return substr($awal, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
        case 'jpg':
        case 'jpeg':
            return substr($awal, 0, 3) === "\xFF\xD8\xFF";
        case 'png':
            return substr($awal, 0, 4) === "\x89PNG";
        case 'txt':
            return strpos($awal, "\0") === false;
    }
    return false;
}

function mime_dari_file($path, $ext)
{
    if (function_exists('finfo_open')) {
        $f = finfo_open(FILEINFO_MIME_TYPE);
        if ($f) {
            $mime = finfo_file($f, $path);
            finfo_close($f);
            if (is_string($mime) && $mime !== '') {
                return substr($mime, 0, 150);
            }
        }
    }
    return 'application/octet-stream';
}

function pesan_error_upload($kode)
{
    switch ($kode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'ukuran file melebihi batas server';
        case UPLOAD_ERR_PARTIAL:
            return 'file hanya terunggah sebagian, coba lagi';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
            return 'server gagal menyimpan file sementara';
        default:
            return 'terjadi kesalahan saat mengunggah';
    }
}

function ukuran_manusiawi($byte)
{
    $byte = (float) $byte;
    if ($byte >= 1048576) {
        return number_format($byte / 1048576, 1, ',', '.') . ' MB';
    }
    if ($byte >= 1024) {
        return number_format($byte / 1024, 0, ',', '.') . ' KB';
    }
    return (int) $byte . ' B';
}

/** Pastikan uploads/ tidak bisa diakses langsung lewat URL (file dilayani oleh bersama/file.php). */
function siapkan_folder_upload($folder)
{
    $root = dirname(__DIR__) . '/uploads';
    $penjaga = $root . '/.htaccess';
    if (is_dir($root) && !file_exists($penjaga)) {
        @file_put_contents($penjaga, "Options -Indexes\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
    }
    if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) {
        return false;
    }
    return true;
}

/**
 * Simpan semua file dari input name="files[]" ke database + folder uploads/.
 * Mengembalikan daftar pesan error (array kosong jika semua berhasil).
 */
function simpan_file_dari_post($pdo, $tipe, $idInduk, $field = 'files')
{
    $errors = array();
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return $errors;
    }
    $jumlah = count($_FILES[$field]['name']);
    $diproses = 0;

    for ($i = 0; $i < $jumlah; $i++) {
        $kodeError = $_FILES[$field]['error'][$i];
        if ($kodeError === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $namaAsli = basename((string) $_FILES[$field]['name'][$i]);
        $namaAsli = preg_replace('/[\x00-\x1F\x7F]/', '', $namaAsli);
        $label = pangkas($namaAsli, 60);

        if (++$diproses > 10) {
            $errors[] = 'Maksimal 10 file sekali kirim.';
            break;
        }
        if ($kodeError !== UPLOAD_ERR_OK) {
            $errors[] = $label . ': ' . pesan_error_upload($kodeError) . '.';
            continue;
        }
        $tmp = $_FILES[$field]['tmp_name'][$i];
        $ukuran = (int) $_FILES[$field]['size'][$i];
        if (!is_uploaded_file($tmp)) {
            $errors[] = $label . ': upload tidak valid.';
            continue;
        }
        if ($ukuran <= 0 || $ukuran > batas_ukuran_upload()) {
            $errors[] = $label . ': ukuran harus 1 byte sampai ' . ukuran_manusiawi(batas_ukuran_upload()) . '.';
            continue;
        }
        $ext = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));
        if (!in_array($ext, ekstensi_upload_diizinkan(), true)) {
            $errors[] = $label . ': tipe file tidak diizinkan (boleh: ' . implode(', ', ekstensi_upload_diizinkan()) . ').';
            continue;
        }
        if (!signature_cocok($tmp, $ext)) {
            $errors[] = $label . ': isi file tidak sesuai dengan ekstensinya.';
            continue;
        }

        $subfolder = 'uploads/' . date('Y/m');
        $folderFisik = dirname(__DIR__) . '/' . $subfolder;
        if (!siapkan_folder_upload($folderFisik)) {
            $errors[] = $label . ': folder uploads tidak bisa dibuat. Periksa izin folder.';
            continue;
        }
        $namaSimpan = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($tmp, $folderFisik . '/' . $namaSimpan)) {
            $errors[] = $label . ': gagal menyimpan file ke server.';
            continue;
        }
        @chmod($folderFisik . '/' . $namaSimpan, 0644);

        $s = $pdo->prepare('INSERT INTO lampiran_file (tipe_induk, id_induk, user_id, nama_asli, nama_simpan, lokasi_rel, mime_type, ukuran_byte) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $s->execute(array(
            $tipe, $idInduk, user_id(), pangkas($namaAsli, 250), $namaSimpan,
            $subfolder . '/' . $namaSimpan, mime_dari_file($folderFisik . '/' . $namaSimpan, $ext), $ukuran,
        ));
    }
    return $errors;
}

function ambil_file_lampiran($pdo, $tipe, $idInduk)
{
    $s = $pdo->prepare('SELECT * FROM lampiran_file WHERE tipe_induk = ? AND id_induk = ? ORDER BY id');
    $s->execute(array($tipe, $idInduk));
    return $s->fetchAll();
}

/** Hapus file fisik dari daftar lokasi relatif (dipanggil setelah baris database dihapus). */
function hapus_berkas_fisik($daftarLokasi)
{
    $root = realpath(dirname(__DIR__) . '/uploads');
    foreach ($daftarLokasi as $lokasi) {
        $path = realpath(dirname(__DIR__) . '/' . $lokasi);
        // Hanya hapus file yang benar-benar berada di dalam folder uploads/.
        if ($root && $path && strpos($path, $root . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
            @unlink($path);
        }
    }
}
