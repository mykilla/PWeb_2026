<?php
$pageTitle = 'Data Siswa & Pendaftaran';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/pagination.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    verify_csrf();
    $idPend = (int)($_POST['id'] ?? 0);
    $p = pendaftaran_by_id($idPend);
    if (!$p) {
        flash('error', 'Data pendaftaran tidak ditemukan.');
    } else {
        $berkasList = berkas_by_pendaftaran($idPend);
        $pdo->prepare('DELETE FROM pendaftaran WHERE id_pendaftaran = ?')->execute([$idPend]);
        foreach ($berkasList as $b) {
            delete_upload($b['nama_file']);
        }
        audit('pendaftaran.hapus', 'pendaftaran', $idPend, $p['no_pendaftaran'] . ' ' . $p['nama_lengkap']);
        flash('success', 'Data pendaftaran ' . $p['no_pendaftaran'] . ' dihapus.');
    }
    redirect('admin/siswa.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$jur = (int)($_GET['jurusan'] ?? 0);
$gender = (string)($_GET['gender'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 15;

[$where, $args] = admin_pendaftar_filter($q, $status, $jur, $gender);
$stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran p JOIN siswa s ON s.id_siswa = p.id_siswa $where");
$stmtCnt->execute($args);
$total = (int)$stmtCnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$off = ($page - 1) * $per;

$stmtRows = $pdo->prepare(
    "SELECT p.id_pendaftaran, p.no_pendaftaran, p.nilai_rata_rata, p.status, p.tanggal_daftar,
            s.nama_lengkap, s.nisn, s.jenis_kelamin, s.asal_sekolah, j.kode_jurusan,
            (SELECT COUNT(*) FROM berkas b WHERE b.id_pendaftaran = p.id_pendaftaran) AS jml_berkas
     FROM pendaftaran p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     $where
     ORDER BY p.id_pendaftaran DESC
     LIMIT $per OFFSET $off"
);
$stmtRows->execute($args);
$rows = $stmtRows->fetchAll();

$jurusan = jurusan_with_quota(false);
$query = array_filter(['q' => $q, 'status' => $status, 'jurusan' => $jur ?: null, 'gender' => $gender]);
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <span class="eyebrow">DATA MASTER</span>
        <h1 class="h3 fw-bold mt-1 mb-0">Data Calon Siswa</h1>
        <p class="text-muted small mb-0"><?= $total ?> pendaftar ditemukan.</p>
    </div>
    <a class="btn btn-outline-primary btn-sm" href="<?= e(url('admin/laporan.php?' . http_build_query($query))) ?>">Buka Laporan &amp; Ekspor</a>
</div>

<form class="card-soft p-3 mb-3" method="GET">
    <div class="row g-2 align-items-center">
        <div class="col-md-4">
            <input name="q" class="form-control form-control-sm" placeholder="Cari nama / NISN / no. daftar / sekolah" value="<?= e($q) ?>">
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua status</option>
                <?php foreach (STATUS_LIST as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="jurusan" class="form-select form-select-sm">
                <option value="">Semua jurusan</option>
                <?php foreach ($jurusan as $j): ?>
                    <option value="<?= (int)$j['id_jurusan'] ?>" <?= $jur === (int)$j['id_jurusan'] ? 'selected' : '' ?>><?= e($j['kode_jurusan']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="gender" class="form-select form-select-sm">
                <option value="">Semua gender</option>
                <?php foreach (GENDERS as $g): ?>
                    <option value="<?= e($g) ?>" <?= $gender === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary btn-sm w-100" type="submit">Filter</button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/siswa.php')) ?>">Reset</a>
        </div>
    </div>
</form>

<div class="card-soft p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>No. Daftar</th>
                    <th>Nama / Asal Sekolah</th>
                    <th>NISN</th>
                    <th>JK</th>
                    <th>Jurusan</th>
                    <th>Nilai</th>
                    <th>Berkas</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold text-nowrap"><?= e($r['no_pendaftaran']) ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($r['nama_lengkap']) ?></div>
                        <div class="text-muted"><?= e($r['asal_sekolah']) ?></div>
                    </td>
                    <td><?= e($r['nisn']) ?></td>
                    <td><?= $r['jenis_kelamin'] === 'Laki-laki' ? 'L' : 'P' ?></td>
                    <td><span class="badge text-bg-light border"><?= e($r['kode_jurusan']) ?></span></td>
                    <td><?= e(number_format((float)$r['nilai_rata_rata'], 2)) ?></td>
                    <td><?= (int)$r['jml_berkas'] ?>/<?= count(JENIS_BERKAS) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-outline-primary btn-sm" href="<?= e(url('admin/siswa_detail.php?id=' . (int)$r['id_pendaftaran'])) ?>">Detail</a>
                        <form class="d-inline" method="POST" data-confirm="Hapus pendaftaran <?= e($r['nama_lengkap']) ?> secara permanen?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= (int)$r['id_pendaftaran'] ?>">
                            <button class="btn btn-outline-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data pendaftar.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_pagination($page, $pages, $query) ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
