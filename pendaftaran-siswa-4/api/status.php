<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../lib/api.php';
api_method('POST');

$b = api_body();
$bucket = rate_bucket('cekstatus', client_ip());
if (rate_exceeded($bucket, 15, 600)) {
    json_out(429, ['error' => 'Terlalu banyak permintaan']);
}
rate_hit($bucket);

$no = strtoupper(trim((string)($b['no_pendaftaran'] ?? '')));
$tgl = trim((string)($b['tanggal_lahir'] ?? ''));
if ($no === '' || $tgl === '') {
    json_out(422, ['error' => 'no_pendaftaran dan tanggal_lahir wajib diisi']);
}

$r = ppdb_public_status($no, $tgl);
if (!$r) {
    json_out(404, ['error' => 'Data tidak ditemukan']);
}

json_out(200, [
    'no_pendaftaran' => $r['no_pendaftaran'],
    'nama_lengkap'   => mask_name($r['nama_lengkap']),
    'jurusan'        => $r['nama_jurusan'],
    'kode_jurusan'   => $r['kode_jurusan'],
    'tahun_ajaran'   => $r['tahun_ajaran'],
    'status'         => $r['status'],
    'catatan_admin'  => $r['catatan_admin'],
]);
