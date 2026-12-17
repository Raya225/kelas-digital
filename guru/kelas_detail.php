<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$kelas = wajib_kelas($pdo, id_get());
$kelasId = (int) $kelas['id'];
$tab = (isset($_GET['tab']) && in_array($_GET['tab'], array('forum', 'tugas', 'game', 'absensi', 'anggota'), true)) ? $_GET['tab'] : 'forum';

$s = $pdo->prepare(
    'SELECT t.*, (SELECT COUNT(*) FROM pengumpulan_tugas p WHERE p.tugas_id = t.id) AS jml_kumpul
     FROM tugas t WHERE t.kelas_id = ? ORDER BY t.dibuat_pada DESC'
);
$s->execute(array($kelasId));
$daftarTugas = $s->fetchAll();

$s = $pdo->prepare(
    'SELECT u.id, u.nama_lengkap, u.email, a.bergabung_pada FROM kelas_anggota a
     JOIN users u ON u.id = a.siswa_id WHERE a.kelas_id = ? ORDER BY u.nama_lengkap'
);
$s->execute(array($kelasId));
$daftarSiswa = $s->fetchAll();

$daftarSoal = array();
$daftarSesi = array();
if ($tab === 'game') {
    $s = $pdo->prepare(
        'SELECT g.*, l.nama AS nama_level, l.urutan,
                (SELECT COUNT(DISTINCT k.siswa_id) FROM skor_game k WHERE k.soal_id = g.id) AS jml_main
         FROM soal_game g JOIN level_game l ON l.id = g.level_id WHERE g.kelas_id = ? ORDER BY l.urutan, g.id'
    );
    $s->execute(array($kelasId));
    $daftarSoal = $s->fetchAll();
}
if ($tab === 'absensi') {
    $s = $pdo->prepare(
        'SELECT z.*, (SELECT COUNT(*) FROM absensi a WHERE a.sesi_id = z.id AND a.status = \'hadir\') AS jml_hadir,
                (SELECT COUNT(*) FROM absensi a WHERE a.sesi_id = z.id) AS jml_isi
         FROM absensi_sesi z WHERE z.kelas_id = ? ORDER BY z.mulai DESC, z.id DESC'
    );
    $s->execute(array($kelasId));
    $daftarSesi = $s->fetchAll();
}
$jmlSoal = (int) $pdo->query('SELECT COUNT(*) FROM soal_game WHERE kelas_id = ' . $kelasId)->fetchColumn();
$jmlSesi = (int) $pdo->query('SELECT COUNT(*) FROM absensi_sesi WHERE kelas_id = ' . $kelasId)->fetchColumn();

$judul_halaman = $kelas['nama'];
require __DIR__ . '/../includes/header.php';
?>
<div class="card shadow-sm mb-4 kd-class-cover"><div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div>
        <h3 class="mb-1"><?= e($kelas['nama']) ?></h3>
        <div class="text-muted"><?= teks_html((string) $kelas['deskripsi']) ?></div>
        <div class="mt-2">Kode kelas:
            <span class="kode-kelas fs-5 fw-bold"><?= e($kelas['kode_kelas']) ?></span>
            <button type="button" class="btn btn-sm btn-outline-secondary ms-1" data-salin="<?= e($kelas['kode_kelas']) ?>">Salin</button>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="kelas_form.php?id=<?= $kelasId ?>">Edit Kelas</a>
        <form method="post" action="kelas_hapus.php" data-konfirmasi="Hapus kelas ini beserta SEMUA postingan, tugas, nilai, dan lampirannya? Tindakan ini tidak bisa dibatalkan.">
            <?= input_csrf() ?><input type="hidden" name="id" value="<?= $kelasId ?>">
            <button class="btn btn-outline-danger">Hapus Kelas</button>
        </form>
    </div>
</div></div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $tab === 'forum' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=forum">Forum</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'tugas' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=tugas">Tugas (<?= count($daftarTugas) ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'game' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=game">Game (<?= $jmlSoal ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'absensi' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=absensi">Absensi (<?= $jmlSesi ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'anggota' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=anggota">Siswa (<?= count($daftarSiswa) ?>)</a></li>
    <li class="nav-item ms-md-auto"><a class="nav-link fw-semibold" href="rekap.php?kelas_id=<?= $kelasId ?>">Rekap Nilai &rarr;</a></li>
</ul>

<?php if ($tab === 'forum'): ?>
    <a class="btn btn-primary mb-3" href="post_form.php?kelas_id=<?= $kelasId ?>">+ Pengumuman / Materi</a>
    <?= tampil_forum($pdo, $kelas) ?>

<?php elseif ($tab === 'tugas'): ?>
    <a class="btn btn-primary mb-3" href="tugas_form.php?kelas_id=<?= $kelasId ?>">+ Buat Tugas</a>
    <?php if (!$daftarTugas): ?><div class="alert alert-light border">Belum ada tugas.</div><?php endif; ?>
    <?php foreach ($daftarTugas as $t): ?>
        <div class="card mb-2 shadow-sm"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="mb-1"><a class="text-decoration-none" href="tugas_detail.php?id=<?= (int) $t['id'] ?>"><?= e($t['judul']) ?></a></h6>
                <div class="small text-muted">Tenggat: <?= e(tgl($t['tenggat_waktu'])) ?>
                    <?php if (lewat_tenggat($t['tenggat_waktu'])): ?><span class="badge text-bg-secondary">Sudah lewat</span><?php endif; ?>
                    · Terkumpul <?= (int) $t['jml_kumpul'] ?>/<?= count($daftarSiswa) ?></div>
            </div>
            <div class="d-flex gap-1">
                <a class="btn btn-sm btn-primary" href="tugas_detail.php?id=<?= (int) $t['id'] ?>">Lihat & Nilai</a>
                <a class="btn btn-sm btn-outline-secondary" href="tugas_form.php?id=<?= (int) $t['id'] ?>">Edit</a>
                <form method="post" action="tugas_hapus.php" data-konfirmasi="Hapus tugas ini beserta semua pengumpulan siswa?">
                    <?= input_csrf() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
            </div>
        </div></div>
    <?php endforeach; ?>

<?php elseif ($tab === 'game'): ?>
    <a class="btn btn-primary mb-3" href="game_form.php?kelas_id=<?= $kelasId ?>">+ Buat Soal Game</a>
    <?php if (!$daftarSoal): ?><div class="alert alert-light border">Belum ada soal. Buat soal game susun urutan (drag and drop) dengan tema bebas agar siswa bisa berlatih.</div><?php endif; ?>
    <?php $levelSebelum = ''; foreach ($daftarSoal as $g): ?>
        <?php if ($g['nama_level'] !== $levelSebelum): $levelSebelum = $g['nama_level']; ?><h6 class="mt-3 mb-2 text-muted"><?= e($levelSebelum) ?></h6><?php endif; ?>
        <div class="card mb-2 shadow-sm"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="mb-1"><a class="text-decoration-none" href="game_detail.php?id=<?= (int) $g['id'] ?>"><?= e($g['judul']) ?></a></h6>
                <div class="small text-muted"><?= $g['tema'] ? 'Tema: ' . e($g['tema']) . ' · ' : '' ?><?= count(pecah_baris_kode($g['kode_benar'])) ?> bagian · Sudah dicoba <?= (int) $g['jml_main'] ?>/<?= count($daftarSiswa) ?> siswa</div>
            </div>
            <div class="d-flex gap-1">
                <a class="btn btn-sm btn-primary" href="game_detail.php?id=<?= (int) $g['id'] ?>">Lihat Hasil</a>
                <a class="btn btn-sm btn-outline-secondary" href="game_form.php?id=<?= (int) $g['id'] ?>">Edit</a>
                <form method="post" action="game_hapus.php" data-konfirmasi="Hapus soal ini beserta semua skor siswa?">
                    <?= input_csrf() ?><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
            </div>
        </div></div>
    <?php endforeach; ?>

<?php elseif ($tab === 'absensi'): ?>
    <a class="btn btn-primary mb-3" href="absen_form.php?kelas_id=<?= $kelasId ?>">+ Buka Sesi Absensi</a>
    <?php if (!$daftarSesi): ?><div class="alert alert-light border">Belum ada sesi absensi. Buat sesi, atur jendela waktunya, lalu siswa mengisi sendiri.</div><?php endif; ?>
    <?php foreach ($daftarSesi as $z): $st = status_sesi_absen($z); ?>
        <div class="card mb-2 shadow-sm"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="mb-1"><a class="text-decoration-none" href="absen_detail.php?id=<?= (int) $z['id'] ?>"><?= e($z['judul']) ?></a> <?= badge_sesi_absen($st) ?></h6>
                <div class="small text-muted"><?= e(tgl($z['mulai'])) ?> &ndash; <?= e(tgl($z['selesai'])) ?> · Hadir <?= (int) $z['jml_hadir'] ?>/<?= count($daftarSiswa) ?>
                    <?php if ($z['kode_absen']): ?> · Kode: <span class="kode-kelas"><?= e($z['kode_absen']) ?></span><?php endif; ?></div>
            </div>
            <div class="d-flex gap-1">
                <a class="btn btn-sm btn-primary" href="absen_detail.php?id=<?= (int) $z['id'] ?>">Lihat &amp; Ubah</a>
                <a class="btn btn-sm btn-outline-secondary" href="absen_form.php?id=<?= (int) $z['id'] ?>">Edit</a>
                <form method="post" action="absen_hapus.php" data-konfirmasi="Hapus sesi absensi ini beserta data kehadirannya?">
                    <?= input_csrf() ?><input type="hidden" name="id" value="<?= (int) $z['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
            </div>
        </div></div>
    <?php endforeach; ?>

<?php else: ?>
    <?php if (!$daftarSiswa): ?>
        <div class="alert alert-light border">Belum ada siswa. Bagikan kode kelas <strong class="kode-kelas"><?= e($kelas['kode_kelas']) ?></strong> agar siswa bisa bergabung.</div>
    <?php else: ?>
        <div class="table-responsive"><table class="table table-striped bg-white align-middle">
            <thead><tr><th>#</th><th>Nama</th><th>Email</th><th>Bergabung</th></tr></thead>
            <tbody>
            <?php foreach ($daftarSiswa as $i => $sw): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($sw['nama_lengkap']) ?></td><td><?= e($sw['email']) ?></td><td><?= e(tgl($sw['bergabung_pada'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
