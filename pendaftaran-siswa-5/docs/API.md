# Dokumentasi API Publik — PPDB Online SMK Nusantara

## 1. Daftar Jurusan & Periode Aktif
* **Endpoint:** `GET /api/jurusan.php`
* **Respons (200):**
```json
{
  "periode": {
    "tahun_ajaran": "2026/2027",
    "nama_periode": "PPDB Tahun Ajaran 2026/2027",
    "tanggal_mulai": "2026-12-02",
    "tanggal_selesai": "2027-01-31",
    "pendaftaran_buka": true
  },
  "data": [
    {
      "id_jurusan": 1,
      "kode_jurusan": "RPL",
      "nama_jurusan": "Rekayasa Perangkat Lunak",
      "deskripsi": "...",
      "kuota": 72,
      "sisa": 72
    }
  ]
}
```

## 2. Cek Status Pendaftaran
* **Endpoint:** `POST /api/status.php`
* **Rate limit:** 15 permintaan / 10 menit per IP.
* **Body (`application/json` atau `application/x-www-form-urlencoded`):**
  * `no_pendaftaran`: contoh `PPDB-2026-00001`
  * `tanggal_lahir`: format `YYYY-MM-DD`
* **Respons (200):**
```json
{
  "no_pendaftaran": "PPDB-2026-00001",
  "nama_lengkap": "B*** S******",
  "jurusan": "Rekayasa Perangkat Lunak",
  "kode_jurusan": "RPL",
  "tahun_ajaran": "2026/2027",
  "status": "Diverifikasi",
  "catatan_admin": "Berkas lengkap."
}
```
