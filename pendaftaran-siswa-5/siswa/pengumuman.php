<?php
$pageTitle = 'Pengumuman Seleksi';
require_once __DIR__ . '/../includes/header.php';
require_siswa();

$uid = (int)$_SESSION['user_id'];
$cfg = pengaturan_get();
$siswa = siswa_by_user($uid);
$pend = $siswa ? pendaftaran_by_siswa((int)$siswa['id_siswa'], $cfg['tahun_ajaran'] ?? null) : null;
$published = $cfg && (int)$cfg['pengumuman_aktif'] === 1;
$tglPengumuman = $cfg && $cfg['tanggal_pengumuman'] ? date('d M Y', strtotime($cfg['tanggal_pengumuman'])) : '-';
?>
<div class="mb-3">
    <span class="eyebrow">HASIL SELEKSI PPDB</span>
    <h1 class="h3 fw-bold mt-1">Pengumuman Penerimaan</h1>
</div>

<?php if (!$published): ?>
    <div class="card-soft p-4">
        <div class="alert alert-info mb-0">
            <strong>Pengumuman belum dibuka secara resmi.</strong>
            Jadwal pengumuman hasil seleksi PPDB <?= e($cfg['tahun_ajaran'] ?? '') ?> adalah pada tanggal <strong><?= e($tglPengumuman) ?></strong>.
        </div>
    </div>
<?php elseif (!$pend): ?>
    <div class="card-soft p-4">
        <p class="text-muted mb-0">Anda belum memiliki data pendaftaran pada tahun ajaran <?= e($cfg['tahun_ajaran'] ?? '') ?>.</p>
    </div>
<?php else: ?>
    <div class="card-soft p-4">
        <?php if ($pend['status'] === 'Diterima'): ?>
            <div class="alert alert-success">
                <h2 class="h5 fw-bold mb-1">Selamat! Anda Dinyatakan DITERIMA</h2>
                <p class="mb-0 small">Silakan cetak bukti pendaftaran dan ikuti arahan daftar ulang dari sekolah.</p>
            </div>
        <?php elseif ($pend['status'] === 'Ditolak'): ?>
            <div class="alert alert-danger">
                <h2 class="h5 fw-bold mb-1">Mohon Maaf, Anda Belum Lolos Seleksi</h2>
                <p class="mb-0 small">Terima kasih telah berpartisipasi dalam PPDB SMK Nusantara.</p>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                Status pendaftaran Anda saat ini masih <strong><?= e($pend['status']) ?></strong>.
            </div>
        <?php endif; ?>

        <dl class="row small mb-3">
            <dt class="col-sm-3 text-muted">Nomor Pendaftaran</dt>
            <dd class="col-sm-9 fw-bold"><?= e($pend['no_pendaftaran']) ?></dd>
            <dt class="col-sm-3 text-muted">Nama Calon Siswa</dt>
            <dd class="col-sm-9"><?= e($pend['nama_lengkap']) ?></dd>
            <dt class="col-sm-3 text-muted">Jurusan Pilihan</dt>
            <dd class="col-sm-9"><?= e($pend['nama_jurusan']) ?> (<?= e($pend['kode_jurusan']) ?>)</dd>
            <dt class="col-sm-3 text-muted">Status Penerimaan</dt>
            <dd class="col-sm-9"><?= status_badge($pend['status']) ?></dd>
            <dt class="col-sm-3 text-muted">Tanggal Pengumuman</dt>
            <dd class="col-sm-9"><?= e($tglPengumuman) ?></dd>
            <?php if ($pend['catatan_admin']): ?>
                <dt class="col-sm-3 text-muted">Catatan</dt>
                <dd class="col-sm-9"><?= e($pend['catatan_admin']) ?></dd>
            <?php endif; ?>
        </dl>
        <a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="<?= e(url('bukti.php?id=' . (int)$pend['id_pendaftaran'])) ?>">Cetak Bukti Pendaftaran</a>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
