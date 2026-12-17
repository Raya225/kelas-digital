<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

// Mode edit (?id=) atau buat baru (?kelas_id=)
$id = id_get('id');
$tugas = null;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM tugas WHERE id = ?');
    $s->execute(array($id));
    $tugas = $s->fetch();
    if (!$tugas) {
        http_response_code(404);
        exit('Tugas tidak ditemukan.');
    }
    $kelas = wajib_kelas($pdo, (int) $tugas['kelas_id']);
} else {
    $kelas = wajib_kelas($pdo, id_get('kelas_id'));
}
$kelasId = (int) $kelas['id'];

$judul = $tugas ? $tugas['judul'] : '';
$deskripsi = $tugas ? (string) $tugas['deskripsi'] : '';
$tenggat = ($tugas && $tugas['tenggat_waktu']) ? date('Y-m-d\TH:i', strtotime($tugas['tenggat_waktu'])) : '';
$errors = array();

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $judul = post('judul');
    $deskripsi = post('deskripsi');
    $tenggat = post('tenggat');
    $tenggatDb = null;

    if (panjang_teks($judul) < 3 || panjang_teks($judul) > 200) {
        $errors[] = 'Judul harus 3–200 karakter.';
    }
    if ($tenggat !== '') {
        $d = DateTime::createFromFormat('Y-m-d\TH:i', $tenggat);
        if (!$d || $d->format('Y-m-d\TH:i') !== $tenggat) {
            $errors[] = 'Format tenggat waktu tidak valid.';
        } else {
            $tenggatDb = $d->format('Y-m-d H:i:00');
        }
    }

    if (!$errors) {
        if ($tugas) {
            $pdo->prepare('UPDATE tugas SET judul = ?, deskripsi = ?, tenggat_waktu = ? WHERE id = ?')
                ->execute(array($judul, $deskripsi === '' ? null : $deskripsi, $tenggatDb, $tugas['id']));
            $tugasId = (int) $tugas['id'];
        } else {
            $pdo->prepare('INSERT INTO tugas (kelas_id, guru_id, judul, deskripsi, tenggat_waktu) VALUES (?, ?, ?, ?, ?)')
                ->execute(array($kelasId, user_id(), $judul, $deskripsi === '' ? null : $deskripsi, $tenggatDb));
            $tugasId = (int) $pdo->lastInsertId();
        }

        $errLampiran = simpan_lampiran_dari_post($pdo, 'tugas', $tugasId, true);
        if ($errLampiran) {
            set_flash('warning', 'Tugas tersimpan, tetapi sebagian lampiran gagal: ' . implode(' ', $errLampiran));
        } else {
            set_flash('success', $tugas ? 'Tugas diperbarui.' : 'Tugas berhasil dibuat.');
        }
        redirect('tugas_detail.php?id=' . $tugasId);
    }
}

$judul_halaman = $tugas ? 'Edit Tugas' : 'Buat Tugas';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body p-4">
        <h4 class="mb-1"><?= e($judul_halaman) ?></h4>
        <div class="text-muted mb-3">Kelas: <?= e($kelas['nama']) ?></div>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
            <?= input_csrf() ?>
            <div class="mb-3"><label class="form-label">Judul tugas</label>
                <input type="text" name="judul" class="form-control" value="<?= e($judul) ?>" maxlength="200" required></div>
            <div class="mb-3"><label class="form-label">Instruksi <span class="text-muted">(opsional)</span></label>
                <textarea name="deskripsi" rows="6" class="form-control"><?= e($deskripsi) ?></textarea></div>
            <div class="mb-3"><label class="form-label">Tenggat waktu <span class="text-muted">(opsional)</span></label>
                <input type="datetime-local" name="tenggat" class="form-control" value="<?= e($tenggat) ?>"></div>

            <?php if ($tugas): ?>
                <div class="mb-3"><label class="form-label">Lampiran saat ini</label>
                    <?= tampil_lampiran($pdo, 'tugas', (int) $tugas['id'], true) ?: '<div class="text-muted small">Belum ada lampiran.</div>' ?></div>
            <?php endif; ?>

            <?= form_lampiran(true) ?>
            <button class="btn btn-primary">Simpan</button>
            <a class="btn btn-link" href="<?= $tugas ? 'tugas_detail.php?id=' . (int) $tugas['id'] : 'kelas_detail.php?id=' . $kelasId . '&tab=tugas' ?>">Batal</a>
        </form>
        <?php if ($tugas): ?><?= form_hapus_lampiran('guru/tugas_form.php?id=' . (int) $tugas['id']) ?><?php endif; ?>
    </div></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
