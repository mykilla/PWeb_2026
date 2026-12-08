<?php
/**
 * Fungsi murni (tanpa akses database/sesi) untuk validasi, aturan status, dan format.
 */

const GENDERS = ['Laki-laki', 'Perempuan'];

const JENIS_BERKAS = [
    'KK'             => 'Kartu Keluarga (KK)',
    'Akta Kelahiran' => 'Akta Kelahiran',
    'Rapor'          => 'Rapor SMP/MTs',
    'Pas Foto'       => 'Pas Foto',
];

const BERKAS_MAX_BYTES = 2 * 1024 * 1024;

const DOKUMEN_MIMES = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
];

const PAS_FOTO_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
];

const STATUS_LIST = ['Menunggu', 'Perlu Perbaikan', 'Diverifikasi', 'Diterima', 'Ditolak'];

const STATUS_CSS = [
    'Menunggu'        => 'menunggu',
    'Perlu Perbaikan' => 'perlu_perbaikan',
    'Diverifikasi'    => 'diverifikasi',
    'Diterima'        => 'diterima',
    'Ditolak'         => 'ditolak',
];

const ADMIN_TRANSITIONS = [
    'Menunggu'        => ['Diverifikasi', 'Perlu Perbaikan', 'Ditolak'],
    'Perlu Perbaikan' => ['Diverifikasi', 'Ditolak'],
    'Diverifikasi'    => ['Diterima', 'Ditolak', 'Perlu Perbaikan', 'Menunggu'],
    'Diterima'        => ['Diverifikasi'],
    'Ditolak'         => ['Diverifikasi', 'Perlu Perbaikan'],
];

function admin_can_transition(string $from, string $to): bool
{
    return in_array($to, ADMIN_TRANSITIONS[$from] ?? [], true);
}

function siswa_can_edit_status(string $status): bool
{
    return in_array($status, ['Menunggu', 'Perlu Perbaikan'], true);
}

function status_slug(string $status): string
{
    return STATUS_CSS[$status] ?? 'menunggu';
}

function normalize_phone(string $p): string
{
    return preg_replace('/[\s\-().]/', '', $p);
}

function is_valid_phone(string $p): bool
{
    return (bool)preg_match('/^(\+62|62|0)8[0-9]{7,12}$/', normalize_phone($p));
}

function password_policy_error(string $pw): ?string
{
    if (strlen($pw) < 8) return 'Password minimal 8 karakter.';
    if (strlen($pw) > 72) return 'Password maksimal 72 karakter.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password harus mengandung huruf dan angka.';
    }
    return null;
}

function calc_age(string $birthDate, ?DateTimeInterface $today = null): ?int
{
    $d = DateTime::createFromFormat('!Y-m-d', $birthDate);
    if (!$d || $d->format('Y-m-d') !== $birthDate) return null;
    $today = $today ?? new DateTimeImmutable('today');
    if ($d > $today) return -1;
    return (int)$d->diff($today)->y;
}

/**
 * Validasi biodata siswa sesuai PRD Section 3.3.
 * Mengembalikan [data_bersih, errors].
 */
function validate_biodata(array $in, array $opts = []): array
{
    $minAge = (int)($opts['min_usia'] ?? 12);
    $maxAge = (int)($opts['max_usia'] ?? 21);
    $requireEmail = (bool)($opts['require_email'] ?? true);
    $f = fn(string $k): string => trim((string)($in[$k] ?? ''));

    $c = [
        'nisn'          => $f('nisn'),
        'nama_lengkap'  => $f('nama_lengkap'),
        'jenis_kelamin' => $f('jenis_kelamin'),
        'tempat_lahir'  => $f('tempat_lahir'),
        'tanggal_lahir' => $f('tanggal_lahir'),
        'alamat'        => $f('alamat'),
        'asal_sekolah'  => $f('asal_sekolah'),
        'no_hp'         => normalize_phone($f('no_hp')),
        'email'         => strtolower($f('email')),
        'nama_ortu'     => $f('nama_ortu'),
        'no_hp_ortu'    => normalize_phone($f('no_hp_ortu')),
    ];

    $e = [];
    if (!preg_match('/^\d{10}$/', $c['nisn'])) {
        $e['nisn'] = 'NISN harus terdiri dari 10 digit angka.';
    }
    if ($c['nama_lengkap'] === '' || mb_strlen($c['nama_lengkap']) > 100) {
        $e['nama_lengkap'] = 'Nama lengkap wajib diisi (maks. 100 karakter).';
    }
    if (!in_array($c['jenis_kelamin'], GENDERS, true)) {
        $e['jenis_kelamin'] = 'Pilih jenis kelamin.';
    }
    if ($c['tempat_lahir'] === '' || mb_strlen($c['tempat_lahir']) > 60) {
        $e['tempat_lahir'] = 'Tempat lahir wajib diisi (maks. 60 karakter).';
    }
    $age = calc_age($c['tanggal_lahir'], $opts['today'] ?? null);
    if ($age === null) {
        $e['tanggal_lahir'] = 'Tanggal lahir tidak valid.';
    } elseif ($age < $minAge || $age > $maxAge) {
        $e['tanggal_lahir'] = "Usia calon siswa harus antara $minAge dan $maxAge tahun.";
    }
    if ($c['alamat'] === '' || mb_strlen($c['alamat']) > 1000) {
        $e['alamat'] = 'Alamat wajib diisi (maks. 1000 karakter).';
    }
    if ($c['asal_sekolah'] === '' || mb_strlen($c['asal_sekolah']) > 150) {
        $e['asal_sekolah'] = 'Asal sekolah wajib diisi (maks. 150 karakter).';
    }
    if (!is_valid_phone($c['no_hp'])) {
        $e['no_hp'] = 'Nomor HP tidak valid (contoh: 081234567890).';
    }
    if ($requireEmail && (!filter_var($c['email'], FILTER_VALIDATE_EMAIL) || strlen($c['email']) > 120)) {
        $e['email'] = 'Format email tidak valid.';
    }
    if ($c['nama_ortu'] !== '' && mb_strlen($c['nama_ortu']) > 100) {
        $e['nama_ortu'] = 'Nama orang tua/wali maksimal 100 karakter.';
    }
    if ($c['no_hp_ortu'] !== '' && !is_valid_phone($c['no_hp_ortu'])) {
        $e['no_hp_ortu'] = 'Nomor HP orang tua/wali tidak valid.';
    }

    return [$c, $e];
}

/**
 * Validasi input pengajuan pendaftaran (jurusan dan nilai rata-rata rapor).
 */
function validate_pendaftaran_input(array $in): array
{
    $jurusanId = (int)($in['id_jurusan'] ?? 0);
    $rawNilai = str_replace(',', '.', trim((string)($in['nilai_rata_rata'] ?? '')));
    $e = [];
    if ($jurusanId <= 0) {
        $e['id_jurusan'] = 'Pilih jurusan yang dituju.';
    }
    if ($rawNilai === '' || !is_numeric($rawNilai)) {
        $e['nilai_rata_rata'] = 'Nilai rata-rata rapor wajib diisi (angka 0 - 100).';
        $nilai = 0.0;
    } else {
        $nilai = round((float)$rawNilai, 2);
        if ($nilai < 0 || $nilai > 100) {
            $e['nilai_rata_rata'] = 'Nilai rata-rata harus antara 0 sampai 100.';
        }
    }
    return [['id_jurusan' => $jurusanId, 'nilai_rata_rata' => $nilai], $e];
}

/** Netralkan karakter awal sel CSV/Excel agar aman dari formula injection. */
function csv_cell($v): string
{
    $s = (string)$v;
    if ($s !== '' && strpos("=+-@\t\r", $s[0]) !== false) {
        return "'" . $s;
    }
    return $s;
}

function mask_name(string $n): string
{
    $parts = preg_split('/\s+/', trim($n));
    return implode(' ', array_map(
        fn($p) => mb_substr($p, 0, 1) . str_repeat('*', max(0, min(5, mb_strlen($p) - 1))),
        $parts ?: ['']
    ));
}

function allowed_mimes_for_jenis(?string $jenis): array
{
    return $jenis === 'Pas Foto' ? PAS_FOTO_MIMES : DOKUMEN_MIMES;
}

/** Validasi rasio pas foto 3:4 (potret, lebar/tinggi ~ 0.75). */
function is_pas_foto_ratio(int $width, int $height, float $tolerance = 0.04): bool
{
    if ($width <= 0 || $height <= 0) return false;
    return abs(($width / $height) - 0.75) <= $tolerance;
}

function is_image_filename(string $filename): bool
{
    return in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true);
}

function is_pdf_filename(string $filename): bool
{
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'pdf';
}

function can_access_berkas(?array $berkas, bool $isAdmin, ?int $userId): bool
{
    if (!$berkas) return false;
    if ($isAdmin) return true;
    return $userId !== null && (int)($berkas['id_user'] ?? 0) === $userId;
}
