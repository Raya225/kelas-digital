<?php
/** Helper link: validasi URL, deteksi YouTube, tampilan embed/kartu, dan penyimpanan. */

/** URL wajib diawali http:// atau https:// dan lolos FILTER_VALIDATE_URL (menolak javascript:, data:, dll). */
function url_valid($url)
{
    $url = trim((string) $url);
    if ($url === '' || strlen($url) > 2000) {
        return false;
    }
    if (!preg_match('#^https?://#i', $url)) {
        return false;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $bagian = parse_url($url);
    return !empty($bagian['host']);
}

/** Ambil ID video YouTube (11 karakter) dari berbagai format link; null jika bukan YouTube. */
function youtube_id($url)
{
    if (!url_valid($url)) {
        return null;
    }
    $p = parse_url($url);
    $host = preg_replace('/^www\./', '', strtolower($p['host']));
    $path = isset($p['path']) ? $p['path'] : '';
    $id = null;

    if ($host === 'youtu.be') {
        $potongan = explode('/', trim($path, '/'));
        $id = $potongan[0];
    } elseif (in_array($host, array('youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'), true)) {
        if ($path === '/watch' && isset($p['query'])) {
            parse_str($p['query'], $query);
            $id = isset($query['v']) && is_string($query['v']) ? $query['v'] : null;
        } elseif (preg_match('#^/(shorts|embed|live|v)/([A-Za-z0-9_-]{11})#', $path, $m)) {
            $id = $m[2];
        }
    }

    return ($id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) ? $id : null;
}

/** Buat HTML untuk satu link: video YouTube di-embed, link lain jadi kartu. */
function render_link($url, $judul = '')
{
    $yt = youtube_id($url);
    $judul = (string) $judul;

    if ($yt) {
        $keterangan = $judul !== '' ? $judul : 'Video YouTube';
        return '<div class="lampiran-link mb-3">'
            . '<div class="ratio ratio-16x9 rounded overflow-hidden border">'
            . '<iframe src="https://www.youtube-nocookie.com/embed/' . e($yt) . '" title="' . e($keterangan) . '"'
            . ' loading="lazy" referrerpolicy="strict-origin-when-cross-origin"'
            . ' allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>'
            . '</div>'
            . '<div class="small mt-1 text-break">▶ ' . e($keterangan)
            . ' · <a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">Buka di YouTube</a></div>'
            . '</div>';
    }

    $p = parse_url($url);
    $domain = isset($p['host']) ? preg_replace('/^www\./', '', $p['host']) : $url;
    $ikon = '🔗';
    if (strpos($domain, 'drive.google.') !== false) {
        $ikon = '📁';
    } elseif (strpos($domain, 'docs.google.') !== false) {
        $ikon = '📄';
    } elseif (strpos($domain, 'canva.') !== false) {
        $ikon = '🎨';
    } elseif (strpos($domain, 'github.') !== false) {
        $ikon = '💻';
    }
    $tampil = $judul !== '' ? $judul : $domain;

    return '<div class="card kartu-link mb-2"><div class="card-body py-2 d-flex align-items-center gap-3">'
        . '<div class="fs-4">' . $ikon . '</div>'
        . '<div class="flex-grow-1 text-break"><div class="fw-semibold">' . e($tampil) . '</div>'
        . '<div class="small text-muted">' . e($domain) . '</div></div>'
        . '<a class="btn btn-sm btn-primary" href="' . e($url) . '" target="_blank" rel="noopener noreferrer">Buka</a>'
        . '</div></div>';
}

/** Daftar link milik satu induk. */
function ambil_link($pdo, $tipe, $idInduk)
{
    $s = $pdo->prepare('SELECT * FROM lampiran_link WHERE tipe_induk = ? AND id_induk = ? ORDER BY id');
    $s->execute(array($tipe, $idInduk));
    return $s->fetchAll();
}

/**
 * Simpan semua link dari formulir (link_url[] dan link_judul[]).
 * Mengembalikan daftar pesan error (array kosong jika semua berhasil).
 */
function simpan_link_dari_post($pdo, $tipe, $idInduk)
{
    $errors = array();
    if (empty($_POST['link_url']) || !is_array($_POST['link_url'])) {
        return $errors;
    }
    $daftarJudul = (isset($_POST['link_judul']) && is_array($_POST['link_judul'])) ? $_POST['link_judul'] : array();
    $jumlah = 0;

    foreach ($_POST['link_url'] as $i => $url) {
        if (!is_string($url)) {
            continue;
        }
        $url = trim($url);
        if ($url === '') {
            continue;
        }
        if (++$jumlah > 10) {
            $errors[] = 'Maksimal 10 link sekali kirim.';
            break;
        }
        if (!url_valid($url)) {
            $errors[] = 'Link tidak valid (harus diawali http:// atau https://): ' . pangkas($url, 60);
            continue;
        }
        $judul = (isset($daftarJudul[$i]) && is_string($daftarJudul[$i])) ? trim($daftarJudul[$i]) : '';
        $judul = $judul === '' ? null : pangkas($judul, 200);

        $s = $pdo->prepare('INSERT INTO lampiran_link (tipe_induk, id_induk, url, judul, user_id) VALUES (?, ?, ?, ?, ?)');
        $s->execute(array($tipe, $idInduk, $url, $judul, user_id()));
    }
    return $errors;
}
