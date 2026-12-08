<?php
$pageTitle = 'Cek Status Pendaftaran';
require_once __DIR__ . '/includes/header.php';

$cfg = pengaturan_get();
$result = null;
$error = '';
$searched = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $searched = true;
    $bucket = rate_bucket('cekstatus', client_ip());
    if (rate_exceeded($bucket, 15, 600)) {
        $error = 'Terlalu banyak percobaan. Silakan coba beberapa menit lagi.';
    } else {
        rate_hit($bucket);
        $no = strtoupper(trim((string)($_POST['no'] ?? '')));
        $tgl = trim((string)($_POST['tgl'] ?? ''));
        $result = ppdb_public_status($no, $tgl);
    }
}
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="mb-3">
            <span class="eyebrow">LAYANAN PUBLIK</span>
            <h1 class="h3 fw-bold mt-1">Cek Status Pendaftaran</h1>
            <p class="text-muted small">Masukkan nomor pendaftaran dan tanggal lahir calon siswa.</p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <div class="card-soft p-4 mb-4">
            <form method="POST">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="no" class="form-label fw-semibold">Nomor Pendaftaran</label>
                        <input id="no" name="no" class="form-control" placeholder="PPDB-2026-00001" maxlength="25" value="<?= e($_POST['no'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="tgl" class="form-label fw-semibold">Tanggal Lahir</label>
                        <input type="date" id="tgl" name="tgl" class="form-control" value="<?= e($_POST['tgl'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="mt-3 text-end">
                    <button class="btn btn-primary" type="submit">Cek Status</button>
                </div>
            </form>
        </div>

        <?php if ($searched && !$error): ?>
            <div class="card-soft p-4">
                <?php if ($result): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0"><?= e($result['no_pendaftaran']) ?></h2>
                        <?= status_badge($result['status']) ?>
                    </div>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Nama Calon Siswa</dt>
                        <dd class="col-sm-8 fw-semibold"><?= e(mask_name($result['nama_lengkap'])) ?></dd>
                        <dt class="col-sm-4 text-muted">Jurusan Pilihan</dt>
                        <dd class="col-sm-8"><?= e($result['nama_jurusan']) ?> (<?= e($result['kode_jurusan']) ?>)</dd>
                        <dt class="col-sm-4 text-muted">Tahun Ajaran</dt>
                        <dd class="col-sm-8"><?= e($result['tahun_ajaran']) ?></dd>
                        <?php if ($result['catatan_admin']): ?>
                            <dt class="col-sm-4 text-muted">Catatan Panitia</dt>
                            <dd class="col-sm-8"><?= e($result['catatan_admin']) ?></dd>
                        <?php endif; ?>
                    </dl>
                <?php else: ?>
                    <p class="text-muted mb-0">Data tidak ditemukan. Periksa kembali nomor pendaftaran dan tanggal lahir Anda.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
