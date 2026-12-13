<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$cfg = pengaturan_get();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? 'simpan_pengaturan';

    if ($aksi === 'backup_sql') {
        $sql = ppdb_export_sql();
        audit('database.backup', 'system', null, 'Download SQL backup');
        header('Content-Type: application/sql; charset=UTF-8');
        header('Content-Disposition: attachment; filename="backup-db_ppdb_smk-' . date('Ymd-His') . '.sql"');
        echo $sql;
        exit;
    }

    if ($aksi === 'restore_sql') {
        $file = $_FILES['sql_file'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('error', 'Pilih file backup .sql terlebih dahulu.');
        } elseif (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'sql') {
            flash('error', 'File harus berekstensi .sql.');
        } else {
            $content = file_get_contents($file['tmp_name']);
            [$ok, $msg] = ppdb_restore_sql($content ?: '');
            flash($ok ? 'success' : 'error', $msg);
        }
        redirect('admin/pengaturan.php');
    }

    // Simpan pengaturan PPDB
    $ta = trim((string)($_POST['tahun_ajaran'] ?? ''));
    $nama = trim((string)($_POST['nama_periode'] ?? ''));
    $mulai = (string)($_POST['tanggal_mulai'] ?? '');
    $selesai = (string)($_POST['tanggal_selesai'] ?? '');
    $vMulai = (string)($_POST['tanggal_verifikasi_mulai'] ?? '');
    $vSelesai = (string)($_POST['tanggal_verifikasi_selesai'] ?? '');
    $seleksi = (string)($_POST['tanggal_seleksi'] ?? '');
    $pengumuman = (string)($_POST['tanggal_pengumuman'] ?? '');
    $pAktif = isset($_POST['pendaftaran_aktif']) ? 1 : 0;
    $minUsia = max(5, min(30, (int)($_POST['min_usia'] ?? 12)));
    $maxUsia = max($minUsia, min(40, (int)($_POST['max_usia'] ?? 21)));

    if (!preg_match('#^\d{4}/\d{4}$#', $ta)) $errors['tahun_ajaran'] = 'Format tahun ajaran harus seperti 2026/2027.';
    if ($nama === '') $errors['nama_periode'] = 'Nama periode wajib diisi.';
    if ($selesai < $mulai) $errors['tanggal_selesai'] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';

    if (!$errors && $cfg) {
        $pdo->prepare(
            'UPDATE pengaturan_ppdb SET tahun_ajaran = ?, nama_periode = ?, tanggal_mulai = ?, tanggal_selesai = ?,
             tanggal_verifikasi_mulai = ?, tanggal_verifikasi_selesai = ?, tanggal_seleksi = ?, tanggal_pengumuman = ?,
             pendaftaran_aktif = ?, min_usia = ?, max_usia = ? WHERE id_pengaturan = ?'
        )->execute([
            $ta, $nama, $mulai, $selesai, $vMulai, $vSelesai, $seleksi, $pengumuman,
            $pAktif, $minUsia, $maxUsia, (int)$cfg['id_pengaturan']
        ]);
        audit('pengaturan.ubah', 'pengaturan_ppdb', (int)$cfg['id_pengaturan'], $ta);
        flash('success', 'Pengaturan periode & jadwal PPDB disimpan.');
        redirect('admin/pengaturan.php');
    }
    $cfg = array_merge($cfg ?: [], $_POST, ['pendaftaran_aktif' => $pAktif]);
}

$pageTitle = 'Pengaturan PPDB & Backup';
require_once __DIR__ . '/../includes/header.php';
$err = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <span class="eyebrow">KONFIGURASI SISTEM</span>
        <h1 class="h3 fw-bold mt-1 mb-0">Pengaturan PPDB &amp; Backup</h1>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/audit.php')) ?>">Lihat Audit Log</a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-soft p-4">
            <h2 class="h5 fw-bold mb-3">Tahun Ajaran &amp; Jadwal PPDB</h2>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="simpan_pengaturan">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tahun Ajaran</label>
                        <input name="tahun_ajaran" class="form-control form-control-sm" value="<?= e($cfg['tahun_ajaran'] ?? '2026/2027') ?>" required>
                        <?= $err('tahun_ajaran') ?>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Periode</label>
                        <input name="nama_periode" class="form-control form-control-sm" value="<?= e($cfg['nama_periode'] ?? '') ?>" required>
                        <?= $err('nama_periode') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mulai Pendaftaran</label>
                        <input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="<?= e($cfg['tanggal_mulai'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Selesai Pendaftaran</label>
                        <input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="<?= e($cfg['tanggal_selesai'] ?? '') ?>" required>
                        <?= $err('tanggal_selesai') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mulai Verifikasi</label>
                        <input type="date" name="tanggal_verifikasi_mulai" class="form-control form-control-sm" value="<?= e($cfg['tanggal_verifikasi_mulai'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Selesai Verifikasi</label>
                        <input type="date" name="tanggal_verifikasi_selesai" class="form-control form-control-sm" value="<?= e($cfg['tanggal_verifikasi_selesai'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Seleksi</label>
                        <input type="date" name="tanggal_seleksi" class="form-control form-control-sm" value="<?= e($cfg['tanggal_seleksi'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Pengumuman</label>
                        <input type="date" name="tanggal_pengumuman" class="form-control form-control-sm" value="<?= e($cfg['tanggal_pengumuman'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Usia Minimal (Tahun)</label>
                        <input type="number" name="min_usia" class="form-control form-control-sm" value="<?= (int)($cfg['min_usia'] ?? 12) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Usia Maksimal (Tahun)</label>
                        <input type="number" name="max_usia" class="form-control form-control-sm" value="<?= (int)($cfg['max_usia'] ?? 21) ?>" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="pendaftaran_aktif" name="pendaftaran_aktif" value="1" <?= !empty($cfg['pendaftaran_aktif']) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="pendaftaran_aktif">Buka Pendaftaran PPDB</label>
                        </div>
                    </div>
                </div>
                <div class="mt-3 text-end">
                    <button class="btn btn-primary btn-sm" type="submit">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-soft p-4 mb-4">
            <h2 class="h5 fw-bold mb-2">Backup Database</h2>
            <p class="small text-muted">Unduh salinan lengkap seluruh tabel dan data PPDB dalam format <code>.sql</code>.</p>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="backup_sql">
                <button class="btn btn-outline-primary btn-sm" type="submit">Download Backup SQL</button>
            </form>
        </div>

        <div class="card-soft p-4">
            <h2 class="h5 fw-bold mb-2">Restore Database</h2>
            <p class="small text-muted">Pulihkan database dari file <code>.sql</code> hasil backup. Tindakan ini menimpa data saat ini.</p>
            <form method="POST" enctype="multipart/form-data" data-confirm="Pulihkan database dari file SQL ini? Data saat ini akan ditimpa.">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="restore_sql">
                <input type="file" name="sql_file" class="form-control form-control-sm mb-2" accept=".sql" required>
                <button class="btn btn-danger btn-sm" type="submit">Pulihkan Database</button>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
