<?php
/** Kepala halaman + navbar. Set $judul_halaman dan (jika perlu) $base sebelum meng-include. */
if (!isset($base)) {
    $base = '../';
}
if (!isset($judul_halaman)) {
    $judul_halaman = 'Kelas Digital';
}
$peran = user_role();
$daftarFlash = ambil_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul_halaman) ?> — Kelas Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e($base) ?>assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light kd-app">
<nav class="navbar navbar-expand-md navbar-dark bg-primary kd-nav">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url_dashboard($base)) ?>"><span class="kd-brand-mark" aria-hidden="true">▤</span> Kelas Digital</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto">
                <?php if ($peran === 'guru'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>guru/dashboard.php">Kelas Saya</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>guru/kelas_form.php">+ Buat Kelas</a></li>
                <?php elseif ($peran === 'siswa'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>siswa/dashboard.php">Kelas Saya</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>siswa/join.php">+ Gabung Kelas</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav align-items-md-center gap-md-2">
                <?php if ($peran !== ''): ?>
                    <li class="nav-item text-white small"><?= e(user_nama()) ?> <span class="badge bg-light text-primary"><?= e(ucfirst($peran)) ?></span></li>
                    <li class="nav-item">
                        <form method="post" action="<?= e($base) ?>auth/logout.php" class="m-0">
                            <?= input_csrf() ?>
                            <button class="btn btn-sm btn-outline-light">Keluar</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>auth/login.php">Masuk</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e($base) ?>auth/register.php">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
<?php foreach ($daftarFlash as $f): ?>
    <div class="alert alert-<?= e(in_array($f['tipe'], array('success', 'danger', 'warning', 'info'), true) ? $f['tipe'] : 'info') ?> alert-dismissible fade show" role="alert">
        <?= e($f['pesan']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endforeach; ?>
