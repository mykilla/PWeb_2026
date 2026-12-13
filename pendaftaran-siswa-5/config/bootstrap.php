<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/../lib/pure.php';

date_default_timezone_set('Asia/Jakarta');
if (is_production()) {
    ini_set('display_errors', '0');
}

function client_ip(): string
{
    if (env('TRUST_PROXY', '0') === '1' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    return env('TRUST_PROXY', '0') === '1' && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

if (PHP_SAPI !== 'cli') {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://cdn.jsdelivr.net; script-src 'self' https://cdn.jsdelivr.net; font-src 'self' https://cdn.jsdelivr.net; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('PPDBSESSID');
        session_set_cookie_params([
            'httponly' => true,
            'secure'   => is_https(),
            'samesite' => 'Lax',
            'path'     => '/',
        ]);
        session_start();
    }

    $idle = (int)env('SESSION_IDLE_MINUTES', 30) * 60;
    $now = time();
    if (!empty($_SESSION['user_id'])) {
        if (($now - ($_SESSION['last_activity'] ?? $now)) > $idle || ($now - ($_SESSION['login_at'] ?? $now)) > 8 * 3600) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash'][] = ['error', 'Sesi berakhir karena tidak aktif. Silakan masuk kembali.'];
        } else {
            $_SESSION['last_activity'] = $now;
        }
    }
}

require_once __DIR__ . '/database.php';

/* ---------- Helper Tampilan & Navigasi ---------- */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function base_path(): string
{
    static $base = null;
    if ($base !== null) return $base;
    $root = realpath(__DIR__ . '/..');
    $doc = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($root && $doc) {
        $rootNorm = str_replace('\\', '/', $root);
        $docNorm = rtrim(str_replace('\\', '/', $doc), '/');
        $match = (DIRECTORY_SEPARATOR === '\\')
            ? stripos($rootNorm, $docNorm) === 0
            : strpos($rootNorm, $docNorm) === 0;
        $base = $match ? substr($rootNorm, strlen($docNorm)) : '';
    } else {
        $base = '';
    }
    return $base;
}

function url(string $path = ''): string
{
    $p = ltrim($path, '/');
    return base_path() . '/' . $p;
}

function redirect(string $path): void
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flash_render(): string
{
    $map = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $bs = $map[$t] ?? 'info';
        $out .= '<div class="alert alert-' . e($bs) . ' alert-dismissible fade show shadow-sm" role="alert">'
            . e($m)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

function status_badge(string $s): string
{
    return '<span class="badge badge-status badge-' . e(status_slug($s)) . '">' . e($s) . '</span>';
}

function old(array $src, string $k, string $d = ''): string
{
    return e($src[$k] ?? $d);
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(403);
        exit('Permintaan tidak valid (CSRF). Muat ulang halaman dan coba kembali.');
    }
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Metode tidak diizinkan.');
    }
    verify_csrf();
}

/* ---------- Rate Limiting & Audit ---------- */
function rate_bucket(string $name, string $key): string
{
    return hash('sha256', $name . '|' . strtolower($key));
}

function rate_hit(string $bucket): void
{
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO rate_limit_hits (bucket, created_at) VALUES (?, NOW())');
    $stmt->execute([$bucket]);
    if (random_int(1, 50) === 1) {
        $pdo->exec('DELETE FROM rate_limit_hits WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    }
}

function rate_exceeded(string $bucket, int $max, int $windowSec): bool
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM rate_limit_hits WHERE bucket = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)');
    $stmt->bindValue(1, $bucket, PDO::PARAM_STR);
    $stmt->bindValue(2, $windowSec, PDO::PARAM_INT);
    $stmt->execute();
    return (int)$stmt->fetchColumn() >= $max;
}

function rate_clear(string $bucket): void
{
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM rate_limit_hits WHERE bucket = ?');
    $stmt->execute([$bucket]);
}

function audit(string $aksi, ?string $entitas = null, $entitasId = null, ?string $detail = null): void
{
    global $pdo;
    $uid = $_SESSION['user_id'] ?? null;
    $eid = $entitasId !== null ? (string)$entitasId : null;
    $ip = client_ip();
    $detail = $detail !== null ? mb_substr($detail, 0, 500) : null;
    $stmt = $pdo->prepare('INSERT INTO audit_log (user_id, aksi, entitas, entitas_id, detail, ip) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$uid, $aksi, $entitas, $eid, $detail, $ip]);
}

/* ---------- Autentikasi & Otorisasi ---------- */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

function is_siswa(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'siswa';
}

function is_pegawai(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'pegawai';
}

function is_pengurus(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'pengurus';
}

function home_for_role(): string
{
    return match ($_SESSION['role'] ?? '') {
        'admin' => 'admin/dashboard.php',
        'pegawai' => 'pegawai/dashboard.php',
        'pengurus' => 'pengurus/dashboard.php',
        default => 'siswa/dashboard.php',
    };
}

function login_user(array $u): void
{
    global $pdo;
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id_user'];
    $_SESSION['role'] = $u['role'];
    $_SESSION['nama'] = $u['nama'];
    $_SESSION['email'] = $u['email'];
    $_SESSION['must_change'] = (int)$u['must_change_password'];
    $_SESSION['login_at'] = $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id_user = ?');
    $stmt->execute([(int)$u['id_user']]);
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect('auth/login.php');
    }
    if (!empty($_SESSION['must_change']) && basename($_SERVER['SCRIPT_NAME']) !== 'ganti_password.php') {
        flash('warning', 'Demi keamanan, silakan ganti password bawaan terlebih dahulu.');
        redirect('auth/ganti_password.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function require_admin(): void
{
    require_role('admin');
}

function require_siswa(): void
{
    require_role('siswa');
}

function require_pegawai(): void
{
    require_role('pegawai');
}

function require_pengurus(): void
{
    require_role('pengurus');
}

function require_pegawai_or_admin(): void
{
    require_login();
    if (!in_array($_SESSION['role'] ?? '', ['admin', 'pegawai'], true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function require_pengurus_or_admin(): void
{
    require_login();
    if (!in_array($_SESSION['role'] ?? '', ['admin', 'pengurus'], true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

require_once __DIR__ . '/../lib/ppdb.php';
