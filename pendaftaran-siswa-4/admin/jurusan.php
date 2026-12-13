<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$errors = [];
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hapus') {
        $id = (int)($_POST['id_jurusan'] ?? 0);
        $s = $pdo->prepare('SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ?');
        $s->execute([$id]);
        if ((int)$s->fetchColumn() > 0) {
            flash('error', 'Jurusan sudah digunakan oleh pendaftar. Nonaktifkan saja.');
        } else {
            $pdo->prepare('DELETE FROM jurusan WHERE id_jurusan = ?')->execute([$id]);
            audit('jurusan.hapus', 'jurusan', $id);
            flash('success', 'Jurusan dihapus.');
        }
        redirect('admin/jurusan.php');
    }

    $id = (int)($_POST['id_jurusan'] ?? 0);
    $kode = strtoupper(trim((string)($_POST['kode_jurusan'] ?? '')));
    $nama = trim((string)($_POST['nama_jurusan'] ?? ''));
    $kuota = filter_var($_POST['kuota'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
    $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));
    $aktif = isset($_POST['aktif']) ? 1 : 0;

    if (!preg_match('/^[A-Z0-9]{2,10}$/', $kode)) $errors['kode_jurusan'] = 'Kode harus 2-10 huruf/angka.';
    if ($nama === '' || mb_strlen($nama) > 100) $errors['nama_jurusan'] = 'Nama jurusan wajib diisi (maks. 100 karakter).';
    if ($kuota === false) $errors['kuota'] = 'Kuota harus angka 0 - 100000.';

    if (!$errors) {
        try {
            if ($id) {
                $pdo->prepare('UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, kuota = ?, deskripsi = ?, aktif = ? WHERE id_jurusan = ?')
                    ->execute([$kode, $nama, $kuota, $deskripsi, $aktif, $id]);
            } else {
                $pdo->prepare('INSERT INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi, aktif) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$kode, $nama, $kuota, $deskripsi, $aktif]);
            }
            audit($id ? 'jurusan.ubah' : 'jurusan.tambah', 'jurusan', $id ?: (int)$pdo->lastInsertId(), $kode);
            flash('success', 'Data jurusan berhasil disimpan.');
            redirect('admin/jurusan.php');
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) === 1062) {
                $errors['kode_jurusan'] = 'Kode jurusan sudah digunakan.';
            } else {
                throw $ex;
            }
        }
    }
    $edit = [
        'id_jurusan'   => $id,
        'kode_jurusan' => $kode,
        'nama_jurusan' => $nama,
        'kuota'        => $_POST['kuota'] ?? '',
        'deskripsi'    => $deskripsi,
        'aktif'        => $aktif,
    ];
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM jurusan WHERE id_jurusan = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$cfg = pengaturan_get();
$rows = jurusan_with_quota(false, $cfg['tahun_ajaran'] ?? null);
$pageTitle = 'Kelola Jurusan';
require_once __DIR__ . '/../includes/header.php';
$err = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
?>
<div class="mb-3">
    <span class="eyebrow">DATA MASTER</span>
    <h1 class="h3 fw-bold mt-1">Data Jurusan &amp; Kuota</h1>
</div>

<div class="card-soft p-4 mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr><th>Kode</th><th>Nama Jurusan &amp; Deskripsi</th><th>Kuota</th><th>Diterima</th><th>Pendaftar</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $j): ?>
                <tr>
                    <td><span class="badge text-bg-primary"><?= e($j['kode_jurusan']) ?></span></td>
                    <td>
                        <div class="fw-semibold"><?= e($j['nama_jurusan']) ?></div>
                        <div class="text-muted"><?= e($j['deskripsi'] ?? '-') ?></div>
                    </td>
                    <td><?= (int)$j['kuota'] ?></td>
                    <td><?= (int)$j['diterima'] ?></td>
                    <td><?= (int)$j['pendaftar'] ?></td>
                    <td><?= $j['aktif'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-outline-primary btn-sm" href="?edit=<?= (int)$j['id_jurusan'] ?>">Ubah</a>
                        <form class="d-inline" method="POST" data-confirm="Hapus jurusan <?= e($j['nama_jurusan']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_jurusan" value="<?= (int)$j['id_jurusan'] ?>">
                            <button class="btn btn-outline-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-soft p-4">
    <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Ubah Jurusan' : 'Tambah Jurusan Baru' ?></h2>
    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="id_jurusan" value="<?= (int)($edit['id_jurusan'] ?? 0) ?>">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Kode Jurusan *</label>
                <input name="kode_jurusan" class="form-control" maxlength="10" value="<?= e($edit['kode_jurusan'] ?? '') ?>" required>
                <?= $err('kode_jurusan') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nama Jurusan *</label>
                <input name="nama_jurusan" class="form-control" maxlength="100" value="<?= e($edit['nama_jurusan'] ?? '') ?>" required>
                <?= $err('nama_jurusan') ?>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Kuota *</label>
                <input type="number" min="0" name="kuota" class="form-control" value="<?= e($edit['kuota'] ?? '36') ?>" required>
                <?= $err('kuota') ?>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Deskripsi Jurusan</label>
                <textarea name="deskripsi" rows="2" class="form-control"><?= e($edit['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1" <?= ($edit['aktif'] ?? 1) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="aktif">Aktif (dapat dipilih calon siswa)</label>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin/jurusan.php')) ?>">Batal</a><?php endif; ?>
            <button class="btn btn-primary" type="submit">Simpan Jurusan</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
