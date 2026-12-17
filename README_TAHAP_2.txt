KELAS DIGITAL — TAHAP 2

Isi arsip:
- Struktur folder awal untuk proyek PHP native.
- database/e_learning.sql untuk membuat database dan tabel.
- Folder yang belum berisi kode hanya diberi .gitkeep; file aplikasinya dibuat pada tahap berikutnya.

Cara memasang:
1. Ekstrak folder kelas-digital ke C:\xampp\htdocs\ (Windows) atau folder web Laragon.
2. Buka http://localhost/phpmyadmin.
3. Pilih Import, pilih database/e_learning.sql, lalu jalankan.
   Jika database belum ada, skrip akan membuat database kelas_digital.
4. Pastikan tabel users, roles, user_roles, kelas, kelas_anggota, postingan, tugas,
   pengumpulan_tugas, komentar, lampiran_file, dan lampiran_link muncul.

Relasi singkat:
- users menyimpan akun; roles dan user_roles menyimpan peran guru/siswa secara terpisah.
- kelas dimiliki guru; kelas_anggota mencatat siswa yang bergabung.
- postingan dan tugas terkait ke kelas. pengumpulan_tugas menghubungkan tugas dan siswa.
- komentar terkait ke postingan. lampiran_file dan lampiran_link mencatat lampiran.
- tipe_induk/id_induk pada tabel lampiran bersifat polimorfik, jadi aplikasi perlu
  memeriksa keberadaan data induk dan hak akses sebelum mengubah atau menghapusnya.

Catatan keamanan:
- Tidak ada kata sandi contoh. Tahap autentikasi berikutnya akan menyimpan password_hash().
- MIME, ukuran, nama file, URL, peran, dan hak akses tetap wajib divalidasi di PHP.
