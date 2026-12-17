<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$s = $pdo->prepare('SELECT * FROM absensi_sesi WHERE id = ?');
$s->execute(array(id_get()));
$sesi = $s->fetch();
if (!$sesi) {
    http_response_code(404);
    exit('Sesi absensi tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $sesi['kelas_id']);
$kelasId = (int) $kelas['id'];
$statusSesi = status_sesi_absen($sesi);

$s = $pdo->prepare(
    'SELECT u.id, u.nama_lengkap, a.status, a.keterangan, a.diisi_oleh, a.waktu
     FROM kelas_anggota k JOIN users u ON u.id = k.siswa_id
     LEFT JOIN absensi a ON a.siswa_id = u.id AND a.sesi_id = ?
     WHERE k.kelas_id = ? ORDER BY u.nama_lengkap'
);
$s->execute(array($sesi['id'], $kelasId));
$daftar = $s->fetchAll();

$hitung = array('hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'kosong' => 0);
foreach ($daftar as $r) {
    if ($r['status']) {
        $hitung[$r['status']]++;
    } elseif ($statusSesi === 'tutup') {
        $hitung['alpha']++;
    } else {
        $hitung['kosong']++;
    }
}

$judul_halaman = $sesi['judul'];
require __DIR__ . '/../includes/header.php';
?>
<a class="small text-decoration-none" href="kelas_detail.php?id=<?= $kelasId ?>&tab=absensi">&larr; Kembali ke absensi kelas</a>
<div class="card shadow-sm my-3"><div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div>
        <?= badge_sesi_absen($statusSesi) ?>
        <h3 class="mb-1 mt-2"><?= e($sesi['judul']) ?></h3>
        <div class="text-muted">Dibuka <?= e(tgl($sesi['mulai'])) ?> · Ditutup <?= e(tgl($sesi['selesai'])) ?></div>
        <?php if ($sesi['kode_absen']): ?>
            <div class="mt-2">Kode absen: <span class="kode-kelas fs-4 fw-bold"><?= e($sesi['kode_absen']) ?></span></div>
        <?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="absen_form.php?id=<?= (int) $sesi['id'] ?>">Edit</a>
        <form method="post" action="absen_hapus.php" data-konfirmasi="Hapus sesi absensi ini beserta data kehadirannya?">
            <?= input_csrf() ?><input type="hidden" name="id" value="<?= (int) $sesi['id'] ?>">
            <button class="btn btn-outline-danger">Hapus</button>
        </form>
    </div>
</div></div>

<div class="kd-ringkas-kecil mb-3">
    <span class="badge text-bg-success">Hadir <?= $hitung['hadir'] ?></span>
    <span class="badge text-bg-info">Izin <?= $hitung['izin'] ?></span>
    <span class="badge text-bg-warning">Sakit <?= $hitung['sakit'] ?></span>
    <span class="badge text-bg-danger">Alpha <?= $hitung['alpha'] ?></span>
    <?php if ($hitung['kosong'] > 0): ?><span class="badge text-bg-secondary">Belum mengisi <?= $hitung['kosong'] ?></span><?php endif; ?>
</div>

<?php if (!$daftar): ?>
    <div class="alert alert-light border">Belum ada siswa di kelas ini.</div>
<?php else: ?>
<form method="post" action="absen_set.php">
    <?= input_csrf() ?><input type="hidden" name="sesi_id" value="<?= (int) $sesi['id'] ?>">
    <div class="table-responsive"><table class="table table-striped bg-white align-middle">
        <thead><tr><th>#</th><th>Nama</th><th style="min-width:170px">Status</th><th>Keterangan</th><th>Diisi</th></tr></thead>
        <tbody>
        <?php foreach ($daftar as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($r['nama_lengkap']) ?></td>
                <td>
                    <select name="status[<?= (int) $r['id'] ?>]" class="form-select form-select-sm">
                        <option value=""><?= $statusSesi === 'tutup' ? 'Alpha (otomatis)' : 'Belum mengisi' ?></option>
                        <?php foreach (array('hadir', 'izin', 'sakit', 'alpha') as $st): ?>
                            <option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= e(label_status_absen($st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><input type="text" name="ket[<?= (int) $r['id'] ?>]" class="form-control form-control-sm" maxlength="255" value="<?= e((string) $r['keterangan']) ?>"></td>
                <td class="small text-muted"><?= $r['status'] ? e($r['diisi_oleh'] === 'guru' ? 'Guru' : 'Siswa') . ', ' . e(tgl($r['waktu'])) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <button class="btn btn-primary">Simpan Perubahan</button>
    <span class="small text-muted ms-2">Memilih "<?= $statusSesi === 'tutup' ? 'Alpha (otomatis)' : 'Belum mengisi' ?>" menghapus isian siswa.</span>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
