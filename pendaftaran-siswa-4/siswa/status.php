<?php
$pageTitle = 'Status Pendaftaran';
require_once __DIR__ . '/../includes/header.php';
require_siswa();

$uid = (int)$_SESSION['user_id'];
$cfg = pengaturan_get();
$siswa = siswa_by_user($uid);
$pend = $siswa ? pendaftaran_by_siswa((int)$siswa['id_siswa'], $cfg['tahun_ajaran'] ?? null) : null;
$berkas = $pend ? berkas_by_pendaftaran((int)$pend['id_pendaftaran']) : [];
$riwayat = $pend ? riwayat_by_pendaftaran((int)$pend['id_pendaftaran']) : [];
?>
<div class="mb-3">
    <span class="eyebrow">PEMANTAUAN VERIFIKASI</span>
    <h1 class="h3 fw-bold mt-1">Status Pendaftaran PPDB</h1>
</div>

<?php if (!$pend): ?>
    <div class="card-soft p-4">
        <p class="text-muted mb-3">Anda belum mengajukan pendaftaran PPDB.</p>
        <a class="btn btn-primary" href="<?= e(url($siswa ? 'siswa/pendaftaran.php' : 'siswa/biodata.php')) ?>">
            <?= $siswa ? 'Pilih Jurusan &amp; Daftar' : 'Isi Biodata Terlebih Dahulu' ?>
        </a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-soft p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0"><?= e($pend['no_pendaftaran']) ?></h2>
                    <?= status_badge($pend['status']) ?>
                </div>
                <dl class="row small mb-3">
                    <dt class="col-sm-4 text-muted">Nama</dt>
                    <dd class="col-sm-8"><?= e($pend['nama_lengkap']) ?></dd>
                    <dt class="col-sm-4 text-muted">NISN</dt>
                    <dd class="col-sm-8"><?= e($pend['nisn']) ?></dd>
                    <dt class="col-sm-4 text-muted">Jurusan</dt>
                    <dd class="col-sm-8"><?= e($pend['nama_jurusan']) ?> (<?= e($pend['kode_jurusan']) ?>)</dd>
                    <dt class="col-sm-4 text-muted">Tanggal Daftar</dt>
                    <dd class="col-sm-8"><?= e(date('d-m-Y H:i', strtotime($pend['tanggal_daftar']))) ?></dd>
                    <?php if ($pend['catatan_admin']): ?>
                        <dt class="col-sm-4 text-muted">Catatan Panitia</dt>
                        <dd class="col-sm-8 text-danger fw-semibold"><?= e($pend['catatan_admin']) ?></dd>
                    <?php endif; ?>
                </dl>
                <h3 class="h6 fw-bold">Status Berkas</h3>
                <?php if (isset($berkas['Pas Foto'])):
                    $foto = $berkas['Pas Foto'];
                    $fotoUrl = url('dokumen.php?id=' . (int)$foto['id_berkas'] . '&v=' . strtotime((string)$foto['tanggal_upload']));
                ?>
                    <div class="d-flex align-items-center gap-3 border rounded p-2 mb-3 bg-light">
                        <img src="<?= e($fotoUrl) ?>" alt="Pas Foto" class="pas-foto-thumb-sm">
                        <div class="small">
                            <div class="fw-semibold">Pas Foto</div>
                            <a class="text-decoration-none" target="_blank" rel="noopener" href="<?= e($fotoUrl) ?>">Lihat Pas Foto</a>
                        </div>
                    </div>
                <?php endif; ?>
                <ul class="list-group list-group-flush small mb-3">
                    <?php foreach (JENIS_BERKAS as $kode => $label): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span><?= e($label) ?></span>
                            <?php if (isset($berkas[$kode])):
                                $bItem = $berkas[$kode];
                                $docUrl = url('dokumen.php?id=' . (int)$bItem['id_berkas'] . '&v=' . strtotime((string)$bItem['tanggal_upload']));
                            ?>
                                <a class="badge text-bg-success text-decoration-none" target="_blank" rel="noopener" href="<?= e($docUrl) ?>">
                                    <?= $kode === 'Pas Foto' ? 'Lihat Foto' : (is_pdf_filename((string)$bItem['nama_file']) ? 'PDF (Lihat)' : 'Gambar (Lihat)') ?>
                                </a>
                            <?php else: ?>
                                <span class="badge text-bg-danger">Belum Diunggah</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="<?= e(url('bukti.php?id=' . (int)$pend['id_pendaftaran'])) ?>">Cetak Bukti Pendaftaran</a>
                    <?php if (siswa_can_edit_status($pend['status'])): ?>
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('siswa/upload_berkas.php')) ?>">Lengkapi Berkas</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-soft p-4 h-100">
                <h2 class="h5 fw-bold mb-3">Riwayat Perubahan Status</h2>
                <?php if ($riwayat): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th>Waktu</th><th>Status</th><th>Catatan</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($riwayat as $r): ?>
                                <tr>
                                    <td class="text-nowrap"><?= e(date('d-m-Y H:i', strtotime($r['tanggal_perubahan']))) ?></td>
                                    <td><?= status_badge($r['status_baru']) ?></td>
                                    <td><?= e($r['catatan'] ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">Belum ada riwayat perubahan status.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
