KELAS DIGITAL — VERSI LENGKAP (Tahap 4 s.d. selesai)

Semua halaman sudah terisi dan sudah dites end-to-end (daftar, login, kelas, materi,
tugas, upload file, link YouTube, komentar, penilaian, hak akses, hapus data).

==============================  CARA PASANG (XAMPP / LARAGON)  ==============================
1. Ekstrak folder kelas-digital ke C:\xampp\htdocs\  (Laragon: folder www).
2. Nyalakan Apache dan MySQL. Database kelas_digital sudah Anda impor sebelumnya.
   (Kalau belum: phpMyAdmin > Import > database/e_learning.sql)
3. Buka  http://localhost/kelas-digital/   lalu klik Daftar.
4. Daftar 1 akun GURU dan 1 akun SISWA (pakai browser berbeda / jendela incognito untuk tes).

==============================  CARA PASANG DI HOSTING  ==============================
1. Buat database + user dari panel hosting (cPanel / InfinityFree dll). Catat:
   host, nama database, username, password.
2. phpMyAdmin hosting > pilih database itu > Import > database/e_learning_hosting.sql
   (file ini sama dengan e_learning.sql tetapi tanpa perintah CREATE DATABASE / USE).
3. Edit config/koneksi.php, ganti 5 nilai ini sesuai data hosting:
      $dbHost = 'sqlxxx.hosting.com';   // BUKAN 127.0.0.1 kalau hosting memberi host khusus
      $dbName = 'nama_database_hosting';
      $dbUser = 'user_hosting';
      $dbPass = 'password_hosting';
   (Cara tercepat: ubah teks setelah tanda ?: pada tiap baris.)
4. Upload SELURUH isi folder kelas-digital ke folder htdocs / public_html hosting.
5. Pastikan folder uploads/ bisa ditulisi (permission 755 atau 775).
6. Buka alamat website Anda, daftar, dan tes.

==============================  STRUKTUR FILE  ==============================
index.php                  beranda (otomatis ke dashboard jika sudah login)
config/                    koneksi.php, tes_koneksi.php
includes/                  init.php (muat semua helper), header.php, footer.php, session.php,
                           fungsi.php, fungsi_kelas.php, fungsi_link.php, fungsi_upload.php,
                           lampiran.php, forum.php
auth/                      register.php, login.php, logout.php
guru/                      dashboard, kelas_form/detail/hapus, post_form/hapus,
                           tugas_form/detail/hapus, nilai_simpan
siswa/                     dashboard, join, kelas_detail, tugas_detail
bersama/                   komentar_tambah/hapus, lampiran_hapus, file.php (unduh file aman)
assets/css, assets/js      style.css, app.js
uploads/                   file unggahan (dikunci .htaccess; dilayani lewat bersama/file.php)
database/                  e_learning.sql, e_learning_hosting.sql

==============================  FITUR  ==============================
Guru   : buat/edit/hapus kelas (kode kelas otomatis), pengumuman & materi (teks + file + link),
         tugas dengan tenggat (file + link), lihat pengumpulan siswa, beri nilai & umpan balik.
Siswa  : gabung kelas pakai kode, lihat materi/tugas, kumpulkan tugas (teks + file + link,
         bisa diperbarui sebelum dinilai), lihat nilai, komentar (boleh sertakan link).
Link   : YouTube (watch / youtu.be / shorts / embed / live) otomatis tampil sebagai video;
         link lain tampil sebagai kartu dengan tombol "Buka".

==============================  KEAMANAN  ==============================
Password di-hash (password_hash), semua query pakai prepared statement (PDO), semua output
di-escape (anti XSS), semua form POST memakai token CSRF, logout lewat POST, sesi diganti
saat login, pembatas login (5x gagal = tunggu 1 menit), hak akses dicek di setiap halaman
(guru hanya kelasnya sendiri, siswa hanya kelas yang diikuti, jawaban siswa tidak bisa
dilihat siswa lain), upload dibatasi tipe + ukuran 10 MB + isi file dicocokkan dengan
ekstensinya, link hanya http/https (javascript: dan data: ditolak).

==============================  CATATAN  ==============================
- Batas ukuran upload juga dibatasi php.ini (upload_max_filesize / post_max_size). Jika
  file besar gagal terus, kecilkan file atau naikkan nilai itu di php.ini / .user.ini hosting.
- Pembatas "tunggu 1 menit" memakai sesi, cukup untuk tugas kuliah; untuk produksi sungguhan
  sebaiknya diganti pembatas berbasis IP/database.
- Aplikasi memakai Bootstrap dari CDN, jadi perangkat pengakses harus terhubung internet.
