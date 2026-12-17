-- ============================================================================
-- KELAS DIGITAL — GAME BEBAS TEMA
-- Jalankan SETELAH update_fitur_baru.sql. Aman dijalankan berkali-kali.
-- Cara pakai: phpMyAdmin > pilih database (kelas_digital) > Import > pilih file ini > Go.
-- ============================================================================

-- Tambah kolom tema (teks bebas) dan pilihan tampilan kode / teks biasa, hanya jika belum ada.
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'soal_game' AND COLUMN_NAME = 'tema');
SET @sql := IF(@ada = 0,
  'ALTER TABLE soal_game ADD COLUMN tema VARCHAR(100) NULL AFTER level_id, ADD COLUMN tampil_kode TINYINT(1) NOT NULL DEFAULT 1 AFTER tema',
  'SELECT 1');
PREPARE langkah FROM @sql;
EXECUTE langkah;
DEALLOCATE PREPARE langkah;

-- Level menjadi tingkat kesulitan umum (tema ditentukan guru), bukan materi Python tertentu.
UPDATE level_game SET nama = 'Level 1 - Mudah',        deskripsi = 'Urutan pendek dan sederhana.'      WHERE id = 1 AND nama LIKE 'Level 1 - Variabel%';
UPDATE level_game SET nama = 'Level 2 - Cukup Mudah',  deskripsi = 'Beberapa langkah yang berurutan.'   WHERE id = 2 AND nama LIKE 'Level 2 - Operator%';
UPDATE level_game SET nama = 'Level 3 - Sedang',       deskripsi = 'Urutan dengan percabangan atau tahap.' WHERE id = 3 AND nama LIKE 'Level 3 - Struktur%';
UPDATE level_game SET nama = 'Level 4 - Cukup Sulit',  deskripsi = 'Urutan panjang dengan banyak tahap.' WHERE id = 4 AND nama LIKE 'Level 4 - Perulangan%';
UPDATE level_game SET nama = 'Level 5 - Sulit',        deskripsi = 'Urutan kompleks.'                   WHERE id = 5 AND nama LIKE 'Level 5 - Fungsi%';
