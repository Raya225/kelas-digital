<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

// Mode edit (?id=) atau buat baru (?kelas_id=)
$id = id_get('id');
$sesi = null;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM absensi_sesi WHERE id = ?');
    $s->execute(array($id));
    $sesi = $s->fetch();
    if (!$sesi) {
        http_response_code(404);
        exit('Sesi absensi tidak ditemukan.');
    }
    $kelas = wajib_kelas($pdo, (int) $sesi['kelas_id']);
} else {
    $kelas = wajib_kelas($pdo, id_get('kelas_id'));
}
$kelasId = (int) $kelas['id'];

if ($sesi) {
    $judul = $sesi['judul'];
    $mulai = untuk_input_waktu($sesi['mulai']);
    $selesai = untuk_input_waktu($sesi['selesai']);
    $kode = (string) $sesi['kode_absen'];
} else {
    $s = $pdo->prepare('SELECT COUNT(*) FROM absensi_sesi WHERE kelas_id = ?');
    $s->execute(array($kelasId));
    $judul = 'Pertemuan ' . ((int) $s->fetchColumn() + 1);
    $mulai = date('Y-m-d\TH:i');
    $selesai = date('Y-m-d\TH:i', time() + 30 * 60);
    $kode = '';
}
$errors = array();

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $judul = post('judul');
    $mulai = post('mulai');
    $selesai = post('selesai');
    $kode = strtoupper(post('kode_absen'));
    $mulaiDb = dari_input_waktu($mulai);
    $selesaiDb = dari_input_waktu($selesai);

    if (panjang_teks($judul) < 3 || panjang_teks($judul) > 150) {
        $errors[] = 'Judul sesi harus 3–150 karakter.';
    }
    if ($mulaiDb === null || $selesaiDb === null) {
        $errors[] = 'Waktu mulai dan selesai wajib diisi dengan format yang benar.';
    } elseif (strtotime($selesaiDb) <= strtotime($mulaiDb)) {
        $errors[] = 'Waktu selesai harus lebih akhir dari waktu mulai.';
    }
    if ($kode !== '' && !preg_match('/^[A-Z0-9]{3,8}$/', $kode)) {
        $errors[] = 'Kode absen (jika diisi) harus 3–8 huruf atau angka tanpa spasi.';
    }

    if (!$errors) {
        if ($sesi) {
            $pdo->prepare('UPDATE absensi_sesi SET judul = ?, mulai = ?, selesai = ?, kode_absen = ? WHERE id = ?')
                ->execute(array($judul, $mulaiDb, $selesaiDb, $kode === '' ? null : $kode, $sesi['id']));
            $sesiId = (int) $sesi['id'];
        } else {
            $pdo->prepare('INSERT INTO absensi_sesi (kelas_id, guru_id, judul, mulai, selesai, kode_absen) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute(array($kelasId, user_id(), $judul, $mulaiDb, $selesaiDb, $kode === '' ? null : $kode));
            $sesiId = (int) $pdo->lastInsertId();
        }
        set_flash('success', $sesi ? 'Sesi absensi diperbarui.' : 'Sesi absensi dibuat. Siswa bisa mengisi saat jendela waktunya terbuka.');
        redirect('absen_detail.php?id=' . $sesiId);
    }
}

$judul_halaman = $sesi ? 'Edit Sesi Absensi' : 'Buat Sesi Absensi';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7">
    <div class="card shadow-sm"><div class="card-body p-4">
        <h4 class="mb-1"><?= e($judul_halaman) ?></h4>
        <div class="text-muted mb-3">Kelas: <?= e($kelas['nama']) ?></div>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post">
            <?= input_csrf() ?>
            <div class="mb-3"><label class="form-label">Judul sesi</label>
                <input type="text" name="judul" class="form-control" value="<?= e($judul) ?>" maxlength="150" required></div>
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Absensi dibuka</label>
                    <input type="datetime-local" name="mulai" class="form-control" value="<?= e($mulai) ?>" required></div>
                <div class="col-md-6"><label class="form-label">Absensi ditutup</label>
                    <input type="datetime-local" name="selesai" class="form-control" value="<?= e($selesai) ?>" required></div>
            </div>
            <div class="mb-3"><label class="form-label">Kode absen <span class="text-muted">(opsional)</span></label>
                <input type="text" name="kode_absen" class="form-control kode-kelas" value="<?= e($kode) ?>" maxlength="8" placeholder="Contoh: PY7K" autocomplete="off">
                <div class="form-text">Jika diisi, siswa harus mengetik kode ini untuk menandai Hadir. Tuliskan kodenya di papan tulis atau layar kelas supaya hanya siswa yang hadir yang tahu.</div></div>
            <button class="btn btn-primary">Simpan</button>
            <a class="btn btn-link" href="<?= $sesi ? 'absen_detail.php?id=' . (int) $sesi['id'] : 'kelas_detail.php?id=' . $kelasId . '&tab=absensi' ?>">Batal</a>
        </form>
    </div></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
