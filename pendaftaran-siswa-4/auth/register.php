<?php
require_once __DIR__ . '/../config/bootstrap.php';
if (is_logged_in()) redirect(home_for_role());

$errors = [];
$in = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $in = $_POST;
    $bucket = rate_bucket('register', client_ip());
    if (rate_exceeded($bucket, 15, 3600)) {
        $errors['_'] = 'Terlalu banyak percobaan pendaftaran dari alamat ini. Coba lagi nanti.';
    } else {
        rate_hit($bucket);
        [$uid, $errors] = user_register(
            (string)($_POST['nama'] ?? ''),
            (string)($_POST['email'] ?? ''),
            (string)($_POST['password'] ?? ''),
            (string)($_POST['password2'] ?? '')
        );
        if ($uid) {
            $u = user_find_by_id($uid);
            login_user($u);
            audit('user.register', 'users', $uid);
            flash('success', 'Akun berhasil dibuat! Silakan lengkapi biodata calon siswa.');
            redirect('siswa/biodata.php');
        }
    }
}

$pageTitle = 'Registrasi Akun';
require_once __DIR__ . '/../includes/header.php';
$err = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$cls = fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="card-soft p-4">
            <span class="eyebrow">CALON SISWA</span>
            <h1 class="h3 fw-bold mt-1">Registrasi Akun PPDB</h1>
            <p class="text-muted small">Buat akun untuk mengisi biodata, memilih jurusan, mengunggah dokumen, dan memantau hasil seleksi.</p>
            <?php if (!empty($errors['_'])): ?><div class="alert alert-danger"><?= e($errors['_']) ?></div><?php endif; ?>
            <form method="POST" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                    <input id="nama" name="nama" class="form-control<?= $cls('nama') ?>" maxlength="100" value="<?= old($in, 'nama') ?>" required>
                    <?= $err('nama') ?>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email</label>
                    <input type="email" id="email" name="email" class="form-control<?= $cls('email') ?>" maxlength="120" autocomplete="email" value="<?= old($in, 'email') ?>" required>
                    <?= $err('email') ?>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input type="password" id="password" name="password" class="form-control<?= $cls('password') ?>" autocomplete="new-password" required>
                    <div class="form-text">Minimal 8 karakter, mengandung huruf dan angka.</div>
                    <?= $err('password') ?>
                </div>
                <div class="mb-3">
                    <label for="password2" class="form-label fw-semibold">Konfirmasi Password</label>
                    <input type="password" id="password2" name="password2" class="form-control<?= $cls('password2') ?>" autocomplete="new-password" required>
                    <?= $err('password2') ?>
                </div>
                <button class="btn btn-primary w-100" type="submit">Daftar Akun</button>
            </form>
            <p class="text-muted small text-center mt-3 mb-0">
                Sudah punya akun? <a class="fw-semibold text-decoration-none" href="<?= e(url('auth/login.php')) ?>">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
