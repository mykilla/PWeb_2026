<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old = (string)($_POST['lama'] ?? '');
    $new = (string)($_POST['baru'] ?? '');
    $new2 = (string)($_POST['baru2'] ?? '');
    $uid = (int)$_SESSION['user_id'];

    $row = user_find_by_id($uid);
    if (!$row || !password_verify($old, $row['password'])) {
        $error = 'Password lama tidak sesuai.';
    } elseif ($err = password_policy_error($new)) {
        $error = $err;
    } elseif ($new !== $new2) {
        $error = 'Konfirmasi password baru tidak cocok.';
    } elseif ($new === $old) {
        $error = 'Password baru harus berbeda dari password lama.';
    } else {
        $h = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password = ?, must_change_password = 0 WHERE id_user = ?')->execute([$h, $uid]);
        $_SESSION['must_change'] = 0;
        session_regenerate_id(true);
        audit('password.ganti', 'users', $uid);
        flash('success', 'Password berhasil diperbarui.');
        redirect(home_for_role());
    }
}

$pageTitle = 'Ganti Password';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center py-4">
    <div class="col-md-5 col-lg-4">
        <div class="card-soft p-4">
            <span class="eyebrow">KEAMANAN AKUN</span>
            <h1 class="h3 fw-bold mt-1">Ganti Password</h1>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="lama" class="form-label fw-semibold">Password Lama</label>
                    <input type="password" id="lama" name="lama" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="mb-3">
                    <label for="baru" class="form-label fw-semibold">Password Baru</label>
                    <input type="password" id="baru" name="baru" class="form-control" autocomplete="new-password" required>
                    <div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>
                </div>
                <div class="mb-3">
                    <label for="baru2" class="form-label fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" id="baru2" name="baru2" class="form-control" autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Simpan Password</button>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
