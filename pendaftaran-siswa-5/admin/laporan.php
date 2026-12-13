<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_pengurus_or_admin();

$cfg = pengaturan_get();
$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$jur = (int)($_GET['jurusan'] ?? 0);
$gender = (string)($_GET['gender'] ?? '');
$tahun = trim((string)($_GET['tahun'] ?? ($cfg['tahun_ajaran'] ?? '')));

[$where, $args] = admin_pendaftar_filter($q, $status, $jur, $gender, $tahun);

$stmtRows = $pdo->prepare(
    "SELECT p.no_pendaftaran, s.nisn, s.nama_lengkap, s.jenis_kelamin, s.tempat_lahir, s.tanggal_lahir,
            s.asal_sekolah, j.kode_jurusan, j.nama_jurusan, p.nilai_rata_rata, s.no_hp, u.email,
            s.alamat, p.tahun_ajaran, p.status, p.tanggal_daftar
     FROM pendaftaran p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN users u ON u.id_user = s.id_user
     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     $where
     ORDER BY p.id_pendaftaran DESC"
);
$stmtRows->execute($args);
$rows = $stmtRows->fetchAll();

$export = (string)($_GET['export'] ?? '');
if ($export === 'csv') {
    audit('laporan.csv', 'pendaftaran', null, 'baris: ' . count($rows));
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-ppdb-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No Pendaftaran', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Asal Sekolah', 'Kode Jurusan', 'Jurusan', 'Nilai Rapor', 'No HP', 'Email', 'Alamat', 'Tahun Ajaran', 'Status', 'Tanggal Daftar']);
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_cell', array_values($r)));
    }
    fclose($out);
    exit;
}

if ($export === 'excel') {
    audit('laporan.excel', 'pendaftaran', null, 'baris: ' . count($rows));
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-ppdb-' . date('Ymd-His') . '.xls"');
    echo "\xEF\xBB\xBF";
    echo '<table border="1"><thead><tr>'
        . '<th>No Pendaftaran</th><th>NISN</th><th>Nama Lengkap</th><th>Jenis Kelamin</th>'
        . '<th>Tempat Lahir</th><th>Tanggal Lahir</th><th>Asal Sekolah</th><th>Kode Jurusan</th>'
        . '<th>Jurusan</th><th>Nilai Rapor</th><th>No HP</th><th>Email</th>'
        . '<th>Alamat</th><th>Tahun Ajaran</th><th>Status</th><th>Tanggal Daftar</th>'
        . '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $val) {
            echo '<td>' . e(csv_cell($val)) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
    exit;
}

$summary = laporan_summary($where, $args);
$jurusan = jurusan_with_quota(false);
$query = array_filter(['q' => $q, 'status' => $status, 'jurusan' => $jur ?: null, 'gender' => $gender, 'tahun' => $tahun]);

$pageTitle = 'Laporan PPDB';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <span class="eyebrow">REKAPITULASI DATA</span>
        <h1 class="h3 fw-bold mt-1 mb-0">Laporan PPDB SMK Nusantara</h1>
        <p class="text-muted small mb-0">Tahun Ajaran: <?= e($tahun ?: 'Semua') ?> &middot; Dicetak <?= date('d-m-Y H:i') ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2 no-print">
        <a class="btn btn-success btn-sm" href="<?= e(url('admin/laporan.php?' . http_build_query($query + ['export' => 'excel']))) ?>">Ekspor Excel (.xls)</a>
        <a class="btn btn-outline-success btn-sm" href="<?= e(url('admin/laporan.php?' . http_build_query($query + ['export' => 'csv']))) ?>">Ekspor CSV</a>
        <a class="btn btn-danger btn-sm" href="<?= e(url('admin/laporan_pdf.php?' . http_build_query($query))) ?>">Unduh PDF</a>
        <button class="btn btn-primary btn-sm" type="button" data-print>Cetak Halaman</button>
    </div>
</div>

<form class="card-soft p-3 mb-4 no-print" method="GET">
    <div class="row g-2">
        <div class="col-md-3">
            <input name="q" class="form-control form-control-sm" placeholder="Cari nama / NISN / no. daftar" value="<?= e($q) ?>">
        </div>
        <div class="col-md-2">
            <input name="tahun" class="form-control form-control-sm" placeholder="2026/2027" value="<?= e($tahun) ?>">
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
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua status</option>
                <?php foreach (STATUS_LIST as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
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
        <div class="col-md-1">
            <button class="btn btn-primary btn-sm w-100" type="submit">Filter</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card-soft p-3"><div class="small text-muted">Total Pendaftar</div><div class="h3 fw-bold mb-0"><?= $summary['total'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-soft p-3"><div class="small text-muted">Diterima</div><div class="h3 fw-bold text-success mb-0"><?= $summary['per_status']['Diterima'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-soft p-3"><div class="small text-muted">Ditolak</div><div class="h3 fw-bold text-danger mb-0"><?= $summary['per_status']['Ditolak'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-soft p-3"><div class="small text-muted">Laki-laki / Perempuan</div><div class="h3 fw-bold mb-0"><?= $summary['per_gender']['Laki-laki'] ?> / <?= $summary['per_gender']['Perempuan'] ?></div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card-soft p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Rekap per Status &amp; Jenis Kelamin</h2>
            <table class="table table-sm small mb-3">
                <thead class="table-light"><tr><th>Status</th><th class="text-end">Jumlah</th></tr></thead>
                <tbody>
                <?php foreach ($summary['per_status'] as $st => $cnt): ?>
                    <tr><td><?= status_badge($st) ?></td><td class="text-end fw-bold"><?= $cnt ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <table class="table table-sm small mb-0">
                <thead class="table-light"><tr><th>Jenis Kelamin</th><th class="text-end">Jumlah</th></tr></thead>
                <tbody>
                <?php foreach ($summary['per_gender'] as $gk => $cnt): ?>
                    <tr><td><?= e($gk) ?></td><td class="text-end fw-bold"><?= $cnt ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-soft p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Rekap per Jurusan</h2>
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead class="table-light"><tr><th>Jurusan</th><th>Kuota</th><th>Total</th><th>Menunggu</th><th>Diverifikasi</th><th>Diterima</th><th>Ditolak</th></tr></thead>
                    <tbody>
                    <?php foreach ($summary['per_jurusan'] as $rj): ?>
                        <tr>
                            <td><?= e($rj['kode_jurusan']) ?> - <?= e($rj['nama_jurusan']) ?></td>
                            <td><?= (int)$rj['kuota'] ?></td>
                            <td class="fw-bold"><?= (int)$rj['total'] ?></td>
                            <td><?= (int)$rj['menunggu'] ?></td>
                            <td><?= (int)$rj['diverifikasi'] ?></td>
                            <td class="text-success fw-bold"><?= (int)$rj['diterima'] ?></td>
                            <td class="text-danger"><?= (int)$rj['ditolak'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$summary['per_jurusan']): ?>
                        <tr><td colspan="7" class="text-muted">Belum ada data untuk filter ini.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card-soft p-4">
    <h2 class="h6 fw-bold mb-3">Rincian Data Pendaftar (<?= count($rows) ?> baris)</h2>
    <div class="table-responsive">
        <table class="table table-bordered table-sm small align-middle mb-0">
            <thead class="table-light">
                <tr><th>No. Daftar</th><th>NISN</th><th>Nama Lengkap</th><th>JK</th><th>Asal Sekolah</th><th>Jurusan</th><th>Nilai</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['no_pendaftaran']) ?></td>
                    <td><?= e($r['nisn']) ?></td>
                    <td><?= e($r['nama_lengkap']) ?></td>
                    <td><?= $r['jenis_kelamin'] === 'Laki-laki' ? 'L' : 'P' ?></td>
                    <td><?= e($r['asal_sekolah']) ?></td>
                    <td><?= e($r['kode_jurusan']) ?></td>
                    <td><?= e(number_format((float)$r['nilai_rata_rata'], 2)) ?></td>
                    <td><?= e($r['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada data pendaftar.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
