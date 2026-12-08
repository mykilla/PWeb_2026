<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_siswa();

$uid = (int)$_SESSION['user_id'];
$cfg = pengaturan_get();
$siswa = siswa_by_user($uid);
$pend = $siswa ? pendaftaran_by_siswa((int)$siswa['id_siswa'], $cfg['tahun_ajaran'] ?? null) : null;

if (!$pend) {
    flash('warning', 'Ajukan pendaftaran jurusan terlebih dahulu sebelum mengunggah berkas.');
    redirect('siswa/pendaftaran.php');
}

$idPend = (int)$pend['id_pendaftaran'];
$locked = !siswa_can_edit_status($pend['status']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($locked) {
        flash('error', 'Berkas tidak dapat diubah karena status sudah "' . $pend['status'] . '".');
        redirect('siswa/upload_berkas.php');
    }

    if (($_POST['aksi'] ?? '') === 'kirim_ulang') {
        pendaftaran_resubmit_after_fix($idPend);
        flash('success', 'Perbaikan berkas dikirim ulang ke antrean verifikasi.');
        redirect('siswa/status.php');
    }

    $uploadedCount = 0;
    foreach (JENIS_BERKAS as $jenis => $label) {
        $field = 'berkas_' . md5($jenis);
        if (!isset($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        [$meta, $err] = handle_upload($_FILES[$field], $jenis);
        if ($err) {
            $errors[$jenis] = $err;
        } elseif ($meta) {
            if (berkas_save($idPend, $jenis, $meta)) {
                $uploadedCount++;
            } else {
                $errors[$jenis] = 'Gagal menyimpan data berkas ke database. File lama tetap dipertahankan.';
            }
        }
    }

    if (!$errors) {
        if ($uploadedCount > 0) {
            if ($pend['status'] === 'Perlu Perbaikan') {
                pendaftaran_resubmit_after_fix($idPend);
                flash('success', "$uploadedCount berkas berhasil diunggah dan diajukan ulang untuk verifikasi.");
            } else {
                flash('success', "$uploadedCount berkas berhasil diunggah.");
            }
        } else {
            flash('info', 'Tidak ada berkas baru yang dipilih.');
        }
        redirect('siswa/upload_berkas.php');
    } elseif ($uploadedCount > 0) {
        flash('warning', "$uploadedCount berkas lainnya berhasil disimpan, namun ada berkas yang gagal diunggah. Periksa pesan error di bawah.");
    }
}

$berkas = berkas_by_pendaftaran($idPend);
$pageTitle = 'Upload Berkas Persyaratan';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
    <div>
        <span class="eyebrow">DOKUMEN PERSYARATAN</span>
        <h1 class="h3 fw-bold mt-1">Upload Berkas PPDB</h1>
        <p class="text-muted small mb-0">
            No. Pendaftaran: <strong><?= e($pend['no_pendaftaran']) ?></strong> &middot;
            Dokumen KK/Akta/Rapor: JPG, JPEG, PNG, atau PDF (maks. 2 MB) &middot;
            Pas Foto: JPG, JPEG, atau PNG rasio 3:4 (maks. 2 MB).
        </p>
    </div>
    <?= status_badge($pend['status']) ?>
</div>

<?php if ($locked): ?>
    <div class="alert alert-info">Berkas sudah terkunci karena pendaftaran berstatus <strong><?= e($pend['status']) ?></strong>.</div>
<?php elseif ($pend['status'] === 'Perlu Perbaikan'): ?>
    <div class="alert alert-warning">
        <strong>Catatan Perbaikan dari Panitia:</strong> <?= e($pend['catatan_admin'] ?: 'Silakan perbaiki berkas yang diminta.') ?>
    </div>
<?php endif; ?>

<div class="card-soft p-4">
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <?php foreach (JENIS_BERKAS as $jenis => $label):
                $existing = $berkas[$jenis] ?? null;
                $field = 'berkas_' . md5($jenis);
                $isPasFoto = ($jenis === 'Pas Foto');
                $acceptAttr = $isPasFoto ? '.jpg,.jpeg,.png,image/jpeg,image/png' : '.pdf,.jpg,.jpeg,.png';
                $docUrl = $existing ? url('dokumen.php?id=' . (int)$existing['id_berkas'] . '&v=' . strtotime((string)$existing['tanggal_upload'])) : '';
            ?>
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100 <?= $existing ? 'bg-light' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="<?= e($field) ?>" class="fw-bold mb-0"><?= e($label) ?></label>
                            <div class="d-flex align-items-center gap-1">
                                <?php if ($existing): ?>
                                    <?php if ($isPasFoto): ?>
                                        <span class="badge text-bg-info">Foto 3:4</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-light border"><?= is_pdf_filename((string)$existing['nama_file']) ? 'PDF' : 'Gambar' ?></span>
                                    <?php endif; ?>
                                    <span class="badge text-bg-success">Terunggah</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Belum</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($existing): ?>
                            <?php if ($isPasFoto): ?>
                                <div class="d-flex align-items-start gap-3 mb-2">
                                    <img src="<?= e($docUrl) ?>" alt="Preview Pas Foto" class="pas-foto-thumb">
                                    <div class="small">
                                        <div class="text-muted mb-1"><?= e($existing['nama_asli'] ?: $existing['nama_file']) ?></div>
                                        <div class="text-muted mb-2"><?= number_format((int)$existing['ukuran'] / 1024, 1) ?> KB</div>
                                        <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="<?= e($docUrl) ?>">Lihat Foto</a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="small text-muted mb-2">
                                    File: <?= e($existing['nama_asli'] ?: $existing['nama_file']) ?>
                                    (<?= number_format((int)$existing['ukuran'] / 1024, 1) ?> KB)
                                    &middot;
                                    <a class="fw-semibold text-decoration-none" target="_blank" rel="noopener" href="<?= e($docUrl) ?>">
                                        <?= is_pdf_filename((string)$existing['nama_file']) ? 'Lihat Dokumen PDF' : 'Lihat Dokumen' ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!$locked): ?>
                            <input type="file" id="<?= e($field) ?>" name="<?= e($field) ?>" class="form-control form-control-sm<?= isset($errors[$jenis]) ? ' is-invalid' : '' ?>" accept="<?= e($acceptAttr) ?>">
                            <div class="form-text">
                                <?php if ($isPasFoto): ?>
                                    Hanya JPG, JPEG, atau PNG (maks. 2 MB), rasio 3:4 potret.<?= $existing ? ' Pilih file baru untuk mengganti foto.' : '' ?>
                                <?php else: ?>
                                    JPG, JPEG, PNG, atau PDF (maks. 2 MB).<?= $existing ? ' Kosongkan jika tidak ingin mengganti.' : '' ?>
                                <?php endif; ?>
                            </div>
                            <?php if (isset($errors[$jenis])): ?>
                                <div class="invalid-feedback d-block"><?= e($errors[$jenis]) ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-4">
            <a class="btn btn-outline-secondary" href="<?= e(url('siswa/status.php')) ?>">Lihat Status Pendaftaran</a>
            <?php if (!$locked): ?>
                <button class="btn btn-primary" type="submit">Simpan &amp; Unggah Berkas</button>
            <?php endif; ?>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
