<?php
require_once __DIR__ . '/../includes/init.php';
wajib_login();

if (!is_post()) {
    redirect(url_dashboard('../'));
}
wajib_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');

$s = $pdo->prepare('SELECT id, kelas_id FROM postingan WHERE id = ?');
$s->execute(array(id_post('postingan_id')));
$post = $s->fetch();
if (!$post || !kelas_boleh_diakses($pdo, (int) $post['kelas_id'])) {
    http_response_code(403);
    exit('Anda tidak memiliki akses ke postingan ini.');
}

$kembali = '../' . kembali_aman(post('kembali'), user_role() . '/dashboard.php');
$isi = post('isi');

if ($isi === '' || panjang_teks($isi) > 3000) {
    set_flash('danger', 'Komentar tidak boleh kosong dan maksimal 3000 karakter.');
    redirect($kembali);
}

$pdo->prepare('INSERT INTO komentar (postingan_id, user_id, isi) VALUES (?, ?, ?)')
    ->execute(array($post['id'], user_id(), $isi));
$komentarId = (int) $pdo->lastInsertId();

$errLink = simpan_lampiran_dari_post($pdo, 'komentar', $komentarId, false);
set_flash($errLink ? 'warning' : 'success', $errLink ? 'Komentar terkirim, tetapi: ' . implode(' ', $errLink) : 'Komentar terkirim.');
redirect($kembali);
