<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$id = id_get('id');
$kelas = $id ? wajib_kelas($pdo, $id) : null;
$nama = $kelas ? $kelas['nama'] : '';
$deskripsi = $kelas ? (string) $kelas['deskripsi'] : '';
$errors = array();

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $nama = post('nama');
    $deskripsi = post('deskripsi');

    if (panjang_teks($nama) < 3 || panjang_teks($nama) > 150) {
        $errors[] = 'Nama kelas harus 3–150 karakter.';
    }
    if (panjang_teks($deskripsi) > 2000) {
        $errors[] = 'Deskripsi maksimal 2000 karakter.';
    }

    if (!$errors) {
        if ($kelas) {
            $pdo->prepare('UPDATE kelas SET nama = ?, deskripsi = ? WHERE id = ? AND guru_id = ?')
                ->execute(array($nama, $deskripsi === '' ? null : $deskripsi, $kelas['id'], user_id()));
            set_flash('success', 'Kelas berhasil diperbarui.');
            redirect('kelas_detail.php?id=' . (int) $kelas['id']);
        }
        $kode = buat_kode_kelas($pdo);
        $pdo->prepare('INSERT INTO kelas (guru_id, nama, deskripsi, kode_kelas) VALUES (?, ?, ?, ?)')
            ->execute(array(user_id(), $nama, $deskripsi === '' ? null : $deskripsi, $kode));
        set_flash('success', 'Kelas dibuat. Bagikan kode ' . $kode . ' kepada siswa.');
        redirect('kelas_detail.php?id=' . (int) $pdo->lastInsertId());
    }
}

$judul_halaman = $kelas ? 'Edit Kelas' : 'Buat Kelas';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7">
    <div class="card shadow-sm"><div class="card-body p-4">
        <h4 class="mb-3"><?= e($judul_halaman) ?></h4>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post">
            <?= input_csrf() ?>
            <div class="mb-3"><label class="form-label">Nama kelas</label>
                <input type="text" name="nama" class="form-control" value="<?= e($nama) ?>" maxlength="150" required></div>
            <div class="mb-3"><label class="form-label">Deskripsi <span class="text-muted">(opsional)</span></label>
                <textarea name="deskripsi" rows="4" class="form-control" maxlength="2000"><?= e($deskripsi) ?></textarea></div>
            <button class="btn btn-primary">Simpan</button>
            <a class="btn btn-link" href="<?= $kelas ? 'kelas_detail.php?id=' . (int) $kelas['id'] : 'dashboard.php' ?>">Batal</a>
        </form>
    </div></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
