<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_pengurus_or_admin();

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("Library FPDF belum terpasang. Jalankan perintah composer install pada folder utama aplikasi, lalu coba kembali.");
}
require_once $autoload;
require_once __DIR__ . '/../lib/pdf/LaporanPpdbPdf.php';

$cfg = pengaturan_get();
$q = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$jur = (int)($_GET['jurusan'] ?? 0);
$gender = (string)($_GET['gender'] ?? '');
$tahun = trim((string)($_GET['tahun'] ?? ($cfg['tahun_ajaran'] ?? '')));

[$where, $args] = admin_pendaftar_filter($q, $status, $jur, $gender, $tahun);

$stmt = $pdo->prepare(
    "SELECT p.no_pendaftaran, s.nisn, s.nama_lengkap, s.jenis_kelamin,
            s.asal_sekolah, j.kode_jurusan, p.nilai_rata_rata,
            p.status, p.tahun_ajaran, p.tanggal_daftar
     FROM pendaftaran p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
     $where
     ORDER BY p.id_pendaftaran DESC"
);
$stmt->execute($args);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pdf = new LaporanPpdbPdf('L', 'mm', 'A4');
$pdf->SetTitle('Laporan PPDB SMK Nusantara');
$pdf->SetAuthor('PPDB Online SMK Nusantara');
$pdf->SetSubject('Rekapitulasi data pendaftaran peserta didik baru');
$pdf->setReportInfo($tahun, count($rows), $_SESSION['nama'] ?? 'Petugas');
$pdf->AddPage();
$pdf->renderSummary(count($rows));
$pdf->renderTableHeader();

foreach ($rows as $row) {
    if ($pdf->GetY() > 185) {
        $pdf->AddPage();
        $pdf->renderTableHeader();
    }

    $pdf->renderDataRow([
        $row['no_pendaftaran'],
        $row['nisn'],
        $row['nama_lengkap'],
        $row['jenis_kelamin'] === 'Laki-laki' ? 'L' : 'P',
        $row['asal_sekolah'],
        $row['kode_jurusan'],
        number_format((float)$row['nilai_rata_rata'], 2, ',', '.'),
        $row['status'],
        $row['tahun_ajaran'],
        $row['tanggal_daftar'],
    ]);
}

if (!$rows) {
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell(277, 9, $pdf->toPdfText('Tidak ada data pendaftar untuk filter yang dipilih.'), 1, 1, 'C');
}

audit('laporan.pdf', 'pendaftaran', null, 'baris: ' . count($rows));
$filename = 'laporan-ppdb-' . date('Ymd-His') . '.pdf';
$pdf->Output('D', $filename);
exit;
