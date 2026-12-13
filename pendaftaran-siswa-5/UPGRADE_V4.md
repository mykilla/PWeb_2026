# Upgrade Versi 4

Versi 4 menambahkan role `pegawai` dan `pengurus` tanpa menghapus role `admin` dan `siswa`.

## Upgrade database yang sudah ada

1. Backup database `db_ppdb_smk` terlebih dahulu.
2. Buka phpMyAdmin, pilih `db_ppdb_smk`, lalu tab SQL.
3. Impor file `database_v4_upgrade.sql` melalui phpMyAdmin. File tersebut memperluas ENUM role dan membuat akun demo pegawai serta pengurus jika belum ada.

4. Akun demo dibuat oleh skrip upgrade. Ganti password awal setelah login pertama.

## Hak akses

- `admin`: seluruh menu administrasi PPDB.
- `pegawai`: dashboard pegawai dan antrean verifikasi.
- `pengurus`: dashboard ringkasan dan laporan (baca/ekspor).
- `siswa`: portal pendaftaran pribadi.

Untuk instalasi baru, impor `database.sql` seperti biasa.
