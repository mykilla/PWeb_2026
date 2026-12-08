<?php
$pageTitle = 'Audit Log';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/pagination.php';
require_admin();

$page = max(1, (int)($_GET['page'] ?? 1));
$per = 30;
$total = (int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$off = ($page - 1) * $per;

$rows = $pdo->query(
    "SELECT a.*, u.email FROM audit_log a LEFT JOIN users u ON u.id_user = a.user_id ORDER BY a.id DESC LIMIT $per OFFSET $off"
)->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <span class="eyebrow">KEAMANAN</span>
        <h1 class="h3 fw-bold mt-1 mb-0">Audit Log Aktivitas</h1>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/pengaturan.php')) ?>">Kembali ke Pengaturan</a>
</div>

<div class="card-soft p-3">
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0 small">
            <thead class="table-light">
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Detail</th><th>IP</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-nowrap"><?= e($r['created_at']) ?></td>
                    <td><?= e($r['email'] ?? '-') ?></td>
                    <td><code><?= e($r['aksi']) ?></code></td>
                    <td><?= e(trim(($r['entitas'] ?? '') . ' ' . ($r['entitas_id'] ?? ''))) ?></td>
                    <td><?= e($r['detail'] ?? '') ?></td>
                    <td><?= e($r['ip']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada catatan aktivitas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_pagination($page, $pages) ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
