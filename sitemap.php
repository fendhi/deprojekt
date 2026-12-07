<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$base = preg_match('#^https?://#i', $config['base_url'])
    ? rtrim($config['base_url'], '/')
    : rtrim(absolute_url(), '/');
echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach (['', 'shop', 'membership', 'blog'] as $static) {
    echo '<url><loc>' . e($base . '/' . $static) . '</loc></url>';
}
$posts = $pdo->query('SELECT slug, updated_at FROM blog_posts WHERE status="published" AND published_at<=UTC_TIMESTAMP()')->fetchAll();
foreach ($posts as $post) {
    echo '<url><loc>' . e($base . '/article/' . rawurlencode($post['slug'])) . '</loc><lastmod>' . e(format_site_datetime($post['updated_at'], DATE_W3C)) . '</lastmod></url>';
}
echo '</urlset>';
