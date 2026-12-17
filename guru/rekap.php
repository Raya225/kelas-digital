<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

$kelas = wajib_kelas($pdo, id_get('kelas_id'));
$kelasId = (int) $kelas['id'];
$rekap = hitung_rekap($pdo, $kelasId);
$bobot = $rekap['bobot'];
$baris = $rekap['baris'];

// Ringkasan kelas
$nilaiAda = array();
$tuntas = 0;
foreach ($baris as $r) {
    if ($r['akhir'] !== null) {
        $nilaiAda[] = $r['akhir'];
    }
    if ($r['tuntas']) {
        $tuntas++;
    }
}
$rataKelas = $nilaiAda ? array_sum($nilaiAda) / count($nilaiAda) : null;
$tertinggi = $nilaiAda ? max($nilaiAda) : null;
$terendah = $nilaiAda ? min($nilaiAda) : null;

$judul_halaman = 'Rekap Nilai — ' . $kelas['nama'];
require __DIR__ . '/../includes/header.php';
?>
<div class="no-print"><a class="small text-decoration-none" href="kelas_detail.php?id=<?= $kelasId ?>&tab=tugas">&larr; Kembali ke kelas</a></div>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 my-3">
    <div>
        <h2 class="mb-1">Rekap Nilai</h2>
        <div class="text-muted"><?= e($kelas['nama']) ?> · <?= count($baris) ?> siswa · dibuat <?= e(tgl(date('Y-m-d H:i:s'))) ?></div>
    </div>
    <div class="d-flex gap-2 no-print">
        <a class="btn btn-primary" href="rekap_unduh.php?kelas_id=<?= $kelasId ?>">Unduh Excel (CSV)</a>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
</div>

<?php if (!$baris): ?>
    <div class="alert alert-light border">Belum ada siswa di kelas ini. Bagikan kode kelas <strong class="kode-kelas"><?= e($kelas['kode_kelas']) ?></strong>.</div>
<?php else: ?>

<div class="kd-ringkas-grid mb-4">
    <div class="card shadow-sm"><div class="card-body py-3"><div class="small text-muted">Rata-rata kelas</div><div class="fs-3 fw-bold"><?= e(angka($rataKelas)) ?></div></div></div>
    <div class="card shadow-sm"><div class="card-body py-3"><div class="small text-muted">Tertinggi / terendah</div><div class="fs-3 fw-bold"><?= e(angka($tertinggi)) ?> / <?= e(angka($terendah)) ?></div></div></div>
    <div class="card shadow-sm"><div class="card-body py-3"><div class="small text-muted">Tuntas (KKM <?= (int) $bobot['kkm'] ?>)</div><div class="fs-3 fw-bold"><?= $tuntas ?> <span class="fs-6 text-muted">dari <?= count($baris) ?></span></div></div></div>
</div>

<div class="table-responsive mb-4"><table class="table table-striped bg-white align-middle rekap-tabel">
    <thead><tr>
        <th>#</th><th>Nama</th>
        <th class="text-center">Tugas<br><small class="fw-normal"><?= (int) $bobot['bobot_tugas'] ?>%</small></th>
        <th class="text-center">Game<br><small class="fw-normal"><?= (int) $bobot['bobot_game'] ?>%</small></th>
        <th class="text-center">Kehadiran<br><small class="fw-normal"><?= (int) $bobot['bobot_absen'] ?>%</small></th>
        <th class="text-center">H / I / S / A</th>
        <th class="text-center">Percobaan game</th>
        <th class="text-center">Nilai Akhir</th><th>Keterangan</th>
    </tr></thead>
    <tbody>
    <?php foreach ($baris as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($r['nama']) ?></td>
            <td class="text-center"><?= e(angka($r['rata_tugas'])) ?></td>
            <td class="text-center"><?= e(angka($r['rata_game'])) ?></td>
            <td class="text-center"><?= $r['persen_hadir'] === null ? '-' : e(angka($r['persen_hadir'], 0)) . '%' ?></td>
            <td class="text-center small"><?= (int) $r['absen']['hadir'] ?> / <?= (int) $r['absen']['izin'] ?> / <?= (int) $r['absen']['sakit'] ?> / <?= (int) $r['absen']['alpha'] ?></td>
            <td class="text-center"><?= (int) $r['percobaan'] ?></td>
            <td class="text-center fw-bold <?= ($r['akhir'] !== null && !$r['tuntas']) ? 'angka-rendah' : '' ?>"><?= e(angka($r['akhir'])) ?></td>
            <td><?php if ($r['akhir'] === null): ?><span class="badge text-bg-secondary">Belum ada data</span>
                <?php elseif ($r['tuntas']): ?><span class="badge text-bg-success">Tuntas</span>
                <?php else: ?><span class="badge text-bg-danger">Belum tuntas</span><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>

<details class="mb-4">
    <summary class="fw-semibold mb-2">Rincian nilai per tugas dan per soal game</summary>
    <div class="table-responsive"><table class="table table-sm table-striped bg-white align-middle rekap-tabel">
        <thead><tr>
            <th>Nama</th>
            <?php foreach ($rekap['tugas'] as $t): ?><th class="text-center" title="Tugas"><?= e(pangkas($t['judul'], 18)) ?></th><?php endforeach; ?>
            <?php foreach ($rekap['soal'] as $so): ?><th class="text-center" title="Game"><?= e(pangkas($so['judul'], 18)) ?></th><?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr>
                <td><?= e($r['nama']) ?></td>
                <?php foreach ($rekap['tugas'] as $t): $c = $r['tugas'][(int) $t['id']]; ?>
                    <td class="text-center">
                        <?php if ($c['ket'] === 'menunggu'): ?><span class="text-muted small">menunggu nilai</span>
                        <?php elseif ($c['ket'] === 'belum'): ?><span class="text-muted small">belum</span>
                        <?php elseif ($c['ket'] === 'kosong'): ?><span class="angka-rendah" title="Tidak dikumpulkan setelah tenggat">0</span>
                        <?php else: ?><?= e(angka($c['nilai'])) ?><?php endif; ?>
                    </td>
                <?php endforeach; ?>
                <?php foreach ($rekap['soal'] as $so): $c = $r['soal'][(int) $so['id']]; ?>
                    <td class="text-center"><?= $c['nilai'] === null ? '<span class="text-muted small">belum</span>' : e(angka($c['nilai'])) . ' <span class="text-muted small">(' . (int) $c['jml'] . 'x)</span>' ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</details>
<?php endif; ?>

<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <h6 class="mb-1">Pengaturan bobot</h6>
    <p class="small text-muted">Total bobot harus 100. Komponen yang belum punya data (misalnya belum ada soal game) otomatis dilewati dan bobotnya dibagi ke komponen lain.</p>
    <form method="post" action="rekap_simpan.php" class="row g-2 align-items-end">
        <?= input_csrf() ?><input type="hidden" name="kelas_id" value="<?= $kelasId ?>">
        <div class="col-6 col-md-2"><label class="form-label">Tugas (%)</label><input type="number" name="bobot_tugas" class="form-control" min="0" max="100" value="<?= (int) $bobot['bobot_tugas'] ?>" required></div>
        <div class="col-6 col-md-2"><label class="form-label">Game (%)</label><input type="number" name="bobot_game" class="form-control" min="0" max="100" value="<?= (int) $bobot['bobot_game'] ?>" required></div>
        <div class="col-6 col-md-2"><label class="form-label">Kehadiran (%)</label><input type="number" name="bobot_absen" class="form-control" min="0" max="100" value="<?= (int) $bobot['bobot_absen'] ?>" required></div>
        <div class="col-6 col-md-2"><label class="form-label">KKM</label><input type="number" name="kkm" class="form-control" min="0" max="100" value="<?= (int) $bobot['kkm'] ?>" required></div>
        <div class="col-12 col-md-4"><button class="btn btn-primary">Simpan Bobot</button></div>
    </form>
</div></div>

<div class="small text-muted">
    <strong>Cara hitung.</strong> Tugas: rata-rata tugas yang sudah dinilai, tugas lewat tenggat yang tidak dikumpulkan dihitung 0.
    Game: rata-rata skor terbaik tiap soal, soal yang belum dikerjakan dihitung 0.
    Kehadiran: Hadir dibagi seluruh sesi yang sudah ditutup (tidak mengisi = Alpha).
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
