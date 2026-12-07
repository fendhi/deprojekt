<?php
global $config;
$navigationSection = $navigationSection ?? '';
$flashMessage = take_flash();
$pageTitle = $pageTitle ?? $config['site_name'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e($config['site_name']) ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('assets/images/logo.PNG?v=deprojekt-favicon-v1')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('assets/images/logo.PNG?v=deprojekt-favicon-v1')) ?>">
    <meta name="description" content="<?= e($metaDescription ?? 'Temukan perlengkapan sepatu roda pilihan untuk perjalanan dan performa terbaik Anda.') ?>">
    <?php if (!empty($canonicalUrl)): ?><link rel="canonical" href="<?= e($canonicalUrl) ?>"><?php endif; ?>
    <meta name="robots" content="<?= e($robotsMeta ?? 'index,follow') ?>">
    <meta property="og:type" content="<?= e($openGraphType ?? 'website') ?>">
    <meta property="og:title" content="<?= e($openGraphTitle ?? $pageTitle) ?>">
    <meta property="og:description" content="<?= e($openGraphDescription ?? ($metaDescription ?? 'Perlengkapan sepatu roda pilihan dari Deprojekt.')) ?>">
    <?php if (!empty($openGraphImage)): ?><meta property="og:image" content="<?= e($openGraphImage) ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/site.css?v=deprojekt-mobile-menu-animation-v1')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/roda-theme.css?v=deprojekt-customer-service-menu-v2')) ?>">
    <script defer src="<?= e(url('assets/js/site.js?v=deprojekt-mobile-menu-toggle-v1')) ?>"></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= e(url()) ?>" aria-label="Deprojekt beranda"><img class="brand-logo" src="<?= e(url('assets/images/logo.PNG')) ?>" alt=""><span>DE<span class="brand-light">PROJEKT</span></span></a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-label="Buka navigasi">
        <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
    </button>
    <nav class="main-nav" aria-label="Navigasi utama">
        <a href="<?= e(url()) ?>">Home</a>
        <a href="<?= e(url('membership')) ?>">Deprojekt Club</a><a href="<?= e(url('blog')) ?>">Journal</a>
        <?php if (current_user()): ?>
            <div class="nav-user-actions">
                <?php if (in_array(current_user()['role'], ['super_admin', 'admin', 'editor', 'author'], true)): ?><a href="<?= e(url('admin')) ?>">Admin</a><?php endif; ?>
                <a class="nav-account" href="<?= e(url('dashboard')) ?>" aria-label="Dashboard akun"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4.5 21a7.5 7.5 0 0 1 15 0"></path></svg></a>
            </div>
        <?php else: ?>
            <a class="nav-account" href="<?= e(url('login')) ?>" aria-label="Masuk atau daftar"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4.5 21a7.5 7.5 0 0 1 15 0"></path></svg></a>
        <?php endif; ?>
    </nav>
</header>
<nav class="site-section-nav" aria-label="Navigasi produk dan artikel">
    <div class="site-section-nav-inner">
        <a href="https://shop.deprojekt.com/deprojekt-store-2" data-section-destination="products"<?= $navigationSection === 'products' ? ' aria-current="page"' : '' ?>>Produk</a>
        <a href="<?= e(url('blog')) ?>" data-section-destination="journal"<?= $navigationSection === 'journal' ? ' aria-current="page"' : '' ?>>Journal / Artikel</a>
    </div>
</nav>
<main data-swipe-section="<?= e($navigationSection) ?>" data-swipe-products-url="<?= e(url('shop')) ?>" data-swipe-journal-url="<?= e(url('blog')) ?>">
    <?php if ($flashMessage): ?><div class="flash flash-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
