-- Jalankan pada database db_ppdb_smk yang sudah berisi data versi 3.
USE db_ppdb_smk;

ALTER TABLE users MODIFY role ENUM('admin','pegawai','pengurus','siswa') NOT NULL DEFAULT 'siswa';

INSERT INTO users (nama, email, password, role, is_active, must_change_password)
SELECT 'Pegawai Verifikator', 'pegawai@smknusantara.sch.id', '$2y$12$1xKcciir8Thqx0mzioQPH.r/ywUabDp7MpYDbFK0oGfTvTSSLOBi.', 'pegawai', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'pegawai@smknusantara.sch.id');

INSERT INTO users (nama, email, password, role, is_active, must_change_password)
SELECT 'Pengurus PPDB', 'pengurus@smknusantara.sch.id', '$2y$12$ncoVDeoTKD9m6fZQVnTt4.Rknj6RfdB5y2BmwSrL35lmJwflqz6mG', 'pengurus', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'pengurus@smknusantara.sch.id');
