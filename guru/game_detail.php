<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$soal = ambil_soal_game($pdo, id_get());
if (!$soal) {
    http_response_code(404);
    exit('Soal tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $soal['kelas_id']);
$kelasId = (int) $kelas['id'];
$baris = pecah_baris_kode($soal['kode_benar']);

$s = $pdo->prepare(
    'SELECT u.id, u.nama_lengkap, COUNT(k.id) AS jml, MAX(k.nilai) AS terbaik, MAX(k.dibuat_pada) AS terakhir,
            MIN(k.durasi_detik) AS tercepat
     FROM kelas_anggota a JOIN users u ON u.id = a.siswa_id
     LEFT JOIN skor_game k ON k.siswa_id = u.id AND k.soal_id = ?
     WHERE a.kelas_id = ? GROUP BY u.id, u.nama_lengkap ORDER BY u.nama_lengkap'
);
$s->execute(array($soal['id'], $kelasId));
$daftarSkor = $s->fetchAll();
$sudahMain = 0;
foreach ($daftarSkor as $r) {
    if ((int) $r['jml'] > 0) {
        $sudahMain++;
    }
}

$judul_halaman = $soal['judul'];
require __DIR__ . '/../includes/header.php';
?>
<a class="small text-decoration-none" href="kelas_detail.php?id=<?= $kelasId ?>&tab=game">&larr; Kembali ke game kelas</a>
<div class="card shadow-sm my-3"><div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div>
        <span class="badge text-bg-info mb-2"><?= e($soal['nama_level']) ?></span>
        <?php if ($soal['tema']): ?><span class="badge text-bg-warning mb-2">Tema: <?= e($soal['tema']) ?></span><?php endif; ?>
        <h3 class="mb-1"><?= e($soal['judul']) ?></h3>
        <?php if ($soal['instruksi']): ?><div class="text-muted"><?= teks_html((string) $soal['instruksi']) ?></div><?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="game_form.php?id=<?= (int) $soal['id'] ?>">Edit</a>
        <form method="post" action="game_hapus.php" data-konfirmasi="Hapus soal ini beserta semua skor siswa?">
            <?= input_csrf() ?><input type="hidden" name="id" value="<?= (int) $soal['id'] ?>">
            <button class="btn btn-outline-danger">Hapus</button>
        </form>
    </div>
</div></div>

<div class="row g-4">
    <div class="col-lg-5">
        <h5>Kunci jawaban</h5>
        <?php if ((int) $soal['tampil_kode'] === 1): ?>
            <pre class="kode-pre"><?php foreach ($baris as $b) { echo e($b) . "\n"; } ?></pre>
        <?php else: ?>
            <ol class="bg-white border rounded-3 py-3 ps-5 pe-3"><?php foreach ($baris as $b) { echo '<li>' . e($b) . '</li>'; } ?></ol>
        <?php endif; ?>
        <?php if ($soal['pembahasan']): ?>
            <h6 class="mt-3">Pembahasan</h6>
            <div class="text-muted small"><?= teks_html((string) $soal['pembahasan']) ?></div>
        <?php endif; ?>
    </div>
    <div class="col-lg-7">
        <h5>Hasil siswa <span class="text-muted fs-6">(<?= $sudahMain ?>/<?= count($daftarSkor) ?> sudah mencoba)</span></h5>
        <?php if (!$daftarSkor): ?>
            <div class="alert alert-light border">Belum ada siswa di kelas ini.</div>
        <?php else: ?>
        <div class="table-responsive"><table class="table table-striped bg-white align-middle">
            <thead><tr><th>Nama</th><th class="text-center">Percobaan</th><th class="text-center">Nilai terbaik</th><th>Terakhir main</th></tr></thead>
            <tbody>
            <?php foreach ($daftarSkor as $r): ?>
                <tr>
                    <td><?= e($r['nama_lengkap']) ?></td>
                    <td class="text-center"><?= (int) $r['jml'] ?></td>
                    <td class="text-center"><?= (int) $r['jml'] > 0 ? e(angka($r['terbaik'])) : '<span class="text-muted">belum</span>' ?></td>
                    <td class="small text-muted"><?= (int) $r['jml'] > 0 ? e(tgl($r['terakhir'])) : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
