<?php
require_once __DIR__ . '/../includes/init.php';

if (user_id()) {
    redirect(url_dashboard('../'));
}

$email = '';
$error = '';

if (is_post()) {
    wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
    $email = strtolower(post('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    // Pembatas sederhana: setelah 5 kali gagal, tunggu 60 detik.
    $gagal = isset($_SESSION['gagal_login']) ? (int) $_SESSION['gagal_login'] : 0;
    $terakhir = isset($_SESSION['gagal_login_waktu']) ? (int) $_SESSION['gagal_login_waktu'] : 0;
    if ($gagal >= 5 && (time() - $terakhir) < 60) {
        $error = 'Terlalu banyak percobaan gagal. Tunggu 1 menit lalu coba lagi.';
    } else {
        $s = $pdo->prepare('SELECT u.id, u.nama_lengkap, u.password_hash, r.nama AS peran
                            FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id
                            WHERE u.email = ?');
        $s->execute(array($email));
        $user = $s->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = $user['peran'];
            $_SESSION['nama'] = $user['nama_lengkap'];
            unset($_SESSION['gagal_login'], $_SESSION['gagal_login_waktu']);

            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute(array(password_hash($password, PASSWORD_DEFAULT), $user['id']));
            }
            redirect(url_dashboard('../'));
        }
        $_SESSION['gagal_login'] = $gagal + 1;
        $_SESSION['gagal_login_waktu'] = time();
        $error = 'Email atau kata sandi salah.';
    }
}

$base = '../';
$judul_halaman = 'Masuk';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm kd-auth-card"><div class="card-body p-4">
            <h4 class="mb-3">Masuk</h4>
            <?php if ($error !== ''): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
            <form method="post">
                <?= input_csrf() ?>
                <div class="mb-3"><label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus></div>
                <div class="mb-3"><label class="form-label">Kata sandi</label>
                    <input type="password" name="password" class="form-control" required></div>
                <button class="btn btn-primary w-100">Masuk</button>
            </form>
            <p class="text-center small mt-3 mb-0">Belum punya akun? <a href="register.php">Daftar</a></p>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
