<?php
require_once __DIR__ . '/../includes/init.php';
wajib_role('guru');

// Mode edit (?id=) atau buat baru (?kelas_id=)
$id = id_get('id');
$soal = null;
if ($id) {
    $soal = ambil_soal_game($pdo, $id);
    if (!$soal) {
        http_response_code(404);
        exit('Soal tidak ditemukan.');
    }
    $kelas = wajib_kelas($pdo, (int) $soal['kelas_id']);
} else {
    $kelas = wajib_kelas($pdo, id_get('kelas_id'));
}
$kelasId = (int) $kelas['id'];
$daftarLevel = daftar_level_game($pdo);
$kembali = 'kelas_detail.php?id=' . $kelasId . '&tab=game';

$judul = $soal ? $soal['judul'] : '';
$levelId = $soal ? (int) $soal['level_id'] : (int) $daftarLevel[0]['id'];
$tema = $soal ? (string) $soal['tema'] : '';
$tampilKode = $soal ? ((int) $soal['tampil_kode'] === 1) : true;
$instruksi = $soal ? (string) $soal['instruksi'] : '';
$kode = $soal ? (string) $soal['kode_benar'] : '';
$pembahasan = $soal ? (string) $soal['pembahasan'] : '';
$errors = array();

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $judul = post('judul');
    $levelId = id_post('level_id');
    $tema = post('tema');
    $tampilKode = isset($_POST['tampil_kode']);
    $instruksi = post('instruksi');
    $pembahasan = post('pembahasan');
    $kode = (isset($_POST['kode']) && is_string($_POST['kode'])) ? $_POST['kode'] : '';
    $baris = pecah_baris_kode($kode);
    if (!$tampilKode) {
        $baris = array_map('trim', $baris); // teks biasa: spasi di awal tidak dinilai
    }

    $levelValid = false;
    foreach ($daftarLevel as $lv) {
        if ((int) $lv['id'] === $levelId) {
            $levelValid = true;
        }
    }

    if (panjang_teks($judul) < 3 || panjang_teks($judul) > 200) {
        $errors[] = 'Judul harus 3–200 karakter.';
    }
    if (panjang_teks($tema) > 100) {
        $errors[] = 'Tema maksimal 100 karakter.';
    }
    if (!$levelValid) {
        $errors[] = 'Pilih level yang tersedia.';
    }
    if (count($baris) < 3 || count($baris) > 25) {
        $errors[] = 'Kode harus terdiri dari 3–25 baris (baris kosong tidak dihitung).';
    }
    foreach ($baris as $b) {
        if (panjang_teks($b) > 150) {
            $errors[] = 'Setiap baris kode maksimal 150 karakter.';
            break;
        }
    }
    if (panjang_teks($instruksi) > 2000 || panjang_teks($pembahasan) > 3000) {
        $errors[] = 'Instruksi maksimal 2000 karakter dan pembahasan maksimal 3000 karakter.';
    }

    if (!$errors) {
        $kodeRapi = implode("\n", $baris);
        if ($soal) {
            $pdo->prepare('UPDATE soal_game SET level_id = ?, tema = ?, tampil_kode = ?, judul = ?, instruksi = ?, kode_benar = ?, pembahasan = ? WHERE id = ?')
                ->execute(array($levelId, $tema === '' ? null : $tema, $tampilKode ? 1 : 0, $judul, $instruksi === '' ? null : $instruksi, $kodeRapi, $pembahasan === '' ? null : $pembahasan, $soal['id']));
            $soalId = (int) $soal['id'];
        } else {
            $pdo->prepare('INSERT INTO soal_game (kelas_id, guru_id, level_id, tema, tampil_kode, judul, instruksi, kode_benar, pembahasan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute(array($kelasId, user_id(), $levelId, $tema === '' ? null : $tema, $tampilKode ? 1 : 0, $judul, $instruksi === '' ? null : $instruksi, $kodeRapi, $pembahasan === '' ? null : $pembahasan));
            $soalId = (int) $pdo->lastInsertId();
        }
        set_flash('success', $soal ? 'Soal diperbarui.' : 'Soal game berhasil dibuat.');
        redirect('game_detail.php?id=' . $soalId);
    }
}

$judul_halaman = $soal ? 'Edit Soal Game' : 'Buat Soal Game';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body p-4">
        <h4 class="mb-1"><?= e($judul_halaman) ?></h4>
        <div class="text-muted mb-3">Kelas: <?= e($kelas['nama']) ?> · Game susun urutan (drag and drop)</div>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post">
            <?= input_csrf() ?>
            <div class="mb-3"><label class="form-label">Judul soal</label>
                <input type="text" name="judul" class="form-control" value="<?= e($judul) ?>" maxlength="200" required placeholder="Contoh: Menghitung luas persegi panjang"></div>
            <div class="mb-3"><label class="form-label">Tema <span class="text-muted">(bebas, opsional)</span></label>
                <input type="text" name="tema" class="form-control" value="<?= e($tema) ?>" maxlength="100" placeholder="Contoh: Python dasar, Proses fotosintesis, Sejarah kemerdekaan, Langkah praktikum"></div>
            <div class="mb-3"><label class="form-label">Level</label>
                <select name="level_id" class="form-select">
                    <?php foreach ($daftarLevel as $lv): ?>
                        <option value="<?= (int) $lv['id'] ?>" <?= (int) $lv['id'] === $levelId ? 'selected' : '' ?>><?= e($lv['nama']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="mb-3"><label class="form-label">Instruksi untuk siswa <span class="text-muted">(opsional)</span></label>
                <textarea name="instruksi" rows="3" class="form-control" placeholder="Contoh: Susun baris kode berikut agar program menampilkan luas persegi panjang."><?= e($instruksi) ?></textarea></div>
            <div class="mb-3"><label class="form-label">Isi game: urutan yang BENAR</label>
                <textarea name="kode" rows="10" class="form-control kode-input" spellcheck="false" required placeholder="Satu potongan per baris, contoh:&#10;panjang = 8&#10;lebar = 5&#10;luas = panjang * lebar&#10;print(luas)"><?= e($kode) ?></textarea>
                <div class="form-text">Tulis satu potongan per baris sesuai urutan jawaban benar. Bisa berupa kode program, langkah-langkah, kalimat, atau kronologi. Sistem yang mengacaknya untuk siswa. Minimal 3 dan maksimal 25 baris.</div>
                <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="tampil_kode" id="tampil_kode" value="1" <?= $tampilKode ? 'checked' : '' ?>>
                    <label class="form-check-label" for="tampil_kode">Tampilkan sebagai kode (huruf monospasi, indentasi ikut dinilai). Hilangkan centang untuk teks biasa.</label></div></div>
            <div class="mb-3"><label class="form-label">Pembahasan <span class="text-muted">(opsional)</span></label>
                <textarea name="pembahasan" rows="3" class="form-control" placeholder="Penjelasan yang tampil setelah siswa mengumpulkan jawaban."><?= e($pembahasan) ?></textarea></div>
            <button class="btn btn-primary">Simpan</button>
            <a class="btn btn-link" href="<?= $soal ? 'game_detail.php?id=' . (int) $soal['id'] : e($kembali) ?>">Batal</a>
        </form>
    </div></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
