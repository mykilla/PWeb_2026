# PPDB Online SMK Nusantara

Aplikasi web Penerimaan Peserta Didik Baru (PPDB) Online berbasis **PHP Native (PDO) + MySQL + Bootstrap 5** sesuai Product Requirements Document (PRD) PPDB Online SMK Nusantara.

## Fitur Utama
* **Autentikasi & Otorisasi:** Registrasi akun calon siswa, login berbasis role (`admin`, `pegawai`, `pengurus`, `siswa`), logout aman, `password_hash()`, pembatasan percobaan login (rate limit), proteksi CSRF, sesi aman, dan wajib ganti password bawaan admin.
* **Portal Publik:** Informasi sekolah, daftar jurusan & deskripsi beserta sisa kuota, persyaratan dokumen, jadwal PPDB, dan layanan Cek Status publik.
* **Portal Calon Siswa:** Dashboard progres 4 langkah, pengisian biodata (`NISN`, nama, jenis kelamin, TTL, alamat, asal sekolah, no. HP, email), pemilihan jurusan & nilai rapor, unggah 4 berkas persyaratan (`KK`, `Akta Kelahiran`, `Rapor` format JPG/JPEG/PNG/PDF maks. 2 MB; serta `Pas Foto` khusus JPG/JPEG/PNG rasio 3:4 maks. 2 MB lengkap dengan preview thumbnail aman), pemantauan status & riwayat perubahan status, cetak bukti pendaftaran, halaman pengumuman seleksi, dan profil akun.
* **Portal Pegawai:** Dashboard ringkasan antrean dan akses pemrosesan verifikasi berkas calon siswa.
* **Portal Pengurus:** Dashboard ringkasan PPDB dan akses baca/ekspor laporan.
* **Portal Admin:** Dashboard statistik PPDB, CRUD data siswa/pendaftaran (dilengkapi thumbnail Pas Foto & pembeda dokumen PDF/gambar), CRUD jurusan & kuota, antrean verifikasi berkas (setujui, minta perbaikan dengan catatan, tolak), seleksi berbasis nilai rapor & kuota transaksional, pengelolaan pengumuman hasil seleksi, laporan rekapitulasi (total, jurusan, jenis kelamin, status) beserta ekspor Excel (`.xls`), CSV, dan Cetak/PDF, pengaturan periode PPDB, Audit Log, serta Backup & Restore SQL.

## Struktur Folder
```text
pendaftaran-siswa-3/
├── config/       env.php, database.php (PDO), bootstrap.php
├── auth/         login.php, register.php, logout.php, ganti_password.php
├── pegawai/      dashboard.php (portal verifikator)
├── pengurus/     dashboard.php (portal pemantauan laporan)
├── siswa/        dashboard.php, biodata.php, pendaftaran.php, upload_berkas.php, status.php, pengumuman.php, profil.php
├── admin/        dashboard.php, siswa.php, siswa_detail.php, jurusan.php, verifikasi.php, seleksi.php, pengumuman.php, laporan.php, pengaturan.php, audit.php
├── includes/     header.php, footer.php, pagination.php
├── lib/          pure.php, ppdb.php, api.php, pdf/LaporanPpdbPdf.php
├── admin/        laporan_pdf.php (generate PDF menggunakan FPDF)
├── composer.json (dependency FPDF)
├── api/          jurusan.php, status.php
├── assets/       css/, js/, images/
├── uploads/      penyimpanan berkas tertutup (diakses lewat dokumen.php)
├── docs/         ERD.md, PENGUJIAN.md, API.md
├── tests/        run.php, e2e.sh
└── database.sql  skema database db_ppdb_smk & data awal
```

## Cara Menjalankan (XAMPP / Laragon / PHP Built-in Server)
1. Letakkan folder proyek di direktori web server (misal `C:\xampp\htdocs\ppdb-smk` atau `C:\laragon\www\ppdb-smk`).
2. Jalankan layanan **Apache** dan **MySQL**.
3. Impor file `database.sql` ke MySQL (via phpMyAdmin atau perintah `mysql -u root < database.sql`). Skema akan membuat database `db_ppdb_smk`.
4. Pastikan file `.env` sudah ada (salin dari `.env.example` bila belum ada) dan sesuaikan `DB_HOST`, `DB_NAME=db_ppdb_smk`, `DB_USER`, `DB_PASS`.
5. Pastikan folder `uploads/` memiliki izin tulis PHP dan ekstensi `pdo_mysql`, `mbstring`, `fileinfo` aktif.
6. Buka di browser: `http://localhost/ppdb-smk/` (atau jalankan `php -S 127.0.0.1:8080 -t .` lalu buka `http://127.0.0.1:8080/`).

### Akun Demo Awal

| Role | Email | Password awal |
|---|---|---|
| Admin | `admin@smknusantara.sch.id` | `AdminPPDB!2026` |
| Pegawai | `pegawai@smknusantara.sch.id` | `PegawaiPPDB!2026` |
| Pengurus | `pengurus@smknusantara.sch.id` | `PengurusPPDB!2026` |

Akun pegawai dan pengurus meminta penggantian password pada login pertama. Untuk database versi 3 yang sudah berjalan, jalankan `database_v4_upgrade.sql` setelah backup.

### Akun Admin Awal
* **Email:** `admin@smknusantara.sch.id`
* **Password:** `AdminPPDB!2026`
* Pada login pertama, sistem mewajibkan admin mengganti password bawaan demi keamanan. Akun pegawai dan pengurus juga diwajibkan mengganti password awal.

## Laporan PDF (V5)

Pada halaman Admin/Pengurus → Laporan PPDB, tombol **Unduh PDF** menghasilkan file PDF dari sisi server menggunakan PHP dan FPDF. File mengikuti filter pencarian, tahun ajaran, jurusan, status, dan jenis kelamin yang sedang dipilih. PDF berisi judul laporan, tahun ajaran, waktu cetak, ringkasan jumlah data, tabel pendaftar, serta nomor halaman. Tombol **Cetak Halaman** tetap tersedia sebagai alternatif cetak tampilan browser.

Jika FPDF belum tersedia, jalankan `composer install` dari direktori utama proyek. Koneksi internet diperlukan saat pemasangan dependency pertama kali.

## Pengujian
```bash
php tests/run.php               # Unit test logika murni (tanpa database)
bash tests/e2e.sh               # Uji end-to-end (jalankan saat server & DB aktif)
```

Dokumentasi tambahan: [`docs/ERD.md`](docs/ERD.md), [`docs/PENGUJIAN.md`](docs/PENGUJIAN.md), [`docs/API.md`](docs/API.md).
