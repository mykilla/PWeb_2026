# Entity Relationship Diagram (ERD) — `db_ppdb_smk`

Dokumen ini menggambarkan struktur basis data relasional aplikasi **PPDB Online SMK Nusantara** sesuai Section 5 PRD.

## Diagram Relasi Entitas

```mermaid
erDiagram
    users ||--o| siswa : "1:1 memiliki biodata"
    siswa ||--o{ pendaftaran : "1:N mengajukan"
    jurusan ||--o{ pendaftaran : "1:N dipilih"
    pendaftaran ||--o{ berkas : "1:N memiliki dokumen"
    pendaftaran ||--o{ riwayat_status : "1:N mencatat perubahan"
    users ||--o{ riwayat_status : "1:N diverifikasi oleh admin"

    users {
        int id_user PK
        varchar nama
        varchar email UK
        varchar password
        enum role
        tinyint is_active
        tinyint must_change_password
        datetime last_login_at
        timestamp created_at
    }

    siswa {
        int id_siswa PK
        int id_user FK
        char nisn UK
        varchar nama_lengkap
        enum jenis_kelamin
        varchar tempat_lahir
        date tanggal_lahir
        text alamat
        varchar asal_sekolah
        varchar no_hp
        varchar nama_ortu
        varchar no_hp_ortu
    }

    jurusan {
        int id_jurusan PK
        varchar kode_jurusan UK
        varchar nama_jurusan
        int kuota
        text deskripsi
        tinyint aktif
    }

    pendaftaran {
        int id_pendaftaran PK
        varchar no_pendaftaran UK
        int id_siswa FK
        int id_jurusan FK
        varchar tahun_ajaran
        datetime tanggal_daftar
        decimal nilai_rata_rata
        enum status
        varchar catatan_admin
    }

    berkas {
        int id_berkas PK
        int id_pendaftaran FK
        enum jenis_berkas
        varchar nama_file
        varchar nama_asli
        int ukuran
        datetime tanggal_upload
    }

    riwayat_status {
        int id_riwayat PK
        int id_pendaftaran FK
        varchar status_sebelumnya
        varchar status_baru
        varchar catatan
        int id_admin FK
        datetime tanggal_perubahan
    }

    pengaturan_ppdb {
        int id_pengaturan PK
        varchar tahun_ajaran
        varchar nama_periode
        date tanggal_mulai
        date tanggal_selesai
        date tanggal_verifikasi_mulai
        date tanggal_verifikasi_selesai
        date tanggal_seleksi
        date tanggal_pengumuman
        tinyint pendaftaran_aktif
        tinyint pengumuman_aktif
    }
```

## Ringkasan Kardinalitas & Aturan Integritas
1. **`users` 1:1 `siswa`**: Satu akun `siswa` memiliki tepat satu biodata (`id_user` bersifat `UNIQUE`).
2. **`siswa` 1:N `pendaftaran`**: Satu siswa dapat memiliki riwayat pendaftaran lintas tahun ajaran, namun dibatasi unik per `(id_siswa, tahun_ajaran)` untuk aturan 1 pendaftaran per tahun ajaran pada MVP.
3. **`jurusan` 1:N `pendaftaran`**: Setiap pendaftaran memilih satu program keahlian (`ON DELETE RESTRICT` agar jurusan yang sudah memiliki pendaftar tidak terhapus tidak sengaja).
4. **`pendaftaran` 1:N `berkas`**: Satu pendaftaran menampung maksimal 4 jenis dokumen persyaratan (`KK`, `Akta Kelahiran`, `Rapor`, `Pas Foto`), masing-masing unik per `(id_pendaftaran, jenis_berkas)`.
5. **`pendaftaran` 1:N `riwayat_status` & `users` (Admin) 1:N `riwayat_status`**: Setiap perubahan status tercatat lengkap bersama admin pelaku dan catatan.
