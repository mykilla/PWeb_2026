<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../lib/api.php';
api_method('GET');

$cfg = pengaturan_get();
$ta = $cfg['tahun_ajaran'] ?? null;
$jurusan = jurusan_with_quota(true, $ta);

json_out(200, [
    'periode' => $cfg ? [
        'tahun_ajaran'      => $cfg['tahun_ajaran'],
        'nama_periode'      => $cfg['nama_periode'],
        'tanggal_mulai'     => $cfg['tanggal_mulai'],
        'tanggal_selesai'   => $cfg['tanggal_selesai'],
        'pendaftaran_buka'  => pendaftaran_sedang_buka($cfg),
    ] : null,
    'data' => array_map(fn(array $j): array => [
        'id_jurusan'   => (int)$j['id_jurusan'],
        'kode_jurusan' => $j['kode_jurusan'],
        'nama_jurusan' => $j['nama_jurusan'],
        'deskripsi'    => $j['deskripsi'],
        'kuota'        => (int)$j['kuota'],
        'sisa'         => (int)$j['sisa'],
    ], $jurusan),
]);
