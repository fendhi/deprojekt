<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
$userId = (int) current_user()['id'];

$pdo->beginTransaction();
try {
    $userLock = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $userLock->execute([$userId]);

    $stmt = $pdo->prepare('SELECT id, price, duration_days FROM membership_plans WHERE id = ? AND is_active = 1');
    $stmt->execute([$planId]);
    $plan = $stmt->fetch();
    if (!$plan) {
        throw new DomainException('Paket membership tidak tersedia.');
    }

    $existing = $pdo->prepare(
        'SELECT status FROM memberships WHERE user_id = ? AND (status = "pending" OR (status = "active" AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP()))) ORDER BY created_at DESC LIMIT 1'
    );
    $existing->execute([$userId]);
    $existingStatus = $existing->fetchColumn();
    if ($existingStatus) {
        $pdo->commit();
        flash(
            $existingStatus === 'pending'
                ? 'Permohonan membership Anda masih menunggu persetujuan admin.'
                : 'Membership Anda masih aktif.',
            $existingStatus === 'pending' ? 'error' : 'success'
        );
        redirect('dashboard');
    }

    $insert = $pdo->prepare('INSERT INTO memberships (user_id, plan_id, status) VALUES (?, ?, "pending")');
    $insert->execute([$userId, $plan['id']]);
    $pdo->commit();
    flash('Permohonan membership terkirim dan menunggu persetujuan admin.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($exception instanceof DomainException) {
        flash($exception->getMessage(), 'error');
        redirect('membership');
    }
    throw $exception;
}

redirect('dashboard');
