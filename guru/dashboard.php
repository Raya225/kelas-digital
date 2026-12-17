<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$s = $pdo->prepare(
    'SELECT k.*,
        (SELECT COUNT(*) FROM kelas_anggota a WHERE a.kelas_id = k.id) AS jml_siswa,
        (SELECT COUNT(*) FROM tugas t WHERE t.kelas_id = k.id) AS jml_tugas
     FROM kelas k WHERE k.guru_id = ? ORDER BY k.dibuat_pada DESC'
);
$s->execute(array(user_id()));
$daftarKelas = $s->fetchAll();

$s = $pdo->prepare(
    'SELECT COUNT(*) FROM pengumpulan_tugas p JOIN tugas t ON t.id = p.tugas_id JOIN kelas k ON k.id = t.kelas_id
     WHERE k.guru_id = ? AND p.nilai IS NULL'
);
$s->execute(array(user_id()));
$belumDinilai = (int) $s->fetchColumn();

$judul_halaman = 'Dashboard Guru';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 kd-dashboard-banner">
    <div>
        <h3 class="mb-0">Halo, <?= e(user_nama()) ?> 👋</h3>
        <div class="text-muted">Kelola kelas, materi, dan tugas Anda.</div>
    </div>
    <a href="kelas_form.php" class="btn btn-primary">+ Buat Kelas</a>
</div>

<?php if ($belumDinilai > 0): ?>
    <div class="alert alert-warning">Ada <strong><?= $belumDinilai ?></strong> pengumpulan tugas yang belum dinilai.</div>
<?php endif; ?>

<?php if (!$daftarKelas): ?>
    <div class="alert alert-light border">Anda belum punya kelas. Klik <strong>+ Buat Kelas</strong> untuk memulai.</div>
<?php endif; ?>

<div class="row g-3">
<?php foreach ($daftarKelas as $k): ?>
    <div class="col-md-6 col-lg-4">
        <a href="kelas_detail.php?id=<?= (int) $k['id'] ?>" class="text-decoration-none text-reset">
            <div class="card h-100 shadow-sm kartu-kelas">
                <div class="card-body">
                    <h5 class="card-title"><?= e($k['nama']) ?></h5>
                    <p class="card-text text-muted small"><?= e(pangkas((string) $k['deskripsi'], 90)) ?></p>
                    <div class="small">Kode: <span class="kode-kelas fw-bold"><?= e($k['kode_kelas']) ?></span></div>
                </div>
                <div class="card-footer bg-white small text-muted">
                    👥 <?= (int) $k['jml_siswa'] ?> siswa · 📝 <?= (int) $k['jml_tugas'] ?> tugas
                </div>
            </div>
        </a>
    </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
