<?php
$pageTitle = 'Dashboard Siswa';
require_once __DIR__ . '/../includes/header.php';
require_siswa();

$uid = (int)$_SESSION['user_id'];
$cfg = pengaturan_get();
$ta = $cfg['tahun_ajaran'] ?? null;
$siswa = siswa_by_user($uid);
$pend = $siswa ? pendaftaran_by_siswa((int)$siswa['id_siswa'], $ta) : null;
$berkas = $pend ? berkas_by_pendaftaran((int)$pend['id_pendaftaran']) : [];
$jmlBerkas = count($berkas);
$totalBerkas = count(JENIS_BERKAS);
$fmtDate = fn(?string $d): string => $d ? date('d M Y', strtotime($d)) : '-';
?>
<div class="mb-4">
    <span class="eyebrow">PORTAL CALON SISWA</span>
    <h1 class="h2 fw-bold mt-1">Halo, <?= e($_SESSION['nama']) ?></h1>
    <p class="text-muted small mb-0">Tahun Ajaran <?= e($cfg['tahun_ajaran'] ?? '-') ?> &middot; Ikuti tahapan di bawah ini hingga selesai.</p>
</div>

<?php if ($cfg && (int)$cfg['pengumuman_aktif'] === 1): ?>
    <div class="alert alert-info d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <strong>Pengumuman Seleksi Telah Diterbitkan!</strong>
            Tanggal pengumuman: <?= e($fmtDate($cfg['tanggal_pengumuman'])) ?>.
        </div>
        <a class="btn btn-sm btn-primary" href="<?= e(url('siswa/pengumuman.php')) ?>">Lihat Hasil Seleksi</a>
    </div>
<?php endif; ?>

<?php if ($pend && $pend['status'] === 'Perlu Perbaikan'): ?>
    <div class="alert alert-warning mb-4">
        <strong>Perlu Perbaikan Data/Berkas:</strong>
        <?= e($pend['catatan_admin'] ?: 'Panitia meminta Anda memperbaiki biodata atau berkas persyaratan, lalu kirim ulang.') ?>
        <div class="mt-2 d-flex gap-2">
            <a class="btn btn-sm btn-outline-dark" href="<?= e(url('siswa/biodata.php')) ?>">Perbaiki Biodata</a>
            <a class="btn btn-sm btn-warning" href="<?= e(url('siswa/upload_berkas.php')) ?>">Perbaiki Berkas</a>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="step-card <?= $siswa ? 'done' : 'now' ?>">
            <div class="fw-bold">1. Isi Biodata</div>
            <div class="small text-muted"><?= $siswa ? 'Biodata lengkap (' . e($siswa['nisn']) . ')' : 'Belum dilengkapi' ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="step-card <?= $pend ? 'done' : ($siswa ? 'now' : '') ?>">
            <div class="fw-bold">2. Pilih Jurusan</div>
            <div class="small text-muted"><?= $pend ? e($pend['no_pendaftaran']) : 'Ajukan formulir PPDB' ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="step-card <?= ($pend && $jmlBerkas === $totalBerkas) ? 'done' : ($pend ? 'now' : '') ?>">
            <div class="fw-bold">3. Upload Berkas</div>
            <div class="small text-muted"><?= $jmlBerkas ?> / <?= $totalBerkas ?> dokumen terunggah</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="step-card <?= ($pend && in_array($pend['status'], ['Diverifikasi', 'Diterima', 'Ditolak'], true)) ? 'done' : ($pend ? 'now' : '') ?>">
            <div class="fw-bold">4. Verifikasi &amp; Hasil</div>
            <div class="small text-muted"><?= $pend ? e($pend['status']) : 'Menunggu pendaftaran' ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-soft p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Ringkasan Pendaftaran</h2>
                <?php if ($pend): ?><?= status_badge($pend['status']) ?><?php endif; ?>
            </div>
            <?php if (!$siswa): ?>
                <p class="text-muted">Anda belum mengisi biodata calon siswa. Lengkapi biodata terlebih dahulu sebelum memilih jurusan.</p>
                <a class="btn btn-primary" href="<?= e(url('siswa/biodata.php')) ?>">Isi Biodata Sekarang</a>
            <?php elseif (!$pend): ?>
                <p class="text-muted">Biodata Anda sudah tersimpan. Langkah berikutnya adalah memilih program keahlian dan mengirim pendaftaran.</p>
                <div class="d-flex gap-2">
                    <a class="btn btn-primary" href="<?= e(url('siswa/pendaftaran.php')) ?>">Ajukan Pendaftaran</a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('siswa/biodata.php')) ?>">Ubah Biodata</a>
                </div>
            <?php else: ?>
                <dl class="row small mb-3">
                    <dt class="col-sm-4 text-muted">Nomor Pendaftaran</dt>
                    <dd class="col-sm-8 fw-bold"><?= e($pend['no_pendaftaran']) ?></dd>
                    <dt class="col-sm-4 text-muted">Nama Lengkap</dt>
                    <dd class="col-sm-8"><?= e($pend['nama_lengkap']) ?></dd>
                    <dt class="col-sm-4 text-muted">Jurusan Pilihan</dt>
                    <dd class="col-sm-8"><?= e($pend['nama_jurusan']) ?> (<?= e($pend['kode_jurusan']) ?>)</dd>
                    <dt class="col-sm-4 text-muted">Nilai Rata-rata</dt>
                    <dd class="col-sm-8"><?= e(number_format((float)$pend['nilai_rata_rata'], 2)) ?></dd>
                    <dt class="col-sm-4 text-muted">Kelengkapan Berkas</dt>
                    <dd class="col-sm-8"><?= $jmlBerkas ?> dari <?= $totalBerkas ?> dokumen</dd>
                    <?php if ($pend['catatan_admin']): ?>
                        <dt class="col-sm-4 text-muted">Catatan Admin</dt>
                        <dd class="col-sm-8"><?= e($pend['catatan_admin']) ?></dd>
                    <?php endif; ?>
                </dl>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary btn-sm" href="<?= e(url('siswa/upload_berkas.php')) ?>">Kelola Berkas (<?= $jmlBerkas ?>/<?= $totalBerkas ?>)</a>
                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url('siswa/status.php')) ?>">Detail Status &amp; Riwayat</a>
                    <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="<?= e(url('bukti.php?id=' . (int)$pend['id_pendaftaran'])) ?>">Cetak Bukti</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-soft p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Jadwal PPDB <?= e($cfg['tahun_ajaran'] ?? '') ?></h2>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span class="text-muted">Pendaftaran</span>
                    <span class="fw-semibold"><?= e($fmtDate($cfg['tanggal_mulai'] ?? null)) ?> – <?= e($fmtDate($cfg['tanggal_selesai'] ?? null)) ?></span>
                </li>
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span class="text-muted">Verifikasi Berkas</span>
                    <span class="fw-semibold"><?= e($fmtDate($cfg['tanggal_verifikasi_mulai'] ?? null)) ?> – <?= e($fmtDate($cfg['tanggal_verifikasi_selesai'] ?? null)) ?></span>
                </li>
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span class="text-muted">Seleksi</span>
                    <span class="fw-semibold"><?= e($fmtDate($cfg['tanggal_seleksi'] ?? null)) ?></span>
                </li>
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span class="text-muted">Pengumuman Hasil</span>
                    <span class="fw-semibold"><?= e($fmtDate($cfg['tanggal_pengumuman'] ?? null)) ?></span>
                </li>
            </ul>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
