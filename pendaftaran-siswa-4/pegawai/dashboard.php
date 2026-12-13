<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_pegawai();
$counts = $pdo->query("SELECT status, COUNT(*) jumlah FROM pendaftaran GROUP BY status")->fetchAll();
$stats = ['Menunggu' => 0, 'Perlu Perbaikan' => 0, 'Diverifikasi' => 0];
foreach ($counts as $row) if (array_key_exists($row['status'], $stats)) $stats[$row['status']] = (int)$row['jumlah'];
$pageTitle = 'Dashboard Pegawai';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">PORTAL PEGAWAI</span><h1 class="h3 fw-bold mt-1">Dashboard Pegawai</h1><p class="text-muted">Halo, <?= e($_SESSION['nama'] ?? 'Pegawai') ?>. Kelola pemeriksaan berkas calon siswa melalui antrean verifikasi.</p></div>
<div class="row g-3 mb-4">
<?php foreach (['Menunggu' => 'warning', 'Perlu Perbaikan' => 'danger', 'Diverifikasi' => 'success'] as $label => $color): ?>
<div class="col-md-4"><div class="card-soft p-3"><div class="small text-muted"><?= e($label) ?></div><div class="display-6 fw-bold text-<?= $color ?>"><?= $stats[$label] ?></div></div></div>
<?php endforeach; ?>
</div>
<div class="card-soft p-4"><h2 class="h5 fw-bold">Tugas verifikasi</h2><p class="text-muted">Periksa biodata dan dokumen, lalu setujui, minta perbaikan, atau tolak sesuai hasil pemeriksaan.</p><a class="btn btn-primary" href="<?= e(url('admin/verifikasi.php')) ?>">Buka antrean verifikasi</a></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
