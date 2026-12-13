<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$cfg = pengaturan_get();
$ta = $cfg['tahun_ajaran'] ?? '2026/2027';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cfg) {
    verify_csrf();
    $tglPengumuman = (string)($_POST['tanggal_pengumuman'] ?? $cfg['tanggal_pengumuman']);
    $aktif = isset($_POST['pengumuman_aktif']) ? 1 : 0;
    $pdo->prepare('UPDATE pengaturan_ppdb SET tanggal_pengumuman = ?, pengumuman_aktif = ? WHERE id_pengaturan = ?')
        ->execute([$tglPengumuman, $aktif, (int)$cfg['id_pengaturan']]);
    audit('pengumuman.ubah', 'pengaturan_ppdb', (int)$cfg['id_pengaturan'], "aktif=$aktif");
    flash('success', 'Pengaturan pengumuman hasil seleksi disimpan.');
    redirect('admin/pengumuman.php');
}

$stmt = $pdo->prepare(
    "SELECT p.no_pendaftaran, p.status, p.nilai_rata_rata, p.catatan_admin, s.nama_lengkap, s.nisn, j.kode_jurusan, j.nama_jurusan
     FROM pendaftaran p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     WHERE p.tahun_ajaran = ? AND p.status IN ('Diterima','Ditolak')
     ORDER BY FIELD(p.status, 'Diterima', 'Ditolak'), j.nama_jurusan, s.nama_lengkap"
);
$stmt->execute([$ta]);
$rows = $stmt->fetchAll();

$pageTitle = 'Pengelolaan Pengumuman';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
    <span class="eyebrow">PENGUMUMAN SELEKSI</span>
    <h1 class="h3 fw-bold mt-1">Kelola Pengumuman Hasil Seleksi</h1>
</div>

<div class="card-soft p-4 mb-4">
    <form method="POST" class="row g-3 align-items-end">
        <?= csrf_field() ?>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tanggal Pengumuman Resmi</label>
            <input type="date" name="tanggal_pengumuman" class="form-control form-control-sm" value="<?= e($cfg['tanggal_pengumuman'] ?? date('Y-m-d')) ?>" required>
        </div>
        <div class="col-md-5">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="pengumuman_aktif" name="pengumuman_aktif" value="1" <?= !empty($cfg['pengumuman_aktif']) ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="pengumuman_aktif">Publikasikan pengumuman ke dashboard &amp; halaman siswa</label>
            </div>
        </div>
        <div class="col-md-3 text-md-end">
            <button class="btn btn-primary btn-sm" type="submit">Simpan Pengaturan</button>
        </div>
    </form>
</div>

<div class="card-soft p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar Hasil Seleksi (<?= count($rows) ?> peserta)</h2>
        <span class="small text-muted">Tanggal Pengumuman: <?= e($cfg['tanggal_pengumuman'] ?? '-') ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr><th>No. Pendaftaran</th><th>Nama</th><th>NISN</th><th>Jurusan</th><th>Nilai</th><th>Status Penerimaan</th><th>Tanggal Pengumuman</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['no_pendaftaran']) ?></td>
                    <td><?= e($r['nama_lengkap']) ?></td>
                    <td><?= e($r['nisn']) ?></td>
                    <td><?= e($r['nama_jurusan']) ?> (<?= e($r['kode_jurusan']) ?>)</td>
                    <td><?= e(number_format((float)$r['nilai_rata_rata'], 2)) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td><?= e($cfg['tanggal_pengumuman'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pendaftar yang berstatus Diterima atau Ditolak.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
