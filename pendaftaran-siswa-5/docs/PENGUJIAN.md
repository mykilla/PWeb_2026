# Dokumentasi Pengujian — PPDB Online SMK Nusantara

Dokumen ini memetakan Acceptance Criteria pada Section 9 PRD serta skenario pengujian khusus validasi, preview, penggantian, dan keamanan **Upload Pas Foto** (`jenis_berkas = 'Pas Foto'`).

## 1. Pengujian Otomatis
* **Unit & Integrasi Test (`php tests/run.php`):** Menguji validasi biodata, input pendaftaran, transisi status, kebijakan password, sanitasi CSV/Excel, penyamaran nama publik, validasi khusus **Pas Foto** (JPG/JPEG/PNG, tolak PDF, tolak rasio non-3:4 via `getimagesize()`, tolak ukuran > 2 MB), kelancaran upload dokumen PDF umum, penggantian Pas Foto, ketahanan file lama saat penggantian gagal (kegagalan move maupun rollback transaksi DB), serta otorisasi akses dokumen (`can_access_berkas`).
* **End-to-End Test (`bash tests/e2e.sh`):** Menguji alur lengkap registrasi akun, biodata, pendaftaran jurusan, validasi upload 4 berkas (KK, Akta Kelahiran, Rapor, Pas Foto 3:4), preview Pas Foto di siswa dan admin, penggantian Pas Foto, proteksi IDOR (`dokumen.php` & `bukti.php` → 404 untuk pengguna lain), verifikasi admin, seleksi, API status, laporan CSV/Excel, serta endpoint PDF PHP (`admin/laporan_pdf.php`) setelah dependency FPDF dipasang.

## 2. Matriks Skenario Pengujian Pas Foto & Upload Berkas

| No | Skenario Uji | Input / Aksi | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| 1 | Upload Pas Foto JPG & PNG valid | Unggah file JPG dan PNG rasio 3:4 (`300x400 px`, `<= 2 MB`) pada slot `Pas Foto` | MIME diverifikasi `finfo`, rasio diverifikasi `getimagesize()`, file tersimpan acak di `uploads/`, preview muncul | Teruji (`tests/run.php`) |
| 2 | PDF sebagai Pas Foto ditolak | Unggah file PDF valid pada slot `Pas Foto` | Ditolak dengan pesan bahwa Pas Foto hanya menerima JPG/JPEG/PNG (PDF tidak diperbolehkan) | Teruji (`tests/run.php`) |
| 3 | Rasio gambar tidak sesuai ditolak | Unggah PNG `400x300 px` (4:3 lanskap) atau `300x300 px` (1:1) pada slot `Pas Foto` | Ditolak oleh `is_pas_foto_ratio()` + `getimagesize()` dengan pesan ukuran & rasio 3:4 | Teruji (`tests/run.php`) |
| 4 | File lebih dari 2 MB ditolak | Unggah file gambar `> 2 MB` | Ditolak dengan pesan batas maksimal `2 MB` | Teruji (`tests/run.php`) |
| 5 | Upload dokumen PDF tetap berhasil | Unggah PDF `<= 2 MB` pada slot `KK`, `Akta Kelahiran`, atau `Rapor` | Tetap diterima dan tersimpan di `berkas`, bahkan bila slot `Pas Foto` dalam kiriman yang sama gagal validasi | Teruji (`tests/run.php`) |
| 6 | Penggantian Pas Foto | Unggah Pas Foto baru (misal JPG 3:4 menggantikan PNG 3:4 sebelumnya) | Record DB diperbarui, thumbnail diperbarui, file baru tersimpan, file lama dihapus setelah commit DB sukses | Teruji (`tests/run.php`) |
| 7 | Kegagalan proses penggantian file | Simulasikan gagal `move_uploaded_file` maupun gagal transaksi DB saat mengganti Pas Foto | File lama tetap dipertahankan di disk dan record DB lama tidak rusak; file orphan dibersihkan | Teruji (`tests/run.php`) |
| 8 | Otorisasi akses dokumen | Akses `dokumen.php?id=...` sebagai pemilik, siswa lain (IDOR), admin, dan tamu | Pemilik dan admin diizinkan (`200`), siswa lain ditolak (`404`), tamu diarahkan login (`302`) | Teruji (`tests/run.php`) |

## 3. Matriks Acceptance Criteria (PRD Section 9)

| No | Pengujian | Skenario | Kriteria Keberhasilan | Status |
|---|---|---|---|---|
| 1 | Registrasi | Calon siswa mengisi nama, email, password, konfirmasi password di `auth/register.php` | Akun tersimpan dengan `password_hash()` di tabel `users`, email unik | Terpenuhi |
| 2 | Login | Pengguna masuk di `auth/login.php` | Admin diarahkan ke `admin/dashboard.php`, siswa ke `siswa/dashboard.php` | Terpenuhi |
| 3 | Biodata | Siswa mengisi NISN, nama, JK, TTL, alamat, asal sekolah, no HP, email di `siswa/biodata.php` | Data tervalidasi di server dan tersimpan di tabel `siswa` | Terpenuhi |
| 4 | Pemilihan Jurusan | Siswa memilih jurusan aktif pada `siswa/pendaftaran.php` | Jurusan aktif tampil beserta kuota & sisa kursi | Terpenuhi |
| 5 | Pendaftaran | Siswa mengirim formulir pendaftaran | Nomor pendaftaran (`PPDB-2026-xxxxx`) dibuat & tersimpan 1 per tahun ajaran | Terpenuhi |
| 6 | Upload Berkas | Siswa mengunggah KK, Akta Kelahiran, Rapor (JPG/PNG/PDF <= 2 MB) dan Pas Foto (JPG/PNG 3:4 <= 2 MB) di `siswa/upload_berkas.php` | File tersimpan aman di `uploads/`, tercatat di `berkas`, preview Pas Foto tampil, akses langsung diblokir `.htaccess` | Terpenuhi |
| 7 | Verifikasi | Admin memverifikasi di `admin/verifikasi.php` atau `admin/siswa_detail.php` | Status berubah (`Menunggu` / `Perlu Perbaikan` / `Diverifikasi` / `Ditolak`), thumbnail Pas Foto tampil, tercatat di `riwayat_status` | Terpenuhi |
| 8 | Pengumuman | Admin mempublikasikan hasil di `admin/pengumuman.php` dan siswa membuka `siswa/pengumuman.php` | Siswa melihat nomor pendaftaran, jurusan, status penerimaan, dan tanggal pengumuman | Terpenuhi |
| 9 | Dashboard | Admin membuka `admin/dashboard.php` & siswa membuka `siswa/dashboard.php` | Statistik jumlah pendaftar, status, kuota jurusan sesuai database | Terpenuhi |
| 10 | Laporan | Admin memfilter dan mengekspor data di `admin/laporan.php` | Menampilkan rekap total, jurusan, gender, status; ekspor Excel (`.xls`), CSV, cetak halaman browser, dan unduh PDF server-side menggunakan FPDF berfungsi | Terpenuhi |


## 4. Pengujian Laporan PDF V5

| No | Skenario Uji | Input / Aksi | Hasil yang Diharapkan |
|---|---|---|---|
| 1 | Unduh PDF tanpa filter | Admin/Pengurus membuka Laporan lalu memilih Unduh PDF | Browser mengunduh file `laporan-ppdb-*.pdf` yang dibuat oleh PHP melalui FPDF |
| 2 | Unduh PDF dengan filter | Terapkan filter tahun ajaran, jurusan, status, gender, atau pencarian lalu pilih Unduh PDF | Isi PDF hanya memuat baris yang sesuai filter aktif |
| 3 | Data panjang | Gunakan data pendaftar yang melebihi satu halaman | FPDF menambahkan halaman dan mengulang kepala tabel |
| 4 | Otorisasi PDF | Buka endpoint sebagai siswa/tamu | Siswa ditolak, tamu diarahkan login; hanya Admin dan Pengurus dapat mengunduh |
| 5 | Audit PDF | Admin/Pengurus mengunduh laporan | Aktivitas `laporan.pdf` tercatat di Audit Log |
