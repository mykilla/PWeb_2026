<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p = $id ? pendaftaran_by_id($id) : null;
if (!$p) {
    http_response_code(404);
    exit('Data pendaftaran tidak ditemukan.');
}

$cfg = pengaturan_get();
$errors = [];
$in = $p;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'status') {
        [$ok, $msg] = admin_change_status($id, (string)($_POST['status'] ?? ''), $_POST['catatan'] ?? null, (int)$_SESSION['user_id']);
        flash($ok ? 'success' : 'error', $msg);
        redirect('admin/siswa_detail.php?id=' . $id);
    }

    $in = $_POST;
    [$cleanBio, $errors] = validate_biodata($_POST, [
        'min_usia' => (int)($cfg['min_usia'] ?? 12),
        'max_usia' => (int)($cfg['max_usia'] ?? 21),
    ]);
    [$cleanPend, $errPend] = validate_pendaftaran_input($_POST);
    $errors = array_merge($errors, $errPend);

    if (!$errors) {
        [, $errSave] = siswa_save_biodata((int)$p['id_user'], $cleanBio);
        if ($errSave) {
            $errors = $errSave;
        } else {
            $pdo->prepare('UPDATE pendaftaran SET id_jurusan = ?, nilai_rata_rata = ? WHERE id_pendaftaran = ?')
                ->execute([$cleanPend['id_jurusan'], $cleanPend['nilai_rata_rata'], $id]);
            audit('siswa.ubah_admin', 'pendaftaran', $id);
            flash('success', 'Biodata & pilihan jurusan berhasil diperbarui.');
            redirect('admin/siswa_detail.php?id=' . $id);
        }
    }
}

$berkas = berkas_by_pendaftaran($id);
$riwayat = riwayat_by_pendaftaran($id);
$jurusan = jurusan_with_quota(false, $p['tahun_ajaran']);
$next = ADMIN_TRANSITIONS[$p['status']] ?? [];

$pageTitle = 'Detail Pendaftar ' . $p['no_pendaftaran'];
require_once __DIR__ . '/../includes/header.php';
$err = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <span class="eyebrow"><?= e($p['no_pendaftaran']) ?></span>
        <h1 class="h3 fw-bold mt-1 mb-0"><?= e($p['nama_lengkap']) ?></h1>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?= status_badge($p['status']) ?>
        <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="<?= e(url('bukti.php?id=' . $id)) ?>">Cetak Bukti</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/siswa.php')) ?>">Kembali</a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card-soft p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Ubah Status Verifikasi / Seleksi</h2>
            <?php if ($next): ?>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="status">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Status Baru</label>
                        <select name="status" class="form-select form-select-sm">
                            <?php foreach ($next as $n): ?>
                                <option value="<?= e($n) ?>"><?= e($n) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Admin (opsional)</label>
                        <input name="catatan" class="form-control form-control-sm" maxlength="255" placeholder="Catatan verifikasi/perbaikan/seleksi" value="<?= e($p['catatan_admin'] ?? '') ?>">
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit">Simpan Status</button>
                </form>
            <?php else: ?>
                <p class="text-muted small mb-0">Tidak ada transisi lanjutan.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-soft p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Berkas Persyaratan (<?= count($berkas) ?>/<?= count(JENIS_BERKAS) ?>)</h2>
            <?php if (isset($berkas['Pas Foto'])):
                $foto = $berkas['Pas Foto'];
                $fotoUrl = url('dokumen.php?id=' . (int)$foto['id_berkas'] . '&v=' . strtotime((string)$foto['tanggal_upload']));
            ?>
                <div class="d-flex align-items-start gap-3 border rounded p-3 mb-3 bg-light">
                    <img src="<?= e($fotoUrl) ?>" alt="Pas Foto <?= e($p['nama_lengkap']) ?>" class="pas-foto-thumb">
                    <div class="small">
                        <div class="fw-bold mb-1">Pas Foto (3:4)</div>
                        <div class="text-muted mb-1"><?= e($foto['nama_asli'] ?: $foto['nama_file']) ?></div>
                        <div class="text-muted mb-2"><?= number_format((int)$foto['ukuran'] / 1024, 1) ?> KB</div>
                        <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="<?= e($fotoUrl) ?>">Lihat Foto Penuh</a>
                    </div>
                </div>
            <?php endif; ?>
            <ul class="list-group list-group-flush small">
                <?php foreach (JENIS_BERKAS as $kode => $label):
                    if ($kode === 'Pas Foto' && isset($berkas[$kode])) continue;
                ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <span>
                            <?= e($label) ?>
                            <?php if (isset($berkas[$kode])): ?>
                                <span class="badge text-bg-light border ms-1"><?= is_pdf_filename((string)$berkas[$kode]['nama_file']) ? 'PDF' : 'Gambar' ?></span>
                            <?php endif; ?>
                        </span>
                        <?php if (isset($berkas[$kode])):
                            $docUrl = url('dokumen.php?id=' . (int)$berkas[$kode]['id_berkas'] . '&v=' . strtotime((string)$berkas[$kode]['tanggal_upload']));
                        ?>
                            <a class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener" href="<?= e($docUrl) ?>">
                                <?= is_pdf_filename((string)$berkas[$kode]['nama_file']) ? 'Lihat PDF' : 'Lihat Dokumen' ?>
                            </a>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Belum Diunggah</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<div class="card-soft p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Edit Biodata &amp; Pendaftaran</h2>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label small fw-semibold">NISN</label><input name="nisn" class="form-control form-control-sm" maxlength="10" value="<?= old($in, 'nisn') ?>"><?= $err('nisn') ?></div>
            <div class="col-md-8"><label class="form-label small fw-semibold">Nama Lengkap</label><input name="nama_lengkap" class="form-control form-control-sm" maxlength="100" value="<?= old($in, 'nama_lengkap') ?>"><?= $err('nama_lengkap') ?></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Jenis Kelamin</label><select name="jenis_kelamin" class="form-select form-select-sm"><?php foreach (GENDERS as $g): ?><option value="<?= e($g) ?>" <?= ($in['jenis_kelamin'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select><?= $err('jenis_kelamin') ?></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Tempat Lahir</label><input name="tempat_lahir" class="form-control form-control-sm" value="<?= old($in, 'tempat_lahir') ?>"><?= $err('tempat_lahir') ?></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control form-control-sm" value="<?= old($in, 'tanggal_lahir') ?>"><?= $err('tanggal_lahir') ?></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Asal Sekolah</label><input name="asal_sekolah" class="form-control form-control-sm" value="<?= old($in, 'asal_sekolah') ?>"><?= $err('asal_sekolah') ?></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">No. HP</label><input name="no_hp" class="form-control form-control-sm" value="<?= old($in, 'no_hp') ?>"><?= $err('no_hp') ?></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm" value="<?= old($in, 'email') ?>"><?= $err('email') ?></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Jurusan Pilihan</label><select name="id_jurusan" class="form-select form-select-sm"><?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id_jurusan'] ?>" <?= (int)($in['id_jurusan'] ?? 0) === (int)$j['id_jurusan'] ? 'selected' : '' ?>><?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?></option><?php endforeach; ?></select><?= $err('id_jurusan') ?></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Nilai Rata-rata Rapor</label><input type="number" step="0.01" name="nilai_rata_rata" class="form-control form-control-sm" value="<?= old($in, 'nilai_rata_rata') ?>"><?= $err('nilai_rata_rata') ?></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">Nama Orang Tua/Wali</label><input name="nama_ortu" class="form-control form-control-sm" value="<?= old($in, 'nama_ortu') ?>"><?= $err('nama_ortu') ?></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">No. HP Orang Tua/Wali</label><input name="no_hp_ortu" class="form-control form-control-sm" value="<?= old($in, 'no_hp_ortu') ?>"><?= $err('no_hp_ortu') ?></div>
            <div class="col-12"><label class="form-label small fw-semibold">Alamat</label><textarea name="alamat" rows="2" class="form-control form-control-sm"><?= old($in, 'alamat') ?></textarea><?= $err('alamat') ?></div>
        </div>
        <div class="mt-3 text-end">
            <button class="btn btn-primary btn-sm" type="submit">Simpan Perubahan Data</button>
        </div>
    </form>
</div>

<div class="card-soft p-4">
    <h2 class="h5 fw-bold mb-3">Riwayat Perubahan Status</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light"><tr><th>Waktu</th><th>Dari</th><th>Menjadi</th><th>Catatan</th><th>Admin</th></tr></thead>
            <tbody>
            <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td><?= e($r['tanggal_perubahan']) ?></td>
                    <td><?= e($r['status_sebelumnya'] ?: '-') ?></td>
                    <td><?= status_badge($r['status_baru']) ?></td>
                    <td><?= e($r['catatan'] ?: '-') ?></td>
                    <td><?= e($r['nama_admin'] ?: 'Sistem') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$riwayat): ?><tr><td colspan="5" class="text-muted">Belum ada riwayat.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
