<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_pegawai_or_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $idPend = (int)($_POST['id_pendaftaran'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    $catatan = $_POST['catatan'] ?? null;
    [$ok, $msg] = admin_change_status($idPend, $status, $catatan, (int)$_SESSION['user_id']);
    flash($ok ? 'success' : 'error', $msg);
    redirect('admin/verifikasi.php');
}

$filterStatus = (string)($_GET['status'] ?? 'Menunggu');
if (!in_array($filterStatus, ['Menunggu', 'Perlu Perbaikan', 'Diverifikasi'], true)) {
    $filterStatus = 'Menunggu';
}

$stmt = $pdo->prepare(
    'SELECT p.*, s.nama_lengkap, s.nisn, s.asal_sekolah, j.kode_jurusan, j.nama_jurusan
     FROM pendaftaran p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     WHERE p.status = ?
     ORDER BY p.tanggal_daftar ASC'
);
$stmt->execute([$filterStatus]);
$rows = $stmt->fetchAll();

$pageTitle = 'Verifikasi Pendaftaran';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <span class="eyebrow">PROSES VERIFIKASI</span>
        <h1 class="h3 fw-bold mt-1 mb-0">Verifikasi Berkas &amp; Biodata</h1>
    </div>
    <div class="btn-group btn-group-sm" role="group">
        <a class="btn <?= $filterStatus === 'Menunggu' ? 'btn-primary' : 'btn-outline-primary' ?>" href="?status=Menunggu">Menunggu</a>
        <a class="btn <?= $filterStatus === 'Perlu Perbaikan' ? 'btn-primary' : 'btn-outline-primary' ?>" href="?status=Perlu+Perbaikan">Perlu Perbaikan</a>
        <a class="btn <?= $filterStatus === 'Diverifikasi' ? 'btn-primary' : 'btn-outline-primary' ?>" href="?status=Diverifikasi">Terverifikasi</a>
    </div>
</div>

<?php if (!$rows): ?>
    <div class="card-soft p-4 text-center text-muted">Tidak ada pendaftaran dengan status <strong><?= e($filterStatus) ?></strong>.</div>
<?php else: ?>
    <div class="vstack gap-3">
        <?php foreach ($rows as $r):
            $berkas = berkas_by_pendaftaran((int)$r['id_pendaftaran']);
            $next = ADMIN_TRANSITIONS[$r['status']] ?? [];
        ?>
            <div class="card-soft p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <?php if (isset($berkas['Pas Foto'])):
                            $foto = $berkas['Pas Foto'];
                            $fotoUrl = url('dokumen.php?id=' . (int)$foto['id_berkas'] . '&v=' . strtotime((string)$foto['tanggal_upload']));
                        ?>
                            <a target="_blank" rel="noopener" href="<?= e($fotoUrl) ?>" title="Lihat Pas Foto">
                                <img src="<?= e($fotoUrl) ?>" alt="Pas Foto <?= e($r['nama_lengkap']) ?>" class="pas-foto-thumb-sm">
                            </a>
                        <?php endif; ?>
                        <div>
                            <span class="fw-bold text-primary"><?= e($r['no_pendaftaran']) ?></span> &middot;
                            <strong><?= e($r['nama_lengkap']) ?></strong> (NISN: <?= e($r['nisn']) ?>)
                            <div class="small text-muted">Asal: <?= e($r['asal_sekolah']) ?> &middot; Jurusan: <?= e($r['nama_jurusan']) ?> &middot; Nilai: <?= e(number_format((float)$r['nilai_rata_rata'], 2)) ?></div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <?= status_badge($r['status']) ?>
                        <?php if (is_admin()): ?><a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/siswa_detail.php?id=' . (int)$r['id_pendaftaran'])) ?>">Detail Biodata</a><?php endif; ?>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <?php foreach (JENIS_BERKAS as $kode => $label): ?>
                        <div class="col-6 col-md-3">
                            <div class="border rounded p-2 small d-flex justify-content-between align-items-center">
                                <span><?= e($kode) ?></span>
                                <?php if (isset($berkas[$kode])):
                                    $bItem = $berkas[$kode];
                                    $docUrl = url('dokumen.php?id=' . (int)$bItem['id_berkas'] . '&v=' . strtotime((string)$bItem['tanggal_upload']));
                                ?>
                                    <a class="badge text-bg-success text-decoration-none" target="_blank" rel="noopener" href="<?= e($docUrl) ?>">
                                        <?= $kode === 'Pas Foto' ? 'Lihat Foto' : (is_pdf_filename((string)$bItem['nama_file']) ? 'Lihat PDF' : 'Lihat') ?>
                                    </a>
                                <?php else: ?>
                                    <span class="badge text-bg-danger">Kosong</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="POST" class="row g-2 align-items-center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pendaftaran" value="<?= (int)$r['id_pendaftaran'] ?>">
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <?php foreach ($next as $n): ?>
                                <option value="<?= e($n) ?>"><?= e($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <input name="catatan" class="form-control form-control-sm" maxlength="255" placeholder="Catatan verifikasi / alasan perbaikan / penolakan" value="<?= e($r['catatan_admin'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary btn-sm w-100" type="submit">Simpan</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
