<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('siswa');

$kelas = wajib_kelas($pdo, id_get());
$kelasId = (int) $kelas['id'];
$tab = (isset($_GET['tab']) && in_array($_GET['tab'], array('forum', 'tugas', 'game', 'absensi', 'nilai'), true)) ? $_GET['tab'] : 'forum';

$s = $pdo->prepare(
    'SELECT t.*, p.id AS pid, p.nilai, p.dikumpulkan_pada FROM tugas t
     LEFT JOIN pengumpulan_tugas p ON p.tugas_id = t.id AND p.siswa_id = ?
     WHERE t.kelas_id = ? ORDER BY t.dibuat_pada DESC'
);
$s->execute(array(user_id(), $kelasId));
$daftarTugas = $s->fetchAll();

$daftarSoal = array();
$daftarSesi = array();
$rekapSaya = null;
if ($tab === 'game') {
    $s = $pdo->prepare(
        'SELECT g.id, g.judul, g.tema, l.nama AS nama_level,
                (SELECT MAX(k.nilai) FROM skor_game k WHERE k.soal_id = g.id AND k.siswa_id = ?) AS terbaik,
                (SELECT COUNT(*) FROM skor_game k WHERE k.soal_id = g.id AND k.siswa_id = ?) AS jml
         FROM soal_game g JOIN level_game l ON l.id = g.level_id WHERE g.kelas_id = ? ORDER BY l.urutan, g.id'
    );
    $s->execute(array(user_id(), user_id(), $kelasId));
    $daftarSoal = $s->fetchAll();
}
if ($tab === 'absensi') {
    $s = $pdo->prepare(
        'SELECT z.*, a.status AS status_saya, a.keterangan AS ket_saya, a.waktu AS waktu_isi
         FROM absensi_sesi z LEFT JOIN absensi a ON a.sesi_id = z.id AND a.siswa_id = ?
         WHERE z.kelas_id = ? ORDER BY z.mulai DESC, z.id DESC'
    );
    $s->execute(array(user_id(), $kelasId));
    $daftarSesi = $s->fetchAll();
}
if ($tab === 'nilai') {
    $hasilRekap = hitung_rekap($pdo, $kelasId, user_id());
    $rekapSaya = $hasilRekap['baris'] ? $hasilRekap['baris'][0] : null;
}
$jmlSoal = (int) $pdo->query('SELECT COUNT(*) FROM soal_game WHERE kelas_id = ' . $kelasId)->fetchColumn();
$jmlSesi = (int) $pdo->query('SELECT COUNT(*) FROM absensi_sesi WHERE kelas_id = ' . $kelasId)->fetchColumn();

$judul_halaman = $kelas['nama'];
require __DIR__ . '/../includes/header.php';
?>
<div class="card shadow-sm mb-4 kd-class-cover"><div class="card-body">
    <h3 class="mb-1"><?= e($kelas['nama']) ?></h3>
    <div class="text-muted small mb-2">Guru: <?= e($kelas['nama_guru']) ?></div>
    <div><?= teks_html((string) $kelas['deskripsi']) ?></div>
</div></div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $tab === 'forum' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=forum">Forum</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'tugas' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=tugas">Tugas (<?= count($daftarTugas) ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'game' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=game">Game (<?= $jmlSoal ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'absensi' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=absensi">Absensi (<?= $jmlSesi ?>)</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'nilai' ? 'active' : '' ?>" href="?id=<?= $kelasId ?>&tab=nilai">Nilai Saya</a></li>
</ul>

<?php if ($tab === 'forum'): ?>
    <?= tampil_forum($pdo, $kelas) ?>
<?php elseif ($tab === 'game'): ?>
    <?php if (!$daftarSoal): ?><div class="alert alert-light border">Guru belum membuat soal game di kelas ini.</div><?php endif; ?>
    <?php $levelSebelum = ''; foreach ($daftarSoal as $g): ?>
        <?php if ($g['nama_level'] !== $levelSebelum): $levelSebelum = $g['nama_level']; ?><h6 class="mt-3 mb-2 text-muted"><?= e($levelSebelum) ?></h6><?php endif; ?>
        <a href="game_main.php?id=<?= (int) $g['id'] ?>" class="text-decoration-none text-reset">
            <div class="card mb-2 shadow-sm kartu-kelas"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div><h6 class="mb-1"><?= e($g['judul']) ?></h6>
                    <div class="small text-muted"><?= $g['tema'] ? 'Tema: ' . e($g['tema']) . ' · ' : '' ?><?= (int) $g['jml'] ?> kali dicoba</div></div>
                <div>
                    <?php if ((int) $g['jml'] === 0): ?><span class="badge text-bg-warning">Belum dimainkan</span>
                    <?php elseif ((float) $g['terbaik'] >= 100): ?><span class="badge text-bg-success">Sempurna (100)</span>
                    <?php else: ?><span class="badge text-bg-info">Terbaik: <?= e(angka($g['terbaik'])) ?></span><?php endif; ?>
                </div>
            </div></div>
        </a>
    <?php endforeach; ?>

<?php elseif ($tab === 'absensi'): ?>
    <?php if (!$daftarSesi): ?><div class="alert alert-light border">Guru belum membuka sesi absensi.</div><?php endif; ?>
    <?php foreach ($daftarSesi as $z): $st = status_sesi_absen($z); ?>
        <div class="card mb-2 shadow-sm"><div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <h6 class="mb-1"><?= e($z['judul']) ?> <?= badge_sesi_absen($st) ?></h6>
                    <div class="small text-muted"><?= e(tgl($z['mulai'])) ?> &ndash; <?= e(tgl($z['selesai'])) ?></div>
                </div>
                <div>
                    <?php if ($z['status_saya']): ?><?= badge_status_absen($z['status_saya']) ?>
                    <?php elseif ($st === 'tutup'): ?><?= badge_status_absen('alpha') ?> <span class="small text-muted">tidak mengisi</span>
                    <?php elseif ($st === 'belum'): ?><span class="small text-muted">Belum bisa diisi</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($z['status_saya'] && $z['ket_saya']): ?><div class="small text-muted mt-1">Keterangan: <?= e($z['ket_saya']) ?></div><?php endif; ?>
            <?php if ($st === 'buka' && !$z['status_saya']): ?>
                <form method="post" action="absen_isi.php" class="row g-2 align-items-end mt-2">
                    <?= input_csrf() ?><input type="hidden" name="sesi_id" value="<?= (int) $z['id'] ?>">
                    <div class="col-6 col-md-3"><label class="form-label small mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="hadir">Hadir</option><option value="izin">Izin</option><option value="sakit">Sakit</option>
                        </select></div>
                    <?php if ($z['kode_absen']): ?>
                        <div class="col-6 col-md-3"><label class="form-label small mb-1">Kode absen (untuk Hadir)</label>
                            <input type="text" name="kode" class="form-control form-control-sm kode-kelas" maxlength="8" autocomplete="off"></div>
                    <?php endif; ?>
                    <div class="col-12 col-md-3"><label class="form-label small mb-1">Keterangan (wajib untuk izin/sakit)</label>
                        <input type="text" name="keterangan" class="form-control form-control-sm" maxlength="255"></div>
                    <div class="col-12 col-md-3"><button class="btn btn-sm btn-primary w-100">Kirim Absensi</button></div>
                </form>
            <?php endif; ?>
        </div></div>
    <?php endforeach; ?>

<?php elseif ($tab === 'nilai'): ?>
    <?php if (!$rekapSaya): ?><div class="alert alert-light border">Data nilai belum tersedia.</div>
    <?php else: $bb = $hasilRekap['bobot']; ?>
        <div class="card shadow-sm mb-3"><div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-4">
                <div><div class="skor-besar"><?= e(angka($rekapSaya['akhir'])) ?></div><div class="small text-muted">nilai akhir sementara</div></div>
                <div>
                    <?php if ($rekapSaya['akhir'] === null): ?><span class="badge text-bg-secondary">Belum ada data</span>
                    <?php elseif ($rekapSaya['tuntas']): ?><span class="badge text-bg-success">Tuntas (KKM <?= (int) $bb['kkm'] ?>)</span>
                    <?php else: ?><span class="badge text-bg-danger">Belum tuntas (KKM <?= (int) $bb['kkm'] ?>)</span><?php endif; ?>
                </div>
            </div>
        </div></div>
        <div class="table-responsive"><table class="table bg-white align-middle">
            <thead><tr><th>Komponen</th><th class="text-center">Bobot</th><th class="text-center">Nilai</th></tr></thead>
            <tbody>
                <tr><td>Tugas</td><td class="text-center"><?= (int) $bb['bobot_tugas'] ?>%</td><td class="text-center"><?= e(angka($rekapSaya['rata_tugas'])) ?></td></tr>
                <tr><td>Game susun urutan <span class="small text-muted">(<?= (int) $rekapSaya['percobaan'] ?> percobaan)</span></td><td class="text-center"><?= (int) $bb['bobot_game'] ?>%</td><td class="text-center"><?= e(angka($rekapSaya['rata_game'])) ?></td></tr>
                <tr><td>Kehadiran <span class="small text-muted">(H <?= (int) $rekapSaya['absen']['hadir'] ?> · I <?= (int) $rekapSaya['absen']['izin'] ?> · S <?= (int) $rekapSaya['absen']['sakit'] ?> · A <?= (int) $rekapSaya['absen']['alpha'] ?>)</span></td><td class="text-center"><?= (int) $bb['bobot_absen'] ?>%</td><td class="text-center"><?= $rekapSaya['persen_hadir'] === null ? '-' : e(angka($rekapSaya['persen_hadir'], 0)) . '%' ?></td></tr>
            </tbody>
        </table></div>
        <div class="small text-muted">Nilai ini dihitung otomatis dan bisa berubah saat guru menilai tugas atau kamu menambah skor game. Tugas yang belum dikumpulkan setelah tenggat dihitung 0.</div>
    <?php endif; ?>

<?php else: ?>
    <?php if (!$daftarTugas): ?><div class="alert alert-light border">Belum ada tugas.</div><?php endif; ?>
    <?php foreach ($daftarTugas as $t): ?>
        <a href="tugas_detail.php?id=<?= (int) $t['id'] ?>" class="text-decoration-none text-reset">
            <div class="card mb-2 shadow-sm kartu-kelas"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-1"><?= e($t['judul']) ?></h6>
                    <div class="small text-muted">Tenggat: <?= e(tgl($t['tenggat_waktu'])) ?></div>
                </div>
                <div>
                    <?php if (!$t['pid']): ?>
                        <?php if (lewat_tenggat($t['tenggat_waktu'])): ?><span class="badge text-bg-danger">Belum dikumpulkan (lewat tenggat)</span>
                        <?php else: ?><span class="badge text-bg-warning">Belum dikumpulkan</span><?php endif; ?>
                    <?php elseif ($t['nilai'] !== null): ?>
                        <span class="badge text-bg-success">Nilai: <?= e(rtrim(rtrim(number_format((float) $t['nilai'], 2, '.', ''), '0'), '.')) ?></span>
                    <?php else: ?>
                        <span class="badge text-bg-info">Terkumpul, menunggu nilai</span>
                    <?php endif; ?>
                </div>
            </div></div>
        </a>
    <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
