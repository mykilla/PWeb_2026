<?php
$pageTitle = 'Dashboard Admin';
require_once __DIR__ . '/../includes/header.php';
require_admin();

$cfg = pengaturan_get();
$ta = $cfg['tahun_ajaran'] ?? null;

$st = array_fill_keys(STATUS_LIST, 0);
$stmt = $pdo->prepare('SELECT status, COUNT(*) c FROM pendaftaran' . ($ta ? ' WHERE tahun_ajaran = ?' : '') . ' GROUP BY status');
$stmt->execute($ta ? [$ta] : []);
foreach ($stmt->fetchAll() as $r) {
    $st[$r['status']] = (int)$r['c'];
}
$total = array_sum($st);
$jur = jurusan_with_quota(false, $ta);

$stmtRec = $pdo->prepare(
    'SELECT p.id_pendaftaran, p.no_pendaftaran, p.status, p.tanggal_daftar, s.nama_lengkap, j.kode_jurusan
     FROM pendaftaran p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     ORDER BY p.id_pendaftaran DESC LIMIT 5'
);
$stmtRec->execute();
$recent = $stmtRec->fetchAll();
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <span class="eyebrow">PANEL ADMIN</span>
        <h1 class="h2 fw-bold mt-1 mb-0">Dashboard PPDB <?= e($ta ?? '') ?></h1>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-primary btn-sm" href="<?= e(url('admin/verifikasi.php')) ?>">Antrean Verifikasi (<?= $st['Menunggu'] ?>)</a>
        <a class="btn btn-outline-primary btn-sm" href="<?= e(url('admin/laporan.php')) ?>">Laporan PPDB</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card-soft p-3">
            <div class="small text-muted">Total Pendaftar</div>
            <div class="display-6 fw-bold"><?= $total ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-soft p-3">
            <div class="small text-muted">Menunggu Verifikasi</div>
            <div class="display-6 fw-bold text-warning"><?= $st['Menunggu'] + $st['Perlu Perbaikan'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-soft p-3">
            <div class="small text-muted">Terverifikasi</div>
            <div class="display-6 fw-bold text-primary"><?= $st['Diverifikasi'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-soft p-3">
            <div class="small text-muted">Diterima</div>
            <div class="display-6 fw-bold text-success"><?= $st['Diterima'] ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-soft p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Ringkasan Status</h2>
            <table class="table table-sm align-middle mb-0">
                <tbody>
                <?php foreach ($st as $k => $n): ?>
                    <tr>
                        <td><?= status_badge($k) ?></td>
                        <td class="fw-bold"><?= $n ?></td>
                        <td class="text-end"><a class="small text-decoration-none" href="<?= e(url('admin/siswa.php?status=' . urlencode($k))) ?>">Lihat</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-soft p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Kuota per Jurusan</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Jurusan</th><th>Pendaftar</th><th>Diterima / Kuota</th><th style="width:140px">Okupansi</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($jur as $j):
                        $pct = $j['kuota'] > 0 ? min(100, (int)round($j['diterima'] / $j['kuota'] * 100)) : 0;
                    ?>
                        <tr>
                            <td><?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?></td>
                            <td><?= (int)$j['pendaftar'] ?></td>
                            <td><?= (int)$j['diterima'] ?> / <?= (int)$j['kuota'] ?></td>
                            <td>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar" role="progressbar" style="width: <?= $pct ?>%" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card-soft p-4">
            <h2 class="h5 fw-bold mb-3">Pendaftar Terbaru</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>No. Pendaftaran</th><th>Nama Lengkap</th><th>Jurusan</th><th>Tanggal Daftar</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['no_pendaftaran']) ?></td>
                            <td><?= e($r['nama_lengkap']) ?></td>
                            <td><?= e($r['kode_jurusan']) ?></td>
                            <td><?= e(date('d-m-Y H:i', strtotime($r['tanggal_daftar']))) ?></td>
                            <td><?= status_badge($r['status']) ?></td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="<?= e(url('admin/siswa_detail.php?id=' . (int)$r['id_pendaftaran'])) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?>
                        <tr><td colspan="6" class="text-muted">Belum ada data pendaftar.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
