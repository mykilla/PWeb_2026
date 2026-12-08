<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$cfg = pengaturan_get();
$ta = $cfg['tahun_ajaran'] ?? '2026/2027';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'auto_seleksi') {
        $idJur = (int)($_POST['id_jurusan'] ?? 0);
        $minNilai = (float)str_replace(',', '.', (string)($_POST['nilai_minimal'] ?? '0'));
        $tolakSisa = isset($_POST['tolak_sisa']);
        [$ok, $msg] = admin_seleksi_otomatis($idJur, $ta, $minNilai, $tolakSisa, (int)$_SESSION['user_id']);
        flash($ok ? 'success' : 'error', $msg);
        redirect('admin/seleksi.php?jurusan=' . $idJur);
    } elseif ($aksi === 'keputusan') {
        $idPend = (int)($_POST['id_pendaftaran'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $catatan = $_POST['catatan'] ?? null;
        [$ok, $msg] = admin_change_status($idPend, $status, $catatan, (int)$_SESSION['user_id']);
        flash($ok ? 'success' : 'error', $msg);
        redirect('admin/seleksi.php' . (!empty($_POST['filter_jurusan']) ? '?jurusan=' . (int)$_POST['filter_jurusan'] : ''));
    }
}

$filterJur = (int)($_GET['jurusan'] ?? 0);
$jurusan = jurusan_with_quota(false, $ta);

$sql = "SELECT p.*, s.nama_lengkap, s.nisn, s.asal_sekolah, j.kode_jurusan, j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON s.id_siswa = p.id_siswa
        JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        WHERE p.tahun_ajaran = ? AND p.status IN ('Diverifikasi','Diterima','Ditolak')";
$args = [$ta];
if ($filterJur > 0) {
    $sql .= ' AND p.id_jurusan = ?';
    $args[] = $filterJur;
}
$sql .= ' ORDER BY p.nilai_rata_rata DESC, p.tanggal_daftar ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$pageTitle = 'Seleksi PPDB';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
    <span class="eyebrow">TAHAP SELEKSI</span>
    <h1 class="h3 fw-bold mt-1">Pengelolaan Hasil Seleksi (<?= e($ta) ?>)</h1>
    <p class="text-muted small">Peserta yang sudah <strong>Diverifikasi</strong> dirangking berdasarkan nilai rata-rata rapor dengan penegakan kuota jurusan secara transaksional.</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card-soft p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Seleksi Otomatis Berdasarkan Kriteria &amp; Kuota</h2>
            <form method="POST" data-confirm="Jalankan seleksi otomatis untuk jurusan yang dipilih?">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="auto_seleksi">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Pilih Jurusan</label>
                    <select name="id_jurusan" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Jurusan --</option>
                        <?php foreach ($jurusan as $j): ?>
                            <option value="<?= (int)$j['id_jurusan'] ?>" <?= $filterJur === (int)$j['id_jurusan'] ? 'selected' : '' ?>>
                                <?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?> (Sisa Kuota: <?= (int)$j['sisa'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nilai Rata-rata Minimal</label>
                    <input type="number" step="0.01" min="0" max="100" name="nilai_minimal" class="form-control form-control-sm" value="70.00" required>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="tolak_sisa" name="tolak_sisa" value="1">
                    <label class="form-check-label small" for="tolak_sisa">Otomatis tandai <strong>Ditolak</strong> untuk kandidat yang tidak memenuhi nilai/kuota</label>
                </div>
                <button class="btn btn-primary btn-sm" type="submit">Jalankan Seleksi Jurusan</button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-soft p-4 h-100">
            <h2 class="h5 fw-bold mb-3">Sisa Kuota Jurusan</h2>
            <table class="table table-sm align-middle mb-0 small">
                <thead class="table-light"><tr><th>Jurusan</th><th>Kuota</th><th>Diterima</th><th>Sisa</th></tr></thead>
                <tbody>
                <?php foreach ($jurusan as $j): ?>
                    <tr>
                        <td><a class="text-decoration-none fw-semibold" href="?jurusan=<?= (int)$j['id_jurusan'] ?>"><?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?></a></td>
                        <td><?= (int)$j['kuota'] ?></td>
                        <td><?= (int)$j['diterima'] ?></td>
                        <td class="fw-bold"><?= (int)$j['sisa'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card-soft p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar Kandidat Seleksi</h2>
        <form method="GET" class="d-flex gap-2">
            <select name="jurusan" class="form-select form-select-sm">
                <option value="0">Semua Jurusan</option>
                <?php foreach ($jurusan as $j): ?>
                    <option value="<?= (int)$j['id_jurusan'] ?>" <?= $filterJur === (int)$j['id_jurusan'] ? 'selected' : '' ?>><?= e($j['kode_jurusan']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr><th>Peringkat</th><th>No. Daftar</th><th>Nama</th><th>Jurusan</th><th>Nilai Rapor</th><th>Status</th><th class="text-end">Keputusan</th></tr>
            </thead>
            <tbody>
            <?php $no = 1; foreach ($rows as $r): ?>
                <tr>
                    <td>#<?= $no++ ?></td>
                    <td class="fw-semibold"><?= e($r['no_pendaftaran']) ?></td>
                    <td><?= e($r['nama_lengkap']) ?><div class="text-muted"><?= e($r['asal_sekolah']) ?></div></td>
                    <td><?= e($r['kode_jurusan']) ?></td>
                    <td class="fw-bold"><?= e(number_format((float)$r['nilai_rata_rata'], 2)) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td class="text-end text-nowrap">
                        <?php if ($r['status'] === 'Diverifikasi'): ?>
                            <form class="d-inline" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="keputusan">
                                <input type="hidden" name="id_pendaftaran" value="<?= (int)$r['id_pendaftaran'] ?>">
                                <input type="hidden" name="filter_jurusan" value="<?= $filterJur ?>">
                                <input type="hidden" name="status" value="Diterima">
                                <button class="btn btn-success btn-sm" type="submit">Terima</button>
                            </form>
                            <form class="d-inline" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="keputusan">
                                <input type="hidden" name="id_pendaftaran" value="<?= (int)$r['id_pendaftaran'] ?>">
                                <input type="hidden" name="filter_jurusan" value="<?= $filterJur ?>">
                                <input type="hidden" name="status" value="Ditolak">
                                <button class="btn btn-outline-danger btn-sm" type="submit">Tolak</button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/siswa_detail.php?id=' . (int)$r['id_pendaftaran'])) ?>">Ubah di Detail</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada kandidat berstatus Diverifikasi/Diterima/Ditolak.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
