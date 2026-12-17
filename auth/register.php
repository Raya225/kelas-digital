<?php
require_once __DIR__ . '/../includes/init.php';

if (user_id()) {
    redirect(url_dashboard('../'));
}

$nama = '';
$email = '';
$peran = 'siswa';
$errors = array();

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $nama = post('nama');
    $email = strtolower(post('email'));
    $peran = post('peran');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $konfirmasi = isset($_POST['konfirmasi']) && is_string($_POST['konfirmasi']) ? $_POST['konfirmasi'] : '';

    if (panjang_teks($nama) < 2 || panjang_teks($nama) > 120) {
        $errors[] = 'Nama lengkap harus 2–120 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Kata sandi minimal 8 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi kata sandi tidak sama.';
    }
    if (!in_array($peran, array('guru', 'siswa'), true)) {
        $errors[] = 'Pilih peran sebagai Guru atau Siswa.';
    }

    if (!$errors) {
        $s = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $s->execute(array($email));
        if ($s->fetchColumn()) {
            $errors[] = 'Email sudah terdaftar. Silakan masuk.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (nama_lengkap, email, password_hash) VALUES (?, ?, ?)')
                ->execute(array($nama, $email, password_hash($password, PASSWORD_DEFAULT)));
            $userId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE nama = ?')
                ->execute(array($userId, $peran));
            $pdo->commit();
            set_flash('success', 'Akun berhasil dibuat. Silakan masuk.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal membuat akun. Pastikan tabel roles sudah terisi (guru, siswa) dan coba lagi.';
            error_log('Register gagal: ' . $exception->getMessage());
        }
    }
}

$base = '../';
$judul_halaman = 'Daftar';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm kd-auth-card"><div class="card-body p-4">
            <h4 class="mb-3">Buat akun</h4>
            <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post" novalidate>
                <?= input_csrf() ?>
                <div class="mb-3"><label class="form-label">Nama lengkap</label>
                    <input type="text" name="nama" class="form-control" value="<?= e($nama) ?>" maxlength="120" required></div>
                <div class="mb-3"><label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($email) ?>" maxlength="190" required></div>
                <div class="mb-3"><label class="form-label">Daftar sebagai</label>
                    <select name="peran" class="form-select">
                        <option value="siswa" <?= $peran === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                        <option value="guru" <?= $peran === 'guru' ? 'selected' : '' ?>>Guru</option>
                    </select></div>
                <div class="mb-3"><label class="form-label">Kata sandi</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                    <div class="form-text">Minimal 8 karakter.</div></div>
                <div class="mb-3"><label class="form-label">Ulangi kata sandi</label>
                    <input type="password" name="konfirmasi" class="form-control" required></div>
                <button class="btn btn-primary w-100">Daftar</button>
            </form>
            <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="login.php">Masuk</a></p>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
