<?php
$membershipStatus = $membership['status'] ?? '';
if ($membershipStatus === 'active' && !has_member_access()) {
    $membershipStatus = 'expired';
}
?>
<section class="page-intro dashboard-intro"><span class="eyebrow">AKUN DEPROJEKT</span><h1>Halo, <?= e(explode(' ', current_user()['name'])[0]) ?>.</h1><p>Semua perjalanan belanja Anda, dalam satu tempat.</p><form method="post" action="<?= e(url('logout')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="text-link-button" type="submit">Keluar dari akun →</button></form></section>
<section class="section dashboard-grid">
    <div class="dashboard-card">
        <span class="eyebrow">MEMBERSHIP</span>
        <?php if ($membership): ?>
            <h2><?= e($membership['plan_name']) ?></h2>
            <p>Status: <?= e(membership_status_label($membershipStatus)) ?></p>
            <?php if ($membershipStatus === 'pending'): ?>
                <p>Permohonan Anda sedang ditinjau admin. Membership aktif setelah disetujui.</p>
            <?php elseif ($membershipStatus === 'active'): ?>
                <p>Berlaku hingga <?= e($membership['ends_at'] ? format_site_datetime($membership['ends_at']) : 'tanpa batas waktu') ?></p>
            <?php endif; ?>
        <?php else: ?>
            <h2>Belum bergabung</h2>
            <p>Nikmati benefit khusus untuk perjalanan Anda.</p>
            <a class="text-link" href="<?= e(url('membership')) ?>">Lihat paket →</a>
        <?php endif; ?>
    </div>
    <div class="dashboard-card dashboard-orders">
        <span class="eyebrow">PESANAN TERBARU</span>
        <?php if (!$orders): ?>
            <p>Pesanan Anda akan tampil di sini.</p>
        <?php else: ?>
            <div class="order-list"><?php foreach ($orders as $order): ?><div><strong><?= e($order['order_number']) ?></strong><span><?= money($order['total_amount']) ?> · <?= e(ucfirst($order['status'])) ?></span></div><?php endforeach; ?></div>
        <?php endif; ?>
    </div>
</section>
