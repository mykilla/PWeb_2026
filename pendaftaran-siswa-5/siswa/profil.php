<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_siswa();

$uid = (int)$_SESSION['user_id'];
$u = user_find_by_id($uid);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama = trim((string)($_POST['nama'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if ($nama === '' || mb_strlen($nama) > 100) $errors['nama'] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) $errors['email'] = 'Format email tidak valid.';

    if (!$errors) {
        try {
            $pdo->prepare('UPDATE users SET nama = ?, email = ? WHERE id_user = ?')->execute([$nama, $email, $uid]);
            $_SESSION['nama'] = $nama;
            $_SESSION['email'] = $email;
            audit('profil.ubah', 'users', $uid);
            flash('success', 'Profil akun berhasil diperbarui.');
            redirect('siswa/profil.php');
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) === 1062) {
                $errors['email'] = 'Email sudah digunakan oleh akun lain.';
            } else {
                throw $ex;
            }
        }
    }
    $u['nama'] = $nama;
    $u['email'] = $email;
}

$pageTitle = 'Profil Akun';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="mb-3">
            <span class="eyebrow">AKUN PENGGUNA</span>
            <h1 class="h3 fw-bold mt-1">Profil Akun</h1>
        </div>
        <div class="card-soft p-4">
            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold">Nama Akun</label>
                    <input id="nama" name="nama" class="form-control<?= isset($errors['nama']) ? ' is-invalid' : '' ?>" value="<?= e($u['nama'] ?? '') ?>" required>
                    <?php if (isset($errors['nama'])): ?><div class="invalid-feedback"><?= e($errors['nama']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email Login</label>
                    <input type="email" id="email" name="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" value="<?= e($u['email'] ?? '') ?>" required>
                    <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3 small text-muted">
                    Terdaftar sejak: <?= e($u['created_at'] ?? '-') ?> &middot; Login terakhir: <?= e($u['last_login_at'] ?? '-') ?>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <a class="btn btn-outline-secondary" href="<?= e(url('auth/ganti_password.php')) ?>">Ganti Password</a>
                    <button class="btn btn-primary" type="submit">Simpan Profil</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
