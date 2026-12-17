-- ============================================================================
-- KELAS DIGITAL — TAMBAHAN FITUR: Game Susun Kode, Absensi, Rekap Nilai
-- Aman dijalankan berkali-kali (CREATE TABLE IF NOT EXISTS). Data lama TIDAK diubah.
-- Cara pakai: phpMyAdmin > pilih database (kelas_digital) > tab Import > pilih file ini > Go.
-- (File ini sengaja tanpa CREATE DATABASE / USE, jadi cocok juga untuk hosting.)
-- ============================================================================

-- Tingkat kesulitan game (sesuai materi Pengenalan Python pada proposal)
CREATE TABLE IF NOT EXISTS level_game (
  id TINYINT UNSIGNED NOT NULL,
  urutan TINYINT UNSIGNED NOT NULL,
  nama VARCHAR(80) NOT NULL,
  deskripsi VARCHAR(255) NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO level_game (id, urutan, nama, deskripsi) VALUES
  (1, 1, 'Level 1 - Variabel dan Tipe Data', 'Menyusun kode untuk membuat variabel dan memakai tipe data.'),
  (2, 2, 'Level 2 - Operator Aritmatika dan Logika', 'Menyusun kode yang memakai operator.'),
  (3, 3, 'Level 3 - Struktur Kondisional', 'Menyusun kode if, elif, dan else.'),
  (4, 4, 'Level 4 - Perulangan', 'Menyusun kode for dan while.'),
  (5, 5, 'Level 5 - Fungsi Dasar', 'Menyusun kode definisi dan pemanggilan fungsi.');

-- Soal game: kode_benar berisi baris kode berurutan benar (satu baris per potongan)
CREATE TABLE IF NOT EXISTS soal_game (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kelas_id BIGINT UNSIGNED NOT NULL,
  guru_id BIGINT UNSIGNED NOT NULL,
  level_id TINYINT UNSIGNED NOT NULL,
  judul VARCHAR(200) NOT NULL,
  instruksi TEXT NULL,
  kode_benar MEDIUMTEXT NOT NULL,
  pembahasan TEXT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_soal_game_kelas (kelas_id, level_id),
  KEY idx_soal_game_guru (guru_id),
  KEY idx_soal_game_level (level_id),
  CONSTRAINT fk_soal_game_kelas FOREIGN KEY (kelas_id) REFERENCES kelas (id) ON DELETE CASCADE,
  CONSTRAINT fk_soal_game_guru FOREIGN KEY (guru_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_soal_game_level FOREIGN KEY (level_id) REFERENCES level_game (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Skor: satu baris untuk setiap percobaan (riwayat pengerjaan + waktu pengerjaan)
CREATE TABLE IF NOT EXISTS skor_game (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  soal_id BIGINT UNSIGNED NOT NULL,
  siswa_id BIGINT UNSIGNED NOT NULL,
  nilai DECIMAL(5,2) NOT NULL,
  benar SMALLINT UNSIGNED NOT NULL,
  total SMALLINT UNSIGNED NOT NULL,
  durasi_detik INT UNSIGNED NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_skor_game_soal_siswa (soal_id, siswa_id),
  KEY idx_skor_game_siswa (siswa_id),
  CONSTRAINT fk_skor_game_soal FOREIGN KEY (soal_id) REFERENCES soal_game (id) ON DELETE CASCADE,
  CONSTRAINT fk_skor_game_siswa FOREIGN KEY (siswa_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sesi absensi yang dibuka guru (jendela waktu + kode opsional)
CREATE TABLE IF NOT EXISTS absensi_sesi (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kelas_id BIGINT UNSIGNED NOT NULL,
  guru_id BIGINT UNSIGNED NOT NULL,
  judul VARCHAR(150) NOT NULL,
  mulai DATETIME NOT NULL,
  selesai DATETIME NOT NULL,
  kode_absen VARCHAR(8) NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_absensi_sesi_kelas (kelas_id, mulai),
  KEY idx_absensi_sesi_guru (guru_id),
  CONSTRAINT fk_absensi_sesi_kelas FOREIGN KEY (kelas_id) REFERENCES kelas (id) ON DELETE CASCADE,
  CONSTRAINT fk_absensi_sesi_guru FOREIGN KEY (guru_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kehadiran siswa. Siswa yang tidak mengisi sampai sesi ditutup dihitung Alpha oleh sistem.
CREATE TABLE IF NOT EXISTS absensi (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sesi_id BIGINT UNSIGNED NOT NULL,
  siswa_id BIGINT UNSIGNED NOT NULL,
  status ENUM('hadir','izin','sakit','alpha') NOT NULL,
  keterangan VARCHAR(255) NULL,
  diisi_oleh ENUM('siswa','guru') NOT NULL DEFAULT 'siswa',
  waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_absensi_sesi_siswa (sesi_id, siswa_id),
  KEY idx_absensi_siswa (siswa_id),
  CONSTRAINT fk_absensi_sesi FOREIGN KEY (sesi_id) REFERENCES absensi_sesi (id) ON DELETE CASCADE,
  CONSTRAINT fk_absensi_siswa FOREIGN KEY (siswa_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pengaturan bobot rekap nilai per kelas (bawaan: tugas 40, game 40, kehadiran 20, KKM 75)
CREATE TABLE IF NOT EXISTS rekap_bobot (
  kelas_id BIGINT UNSIGNED NOT NULL,
  bobot_tugas TINYINT UNSIGNED NOT NULL DEFAULT 40,
  bobot_game TINYINT UNSIGNED NOT NULL DEFAULT 40,
  bobot_absen TINYINT UNSIGNED NOT NULL DEFAULT 20,
  kkm TINYINT UNSIGNED NOT NULL DEFAULT 75,
  PRIMARY KEY (kelas_id),
  CONSTRAINT fk_rekap_bobot_kelas FOREIGN KEY (kelas_id) REFERENCES kelas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
