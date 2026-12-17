<?php
/** Forum kelas (pengumuman, materi, dan komentar) — dipakai bersama oleh halaman guru dan siswa. */

function tampil_forum($pdo, $kelas)
{
    $peran = user_role();
    $kelasId = (int) $kelas['id'];
    $kembaliDasar = $peran . '/kelas_detail.php?id=' . $kelasId;

    $s = $pdo->prepare('SELECT p.*, u.nama_lengkap FROM postingan p JOIN users u ON u.id = p.guru_id WHERE p.kelas_id = ? ORDER BY p.dibuat_pada DESC, p.id DESC');
    $s->execute(array($kelasId));
    $postingan = $s->fetchAll();

    if (!$postingan) {
        return '<div class="alert alert-light border">Belum ada pengumuman atau materi di kelas ini.</div>';
    }

    // Ambil semua komentar kelas sekaligus lalu kelompokkan per postingan.
    $s = $pdo->prepare(
        'SELECT c.*, u.nama_lengkap, r.nama AS peran FROM komentar c
         JOIN postingan p ON p.id = c.postingan_id
         JOIN users u ON u.id = c.user_id
         LEFT JOIN user_roles ur ON ur.user_id = u.id
         LEFT JOIN roles r ON r.id = ur.role_id
         WHERE p.kelas_id = ? ORDER BY c.dibuat_pada ASC, c.id ASC'
    );
    $s->execute(array($kelasId));
    $komentarPerPost = array();
    foreach ($s->fetchAll() as $k) {
        $komentarPerPost[(int) $k['postingan_id']][] = $k;
    }

    $html = '';
    foreach ($postingan as $p) {
        $pid = (int) $p['id'];
        $kembali = $kembaliDasar . '#post-' . $pid;
        $badge = $p['jenis'] === 'materi' ? '<span class="badge text-bg-info">Materi</span>' : '<span class="badge text-bg-warning">Pengumuman</span>';

        $html .= '<div class="card mb-3 shadow-sm" id="post-' . $pid . '"><div class="card-body">';
        $html .= '<div class="d-flex justify-content-between align-items-start gap-2">'
            . '<div>' . $badge . '<h5 class="mt-2 mb-0">' . e($p['judul']) . '</h5>'
            . '<div class="small text-muted">' . e($p['nama_lengkap']) . ' · ' . e(tgl($p['dibuat_pada'])) . '</div></div>';
        if ($peran === 'guru') {
            $html .= '<div class="d-flex gap-1"><a class="btn btn-sm btn-outline-secondary" href="post_form.php?id=' . $pid . '">Edit</a>'
                . '<form method="post" action="post_hapus.php" data-konfirmasi="Hapus postingan ini beserta komentar dan lampirannya?">'
                . input_csrf() . '<input type="hidden" name="id" value="' . $pid . '">'
                . '<button class="btn btn-sm btn-outline-danger">Hapus</button></form></div>';
        }
        $html .= '</div>';

        if ((string) $p['isi'] !== '') {
            $html .= '<div class="mt-3">' . teks_html($p['isi']) . '</div>';
        }
        $html .= tampil_lampiran($pdo, 'postingan', $pid, false);

        // Komentar
        $html .= '<hr><h6 class="mb-3">Komentar</h6>';
        $daftar = isset($komentarPerPost[$pid]) ? $komentarPerPost[$pid] : array();
        foreach ($daftar as $k) {
            $milikSendiri = ((int) $k['user_id'] === user_id());
            $html .= '<div class="komentar mb-3"><div class="d-flex justify-content-between gap-2">'
                . '<div><strong>' . e($k['nama_lengkap']) . '</strong> '
                . ($k['peran'] === 'guru' ? '<span class="badge text-bg-primary">Guru</span> ' : '')
                . '<span class="small text-muted">' . e(tgl($k['dibuat_pada'])) . '</span></div>';
            if ($peran === 'guru' || $milikSendiri) {
                $html .= '<form method="post" action="../bersama/komentar_hapus.php" data-konfirmasi="Hapus komentar ini?">'
                    . input_csrf() . '<input type="hidden" name="id" value="' . (int) $k['id'] . '">'
                    . '<input type="hidden" name="kembali" value="' . e($kembali) . '">'
                    . '<button class="btn btn-sm btn-link text-danger p-0">Hapus</button></form>';
            }
            $html .= '</div><div>' . teks_html($k['isi']) . '</div>'
                . tampil_lampiran($pdo, 'komentar', (int) $k['id'], false) . '</div>';
        }

        $html .= '<form method="post" action="../bersama/komentar_tambah.php">' . input_csrf()
            . '<input type="hidden" name="postingan_id" value="' . $pid . '">'
            . '<input type="hidden" name="kembali" value="' . e($kembali) . '">'
            . '<textarea name="isi" class="form-control mb-2" rows="2" maxlength="3000" placeholder="Tulis komentar..." required></textarea>'
            . '<details class="mb-2"><summary class="small text-primary" style="cursor:pointer">Lampirkan link (YouTube, dll.)</summary><div class="mt-2">'
            . form_lampiran(false) . '</div></details>'
            . '<button class="btn btn-sm btn-primary">Kirim komentar</button></form>';

        $html .= '</div></div>';
    }
    return $html;
}
