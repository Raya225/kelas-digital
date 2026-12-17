-- Skema awal aplikasi Kelas Digital (MySQL/MariaDB)
-- Import file ini melalui phpMyAdmin. Tidak ada akun contoh atau kata sandi bawaan.

CREATE DATABASE IF NOT EXISTS kelas_digital
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE kelas_digital;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(20) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Peran disimpan terpisah dari users; satu akun memiliki tepat satu peran utama.
CREATE TABLE IF NOT EXISTS user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id),
  KEY idx_user_roles_role_id (role_id),
  CONSTRAINT fk_user_roles_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_user_roles_role
    FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kelas (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  guru_id BIGINT UNSIGNED NOT NULL,
  nama VARCHAR(150) NOT NULL,
  deskripsi TEXT NULL,
  kode_kelas VARCHAR(32) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kelas_kode (kode_kelas),
  KEY idx_kelas_guru_id (guru_id),
  CONSTRAINT fk_kelas_guru
    FOREIGN KEY (guru_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kelas_anggota (
  kelas_id BIGINT UNSIGNED NOT NULL,
  siswa_id BIGINT UNSIGNED NOT NULL,
  bergabung_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kelas_id, siswa_id),
  KEY idx_kelas_anggota_siswa (siswa_id),
  CONSTRAINT fk_kelas_anggota_kelas
    FOREIGN KEY (kelas_id) REFERENCES kelas (id) ON DELETE CASCADE,
  CONSTRAINT fk_kelas_anggota_siswa
    FOREIGN KEY (siswa_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS postingan (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kelas_id BIGINT UNSIGNED NOT NULL,
  guru_id BIGINT UNSIGNED NOT NULL,
  jenis ENUM('pengumuman', 'materi') NOT NULL,
  judul VARCHAR(200) NOT NULL,
  isi LONGTEXT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_postingan_kelas_tanggal (kelas_id, dibuat_pada),
  KEY idx_postingan_guru (guru_id),
  CONSTRAINT fk_postingan_kelas
    FOREIGN KEY (kelas_id) REFERENCES kelas (id) ON DELETE CASCADE,
  CONSTRAINT fk_postingan_guru
    FOREIGN KEY (guru_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tugas (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kelas_id BIGINT UNSIGNED NOT NULL,
  guru_id BIGINT UNSIGNED NOT NULL,
  judul VARCHAR(200) NOT NULL,
  deskripsi LONGTEXT NULL,
  tenggat_waktu DATETIME NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tugas_kelas_tenggat (kelas_id, tenggat_waktu),
  KEY idx_tugas_guru (guru_id),
  CONSTRAINT fk_tugas_kelas
    FOREIGN KEY (kelas_id) REFERENCES kelas (id) ON DELETE CASCADE,
  CONSTRAINT fk_tugas_guru
    FOREIGN KEY (guru_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengumpulan_tugas (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tugas_id BIGINT UNSIGNED NOT NULL,
  siswa_id BIGINT UNSIGNED NOT NULL,
  isi TEXT NULL,
  dikumpulkan_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  nilai DECIMAL(6,2) NULL,
  umpan_balik TEXT NULL,
  dinilai_oleh BIGINT UNSIGNED NULL,
  dinilai_pada DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pengumpulan_tugas_siswa (tugas_id, siswa_id),
  KEY idx_pengumpulan_siswa (siswa_id),
  KEY idx_pengumpulan_penilai (dinilai_oleh),
  CONSTRAINT fk_pengumpulan_tugas
    FOREIGN KEY (tugas_id) REFERENCES tugas (id) ON DELETE CASCADE,
  CONSTRAINT fk_pengumpulan_siswa
    FOREIGN KEY (siswa_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_pengumpulan_penilai
    FOREIGN KEY (dinilai_oleh) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS komentar (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  postingan_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  isi TEXT NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_komentar_postingan_tanggal (postingan_id, dibuat_pada),
  KEY idx_komentar_user (user_id),
  CONSTRAINT fk_komentar_postingan
    FOREIGN KEY (postingan_id) REFERENCES postingan (id) ON DELETE CASCADE,
  CONSTRAINT fk_komentar_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lampiran memakai pasangan tipe_induk + id_induk; validasi induk dan hak akses dilakukan oleh aplikasi.
CREATE TABLE IF NOT EXISTS lampiran_file (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipe_induk ENUM('postingan', 'tugas', 'pengumpulan') NOT NULL,
  id_induk BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  nama_asli VARCHAR(255) NOT NULL,
  nama_simpan VARCHAR(255) NOT NULL,
  lokasi_rel VARCHAR(500) NOT NULL,
  mime_type VARCHAR(150) NOT NULL,
  ukuran_byte BIGINT UNSIGNED NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lampiran_file_induk (tipe_induk, id_induk),
  KEY idx_lampiran_file_user (user_id),
  CONSTRAINT fk_lampiran_file_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lampiran_link (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipe_induk ENUM('postingan', 'tugas', 'pengumpulan', 'komentar') NOT NULL,
  id_induk BIGINT UNSIGNED NOT NULL,
  url VARCHAR(2048) NOT NULL,
  judul VARCHAR(255) NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lampiran_link_induk (tipe_induk, id_induk),
  KEY idx_lampiran_link_user (user_id),
  CONSTRAINT fk_lampiran_link_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (id, nama) VALUES
  (1, 'guru'),
  (2, 'siswa');
