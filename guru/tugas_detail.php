<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$s = $pdo->prepare('SELECT * FROM tugas WHERE id = ?');
$s->execute(array(id_get()));
$tugas = $s->fetch();
if (!$tugas) {
    http_response_code(404);
    exit('Tugas tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $tugas['kelas_id']);
$tugasId = (int) $tugas['id'];

// Semua siswa kelas, beserta pengumpulannya (jika ada).
$s = $pdo->prepare(
    'SELECT u.id AS siswa_id, u.nama_lengkap, p.id AS pid, p.isi, p.dikumpulkan_pada, p.nilai, p.umpan_balik, p.dinilai_pada
     FROM kelas_anggota a
     JOIN users u ON u.id = a.siswa_id
     LEFT JOIN pengumpulan_tugas p ON p.tugas_id = ? AND p.siswa_id = u.id
     WHERE a.kelas_id = ? ORDER BY u.nama_lengkap'
);
$s->execute(array($tugasId, (int) $kelas['id']));
$baris = $s->fetchAll();

$terkumpul = 0;
$dinilai = 0;
foreach ($baris as $b) {
    if ($b['pid']) {
        $terkumpul++;
        if ($b['nilai'] !== null) {
            $dinilai++;
        }
    }
}

$judul_halaman = $tugas['judul'];
require __DIR__ . '/../includes/header.php';
?>
<a href="kelas_detail.php?id=<?= (int) $kelas['id'] ?>&tab=tugas" class="small">&larr; <?= e($kelas['nama']) ?></a>

<div class="card shadow-sm my-3"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between gap-2">
        <div>
            <h4 class="mb-1"><?= e($tugas['judul']) ?></h4>
            <div class="small text-muted">Tenggat: <?= e(tgl($tugas['tenggat_waktu'])) ?>
                <?php if (lewat_tenggat($tugas['tenggat_waktu'])): ?><span class="badge text-bg-secondary">Sudah lewat</span><?php endif; ?></div>
        </div>
        <div><a class="btn btn-sm btn-outline-secondary" href="tugas_form.php?id=<?= $tugasId ?>">Edit Tugas</a></div>
    </div>
    <?php if ((string) $tugas['deskripsi'] !== ''): ?><div class="mt-3"><?= teks_html($tugas['deskripsi']) ?></div><?php endif; ?>
    <?= tampil_lampiran($pdo, 'tugas', $tugasId, false) ?>
</div></div>

<h5 class="mb-3">Pengumpulan siswa
    <span class="badge text-bg-primary"><?= $terkumpul ?>/<?= count($baris) ?> terkumpul</span>
    <span class="badge text-bg-success"><?= $dinilai ?> dinilai</span></h5>

<?php if (!$baris): ?><div class="alert alert-light border">Belum ada siswa di kelas ini.</div><?php endif; ?>

<?php foreach ($baris as $b): ?>
    <div class="card mb-3 shadow-sm" id="siswa-<?= (int) $b['siswa_id'] ?>"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <h6 class="mb-0"><?= e($b['nama_lengkap']) ?></h6>
            <?php if (!$b['pid']): ?>
                <span class="badge text-bg-secondary">Belum mengumpulkan</span>
            <?php else: ?>
                <span>
                    <?php if (lewat_tenggat($tugas['tenggat_waktu'], strtotime($b['dikumpulkan_pada']))): ?><span class="badge text-bg-danger">Terlambat</span><?php endif; ?>
                    <?php if ($b['nilai'] !== null): ?><span class="badge text-bg-success">Nilai: <?= e(rtrim(rtrim(number_format((float) $b['nilai'], 2, '.', ''), '0'), '.')) ?></span>
                    <?php else: ?><span class="badge text-bg-warning">Belum dinilai</span><?php endif; ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($b['pid']): ?>
            <div class="small text-muted mb-2">Dikumpulkan: <?= e(tgl($b['dikumpulkan_pada'])) ?></div>
            <?php if ((string) $b['isi'] !== ''): ?><div class="border rounded p-2 bg-light mb-2"><?= teks_html($b['isi']) ?></div><?php endif; ?>
            <?= tampil_lampiran($pdo, 'pengumpulan', (int) $b['pid'], false) ?>

            <form method="post" action="nilai_simpan.php" class="row g-2 mt-2">
                <?= input_csrf() ?>
                <input type="hidden" name="pengumpulan_id" value="<?= (int) $b['pid'] ?>">
                <div class="col-md-2"><label class="form-label small mb-0">Nilai (0–100)</label>
                    <input type="number" name="nilai" class="form-control" min="0" max="100" step="0.01" value="<?= $b['nilai'] !== null ? e($b['nilai']) : '' ?>" required></div>
                <div class="col-md-8"><label class="form-label small mb-0">Umpan balik <span class="text-muted">(opsional)</span></label>
                    <input type="text" name="umpan_balik" class="form-control" maxlength="2000" value="<?= e($b['umpan_balik']) ?>"></div>
                <div class="col-md-2 d-flex align-items-end"><button class="btn btn-success w-100">Simpan nilai</button></div>
            </form>
        <?php endif; ?>
    </div></div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
