<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

// Mode edit (?id=) atau buat baru (?kelas_id=)
$id = id_get('id');
$post = null;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM postingan WHERE id = ?');
    $s->execute(array($id));
    $post = $s->fetch();
    if (!$post) {
        http_response_code(404);
        exit('Postingan tidak ditemukan.');
    }
    $kelas = wajib_kelas($pdo, (int) $post['kelas_id']);
} else {
    $kelas = wajib_kelas($pdo, id_get('kelas_id'));
}
$kelasId = (int) $kelas['id'];

$jenis = $post ? $post['jenis'] : 'pengumuman';
$judul = $post ? $post['judul'] : '';
$isi = $post ? (string) $post['isi'] : '';
$errors = array();

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $jenis = post('jenis');
    $judul = post('judul');
    $isi = post('isi');

    if (!in_array($jenis, array('pengumuman', 'materi'), true)) {
        $errors[] = 'Jenis harus pengumuman atau materi.';
    }
    if (panjang_teks($judul) < 3 || panjang_teks($judul) > 200) {
        $errors[] = 'Judul harus 3–200 karakter.';
    }
    if (panjang_teks($isi) > 20000) {
        $errors[] = 'Isi terlalu panjang (maksimal 20.000 karakter).';
    }

    if (!$errors) {
        if ($post) {
            $pdo->prepare('UPDATE postingan SET jenis = ?, judul = ?, isi = ? WHERE id = ?')
                ->execute(array($jenis, $judul, $isi === '' ? null : $isi, $post['id']));
            $postId = (int) $post['id'];
        } else {
            $pdo->prepare('INSERT INTO postingan (kelas_id, guru_id, jenis, judul, isi) VALUES (?, ?, ?, ?, ?)')
                ->execute(array($kelasId, user_id(), $jenis, $judul, $isi === '' ? null : $isi));
            $postId = (int) $pdo->lastInsertId();
        }

        $errLampiran = simpan_lampiran_dari_post($pdo, 'postingan', $postId, true);
        if ($errLampiran) {
            set_flash('warning', 'Postingan tersimpan, tetapi sebagian lampiran gagal: ' . implode(' ', $errLampiran));
        } else {
            set_flash('success', $post ? 'Postingan diperbarui.' : 'Postingan dipublikasikan.');
        }
        redirect('kelas_detail.php?id=' . $kelasId . '#post-' . $postId);
    }
}

$judul_halaman = $post ? 'Edit Postingan' : 'Postingan Baru';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body p-4">
        <h4 class="mb-1"><?= e($judul_halaman) ?></h4>
        <div class="text-muted mb-3">Kelas: <?= e($kelas['nama']) ?></div>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
            <?= input_csrf() ?>
            <div class="mb-3"><label class="form-label">Jenis</label>
                <select name="jenis" class="form-select">
                    <option value="pengumuman" <?= $jenis === 'pengumuman' ? 'selected' : '' ?>>Pengumuman</option>
                    <option value="materi" <?= $jenis === 'materi' ? 'selected' : '' ?>>Materi</option>
                </select></div>
            <div class="mb-3"><label class="form-label">Judul</label>
                <input type="text" name="judul" class="form-control" value="<?= e($judul) ?>" maxlength="200" required></div>
            <div class="mb-3"><label class="form-label">Isi <span class="text-muted">(opsional)</span></label>
                <textarea name="isi" rows="6" class="form-control"><?= e($isi) ?></textarea></div>

            <?php if ($post): ?>
                <div class="mb-3"><label class="form-label">Lampiran saat ini</label>
                    <?= tampil_lampiran($pdo, 'postingan', (int) $post['id'], true) ?: '<div class="text-muted small">Belum ada lampiran.</div>' ?></div>
            <?php endif; ?>

            <?= form_lampiran(true) ?>
            <button class="btn btn-primary">Simpan</button>
            <a class="btn btn-link" href="kelas_detail.php?id=<?= $kelasId ?>">Batal</a>
        </form>
        <?php if ($post): ?><?= form_hapus_lampiran('guru/post_form.php?id=' . (int) $post['id']) ?><?php endif; ?>
    </div></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
