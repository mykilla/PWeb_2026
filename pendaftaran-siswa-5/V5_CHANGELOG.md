# V5 - Laporan PDF dengan PHP dan FPDF

## Perubahan dari V4
- Menambahkan endpoint `admin/laporan_pdf.php` untuk menghasilkan PDF di sisi server.
- Menggunakan library FPDF 1.8.6 melalui dependency Composer `setasign/fpdf`.
- Menambahkan class `LaporanPpdbPdf` untuk judul, metadata, header/footer, tabel, dan nomor halaman.
- Menambahkan tombol **Unduh PDF** di halaman laporan Admin/Pengurus.
- Filter yang sedang aktif pada halaman laporan ikut diterapkan pada hasil PDF.
- Akses endpoint dibatasi untuk Admin dan Pengurus serta aktivitas unduh dicatat ke Audit Log.
- Fitur ekspor CSV, Excel, dan cetak halaman browser tetap dipertahankan.

## Instalasi dependency PDF
Dari direktori utama proyek, jalankan:

```bash
composer install
```

Perintah tersebut memasang FPDF sesuai `composer.json`. Setelah selesai, folder `vendor/` akan dibuat otomatis.

## Cara menggunakan
1. Login sebagai Admin atau Pengurus.
2. Buka menu Laporan PPDB.
3. Atur filter jika diperlukan.
4. Klik **Unduh PDF**.
5. File PDF akan diunduh langsung dari endpoint PHP.

## Catatan
PDF dibuat oleh PHP menggunakan FPDF, bukan hasil konversi dari dialog Print browser. Tombol **Cetak Halaman** tetap merupakan fitur browser yang terpisah.
