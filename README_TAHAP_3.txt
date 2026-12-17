KELAS DIGITAL — TAHAP 3

Kode yang sudah ditambahkan:
- config/koneksi.php: koneksi PDO ke database kelas_digital.
- config/tes_koneksi.php: halaman untuk memeriksa koneksi.
- includes/session.php: session, pemeriksaan login, dan pemeriksaan peran.
- includes/fungsi.php: escape HTML dan perlindungan token CSRF.

Cara memasang dan mengetes:
1. Ekstrak folder kelas-digital ke C:\xampp\htdocs\ (atau folder web Laragon).
2. Pastikan Apache dan MySQL aktif, lalu database kelas_digital sudah diimpor.
3. Buka http://localhost/kelas-digital/config/tes_koneksi.php.
4. Jika muncul “Koneksi berhasil”, koneksi database sudah siap.

Pengaturan bawaan koneksi cocok untuk XAMPP baru: host 127.0.0.1, port 3306,
user root, dan kata sandi kosong. Jika pengaturan MySQL berbeda, sesuaikan
config/koneksi.php atau isi variabel lingkungan DB_HOST, DB_PORT, DB_NAME,
DB_USER, dan DB_PASS.

Nilai session yang akan digunakan oleh tahap login berikutnya:
- $_SESSION['user_id'] berisi ID akun.
- $_SESSION['role'] berisi 'guru' atau 'siswa'.

Folder auth, guru, siswa, dan halaman aplikasi lainnya belum berisi fitur karena
akan dibuat pada tahap berikutnya, sesuai urutan pengerjaan.
