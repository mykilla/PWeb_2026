<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_siswa();

$uid = (int)$_SESSION['user_id'];
$cfg = pengaturan_get();
$ta = $cfg['tahun_ajaran'] ?? '2026/2027';
$siswa = siswa_by_user($uid);

if (!$siswa) {
    flash('warning', 'Lengkapi biodata Anda terlebih dahulu sebelum memilih jurusan dan mengirim pendaftaran.');
    redirect('siswa/biodata.php');
}

$pend = pendaftaran_by_siswa((int)$siswa['id_siswa'], $ta);
$editing = (bool)$pend;

if ($editing && !siswa_can_edit_status($pend['status'])) {
    flash('warning', 'Pendaftaran Anda sudah berstatus "' . $pend['status'] . '" dan tidak dapat diubah lagi.');
    redirect('siswa/status.php');
}
if (!$editing && !pendaftaran_sedang_buka($cfg)) {
    flash('warning', 'Periode pendaftaran PPDB saat ini sedang ditutup.');
    redirect('siswa/dashboard.php');
}

$errors = [];
$in = $pend ?: ['id_jurusan' => '', 'nilai_rata_rata' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $in = $_POST;
    [$clean, $errors] = validate_pendaftaran_input($_POST);
    if (!$errors) {
        if ($editing) {
            $ajukanUlang = isset($_POST['ajukan_ulang']);
            $errors = pendaftaran_siswa_update((int)$pend['id_pendaftaran'], $clean['id_jurusan'], $clean['nilai_rata_rata'], $ajukanUlang);
            if (!$errors) {
                audit('pendaftaran.ubah', 'pendaftaran', (int)$pend['id_pendaftaran']);
                flash('success', $ajukanUlang ? 'Perbaikan diajukan ulang untuk verifikasi.' : 'Pilihan jurusan berhasil diperbarui.');
                redirect('siswa/upload_berkas.php');
            }
        } else {
            [$idPend, $errors] = pendaftaran_create((int)$siswa['id_siswa'], $clean['id_jurusan'], $clean['nilai_rata_rata']);
            if ($idPend) {
                flash('success', 'Pendaftaran berhasil dikirim! Langkah selanjutnya: unggah 4 berkas persyaratan.');
                redirect('siswa/upload_berkas.php');
            }
        }
    }
}

$jurusan = jurusan_with_quota(true, $ta);
$pageTitle = 'Formulir Pendaftaran';
require_once __DIR__ . '/../includes/header.php';
$err = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
?>
<div class="mb-3">
    <span class="eyebrow">PENDAFTARAN PPDB <?= e($ta) ?></span>
    <h1 class="h3 fw-bold mt-1"><?= $editing ? 'Ubah Pilihan Jurusan' : 'Formulir Pemilihan Jurusan' ?></h1>
    <p class="text-muted small">Satu akun hanya dapat mengajukan satu pendaftaran pada tahun ajaran <?= e($ta) ?>.</p>
</div>

<?php if (!empty($errors['_'])): ?><div class="alert alert-danger"><?= e($errors['_']) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-soft p-4">
            <h2 class="h5 fw-bold mb-3">Data Pengajuan</h2>
            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Calon Siswa</label>
                    <input class="form-control bg-light" value="<?= e($siswa['nama_lengkap']) ?> (NISN: <?= e($siswa['nisn']) ?>)" readonly>
                </div>
                <div class="mb-3">
                    <label for="id_jurusan" class="form-label fw-semibold">Program Keahlian / Jurusan *</label>
                    <select id="id_jurusan" name="id_jurusan" class="form-select<?= isset($errors['id_jurusan']) ? ' is-invalid' : '' ?>" required>
                        <option value="">-- Pilih Jurusan --</option>
                        <?php foreach ($jurusan as $j): ?>
                            <option value="<?= (int)$j['id_jurusan'] ?>" <?= (int)($in['id_jurusan'] ?? 0) === (int)$j['id_jurusan'] ? 'selected' : '' ?>>
                                <?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?> (Kuota: <?= (int)$j['kuota'] ?>, Sisa: <?= (int)$j['sisa'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $err('id_jurusan') ?>
                </div>
                <div class="mb-3">
                    <label for="nilai_rata_rata" class="form-label fw-semibold">Nilai Rata-rata Rapor (0 - 100) *</label>
                    <input type="number" step="0.01" min="0" max="100" id="nilai_rata_rata" name="nilai_rata_rata"
                           class="form-control<?= isset($errors['nilai_rata_rata']) ? ' is-invalid' : '' ?>"
                           value="<?= old($in, 'nilai_rata_rata') ?>" placeholder="Contoh: 87.50" required>
                    <div class="form-text">Digunakan sebagai dasar pertimbangan seleksi apabila pendaftar melebihi kuota.</div>
                    <?= $err('nilai_rata_rata') ?>
                </div>
                <?php if ($editing && $pend['status'] === 'Perlu Perbaikan'): ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="ajukan_ulang" name="ajukan_ulang" value="1" checked>
                        <label class="form-check-label" for="ajukan_ulang">Kirim ulang ke antrean verifikasi panitia</label>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-end gap-2">
                    <a class="btn btn-outline-secondary" href="<?= e(url('siswa/dashboard.php')) ?>">Batal</a>
                    <button class="btn btn-primary" type="submit"><?= $editing ? 'Simpan Perubahan' : 'Kirim Pendaftaran' ?></button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-soft p-4">
            <h2 class="h5 fw-bold mb-3">Daftar Jurusan Tersedia</h2>
            <div class="vstack gap-3">
                <?php foreach ($jurusan as $j): ?>
                    <div class="border rounded p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong><?= e($j['nama_jurusan']) ?></strong>
                            <span class="badge text-bg-primary"><?= e($j['kode_jurusan']) ?></span>
                        </div>
                        <div class="small text-muted mt-1"><?= e($j['deskripsi'] ?: '-') ?></div>
                        <div class="small mt-2">Kuota: <strong><?= (int)$j['kuota'] ?></strong> &middot; Sisa: <strong><?= (int)$j['sisa'] ?></strong></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
