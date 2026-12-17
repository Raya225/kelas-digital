<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('siswa');

$s = $pdo->prepare(
    'SELECT k.*, u.nama_lengkap AS nama_guru FROM kelas_anggota a
     JOIN kelas k ON k.id = a.kelas_id JOIN users u ON u.id = k.guru_id
     WHERE a.siswa_id = ? ORDER BY a.bergabung_pada DESC'
);
$s->execute(array(user_id()));
$daftarKelas = $s->fetchAll();

// Tugas yang belum dikumpulkan (tenggat terdekat dulu).
$s = $pdo->prepare(
    'SELECT t.id, t.judul, t.tenggat_waktu, k.nama AS nama_kelas
     FROM tugas t
     JOIN kelas_anggota a ON a.kelas_id = t.kelas_id AND a.siswa_id = ?
     JOIN kelas k ON k.id = t.kelas_id
     LEFT JOIN pengumpulan_tugas p ON p.tugas_id = t.id AND p.siswa_id = ?
     WHERE p.id IS NULL
     ORDER BY (t.tenggat_waktu IS NULL), t.tenggat_waktu ASC LIMIT 8'
);
$s->execute(array(user_id(), user_id()));
$tugasBelum = $s->fetchAll();

$judul_halaman = 'Dashboard Siswa';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 kd-dashboard-banner">
    <div>
        <h3 class="mb-0">Halo, <?= e(user_nama()) ?> 👋</h3>
        <div class="text-muted">Kelas dan tugas Anda ada di sini.</div>
    </div>
    <a href="join.php" class="btn btn-primary">+ Gabung Kelas</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <h5>Kelas saya</h5>
        <?php if (!$daftarKelas): ?>
            <div class="alert alert-light border">Anda belum bergabung ke kelas mana pun. Minta kode kelas dari guru, lalu klik <strong>+ Gabung Kelas</strong>.</div>
        <?php endif; ?>
        <div class="row g-3">
        <?php foreach ($daftarKelas as $k): ?>
            <div class="col-md-6">
                <a href="kelas_detail.php?id=<?= (int) $k['id'] ?>" class="text-decoration-none text-reset">
                    <div class="card h-100 shadow-sm kartu-kelas"><div class="card-body">
                        <h5 class="card-title"><?= e($k['nama']) ?></h5>
                        <p class="card-text small text-muted mb-1">Guru: <?= e($k['nama_guru']) ?></p>
                        <p class="card-text small text-muted"><?= e(pangkas((string) $k['deskripsi'], 80)) ?></p>
                    </div></div>
                </a>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <h5>Tugas belum dikumpulkan</h5>
        <?php if (!$tugasBelum): ?><div class="alert alert-success py-2">Tidak ada tugas tertunda 🎉</div><?php endif; ?>
        <div class="list-group shadow-sm">
        <?php foreach ($tugasBelum as $t): ?>
            <a class="list-group-item list-group-item-action" href="tugas_detail.php?id=<?= (int) $t['id'] ?>">
                <div class="fw-semibold"><?= e($t['judul']) ?></div>
                <div class="small text-muted"><?= e($t['nama_kelas']) ?></div>
                <div class="small <?= lewat_tenggat($t['tenggat_waktu']) ? 'text-danger' : 'text-muted' ?>">
                    Tenggat: <?= e(tgl($t['tenggat_waktu'])) ?><?= lewat_tenggat($t['tenggat_waktu']) ? ' (lewat)' : '' ?></div>
            </a>
        <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
