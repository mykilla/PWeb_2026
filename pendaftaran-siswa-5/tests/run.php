<?php
// Uji logika murni & integrasi upload berkas (tanpa MySQL eksternal): php tests/run.php
require_once __DIR__ . '/../lib/pure.php';
require_once __DIR__ . '/../lib/ppdb.php';

$pass = 0;
$fail = 0;
function check(string $name, bool $cond): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "  ok   $name\n";
    } else {
        $fail++;
        echo "  FAIL $name\n";
    }
}

/** Buat PNG RGB valid tanpa ekstensi GD untuk pengujian getimagesize() dan finfo. */
function test_make_png(int $w, int $h): string
{
    $raw = '';
    for ($y = 0; $y < $h; $y++) {
        $raw .= "\x00" . str_repeat("\x33\x66\xcc", $w);
    }
    $ihdr = pack('NNC5', $w, $h, 8, 2, 0, 0, 0);
    $chunk = fn(string $type, string $data): string =>
        pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    return "\x89PNG\r\n\x1a\n"
        . $chunk('IHDR', $ihdr)
        . $chunk('IDAT', gzcompress($raw))
        . $chunk('IEND', '');
}

/** Buat header JPEG SOF0 valid tanpa ekstensi GD untuk pengujian getimagesize() dan finfo. */
function test_make_jpeg(int $w, int $h): string
{
    $soi = "\xFF\xD8";
    $app0 = "\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
    $dqt = "\xFF\xDB\x00\x43\x00" . str_repeat("\x10", 64);
    $sof0 = "\xFF\xC0\x00\x0B\x08" . pack('nn', $h, $w) . "\x01\x01\x11\x00";
    $dht = "\xFF\xC4\x00\x1F\x00" . str_repeat("\x00", 16) . str_repeat("\x00", 12);
    $sos = "\xFF\xDA\x00\x08\x01\x01\x00\x00\x3F\x00\x00";
    $eoi = "\xFF\xD9";
    return $soi . $app0 . $dqt . $sof0 . $dht . $sos . $eoi;
}

/* ---------- 1. Pengujian logika murni biodata, pendaftaran, status, keamanan ---------- */
$today = new DateTimeImmutable('2026-12-02');
$ok = [
    'nisn'          => '0012345678',
    'nama_lengkap'  => 'Budi Santoso',
    'jenis_kelamin' => 'Laki-laki',
    'tempat_lahir'  => 'Surabaya',
    'tanggal_lahir' => '2011-05-20',
    'alamat'        => 'Jl. Mawar No. 1',
    'asal_sekolah'  => 'SMPN 1 Surabaya',
    'no_hp'         => '0812-3456-7890',
    'email'         => 'Budi@Example.com',
    'nama_ortu'     => 'Siti',
    'no_hp_ortu'    => '+6281234567890',
];

[$c, $e] = validate_biodata($ok, ['today' => $today]);
check('biodata valid lolos', $e === []);
check('nomor HP dinormalisasi', $c['no_hp'] === '081234567890');
check('email dinormalisasi ke huruf kecil', $c['email'] === 'budi@example.com');

[, $e] = validate_biodata(['nisn' => '123'] + $ok, ['today' => $today]);
check('NISN tidak 10 digit ditolak', isset($e['nisn']));
[, $e] = validate_biodata(['tanggal_lahir' => '2020-01-01'] + $ok, ['today' => $today]);
check('usia terlalu muda ditolak', isset($e['tanggal_lahir']));
[, $e] = validate_biodata(['tanggal_lahir' => '1995-01-01'] + $ok, ['today' => $today]);
check('usia terlalu tua ditolak', isset($e['tanggal_lahir']));
[, $e] = validate_biodata(['tanggal_lahir' => '2011-02-30'] + $ok, ['today' => $today]);
check('tanggal kalender tidak valid ditolak', isset($e['tanggal_lahir']));
[, $e] = validate_biodata(['jenis_kelamin' => 'X'] + $ok, ['today' => $today]);
check('jenis kelamin di luar daftar ditolak', isset($e['jenis_kelamin']));
[, $e] = validate_biodata(['no_hp' => '12345'] + $ok, ['today' => $today]);
check('nomor HP tidak valid ditolak', isset($e['no_hp']));
[, $e] = validate_biodata(['email' => 'bukan-email'] + $ok, ['today' => $today]);
check('email tidak valid ditolak', isset($e['email']));

[$cp, $ep] = validate_pendaftaran_input(['id_jurusan' => '1', 'nilai_rata_rata' => '88,5']);
check('input pendaftaran valid lolos & koma jadi titik', $ep === [] && $cp['nilai_rata_rata'] === 88.5);
[, $ep] = validate_pendaftaran_input(['id_jurusan' => '0', 'nilai_rata_rata' => '105']);
check('jurusan kosong & nilai > 100 ditolak', isset($ep['id_jurusan']) && isset($ep['nilai_rata_rata']));

check('admin: Menunggu -> Diverifikasi diizinkan', admin_can_transition('Menunggu', 'Diverifikasi'));
check('admin: Menunggu -> Perlu Perbaikan diizinkan', admin_can_transition('Menunggu', 'Perlu Perbaikan'));
check('admin: tidak boleh lompat Menunggu -> Diterima', !admin_can_transition('Menunggu', 'Diterima'));
check('admin: Diverifikasi -> Diterima diizinkan', admin_can_transition('Diverifikasi', 'Diterima'));
check('siswa boleh edit saat Menunggu / Perlu Perbaikan', siswa_can_edit_status('Menunggu') && siswa_can_edit_status('Perlu Perbaikan'));
check('siswa terkunci saat Diverifikasi / Diterima', !siswa_can_edit_status('Diverifikasi') && !siswa_can_edit_status('Diterima'));

check('password pendek ditolak', password_policy_error('abc123') !== null);
check('password tanpa angka ditolak', password_policy_error('abcdefghij') !== null);
check('password tanpa huruf ditolak', password_policy_error('1234567890') !== null);
check('password > 72 byte ditolak', password_policy_error(str_repeat('a1', 40)) !== null);
check('password valid lolos', password_policy_error('Rahasia2026') === null);

check('csv formula dinetralkan', csv_cell('=HYPERLINK("x")') === "'=HYPERLINK(\"x\")" && csv_cell('@a') === "'@a");
check('csv teks biasa tetap', csv_cell('Budi') === 'Budi');
check('mask name menyamarkan nama', mask_name('Budi Santoso') === 'B*** S*****');

/* ---------- 2. Pengujian validasi, penyimpanan, penggantian & otorisasi Pas Foto ---------- */
check('rasio 3:4 (300x400) diterima', is_pas_foto_ratio(300, 400));
check('rasio 4:3 lanskap (400x300) ditolak', !is_pas_foto_ratio(400, 300));
check('rasio 1:1 (300x300) ditolak', !is_pas_foto_ratio(300, 300));

$tmpRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ppdb_test_' . bin2hex(random_bytes(4));
$uploadDir = $tmpRoot . DIRECTORY_SEPARATOR . 'uploads';
mkdir($uploadDir, 0755, true);
$copyMover = fn(string $src, string $dst): bool => copy($src, $dst);
$failMover = fn(string $src, string $dst): bool => false;

$pngValid = $tmpRoot . DIRECTORY_SEPARATOR . 'foto_3x4.png';
file_put_contents($pngValid, test_make_png(300, 400));

$jpgValid = $tmpRoot . DIRECTORY_SEPARATOR . 'foto_3x4.jpg';
file_put_contents($jpgValid, test_make_jpeg(300, 400));

$pngWrongRatio = $tmpRoot . DIRECTORY_SEPARATOR . 'foto_4x3.png';
file_put_contents($pngWrongRatio, test_make_png(400, 300));

$pdfValid = $tmpRoot . DIRECTORY_SEPARATOR . 'dokumen.pdf';
file_put_contents($pdfValid, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

$oversized = $tmpRoot . DIRECTORY_SEPARATOR . 'terlalu_besar.png';
file_put_contents($oversized, test_make_png(300, 400) . str_repeat("\x00", BERKAS_MAX_BYTES + 10));

// Setup DB in-memory SQLite untuk menguji berkas_save(), penggantian file, rollback gagal, dan otorisasi
$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('CREATE TABLE users (id_user INTEGER PRIMARY KEY, nama TEXT, email TEXT, password TEXT, role TEXT)');
$pdo->exec('CREATE TABLE siswa (id_siswa INTEGER PRIMARY KEY, id_user INTEGER, nisn TEXT, nama_lengkap TEXT)');
$pdo->exec('CREATE TABLE pendaftaran (id_pendaftaran INTEGER PRIMARY KEY, id_siswa INTEGER, no_pendaftaran TEXT)');
$pdo->exec('CREATE TABLE berkas (id_berkas INTEGER PRIMARY KEY AUTOINCREMENT, id_pendaftaran INTEGER, jenis_berkas TEXT, nama_file TEXT, nama_asli TEXT, ukuran INTEGER, tanggal_upload TEXT)');
$pdo->exec("INSERT INTO users VALUES (10, 'Budi', 'budi@example.com', 'x', 'siswa'), (99, 'Mallory', 'm@example.com', 'x', 'siswa'), (1, 'Admin', 'admin@example.com', 'x', 'admin')");
$pdo->exec("INSERT INTO siswa VALUES (1, 10, '0012345678', 'Budi')");
$pdo->exec("INSERT INTO pendaftaran VALUES (1, 1, 'PPDB-2026-00001')");

// Test: Upload PNG 3:4 valid sebagai Pas Foto
[$metaPng, $errPng] = handle_upload([
    'name'     => 'pas_foto.png',
    'tmp_name' => $pngValid,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($pngValid),
], 'Pas Foto', $copyMover, $uploadDir);
check('upload pas foto PNG 3:4 valid berhasil', $errPng === null && $metaPng !== null && str_ends_with($metaPng['nama_file'], '.png'));
check('simpan berkas Pas Foto PNG ke database', berkas_save(1, 'Pas Foto', $metaPng, $uploadDir));
$firstFotoFile = $metaPng['nama_file'];
check('file pas foto PNG pertama ada di disk', is_file($uploadDir . DIRECTORY_SEPARATOR . $firstFotoFile));

// Test: Upload JPG 3:4 valid sebagai Pas Foto + Penggantian Pas Foto
[$metaJpg, $errJpg] = handle_upload([
    'name'     => 'pas_foto_baru.jpg',
    'tmp_name' => $jpgValid,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($jpgValid),
], 'Pas Foto', $copyMover, $uploadDir);
check('upload pas foto JPG 3:4 valid berhasil', $errJpg === null && $metaJpg !== null && str_ends_with($metaJpg['nama_file'], '.jpg'));
check('penggantian pas foto PNG -> JPG berhasil', berkas_save(1, 'Pas Foto', $metaJpg, $uploadDir));
$secondFotoFile = $metaJpg['nama_file'];
check('file pas foto baru ada di disk & file lama terhapus', is_file($uploadDir . DIRECTORY_SEPARATOR . $secondFotoFile) && !is_file($uploadDir . DIRECTORY_SEPARATOR . $firstFotoFile));

// Test: PDF sebagai Pas Foto harus ditolak
[$metaPdfFoto, $errPdfFoto] = handle_upload([
    'name'     => 'ijazah.pdf',
    'tmp_name' => $pdfValid,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($pdfValid),
], 'Pas Foto', $copyMover, $uploadDir);
check('PDF sebagai Pas Foto ditolak dengan pesan jelas', $metaPdfFoto === null && $errPdfFoto !== null && stripos($errPdfFoto, 'PDF') !== false);

// Test: Rasio gambar tidak sesuai (4:3) harus ditolak
[$metaBadRatio, $errBadRatio] = handle_upload([
    'name'     => 'landscape.png',
    'tmp_name' => $pngWrongRatio,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($pngWrongRatio),
], 'Pas Foto', $copyMover, $uploadDir);
check('pas foto rasio tidak 3:4 (400x300) ditolak', $metaBadRatio === null && $errBadRatio !== null && stripos($errBadRatio, '3:4') !== false);

// Test: File > 2 MB harus ditolak
[$metaBig, $errBig] = handle_upload([
    'name'     => 'besar.png',
    'tmp_name' => $oversized,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($oversized),
], 'Pas Foto', $copyMover, $uploadDir);
check('pas foto lebih dari 2 MB ditolak', $metaBig === null && $errBig !== null && stripos($errBig, '2 MB') !== false);

// Test: Upload dokumen PDF untuk KK tetap berhasil & tidak dirusak kegagalan Pas Foto
[$metaKkPdf, $errKkPdf] = handle_upload([
    'name'     => 'kartu_keluarga.pdf',
    'tmp_name' => $pdfValid,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($pdfValid),
], 'KK', $copyMover, $uploadDir);
check('upload dokumen PDF (KK) tetap berhasil', $errKkPdf === null && $metaKkPdf !== null && str_ends_with($metaKkPdf['nama_file'], '.pdf'));
check('simpan dokumen PDF (KK) ke database', berkas_save(1, 'KK', $metaKkPdf, $uploadDir));

// Test: Kegagalan saat proses penggantian file (move gagal) tidak menghapus file lama
[$metaMoveFail, $errMoveFail] = handle_upload([
    'name'     => 'gagal.jpg',
    'tmp_name' => $jpgValid,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($jpgValid),
], 'Pas Foto', $failMover, $uploadDir);
check('kegagalan move saat penggantian ditolak', $metaMoveFail === null && $errMoveFail !== null);
check('file lama tetap aman saat move penggantian gagal', is_file($uploadDir . DIRECTORY_SEPARATOR . $secondFotoFile));

// Test: Kegagalan DB saat berkas_save() penggantian membersihkan file baru & mempertahankan file lama
[$metaDbFail, $errDbFail] = handle_upload([
    'name'     => 'dbfail.png',
    'tmp_name' => $pngValid,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($pngValid),
], 'Pas Foto', $copyMover, $uploadDir);
$pdo->exec('CREATE TRIGGER block_berkas_update BEFORE UPDATE ON berkas BEGIN SELECT RAISE(ABORT, "simulasi gagal DB"); END;');
$savedFail = berkas_save(1, 'Pas Foto', $metaDbFail, $uploadDir);
$pdo->exec('DROP TRIGGER block_berkas_update');
check('kegagalan DB saat penggantian mengembalikan false', $savedFail === false);
check('file baru orphan dihapus & file lama tetap aman saat DB gagal', !is_file($uploadDir . DIRECTORY_SEPARATOR . $metaDbFail['nama_file']) && is_file($uploadDir . DIRECTORY_SEPARATOR . $secondFotoFile));

// Test: Otorisasi akses dokumen (dokumen.php rule via berkas_by_id & can_access_berkas)
$berkasList = berkas_by_pendaftaran(1);
$berkasRow = berkas_by_id((int)$berkasList['Pas Foto']['id_berkas']);
check('otorisasi: pemilik berkas diizinkan mengakses', can_access_berkas($berkasRow, false, 10));
check('otorisasi: siswa lain (IDOR) ditolak', !can_access_berkas($berkasRow, false, 99));
check('otorisasi: admin diizinkan mengakses semua berkas', can_access_berkas($berkasRow, true, 1));
check('otorisasi: tamu tanpa login ditolak', !can_access_berkas($berkasRow, false, null));

// Bersihkan file temp pengujian
array_map('unlink', glob($uploadDir . DIRECTORY_SEPARATOR . '*') ?: []);
@rmdir($uploadDir);
array_map('unlink', glob($tmpRoot . DIRECTORY_SEPARATOR . '*') ?: []);
@rmdir($tmpRoot);

echo "\n$pass lulus, $fail gagal\n";
exit($fail ? 1 : 0);
