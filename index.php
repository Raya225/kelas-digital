<?php
require_once __DIR__ . '/includes/init.php';

// Jika sudah login, langsung ke dashboard sesuai peran.
if (user_id()) {
    redirect(url_dashboard(''));
}

$base = '';
$judul_halaman = 'Beranda';
require __DIR__ . '/includes/header.php';
?>
<div class="hero text-center">
    <h1 class="display-5 fw-bold">Kelas Digital</h1>
    <p class="lead text-muted mx-auto" style="max-width:560px">
        Ruang kelas online sederhana: guru membagikan materi dan tugas, siswa bergabung dengan kode kelas,
        mengumpulkan tugas, dan berdiskusi — lengkap dengan lampiran file dan link YouTube.
    </p>
    <a class="btn btn-primary btn-lg me-2" href="auth/login.php">Masuk</a>
    <a class="btn btn-outline-primary btn-lg" href="auth/register.php">Daftar</a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
