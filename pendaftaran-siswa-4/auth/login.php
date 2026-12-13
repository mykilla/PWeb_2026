<?php
require_once __DIR__ . '/../config/bootstrap.php';
if (is_logged_in()) redirect(home_for_role());

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $bUser = rate_bucket('login-user', client_ip() . '|' . $email);
    $bIp = rate_bucket('login-ip', client_ip());

    if (rate_exceeded($bUser, 5, 900) || rate_exceeded($bIp, 30, 900)) {
        $error = 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.';
        audit('login.diblokir', 'users', null, $email);
    } else {
        $u = $email !== '' ? user_find_by_email($email) : null;
        $hash = $u['password'] ?? '$2y$10$AJkDIYcuZyTGManrhtvA1uMZ0bpk3DDFUM10elHRtsfPgqu2LYGm2';
        $valid = password_verify($password, $hash) && $u && (int)$u['is_active'] === 1;
        if ($valid) {
            rate_clear($bUser);
            if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
                $nh = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?')->execute([$nh, (int)$u['id_user']]);
            }
            login_user($u);
            audit('login.sukses', 'users', (int)$u['id_user']);
            if ($u['must_change_password']) {
                flash('warning', 'Demi keamanan, ganti password bawaan Anda sekarang.');
                redirect('auth/ganti_password.php');
            }
            redirect(home_for_role());
        }
        rate_hit($bUser);
        rate_hit($bIp);
        audit('login.gagal', 'users', null, $email);
        $error = 'Email atau password tidak sesuai.';
    }
}

$pageTitle = 'Masuk';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center py-4">
    <div class="col-md-5 col-lg-4">
        <div class="card-soft p-4">
            <span class="eyebrow">AKSES PENGGUNA</span>
            <h1 class="h3 fw-bold mt-1">Masuk ke PPDB</h1>
            <p class="text-muted small">Admin, pegawai, pengurus, dan calon siswa masuk melalui halaman ini.</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email</label>
                    <input type="email" id="email" name="email" class="form-control" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Masuk</button>
            </form>
            <p class="text-muted small text-center mt-3 mb-0">
                Belum punya akun? <a class="fw-semibold text-decoration-none" href="<?= e(url('auth/register.php')) ?>">Registrasi sekarang</a>
            </p>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
