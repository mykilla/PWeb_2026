<?php

class LaporanPpdbPdf extends FPDF
{
    private string $tahunAjaran = 'Semua';
    private int $jumlahData = 0;
    private string $dicetakOleh = 'Petugas';

    private array $widths = [28, 23, 40, 10, 35, 20, 16, 24, 25, 26];
    private array $headers = ['No. Daftar', 'NISN', 'Nama Lengkap', 'JK', 'Asal Sekolah', 'Jurusan', 'Nilai', 'Status', 'Tahun Ajaran', 'Tgl. Daftar'];

    public function __construct($orientation = 'L', $unit = 'mm', $size = 'A4')
    {
        parent::__construct($orientation, $unit, $size);
        $this->SetMargins(10, 12, 10);
        $this->SetAutoPageBreak(true, 15);
        $this->AliasNbPages();
    }

    public function setReportInfo(string $tahun, int $jumlah, string $petugas): void
    {
        $this->tahunAjaran = $tahun !== '' ? $tahun : 'Semua';
        $this->jumlahData = $jumlah;
        $this->dicetakOleh = $petugas;
    }

    public function Header(): void
    {
        $this->SetTextColor(31, 55, 90);
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 8, $this->toPdfText('SMK NUSANTARA'), 0, 1, 'C');
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 6, $this->toPdfText('LAPORAN PENDAFTARAN PESERTA DIDIK BARU'), 0, 1, 'C');
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(80, 80, 80);
        $this->Cell(0, 5, $this->toPdfText('Tahun Ajaran: ' . $this->tahunAjaran . ' | Dicetak: ' . date('d-m-Y H:i')), 0, 1, 'C');
        $this->SetDrawColor(31, 55, 90);
        $this->Line(10, $this->GetY() + 2, 287, $this->GetY() + 2);
        $this->Ln(6);
    }

    public function Footer(): void
    {
        $this->SetY(-11);
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, $this->toPdfText('PPDB Online SMK Nusantara | Dicetak oleh: ' . $this->dicetakOleh . ' | Halaman ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }

    public function renderSummary(int $jumlah): void
    {
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(40, 40, 40);
        $this->Cell(42, 7, $this->toPdfText('Total data pendaftar'), 1, 0, 'L');
        $this->SetFont('Arial', '', 9);
        $this->Cell(20, 7, (string)$jumlah, 1, 0, 'C');
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 7, $this->toPdfText('Data mengikuti filter pada halaman laporan.'), 0, 1, 'L');
        $this->Ln(3);
    }

    public function renderTableHeader(): void
    {
        $this->SetFont('Arial', 'B', 7);
        $this->SetFillColor(31, 55, 90);
        $this->SetTextColor(255, 255, 255);
        foreach ($this->headers as $index => $header) {
            $this->Cell($this->widths[$index], 8, $this->toPdfText($header), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(35, 35, 35);
    }

    public function renderDataRow(array $values): void
    {
        $this->SetFont('Arial', '', 6.5);
        $this->SetFillColor(247, 249, 252);
        foreach ($values as $index => $value) {
            $text = $this->toPdfText((string)$value);
            $max = $this->widths[$index] <= 16 ? 12 : ($this->widths[$index] <= 25 ? 19 : 31);
            if (strlen($text) > $max) {
                $text = substr($text, 0, max(1, $max - 3)) . '...';
            }
            $align = in_array($index, [3, 6], true) ? 'C' : 'L';
            $this->Cell($this->widths[$index], 7, $text, 1, 0, $align, true);
        }
        $this->Ln();
    }

    public function toPdfText(string $text): string
    {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        return $converted !== false ? $converted : $text;
    }
}
