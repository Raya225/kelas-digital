<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('siswa');

$soal = ambil_soal_game($pdo, id_get() ?: id_post());
if (!$soal) {
    http_response_code(404);
    exit('Soal tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $soal['kelas_id']); // pastikan siswa ini anggota kelasnya
$kelasId = (int) $kelas['id'];
$soalId = (int) $soal['id'];
$kunci = pecah_baris_kode($soal['kode_benar']);
$total = count($kunci);
$kembali = 'kelas_detail.php?id=' . $kelasId . '&tab=game';
$kelasTeks = ((int) $soal['tampil_kode'] === 1) ? '' : 'teks';

if (!isset($_SESSION['game']) || !is_array($_SESSION['game'])) {
    $_SESSION['game'] = array();
}

// Riwayat siswa untuk soal ini
$s = $pdo->prepare('SELECT COUNT(*) AS jml, MAX(nilai) AS terbaik FROM skor_game WHERE soal_id = ? AND siswa_id = ?');
$s->execute(array($soalId, user_id()));
$riwayat = $s->fetch();

$hasil = null; // diisi jika siswa baru saja mengumpulkan jawaban

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

    $sesi = isset($_SESSION['game'][$soalId]) ? $_SESSION['game'][$soalId] : null;
    $kiriman = post('urutan');
    $idKiriman = ($kiriman === '') ? array() : explode(',', $kiriman);

    // Kiriman harus berupa permutasi 0..n-1 dari susunan yang tadi ditampilkan
    $valid = $sesi && count($idKiriman) === $total && count($sesi['perm']) === $total;
    if ($valid) {
        $dilihat = array();
        foreach ($idKiriman as $v) {
            if (!ctype_digit($v) || (int) $v >= $total || isset($dilihat[(int) $v])) {
                $valid = false;
                break;
            }
            $dilihat[(int) $v] = true;
        }
    }
    if (!$valid) {
        set_flash('warning', 'Sesi permainan sudah berakhir. Silakan mulai lagi.');
        redirect('game_main.php?id=' . $soalId);
    }

    $susunan = array();
    $benar = 0;
    foreach ($idKiriman as $posisi => $v) {
        $teks = $kunci[$sesi['perm'][(int) $v]];
        $cocok = ($teks === $kunci[$posisi]);
        if ($cocok) {
            $benar++;
        }
        $susunan[] = array('teks' => $teks, 'cocok' => $cocok);
    }
    $nilai = round($benar / $total * 100, 2);
    $durasi = max(0, min(86400, time() - (int) $sesi['mulai']));

    $pdo->prepare('INSERT INTO skor_game (soal_id, siswa_id, nilai, benar, total, durasi_detik) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute(array($soalId, user_id(), $nilai, $benar, $total, $durasi));
    unset($_SESSION['game'][$soalId]);

    $s->execute(array($soalId, user_id()));
    $riwayat = $s->fetch();
    $hasil = array('susunan' => $susunan, 'benar' => $benar, 'nilai' => $nilai, 'durasi' => $durasi);
} else {
    // Tampilan awal / coba lagi: acak baris dan simpan susunannya di session
    $perm = urutan_acak($total);
    $_SESSION['game'][$soalId] = array('perm' => $perm, 'mulai' => time());
}

$judul_halaman = $soal['judul'];
require __DIR__ . '/../includes/header.php';
?>
<a class="small text-decoration-none" href="<?= e($kembali) ?>">&larr; Kembali ke kelas</a>
<div class="card shadow-sm my-3"><div class="card-body">
    <span class="badge text-bg-info mb-2"><?= e($soal['nama_level']) ?></span>
    <?php if ($soal['tema']): ?><span class="badge text-bg-warning mb-2">Tema: <?= e($soal['tema']) ?></span><?php endif; ?>
    <h3 class="mb-1"><?= e($soal['judul']) ?></h3>
    <div class="text-muted"><?= $soal['instruksi'] ? teks_html((string) $soal['instruksi']) : 'Seret dan susun potongan berikut sampai urutannya benar, lalu klik Kumpulkan Jawaban.' ?></div>
    <div class="small text-muted mt-2">Percobaan sebelumnya: <?= (int) $riwayat['jml'] ?> · Nilai terbaik: <?= $riwayat['terbaik'] === null ? '-' : e(angka($riwayat['terbaik'])) ?></div>
</div></div>

<?php if ($hasil): ?>
    <div class="card shadow-sm mb-3"><div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-4 mb-3">
            <div><div class="skor-besar"><?= e(angka($hasil['nilai'])) ?></div><div class="small text-muted">nilai percobaan ini</div></div>
            <div>
                <div class="fw-semibold"><?= (int) $hasil['benar'] ?> dari <?= $total ?> bagian sudah di posisi yang benar</div>
                <div class="small text-muted">Waktu pengerjaan: <?= (int) floor($hasil['durasi'] / 60) ?> menit <?= (int) ($hasil['durasi'] % 60) ?> detik</div>
            </div>
        </div>
        <?php if ($hasil['benar'] === $total): ?>
            <div class="alert alert-success py-2">Hebat! Semua bagian sudah tersusun dengan benar.</div>
        <?php else: ?>
            <div class="alert alert-warning py-2">Masih ada bagian yang belum tepat posisinya (ditandai merah). Pikirkan urutannya sekali lagi, lalu coba lagi.</div>
        <?php endif; ?>
        <ol class="kode-baris-daftar mb-3">
            <?php foreach ($hasil['susunan'] as $b): ?>
                <li class="kode-baris <?= $b['cocok'] ? 'benar' : 'salah' ?>">
                    <span class="tanda" aria-hidden="true"><?= $b['cocok'] ? '✓' : '✗' ?></span>
                    <code class="<?= $kelasTeks ?>"><?= e($b['teks']) ?></code>
                    <span class="visually-hidden"><?= $b['cocok'] ? 'posisi benar' : 'posisi salah' ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php if ($soal['pembahasan']): ?>
            <div class="border-top pt-3 mb-3"><h6>Pembahasan</h6><div class="text-muted small"><?= teks_html((string) $soal['pembahasan']) ?></div></div>
        <?php endif; ?>
        <a class="btn btn-primary" href="game_main.php?id=<?= $soalId ?>">Coba lagi</a>
        <a class="btn btn-outline-secondary" href="<?= e($kembali) ?>">Selesai</a>
    </div></div>
<?php else: ?>
    <form method="post" id="form-game" class="card shadow-sm"><div class="card-body">
        <?= input_csrf() ?>
        <input type="hidden" name="id" value="<?= $soalId ?>">
        <input type="hidden" name="urutan" id="urutan" value="">
        <p class="small text-muted mb-3">Seret ke atas atau ke bawah. Di layar sentuh, tahan sebentar lalu geser, atau pakai tombol panah.</p>
        <ol class="kode-baris-daftar mb-3" id="daftar-kode">
            <?php foreach ($perm as $posisi => $asli): ?>
                <li class="kode-baris" data-id="<?= (int) $posisi ?>">
                    <span class="grip" aria-hidden="true">⠿</span>
                    <code class="<?= $kelasTeks ?>"><?= e($kunci[$asli]) ?></code>
                    <span class="geser">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-arah="-1" aria-label="Naikkan baris">▲</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-arah="1" aria-label="Turunkan baris">▼</button>
                    </span>
                </li>
            <?php endforeach; ?>
        </ol>
        <button class="btn btn-primary">Kumpulkan Jawaban</button>
        <a class="btn btn-link" href="<?= e($kembali) ?>">Batal</a>
    </div></form>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
    (function () {
        var daftar = document.getElementById('daftar-kode');
        if (window.Sortable) {
            Sortable.create(daftar, { animation: 150, ghostClass: 'sortable-ghost', chosenClass: 'sortable-chosen', delay: 120, delayOnTouchOnly: true, touchStartThreshold: 4, filter: '.geser', preventOnFilter: false });
        }
        daftar.addEventListener('click', function (e) {
            var tombol = e.target.closest('[data-arah]');
            if (!tombol) { return; }
            var baris = tombol.closest('li');
            if (tombol.getAttribute('data-arah') === '-1' && baris.previousElementSibling) {
                daftar.insertBefore(baris, baris.previousElementSibling);
            } else if (tombol.getAttribute('data-arah') === '1' && baris.nextElementSibling) {
                daftar.insertBefore(baris.nextElementSibling, baris);
            }
        });
        document.getElementById('form-game').addEventListener('submit', function () {
            var ids = [];
            var item = daftar.querySelectorAll('li');
            for (var i = 0; i < item.length; i++) { ids.push(item[i].getAttribute('data-id')); }
            document.getElementById('urutan').value = ids.join(',');
        });
    })();
    </script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
