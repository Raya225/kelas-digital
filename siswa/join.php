<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('siswa');

$kode = '';
$error = '';

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $kode = strtoupper(preg_replace('/\s+/', '', post('kode')));

    $s = $pdo->prepare('SELECT id, nama FROM kelas WHERE kode_kelas = ?');
    $s->execute(array($kode));
    $kelas = $s->fetch();

    if ($kode === '' || !$kelas) {
        $error = 'Kode kelas tidak ditemukan. Periksa kembali kode dari guru Anda.';
    } else {
        $s = $pdo->prepare('INSERT IGNORE INTO kelas_anggota (kelas_id, siswa_id) VALUES (?, ?)');
        $s->execute(array($kelas['id'], user_id()));
        set_flash($s->rowCount() ? 'success' : 'info', $s->rowCount() ? 'Berhasil bergabung ke kelas ' . $kelas['nama'] . '.' : 'Anda sudah tergabung di kelas ini.');
        redirect('kelas_detail.php?id=' . (int) $kelas['id']);
    }
}

$judul_halaman = 'Gabung Kelas';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <div class="card shadow-sm"><div class="card-body p-4">
        <h4 class="mb-3">Gabung kelas</h4>
        <?php if ($error !== ''): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= input_csrf() ?>
            <div class="mb-3"><label class="form-label">Kode kelas</label>
                <input type="text" name="kode" class="form-control form-control-lg kode-kelas text-uppercase" value="<?= e($kode) ?>" maxlength="32" placeholder="mis. A7K2QX" required autofocus></div>
            <button class="btn btn-primary w-100">Gabung</button>
        </form>
    </div></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
