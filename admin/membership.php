<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (!in_array(current_user()['role'], ['super_admin', 'admin'], true)) {
    http_response_code(403);
    exit('You do not have permission to manage memberships.');
}

$categories = $pdo->query('SELECT id, name FROM product_categories WHERE is_active=1 ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $membershipId = filter_var($_POST['membership_id'] ?? null, FILTER_VALIDATE_INT);
    if (!in_array($action, ['approve', 'reject', 'delete'], true) || !$membershipId) {
        http_response_code(400);
        exit('Invalid membership action.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT m.status, mp.duration_days FROM memberships m JOIN membership_plans mp ON mp.id = m.plan_id WHERE m.id = ? FOR UPDATE'
        );
        $stmt->execute([$membershipId]);
        $application = $stmt->fetch();
        if (!$application) {
            throw new DomainException('Permohonan membership tidak ditemukan.');
        }
        if ($action !== 'delete' && $application['status'] !== 'pending') {
            throw new DomainException('Permohonan ini sudah diproses sebelumnya.');
        }

        if ($action === 'delete') {
            $delete = $pdo->prepare('DELETE FROM memberships WHERE id = ?');
            $delete->execute([$membershipId]);
            if ($delete->rowCount() !== 1) {
                throw new DomainException('Data membership berubah saat dihapus. Muat ulang halaman dan coba lagi.');
            }
            $successMessage = 'Data membership berhasil dihapus. Akun pengguna tetap tersimpan.';
        } elseif ($action === 'approve') {
            $startsAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $duration = (int) $application['duration_days'];
            $endsAt = $duration > 0
                ? $startsAt->modify('+' . $duration . ' days')->format('Y-m-d H:i:s')
                : null;
            $update = $pdo->prepare('UPDATE memberships SET status = "active", starts_at = ?, ends_at = ? WHERE id = ? AND status = "pending"');
            $update->execute([$startsAt->format('Y-m-d H:i:s'), $endsAt, $membershipId]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Permohonan berubah saat diproses. Muat ulang halaman dan coba lagi.');
            }
            $successMessage = 'Permohonan disetujui. Membership sekarang aktif.';
        } else {
            $update = $pdo->prepare('UPDATE memberships SET status = "cancelled" WHERE id = ? AND status = "pending"');
            $update->execute([$membershipId]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Permohonan berubah saat diproses. Muat ulang halaman dan coba lagi.');
            }
            $successMessage = 'Permohonan ditolak.';
        }
        $pdo->commit();
        flash($successMessage);
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash($exception->getMessage(), 'error');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    redirect('admin/membership.php');
}

$applications = $pdo->query(
    'SELECT m.id, m.status, m.starts_at, m.ends_at, m.created_at,
            u.name AS user_name, u.email AS user_email,
            mp.name AS plan_name, mp.price, mp.duration_days
     FROM memberships m
     JOIN users u ON u.id = m.user_id
     JOIN membership_plans mp ON mp.id = m.plan_id
     ORDER BY CASE m.status WHEN "pending" THEN 0 WHEN "active" THEN 1 ELSE 2 END, m.created_at DESC'
)->fetchAll();
$pendingCount = count(array_filter($applications, static fn(array $application): bool => $application['status'] === 'pending'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Membership Admin | <?= e($config['site_name']) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo.PNG?v=deprojekt-favicon-v1')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/images/logo.PNG?v=deprojekt-favicon-v1')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/site.css?v=deprojekt-membership-logo-v1')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/roda-theme.css?v=deprojekt-article-community-v4')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin-responsive.css?v=admin-membership-delete-v1')) ?>">
</head>
<body class="admin-body">
<aside class="admin-sidebar">
    <a class="brand brand-footer" href="<?= e(url()) ?>"><img class="brand-logo" src="<?= e(url('assets/images/logo.PNG')) ?>" alt=""><span>DE<span class="brand-light">PROJEKT</span></span></a>
    <span class="admin-label">WORKSPACE</span>
    <a href="<?= e(url('admin')) ?>">◫ &nbsp; Ringkasan</a>
    <details class="admin-nav-group" data-nav-group="products">
        <summary>◈ &nbsp; Produk</summary>
        <nav class="admin-subnav" aria-label="Kategori produk">
            <a href="<?= e(url('admin?section=products')) ?>">Semua produk</a>
            <?php foreach ($categories as $category): ?>
                <a href="<?= e(url('admin?section=products&category=' . (int) $category['id'])) ?>"><?= e($category['name']) ?></a>
            <?php endforeach; ?>
        </nav>
    </details>
    <a href="<?= e(url('admin?section=posts&view=analytics')) ?>">▤ &nbsp; Artikel</a>
    <details class="admin-nav-group" data-nav-group="membership">
        <summary class="selected">✳ &nbsp; Membership</summary>
        <nav class="admin-subnav" aria-label="Menu membership">
            <a href="<?= e(url('admin?section=plans')) ?>">Kelola paket</a>
            <a class="selected" href="<?= e(url('admin/membership.php')) ?>">Kelola member</a>
        </nav>
    </details>
    <a href="<?= e(url()) ?>">← &nbsp; Lihat website</a>
    <div class="admin-user"><?= e(current_user()['name']) ?><span><?= e(ucfirst(str_replace('_', ' ', current_user()['role']))) ?></span><form method="post" action="<?= e(url('logout')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button type="submit">Keluar</button></form></div>
</aside>
<main class="admin-main">
    <?php if ($flashMessage = take_flash()): ?><div class="flash flash-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
    <div class="admin-heading">
        <div><span class="eyebrow">DEPROJEKT / MEMBERSHIP</span><h1>Pengajuan member</h1></div>
        <a class="button button-dark" href="<?= e(url('admin?section=plans')) ?>">Kelola paket <span>→</span></a>
    </div>
    <div class="metric-grid">
        <div class="metric-card"><span>Menunggu persetujuan</span><strong><?= $pendingCount ?></strong><small>Permohonan perlu ditinjau</small></div>
    </div>
    <div class="admin-panel">
        <div class="panel-heading"><h2>Daftar pemohon membership</h2></div>
        <p>Periksa nama dan paket yang dipilih. Untuk paket berbayar, pastikan pembayaran sudah diverifikasi sebelum menyetujui.</p>
        <?php if (!$applications): ?>
            <div class="empty-state">Belum ada permohonan membership.</div>
        <?php else: ?>
            <div class="membership-table-wrap">
                <table class="membership-table">
                    <thead><tr><th>Nama user</th><th>Paket</th><th>Diajukan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($applications as $application): ?>
                        <tr>
                            <td><strong><?= e($application['user_name']) ?></strong><small><?= e($application['user_email']) ?></small></td>
                            <td><strong><?= e($application['plan_name']) ?></strong><small><?= money($application['price']) ?> · <?= (int) $application['duration_days'] > 0 ? (int) $application['duration_days'] . ' hari' : 'Tanpa batas waktu' ?></small></td>
                            <td><?= e(format_site_datetime($application['created_at'], 'd M Y H:i')) ?></td>
                            <td><span class="membership-status status-<?= e($application['status']) ?>"><?= e(membership_status_label($application['status'])) ?></span></td>
                            <td>
                                <div class="membership-actions">
                                    <?php if ($application['status'] === 'pending'): ?>
                                        <form method="post"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="membership_id" value="<?= (int) $application['id'] ?>"><button class="membership-approve" type="submit" name="action" value="approve">Setujui</button></form>
                                        <form method="post" onsubmit="return confirm('Tolak permohonan membership ini?')"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="membership_id" value="<?= (int) $application['id'] ?>"><button class="membership-reject" type="submit" name="action" value="reject">Tolak</button></form>
                                    <?php endif; ?>
                                    <form method="post" onsubmit="return confirm('Hapus membership ini? Akses membership akan dicabut, tetapi akun pengguna dan riwayat pembayaran tetap ada.')"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="membership_id" value="<?= (int) $application['id'] ?>"><button class="membership-delete" type="submit" name="action" value="delete">Hapus</button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
<script>
document.querySelectorAll('.admin-nav-group[data-nav-group]').forEach((group) => {
    const groupKey = group.getAttribute('data-nav-group');
    if (!groupKey) {
        return;
    }

    const storageKey = `deprojekt-admin-menu:${groupKey}`;
    const legacyStorageKey = `rodaraya-admin-menu:${groupKey}`;
    const savedState = sessionStorage.getItem(storageKey) ?? sessionStorage.getItem(legacyStorageKey);
    if (savedState === 'open' || savedState === 'closed') {
        group.open = savedState === 'open';
        sessionStorage.setItem(storageKey, savedState);
        sessionStorage.removeItem(legacyStorageKey);
    }
    group.addEventListener('toggle', () => {
        sessionStorage.setItem(storageKey, group.open ? 'open' : 'closed');
    });
});
</script>
</body>
</html>
