<?php
require_once __DIR__ . '/config/bootstrap.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('ID pendaftaran tidak valid.');
}

$p = pendaftaran_by_id($id);
if (!$p || (!is_admin() && (int)$p['id_user'] !== (int)$_SESSION['user_id'])) {
    http_response_code(404);
    exit('Data pendaftaran tidak ditemukan.');
}
$berkas = berkas_by_pendaftaran($id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pendaftaran <?= e($p['no_pendaftaran']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="py-4">
<div class="container">
    <div class="d-flex justify-content-end gap-2 mb-3 no-print">
        <button class="btn btn-primary" data-print>Cetak / Simpan PDF</button>
        <button class="btn btn-outline-secondary" data-close>Tutup</button>
    </div>
    <section class="receipt-box">
        <div class="d-flex align-items-center gap-3 pb-3 border-bottom mb-4">
            <img src="<?= e(url('assets/images/logo-smk.svg')) ?>" alt="Logo" width="48" height="48">
            <div>
                <h1 class="h4 fw-bold mb-0"><?= e(strtoupper(env('APP_NAME', 'SMK Nusantara'))) ?></h1>
                <div class="small text-muted">BUKTI PENDAFTARAN PPDB ONLINE &middot; TAHUN AJARAN <?= e($p['tahun_ajaran']) ?></div>
            </div>
        </div>
        <table class="table table-bordered align-middle mb-4">
            <tr><th class="bg-light w-25">Nomor Pendaftaran</th><td class="fw-bold"><?= e($p['no_pendaftaran']) ?></td></tr>
            <tr><th class="bg-light">Nama Lengkap</th><td><?= e($p['nama_lengkap']) ?></td></tr>
            <tr><th class="bg-light">NISN</th><td><?= e($p['nisn']) ?></td></tr>
            <tr><th class="bg-light">Jenis Kelamin</th><td><?= e($p['jenis_kelamin']) ?></td></tr>
            <tr><th class="bg-light">Tempat, Tanggal Lahir</th><td><?= e($p['tempat_lahir']) ?>, <?= e(date('d-m-Y', strtotime($p['tanggal_lahir']))) ?></td></tr>
            <tr><th class="bg-light">Asal Sekolah</th><td><?= e($p['asal_sekolah']) ?></td></tr>
            <tr><th class="bg-light">No. HP / Email</th><td><?= e($p['no_hp']) ?> / <?= e($p['email']) ?></td></tr>
            <tr><th class="bg-light">Alamat</th><td><?= e($p['alamat']) ?></td></tr>
            <tr><th class="bg-light">Jurusan Pilihan</th><td><?= e($p['nama_jurusan']) ?> (<?= e($p['kode_jurusan']) ?>)</td></tr>
            <tr><th class="bg-light">Nilai Rata-rata Rapor</th><td><?= e(number_format((float)$p['nilai_rata_rata'], 2)) ?></td></tr>
            <tr><th class="bg-light">Tanggal Daftar</th><td><?= e(date('d-m-Y H:i', strtotime($p['tanggal_daftar']))) ?></td></tr>
            <tr><th class="bg-light">Status Saat Ini</th><td><?= status_badge($p['status']) ?></td></tr>
            <?php if ($p['catatan_admin']): ?>
                <tr><th class="bg-light">Catatan Panitia</th><td><?= e($p['catatan_admin']) ?></td></tr>
            <?php endif; ?>
        </table>
        <h2 class="h6 fw-bold">Kelengkapan Berkas Persyaratan</h2>
        <div class="row g-2 mb-4">
            <?php foreach (JENIS_BERKAS as $kode => $label): ?>
                <div class="col-6">
                    <div class="border rounded p-2 small d-flex justify-content-between">
                        <span><?= e($label) ?></span>
                        <span class="fw-semibold <?= isset($berkas[$kode]) ? 'text-success' : 'text-danger' ?>">
                            <?= isset($berkas[$kode]) ? 'Terunggah' : 'Belum' ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="small text-muted mb-0">
            Simpan bukti pendaftaran ini sebagai arsip. Status verifikasi dan pengumuman hasil seleksi dapat dipantau melalui dashboard akun atau halaman Cek Status.
        </p>
    </section>
</div>
<script src="<?= e(url('assets/js/script.js')) ?>"></script>
</body>
</html>
