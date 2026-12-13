<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_pengurus();
$total = (int)$pdo->query('SELECT COUNT(*) FROM pendaftaran')->fetchColumn();
$diterima = (int)$pdo->query("SELECT COUNT(*) FROM pendaftaran WHERE status = 'Diterima'")->fetchColumn();
$menunggu = (int)$pdo->query("SELECT COUNT(*) FROM pendaftaran WHERE status IN ('Menunggu','Perlu Perbaikan')")->fetchColumn();
$pageTitle = 'Dashboard Pengurus';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-4"><span class="eyebrow">PORTAL PENGURUS</span><h1 class="h3 fw-bold mt-1">Dashboard Pengurus</h1><p class="text-muted">Halo, <?= e($_SESSION['nama'] ?? 'Pengurus') ?>. Pantau ringkasan dan laporan PPDB.</p></div>
<div class="row g-3 mb-4">
<div class="col-md-4"><div class="card-soft p-3"><div class="small text-muted">Total Pendaftar</div><div class="display-6 fw-bold"><?= $total ?></div></div></div>
<div class="col-md-4"><div class="card-soft p-3"><div class="small text-muted">Menunggu / Perlu Perbaikan</div><div class="display-6 fw-bold text-warning"><?= $menunggu ?></div></div></div>
<div class="col-md-4"><div class="card-soft p-3"><div class="small text-muted">Diterima</div><div class="display-6 fw-bold text-success"><?= $diterima ?></div></div></div>
</div>
<div class="card-soft p-4"><h2 class="h5 fw-bold">Laporan PPDB</h2><p class="text-muted">Lihat rekapitulasi pendaftar dan unduh laporan. Pengurus memiliki akses baca dan ekspor laporan, bukan mengubah data pendaftaran.</p><a class="btn btn-primary" href="<?= e(url('admin/laporan.php')) ?>">Lihat laporan</a></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
