KELAS DIGITAL — FITUR BARU: GAME SUSUN KODE, ABSENSI, REKAP NILAI
==================================================================

CARA PASANG (dari versi v2 yang sudah jalan)
1. Salin SELURUH isi paket ini ke C:\xampp\htdocs\kelas-digital  (pilih Replace / timpa semua).
   Jangan hapus folder uploads. File config/koneksi.php: kalau Anda sudah mengubahnya
   (misalnya di hosting), JANGAN ditimpa, simpan salinannya dulu.
2. Nyalakan Apache + MySQL, buka http://localhost/phpmyadmin
3. Klik database  kelas_digital  > tab Import > pilih  database/update_fitur_baru.sql > Go.
   (Aman dijalankan berkali-kali; data lama tidak berubah. Untuk hosting: pilih database
    hosting dulu, lalu Import file yang sama.)
3b. Import JUGA  database/update_game_bebas_tema.sql  dengan cara yang sama (setelah langkah 3).
    File ini menambah kolom Tema dan pilihan tampilan kode/teks pada soal game. Aman diulang.
4. Buka http://localhost/kelas-digital/ lalu tekan Ctrl + F5.
   Game memakai Sortable.js dari internet (CDN), jadi perlu koneksi internet.

CARA PAKAI
GURU (buka kelas):
- Tab "Game"      : + Buat Soal Game. Guru BEBAS menentukan temanya (kolom Tema): kode program, langkah
                    praktikum, proses sains, kronologi sejarah, susunan kalimat, dan sebagainya.
                    Tulis urutan yang BENAR, satu potongan per baris, sistem mengacaknya untuk siswa.
                    Centang "Tampilkan sebagai kode" untuk huruf monospasi (cocok untuk Python),
                    hilangkan centang untuk teks biasa. Level 1-5 adalah tingkat kesulitan.
                    Klik soal untuk melihat nilai dan jumlah percobaan tiap siswa.
- Tab "Absensi"   : + Buka Sesi Absensi. Atur jam dibuka dan ditutup, kode absen (opsional).
                    Siswa mengisi sendiri. Guru bisa mengubah status siswa manual di halaman sesi.
                    Siswa yang tidak mengisi sampai sesi ditutup dihitung Alpha otomatis.
- "Rekap Nilai"   : rekap otomatis semua siswa. Tombol Unduh Excel (CSV) dan Cetak / Simpan PDF.
                    Bobot (tugas / game / kehadiran) dan KKM bisa diatur di bagian bawah halaman.
SISWA (buka kelas):
- Tab "Game"      : pilih soal, seret baris kode sampai urutannya benar (atau pakai tombol panah),
                    klik Kumpulkan Jawaban. Nilai, tanda benar/salah per baris, dan pembahasan muncul.
                    Boleh mengulang; nilai yang dipakai di rekap adalah nilai TERBAIK.
- Tab "Absensi"   : isi Hadir / Izin / Sakit saat sesi dibuka (kode absen jika diminta guru).
- Tab "Nilai Saya": melihat rekap nilai sendiri.

RUMUS REKAP (otomatis)
- Tugas      : rata-rata tugas yang sudah dinilai. Tugas lewat tenggat yang tidak dikumpulkan = 0.
               Tugas yang masih terbuka atau menunggu penilaian belum dihitung.
- Game       : rata-rata nilai TERBAIK tiap soal. Soal yang belum dikerjakan = 0.
- Kehadiran  : Hadir / (Hadir + Izin + Sakit + Alpha) x 100, dari sesi yang sudah ditutup.
- Nilai akhir: rata-rata berbobot (bawaan 40 / 40 / 20, KKM 75). Komponen yang belum punya data
               dilewati dan bobotnya dibagi ulang.
Tabel baru di database: level_game, soal_game, skor_game, absensi_sesi, absensi, rekap_bobot.

FILE BARU
database/update_fitur_baru.sql, database/update_game_bebas_tema.sql, includes/fungsi_fitur.php
guru/game_form.php, game_detail.php, game_hapus.php
guru/absen_form.php, absen_detail.php, absen_set.php, absen_hapus.php
guru/rekap.php, rekap_simpan.php, rekap_unduh.php
siswa/game_main.php, siswa/absen_isi.php
FILE YANG DIUBAH
includes/init.php (1 baris require), guru/kelas_detail.php, siswa/kelas_detail.php, assets/css/style.css, game_form/game_detail/game_main (tema)
