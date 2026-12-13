<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_siswa();

$uid = (int)$_SESSION['user_id'];
$cfg = pengaturan_get();
$siswa = siswa_by_user($uid);
$pend = $siswa ? pendaftaran_by_siswa((int)$siswa['id_siswa'], $cfg['tahun_ajaran'] ?? null) : null;
$locked = $pend && !siswa_can_edit_status($pend['status']);

if ($locked) {
    flash('warning', 'Biodata dikunci karena pendaftaran berstatus "' . $pend['status'] . '".');
    redirect('siswa/dashboard.php');
}

$errors = [];
$in = $siswa ?: [
    'nama_lengkap' => $_SESSION['nama'] ?? '',
    'email'        => $_SESSION['email'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $in = $_POST;
    [$clean, $errors] = validate_biodata($_POST, [
        'min_usia' => (int)($cfg['min_usia'] ?? 12),
        'max_usia' => (int)($cfg['max_usia'] ?? 21),
    ]);
    if (!$errors) {
        [$idSiswa, $errors] = siswa_save_biodata($uid, $clean);
        if ($idSiswa) {
            audit('siswa.biodata', 'siswa', $idSiswa);
            flash('success', $pend ? 'Biodata berhasil diperbarui.' : 'Biodata tersimpan. Silakan lanjutkan memilih jurusan.');
            redirect($pend ? 'siswa/dashboard.php' : 'siswa/pendaftaran.php');
        }
    }
}

$pageTitle = 'Biodata Siswa';
require_once __DIR__ . '/../includes/header.php';
$err = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$cls = fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="mb-3">
    <span class="eyebrow">PROFIL SISWA</span>
    <h1 class="h3 fw-bold mt-1">Biodata Calon Siswa</h1>
    <p class="text-muted small">Lengkapi data diri sesuai dokumen resmi (KK/Akta/Ijazah). Perubahan dibatasi setelah verifikasi.</p>
</div>

<div class="card-soft p-4">
    <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="nisn" class="form-label fw-semibold">NISN *</label>
                <input id="nisn" name="nisn" class="form-control<?= $cls('nisn') ?>" inputmode="numeric" maxlength="10" value="<?= old($in, 'nisn') ?>" required>
                <?= $err('nisn') ?>
            </div>
            <div class="col-md-8">
                <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap *</label>
                <input id="nama_lengkap" name="nama_lengkap" class="form-control<?= $cls('nama_lengkap') ?>" maxlength="100" value="<?= old($in, 'nama_lengkap') ?>" required>
                <?= $err('nama_lengkap') ?>
            </div>
            <div class="col-md-4">
                <label for="jenis_kelamin" class="form-label fw-semibold">Jenis Kelamin *</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-select<?= $cls('jenis_kelamin') ?>" required>
                    <option value="">-- Pilih --</option>
                    <?php foreach (GENDERS as $g): ?>
                        <option value="<?= e($g) ?>" <?= ($in['jenis_kelamin'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('jenis_kelamin') ?>
            </div>
            <div class="col-md-4">
                <label for="tempat_lahir" class="form-label fw-semibold">Tempat Lahir *</label>
                <input id="tempat_lahir" name="tempat_lahir" class="form-control<?= $cls('tempat_lahir') ?>" maxlength="60" value="<?= old($in, 'tempat_lahir') ?>" required>
                <?= $err('tempat_lahir') ?>
            </div>
            <div class="col-md-4">
                <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir *</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control<?= $cls('tanggal_lahir') ?>" value="<?= old($in, 'tanggal_lahir') ?>" required>
                <?= $err('tanggal_lahir') ?>
            </div>
            <div class="col-md-6">
                <label for="asal_sekolah" class="form-label fw-semibold">Asal Sekolah (SMP/MTs) *</label>
                <input id="asal_sekolah" name="asal_sekolah" class="form-control<?= $cls('asal_sekolah') ?>" maxlength="150" value="<?= old($in, 'asal_sekolah') ?>" required>
                <?= $err('asal_sekolah') ?>
            </div>
            <div class="col-md-3">
                <label for="no_hp" class="form-label fw-semibold">Nomor HP *</label>
                <input id="no_hp" name="no_hp" class="form-control<?= $cls('no_hp') ?>" inputmode="tel" placeholder="081234567890" value="<?= old($in, 'no_hp') ?>" required>
                <?= $err('no_hp') ?>
            </div>
            <div class="col-md-3">
                <label for="email" class="form-label fw-semibold">Email *</label>
                <input type="email" id="email" name="email" class="form-control<?= $cls('email') ?>" maxlength="120" value="<?= old($in, 'email') ?>" required>
                <?= $err('email') ?>
            </div>
            <div class="col-md-6">
                <label for="nama_ortu" class="form-label fw-semibold">Nama Orang Tua / Wali (Opsional)</label>
                <input id="nama_ortu" name="nama_ortu" class="form-control<?= $cls('nama_ortu') ?>" maxlength="100" value="<?= old($in, 'nama_ortu') ?>">
                <?= $err('nama_ortu') ?>
            </div>
            <div class="col-md-6">
                <label for="no_hp_ortu" class="form-label fw-semibold">No. HP Orang Tua / Wali (Opsional)</label>
                <input id="no_hp_ortu" name="no_hp_ortu" class="form-control<?= $cls('no_hp_ortu') ?>" inputmode="tel" value="<?= old($in, 'no_hp_ortu') ?>">
                <?= $err('no_hp_ortu') ?>
            </div>
            <div class="col-12">
                <label for="alamat" class="form-label fw-semibold">Alamat Lengkap *</label>
                <textarea id="alamat" name="alamat" rows="3" class="form-control<?= $cls('alamat') ?>" maxlength="1000" required><?= old($in, 'alamat') ?></textarea>
                <?= $err('alamat') ?>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a class="btn btn-outline-secondary" href="<?= e(url('siswa/dashboard.php')) ?>">Kembali</a>
            <button class="btn btn-primary" type="submit">Simpan Biodata</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
