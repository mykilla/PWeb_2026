<?php
require_once __DIR__ . '/../config/bootstrap.php';
$pageTitle = $pageTitle ?? 'PPDB Online SMK Nusantara';
$cur = basename($_SERVER['PHP_SELF']);
$dir = basename(dirname($_SERVER['PHP_SELF']));

$navLink = function (string $href, string $label, bool $active = false): string {
    return '<li class="nav-item"><a class="nav-link' . ($active ? ' active' : '') . '" href="' . e(url($href)) . '">' . e($label) . '</a></li>';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(env('APP_NAME', 'SMK Nusantara')) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header sticky-top no-print">
    <nav class="navbar navbar-expand-lg bg-white py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(url('index.php')) ?>">
                <img src="<?= e(url('assets/images/logo-smk.svg')) ?>" alt="Logo SMK Nusantara">
                <span>PPDB <span class="text-primary">SMK Nusantara</span></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <?= $navLink('index.php', 'Beranda', $cur === 'index.php' && $dir !== 'admin' && $dir !== 'siswa') ?>
                    <?= $navLink('cek_status.php', 'Cek Status', $cur === 'cek_status.php') ?>
                    <?php if (is_admin()): ?>
                        <?= $navLink('admin/dashboard.php', 'Dashboard', $dir === 'admin' && $cur === 'dashboard.php') ?>
                        <?= $navLink('admin/siswa.php', 'Siswa', $dir === 'admin' && in_array($cur, ['siswa.php', 'siswa_detail.php'], true)) ?>
                        <?= $navLink('admin/jurusan.php', 'Jurusan', $dir === 'admin' && $cur === 'jurusan.php') ?>
                        <?= $navLink('admin/verifikasi.php', 'Verifikasi', $dir === 'admin' && $cur === 'verifikasi.php') ?>
                        <?= $navLink('admin/seleksi.php', 'Seleksi', $dir === 'admin' && $cur === 'seleksi.php') ?>
                        <?= $navLink('admin/pengumuman.php', 'Pengumuman', $dir === 'admin' && $cur === 'pengumuman.php') ?>
                        <?= $navLink('admin/laporan.php', 'Laporan', $dir === 'admin' && $cur === 'laporan.php') ?>
                        <?= $navLink('admin/pengaturan.php', 'Pengaturan', $dir === 'admin' && in_array($cur, ['pengaturan.php', 'audit.php'], true)) ?>
                    <?php elseif (is_pegawai()): ?>
                        <?= $navLink('pegawai/dashboard.php', 'Dashboard', $dir === 'pegawai' && $cur === 'dashboard.php') ?>
                        <?= $navLink('admin/verifikasi.php', 'Verifikasi', $dir === 'admin' && $cur === 'verifikasi.php') ?>
                    <?php elseif (is_pengurus()): ?>
                        <?= $navLink('pengurus/dashboard.php', 'Dashboard', $dir === 'pengurus' && $cur === 'dashboard.php') ?>
                        <?= $navLink('admin/laporan.php', 'Laporan', $dir === 'admin' && $cur === 'laporan.php') ?>
                    <?php elseif (is_siswa()): ?>
                        <?= $navLink('siswa/dashboard.php', 'Dashboard', $dir === 'siswa' && $cur === 'dashboard.php') ?>
                        <?= $navLink('siswa/biodata.php', 'Biodata', $dir === 'siswa' && $cur === 'biodata.php') ?>
                        <?= $navLink('siswa/pendaftaran.php', 'Pendaftaran', $dir === 'siswa' && $cur === 'pendaftaran.php') ?>
                        <?= $navLink('siswa/upload_berkas.php', 'Upload Berkas', $dir === 'siswa' && $cur === 'upload_berkas.php') ?>
                        <?= $navLink('siswa/status.php', 'Status', $dir === 'siswa' && $cur === 'status.php') ?>
                        <?= $navLink('siswa/pengumuman.php', 'Pengumuman', $dir === 'siswa' && $cur === 'pengumuman.php') ?>
                        <?= $navLink('siswa/profil.php', 'Profil', $dir === 'siswa' && $cur === 'profil.php') ?>
                    <?php else: ?>
                        <?= $navLink('auth/register.php', 'Registrasi', $cur === 'register.php') ?>
                        <li class="nav-item ms-lg-2"><a class="btn btn-primary btn-sm px-3" href="<?= e(url('auth/login.php')) ?>">Masuk</a></li>
                    <?php endif; ?>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item ms-lg-2">
                            <form class="d-inline" action="<?= e(url('auth/logout.php')) ?>" method="POST">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline-secondary btn-sm" type="submit">Keluar</button>
                            </form>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
<main class="container main-content py-4">
<?= flash_render() ?>
