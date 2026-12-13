<?php
$pageTitle = 'Beranda';
require_once __DIR__ . '/includes/header.php';

$cfg = pengaturan_get();
$buka = pendaftaran_sedang_buka($cfg);
$jurusan = jurusan_with_quota(true, $cfg['tahun_ajaran'] ?? null);
$fmtDate = fn(?string $d): string => $d ? date('d M Y', strtotime($d)) : '-';
?>
<section class="hero-section p-4 p-lg-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="eyebrow">PPDB ONLINE SMK NUSANTARA</span>
            <h1 class="display-5 fw-bold mt-2 mb-3">
                Penerimaan Peserta Didik Baru <span class="text-primary"><?= e($cfg['tahun_ajaran'] ?? '2026/2027') ?></span>
            </h1>
            <p class="lead text-muted mb-4">
                Daftar secara daring, lengkapi biodata dan berkas persyaratan, pilih program keahlian unggulan, dan pantau hasil seleksi secara transparan.
            </p>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php if (is_siswa()): ?>
                    <a class="btn btn-primary btn-lg" href="<?= e(url('siswa/dashboard.php')) ?>">Buka Dashboard Siswa</a>
                <?php elseif (is_admin()): ?>
                    <a class="btn btn-primary btn-lg" href="<?= e(url('admin/dashboard.php')) ?>">Buka Dashboard Admin</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-lg" href="<?= e(url('auth/register.php')) ?>">Daftar Sekarang</a>
                    <a class="btn btn-outline-primary btn-lg" href="<?= e(url('auth/login.php')) ?>">Masuk Akun</a>
                <?php endif; ?>
                <a class="btn btn-outline-secondary btn-lg" href="<?= e(url('cek_status.php')) ?>">Cek Status</a>
            </div>
            <?php if ($buka): ?>
                <div class="alert alert-success mb-0 py-2 px-3 small">
                    <strong><?= e($cfg['nama_periode']) ?></strong> sedang dibuka sampai
                    <strong><?= e($fmtDate($cfg['tanggal_selesai'])) ?></strong>.
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-0 py-2 px-3 small">
                    Pendaftaran sedang ditutup atau di luar jadwal yang ditentukan.
                </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-5">
            <div class="card-soft p-4">
                <h2 class="h5 fw-bold mb-3">Alur Pendaftaran Online</h2>
                <ol class="list-group list-group-numbered list-group-flush small">
                    <li class="list-group-item px-0">Registrasi akun calon siswa dan login.</li>
                    <li class="list-group-item px-0">Lengkapi biodata diri dan asal sekolah.</li>
                    <li class="list-group-item px-0">Pilih program keahlian (jurusan) &amp; nilai rapor.</li>
                    <li class="list-group-item px-0">Unggah 4 berkas persyaratan (KK, Akta, Rapor, Pas Foto).</li>
                    <li class="list-group-item px-0">Pantau proses verifikasi &amp; pengumuman seleksi.</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<?php if ($cfg && (int)$cfg['pengumuman_aktif'] === 1): ?>
    <div class="alert alert-info d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div>
            <strong>Pengumuman Hasil Seleksi PPDB <?= e($cfg['tahun_ajaran']) ?> Telah Dibuka!</strong>
            Calon siswa dapat login ke dashboard atau cek status menggunakan nomor pendaftaran.
        </div>
        <a class="btn btn-sm btn-primary" href="<?= e(url(is_siswa() ? 'siswa/pengumuman.php' : 'cek_status.php')) ?>">Lihat Pengumuman</a>
    </div>
<?php endif; ?>

<section class="mb-4" id="jadwal">
    <div class="card-soft p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <span class="eyebrow">JADWAL PPDB</span>
                <h2 class="h4 fw-bold mb-0">Jadwal Pelaksanaan</h2>
            </div>
            <span class="badge text-bg-light border"><?= e($cfg['tahun_ajaran'] ?? '-') ?></span>
        </div>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="step-card">
                    <div class="small text-muted fw-semibold">1. Pendaftaran &amp; Berkas</div>
                    <div class="fw-bold mt-1"><?= e($fmtDate($cfg['tanggal_mulai'] ?? null)) ?> – <?= e($fmtDate($cfg['tanggal_selesai'] ?? null)) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="small text-muted fw-semibold">2. Verifikasi Panitia</div>
                    <div class="fw-bold mt-1"><?= e($fmtDate($cfg['tanggal_verifikasi_mulai'] ?? null)) ?> – <?= e($fmtDate($cfg['tanggal_verifikasi_selesai'] ?? null)) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="small text-muted fw-semibold">3. Proses Seleksi</div>
                    <div class="fw-bold mt-1"><?= e($fmtDate($cfg['tanggal_seleksi'] ?? null)) ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="small text-muted fw-semibold">4. Pengumuman Hasil</div>
                    <div class="fw-bold mt-1"><?= e($fmtDate($cfg['tanggal_pengumuman'] ?? null)) ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="row g-4 mb-4">
    <div class="col-lg-7" id="jurusan">
        <div class="card-soft p-4 h-100">
            <span class="eyebrow">PROGRAM KEAHLIAN</span>
            <h2 class="h4 fw-bold mb-3">Informasi Jurusan &amp; Kuota</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Jurusan &amp; Deskripsi</th>
                            <th class="text-center">Kuota</th>
                            <th class="text-center">Sisa</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($jurusan as $j): ?>
                        <tr>
                            <td><span class="badge text-bg-primary"><?= e($j['kode_jurusan']) ?></span></td>
                            <td>
                                <div class="fw-semibold"><?= e($j['nama_jurusan']) ?></div>
                                <?php if (!empty($j['deskripsi'])): ?>
                                    <div class="small text-muted"><?= e($j['deskripsi']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= (int)$j['kuota'] ?></td>
                            <td class="text-center fw-bold"><?= (int)$j['sisa'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$jurusan): ?>
                        <tr><td colspan="4" class="text-muted">Belum ada jurusan aktif.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5" id="persyaratan">
        <div class="card-soft p-4 h-100">
            <span class="eyebrow">PERSYARATAN</span>
            <h2 class="h4 fw-bold mb-3">Dokumen Wajib Diunggah</h2>
            <p class="small text-muted">Siapkan pindaian/foto dokumen berikut (maksimal <strong>2 MB</strong> per berkas). Dokumen KK, Akta, dan Rapor berformat <strong>JPG, JPEG, PNG, atau PDF</strong>; khusus <strong>Pas Foto</strong> wajib format <strong>JPG, JPEG, atau PNG</strong> dengan rasio <strong>3:4</strong>:</p>
            <ul class="list-group list-group-flush mb-3">
                <?php foreach (JENIS_BERKAS as $kode => $label): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <span><?= e($label) ?><?= $kode === 'Pas Foto' ? ' <small class="text-muted">(3:4 JPG/PNG)</small>' : '' ?></span>
                        <span class="badge text-bg-light border">Wajib</span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="small text-muted">
                <strong>Ketentuan Umum:</strong> Usia calon siswa <?= (int)($cfg['min_usia'] ?? 12) ?>–<?= (int)($cfg['max_usia'] ?? 21) ?> tahun, memiliki NISN valid (10 digit), dan setiap siswa hanya dapat mengajukan satu pendaftaran pada tahun ajaran berjalan.
            </div>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
