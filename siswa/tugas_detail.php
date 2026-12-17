<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('siswa');

$s = $pdo->prepare('SELECT * FROM tugas WHERE id = ?');
$s->execute(array(id_get()));
$tugas = $s->fetch();
if (!$tugas) {
    http_response_code(404);
    exit('Tugas tidak ditemukan.');
}
$kelas = wajib_kelas($pdo, (int) $tugas['kelas_id']); // siswa harus anggota kelas ini
$tugasId = (int) $tugas['id'];

function ambil_pengumpulan($pdo, $tugasId)
{
    $s = $pdo->prepare('SELECT * FROM pengumpulan_tugas WHERE tugas_id = ? AND siswa_id = ?');
    $s->execute(array($tugasId, user_id()));
    $r = $s->fetch();
    return $r ? $r : null;
}

$pengumpulan = ambil_pengumpulan($pdo, $tugasId);
$sudahDinilai = $pengumpulan && $pengumpulan['nilai'] !== null;
$errors = array();
$isi = $pengumpulan ? (string) $pengumpulan['isi'] : '';

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $isi = post('isi');

    if ($sudahDinilai) {
        $errors[] = 'Tugas sudah dinilai, sehingga tidak bisa diubah lagi.';
    }
    if (panjang_teks($isi) > 10000) {
        $errors[] = 'Jawaban teks maksimal 10.000 karakter.';
    }

    if (!$errors) {
        $adaLinkBaru = false;
        if (!empty($_POST['link_url']) && is_array($_POST['link_url'])) {
            foreach ($_POST['link_url'] as $u) {
                if (is_string($u) && trim($u) !== '') {
                    $adaLinkBaru = true;
                }
            }
        }
        $adaFileBaru = false;
        if (isset($_FILES['files']['error']) && is_array($_FILES['files']['error'])) {
            foreach ($_FILES['files']['error'] as $kode) {
                if ($kode !== UPLOAD_ERR_NO_FILE) {
                    $adaFileBaru = true;
                }
            }
        }
        $adaLama = $pengumpulan && (ambil_file_lampiran($pdo, 'pengumpulan', (int) $pengumpulan['id']) || ambil_link($pdo, 'pengumpulan', (int) $pengumpulan['id']));

        if ($isi === '' && !$adaLinkBaru && !$adaFileBaru && !$adaLama) {
            $errors[] = 'Isi jawaban, unggah file, atau tempel link terlebih dahulu.';
        }
    }

    if (!$errors) {
        if ($pengumpulan) {
            $pdo->prepare('UPDATE pengumpulan_tugas SET isi = ?, dikumpulkan_pada = NOW() WHERE id = ? AND siswa_id = ?')
                ->execute(array($isi === '' ? null : $isi, $pengumpulan['id'], user_id()));
            $pid = (int) $pengumpulan['id'];
        } else {
            $pdo->prepare('INSERT INTO pengumpulan_tugas (tugas_id, siswa_id, isi) VALUES (?, ?, ?)')
                ->execute(array($tugasId, user_id(), $isi === '' ? null : $isi));
            $pid = (int) $pdo->lastInsertId();
        }

        $errLampiran = simpan_lampiran_dari_post($pdo, 'pengumpulan', $pid, true);
        if ($errLampiran) {
            set_flash('warning', 'Jawaban tersimpan, tetapi sebagian lampiran gagal: ' . implode(' ', $errLampiran));
        } else {
            set_flash('success', 'Tugas berhasil dikumpulkan.');
        }
        redirect('tugas_detail.php?id=' . $tugasId);
    }
}

$judul_halaman = $tugas['judul'];
require __DIR__ . '/../includes/header.php';
?>
<a href="kelas_detail.php?id=<?= (int) $kelas['id'] ?>&tab=tugas" class="small">&larr; <?= e($kelas['nama']) ?></a>

<div class="card shadow-sm my-3"><div class="card-body">
    <h4 class="mb-1"><?= e($tugas['judul']) ?></h4>
    <div class="small <?= lewat_tenggat($tugas['tenggat_waktu']) ? 'text-danger' : 'text-muted' ?>">
        Tenggat: <?= e(tgl($tugas['tenggat_waktu'])) ?><?= lewat_tenggat($tugas['tenggat_waktu']) ? ' (sudah lewat — pengumpulan akan ditandai terlambat)' : '' ?></div>
    <?php if ((string) $tugas['deskripsi'] !== ''): ?><div class="mt-3"><?= teks_html($tugas['deskripsi']) ?></div><?php endif; ?>
    <?= tampil_lampiran($pdo, 'tugas', $tugasId, false) ?>
</div></div>

<div class="card shadow-sm"><div class="card-body">
    <h5 class="mb-3">Pengumpulan saya</h5>

    <?php if ($pengumpulan): ?>
        <div class="small text-muted mb-2">Terakhir dikumpulkan: <?= e(tgl($pengumpulan['dikumpulkan_pada'])) ?>
            <?php if (lewat_tenggat($tugas['tenggat_waktu'], strtotime($pengumpulan['dikumpulkan_pada']))): ?><span class="badge text-bg-danger">Terlambat</span><?php endif; ?></div>
    <?php endif; ?>

    <?php if ($sudahDinilai): ?>
        <div class="alert alert-success">
            <div class="fs-5">Nilai: <strong><?= e(rtrim(rtrim(number_format((float) $pengumpulan['nilai'], 2, '.', ''), '0'), '.')) ?></strong> / 100</div>
            <?php if ((string) $pengumpulan['umpan_balik'] !== ''): ?><div class="mt-1"><strong>Umpan balik guru:</strong> <?= teks_html($pengumpulan['umpan_balik']) ?></div><?php endif; ?>
        </div>
        <?php if ((string) $pengumpulan['isi'] !== ''): ?><div class="border rounded p-2 bg-light mb-2"><?= teks_html($pengumpulan['isi']) ?></div><?php endif; ?>
        <?= tampil_lampiran($pdo, 'pengumpulan', (int) $pengumpulan['id'], false) ?>
        <div class="text-muted small mt-2">Tugas yang sudah dinilai tidak dapat diubah.</div>
    <?php else: ?>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" enctype="multipart/form-data">
            <?= input_csrf() ?>
            <div class="mb-3"><label class="form-label">Jawaban / catatan <span class="text-muted">(opsional jika mengunggah file atau link)</span></label>
                <textarea name="isi" rows="5" class="form-control"><?= e($isi) ?></textarea></div>

            <?php if ($pengumpulan): ?>
                <div class="mb-3"><label class="form-label">Lampiran saat ini</label>
                    <?= tampil_lampiran($pdo, 'pengumpulan', (int) $pengumpulan['id'], true) ?: '<div class="text-muted small">Belum ada lampiran.</div>' ?></div>
            <?php endif; ?>

            <?= form_lampiran(true) ?>
            <button class="btn btn-primary"><?= $pengumpulan ? 'Perbarui pengumpulan' : 'Kumpulkan tugas' ?></button>
        </form>
        <?php if ($pengumpulan): ?><?= form_hapus_lampiran('siswa/tugas_detail.php?id=' . $tugasId) ?><?php endif; ?>
    <?php endif; ?>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
