-- Database PPDB Online SMK Nusantara
CREATE DATABASE IF NOT EXISTS db_ppdb_smk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_ppdb_smk;

CREATE TABLE IF NOT EXISTS users (
    id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','pegawai','pengurus','siswa') NOT NULL DEFAULT 'siswa',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    last_login_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Upgrade database lama yang sebelumnya hanya memiliki role admin dan siswa.
ALTER TABLE users MODIFY role ENUM('admin','pegawai','pengurus','siswa') NOT NULL DEFAULT 'siswa';

CREATE TABLE IF NOT EXISTS siswa (
    id_siswa INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL UNIQUE,
    nisn CHAR(10) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki','Perempuan') NOT NULL,
    tempat_lahir VARCHAR(60) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    alamat TEXT NOT NULL,
    asal_sekolah VARCHAR(150) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    nama_ortu VARCHAR(100) DEFAULT NULL,
    no_hp_ortu VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_siswa_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS jurusan (
    id_jurusan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_jurusan VARCHAR(10) NOT NULL UNIQUE,
    nama_jurusan VARCHAR(100) NOT NULL,
    kuota INT UNSIGNED NOT NULL DEFAULT 0,
    deskripsi TEXT DEFAULT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pendaftaran (
    id_pendaftaran INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    no_pendaftaran VARCHAR(25) DEFAULT NULL UNIQUE,
    id_siswa INT UNSIGNED NOT NULL,
    id_jurusan INT UNSIGNED NOT NULL,
    tahun_ajaran VARCHAR(9) NOT NULL,
    tanggal_daftar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nilai_rata_rata DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    status ENUM('Menunggu','Perlu Perbaikan','Diverifikasi','Diterima','Ditolak') NOT NULL DEFAULT 'Menunggu',
    catatan_admin VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_siswa_tahun (id_siswa, tahun_ajaran),
    KEY idx_status (status),
    KEY idx_jurusan (id_jurusan),
    CONSTRAINT fk_pend_siswa FOREIGN KEY (id_siswa) REFERENCES siswa(id_siswa) ON DELETE CASCADE,
    CONSTRAINT fk_pend_jurusan FOREIGN KEY (id_jurusan) REFERENCES jurusan(id_jurusan) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS berkas (
    id_berkas INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pendaftaran INT UNSIGNED NOT NULL,
    jenis_berkas ENUM('KK','Akta Kelahiran','Rapor','Pas Foto') NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    nama_asli VARCHAR(255) DEFAULT NULL,
    ukuran INT UNSIGNED NOT NULL DEFAULT 0,
    tanggal_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pend_jenis (id_pendaftaran, jenis_berkas),
    CONSTRAINT fk_berkas_pend FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran(id_pendaftaran) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riwayat_status (
    id_riwayat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pendaftaran INT UNSIGNED NOT NULL,
    status_sebelumnya VARCHAR(30) DEFAULT NULL,
    status_baru VARCHAR(30) NOT NULL,
    catatan VARCHAR(255) DEFAULT NULL,
    id_admin INT UNSIGNED DEFAULT NULL,
    tanggal_perubahan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_riwayat_pend (id_pendaftaran),
    CONSTRAINT fk_riwayat_pend FOREIGN KEY (id_pendaftaran) REFERENCES pendaftaran(id_pendaftaran) ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_admin FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pengaturan_ppdb (
    id_pengaturan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran VARCHAR(9) NOT NULL,
    nama_periode VARCHAR(100) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    tanggal_verifikasi_mulai DATE NOT NULL,
    tanggal_verifikasi_selesai DATE NOT NULL,
    tanggal_seleksi DATE NOT NULL,
    tanggal_pengumuman DATE NOT NULL,
    pendaftaran_aktif TINYINT(1) NOT NULL DEFAULT 1,
    pengumuman_aktif TINYINT(1) NOT NULL DEFAULT 0,
    min_usia INT UNSIGNED NOT NULL DEFAULT 12,
    max_usia INT UNSIGNED NOT NULL DEFAULT 21,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rate_limit_hits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_bucket (bucket, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED DEFAULT NULL,
    aksi VARCHAR(60) NOT NULL,
    entitas VARCHAR(40) DEFAULT NULL,
    entitas_id VARCHAR(40) DEFAULT NULL,
    detail VARCHAR(500) DEFAULT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_created (created_at)
) ENGINE=InnoDB;

-- Data awal -----------------------------------------------------------------
INSERT INTO users (nama, email, password, role, must_change_password)
SELECT 'Administrator PPDB', 'admin@smknusantara.sch.id', '$2y$10$AJkDIYcuZyTGManrhtvA1uMZ0bpk3DDFUM10elHRtsfPgqu2LYGm2', 'admin', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@smknusantara.sch.id');

INSERT INTO users (nama, email, password, role, is_active, must_change_password)
SELECT 'Pegawai Verifikator', 'pegawai@smknusantara.sch.id', '$2y$12$1xKcciir8Thqx0mzioQPH.r/ywUabDp7MpYDbFK0oGfTvTSSLOBi.', 'pegawai', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'pegawai@smknusantara.sch.id');

INSERT INTO users (nama, email, password, role, is_active, must_change_password)
SELECT 'Pengurus PPDB', 'pengurus@smknusantara.sch.id', '$2y$12$ncoVDeoTKD9m6fZQVnTt4.Rknj6RfdB5y2BmwSrL35lmJwflqz6mG', 'pengurus', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'pengurus@smknusantara.sch.id');

INSERT INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi, aktif)
SELECT * FROM (
    SELECT 'RPL' kode_jurusan, 'Rekayasa Perangkat Lunak' nama_jurusan, 72 kuota, 'Fokus pada pengembangan aplikasi web, mobile, basis data, dan rekayasa perangkat lunak modern.' deskripsi, 1 aktif
    UNION ALL SELECT 'TKJ', 'Teknik Komputer dan Jaringan', 72, 'Mempelajari administrasi jaringan, server, keamanan siber dasar, serta infrastruktur telekomunikasi.', 1
    UNION ALL SELECT 'AKL', 'Akuntansi dan Keuangan Lembaga', 72, 'Membekali kompetensi akuntansi perusahaan, perpajakan, audit dasar, dan aplikasi akuntansi digital.', 1
    UNION ALL SELECT 'TBG', 'Tata Boga', 36, 'Mengembangkan keterampilan kuliner profesional, manajemen dapur, pastry, dan tata hidang.', 1
    UNION ALL SELECT 'TKR', 'Teknik Kendaraan Ringan', 72, 'Fokus pada perawatan, perbaikan mesin, kelistrikan otomotif, dan sistem kendaraan ringan modern.', 1
) x
WHERE NOT EXISTS (SELECT 1 FROM jurusan);

INSERT INTO pengaturan_ppdb (
    tahun_ajaran, nama_periode, tanggal_mulai, tanggal_selesai,
    tanggal_verifikasi_mulai, tanggal_verifikasi_selesai,
    tanggal_seleksi, tanggal_pengumuman,
    pendaftaran_aktif, pengumuman_aktif, min_usia, max_usia
)
SELECT
    '2026/2027',
    'PPDB Tahun Ajaran 2026/2027',
    CURDATE(),
    DATE_ADD(CURDATE(), INTERVAL 60 DAY),
    CURDATE(),
    DATE_ADD(CURDATE(), INTERVAL 65 DAY),
    DATE_ADD(CURDATE(), INTERVAL 68 DAY),
    DATE_ADD(CURDATE(), INTERVAL 70 DAY),
    1,
    0,
    12,
    21
WHERE NOT EXISTS (SELECT 1 FROM pengaturan_ppdb);
