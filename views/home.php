<?php
/** @var array<int, array{name: string, category: string, image: string, price: string}> $storePreviews */
/** @var array<int, array<string, mixed>> $posts */
?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">DEPROJEKT INLINE SKATE / EST. 2018</span>
        <h1>Melaju tanpa<br><em>batas.</em></h1>
        <p>Gear pilihan untuk setiap putaran. Temukan perlengkapan yang membuat perjalananmu terasa lebih jauh.</p>
        <div class="hero-actions"><a class="button button-dark" href="https://shop.deprojekt.com/deprojekt-store-2">Belanja sekarang <span>→</span></a><a class="text-link" href="<?= e(url('membership')) ?>">Jelajahi Deprojekt Club <span>↗</span></a></div>
        <div class="hero-note">Dibuat untuk bergerak. Dipilih oleh komunitas.</div>
    </div>
    <div class="hero-visual">
        <div class="hero-orbit hero-orbit-one"></div><div class="hero-orbit hero-orbit-two"></div>
        <div class="hero-product-art"><img src="<?= e(url('assets/images/1.PNG')) ?>" alt="Ilustrasi sepatu inline skate Deprojekt"></div>
        <div class="hero-edition"><span>D / 01</span><span>BUILT TO ROLL</span></div>
        <div class="hero-stamp">RIDE<br>YOUR<br>OWN WAY</div>
    </div>
</section>
<section class="trust-strip"><span>PERFORMA TANPA KOMPROMI</span><span class="trust-separator">✳</span><span>DISELEKSI SKATER</span><span class="trust-separator">✳</span><span>SIAP UNTUK PUTARAN BERIKUTNYA</span></section>
<section class="section section-products"><div class="section-heading"><div><span class="eyebrow">PILIHAN KAMI</span><h2>Gear untuk bergerak.</h2></div><a class="text-link" href="https://shop.deprojekt.com/deprojekt-store-2">Lihat semua produk <span>→</span></a></div>
    <div class="product-grid store-preview-grid" role="region" aria-label="Preview produk, geser untuk melihat lainnya" tabindex="0">
        <?php foreach ($storePreviews as $preview): ?>
            <a class="product-card store-preview-card" href="https://shop.deprojekt.com/deprojekt-store-2" aria-label="<?= e('Lihat ' . $preview['name'] . ' di toko Deprojekt') ?>">
                <span class="product-photo store-preview-photo" role="img" aria-label="<?= e($preview['name']) ?>" style="background-image:url('<?= e($preview['image']) ?>')"></span>
                <span class="product-info">
                    <span class="product-category"><?= e($preview['category']) ?></span>
                    <strong class="store-preview-name"><?= e($preview['name']) ?></strong>
                    <span class="price-row"><?= e($preview['price']) ?></span>
                    <span class="store-preview-link">Lihat di toko <span aria-hidden="true">↗</span></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<section class="membership-banner"><div><span class="eyebrow eyebrow-light">DEPROJEKT CLUB</span><h2>Lebih dari sekadar<br>belanja. Ini komunitas.</h2><p>Benefit spesial, akses lebih awal, dan ruang untuk tumbuh bersama skater lainnya.</p><a class="button button-light" href="<?= e(url('membership')) ?>">Temukan membership <span>↗</span></a></div><img class="member-mark" src="<?= e(url('assets/images/logo.PNG')) ?>" alt="Logo Deprojekt"></section>
<section class="section journal-section"><div class="section-heading"><div><span class="eyebrow">JURNAL DEPROJEKT</span><h2>Catatan dari lintasan.</h2></div><a class="text-link" href="<?= e(url('blog')) ?>">Semua artikel <span>→</span></a></div>
    <?php if (!$posts): ?><p class="muted">Artikel terbaru akan hadir di sini.</p><?php else: ?><div class="article-grid"><?php foreach ($posts as $post): ?><a class="article-card" href="<?= e(url('article/' . $post['slug'])) ?>"><div class="article-image" style="background-image:url('<?= e($post['featured_image'] ?: 'https://images.unsplash.com/photo-1552674605-db6ffd4facb5?auto=format&fit=crop&w=800&q=80') ?>')"></div><span class="eyebrow"><?= e(format_site_datetime($post['published_at'])) ?></span><span class="article-byline">Ditulis oleh <?= e($post['article_author']) ?></span><h3><?= e($post['title']) ?></h3><span class="text-link">Baca artikel →</span></a><?php endforeach; ?></div><?php endif; ?>
</section>
