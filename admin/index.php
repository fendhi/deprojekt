<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$role = current_user()['role'];
$section = (string) ($_GET['section'] ?? (in_array($role, ['editor', 'author'], true) ? 'posts' : 'overview'));
if ($section === 'analytics') {
    redirect('admin?section=posts&view=analytics');
}
$articleView = (string) ($_GET['view'] ?? 'analytics');
if (!in_array($articleView, ['analytics', 'write'], true)) {
    $articleView = 'analytics';
}
if (isset($_GET['edit'])) {
    $articleView = 'write';
}
if (in_array($role, ['editor', 'author'], true) && $section !== 'posts') {
    http_response_code(403);
    exit('You do not have permission to access this section.');
}
$categoryValue = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT);
$selectedCategoryId = is_int($categoryValue) && $categoryValue > 0 ? $categoryValue : null;
$categories = $pdo->query('SELECT id, name FROM product_categories WHERE is_active=1 ORDER BY name')->fetchAll();
$selectedCategory = null;
foreach ($categories as $category) {
    if ((int) $category['id'] === $selectedCategoryId) {
        $selectedCategory = $category;
        break;
    }
}
if ($selectedCategoryId !== null && $selectedCategory === null) {
    $selectedCategoryId = null;
}
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $allowedActions = match ($section) {
        'products' => ['save_product', 'delete_product'],
        'posts' => ['save_post', 'delete_post'],
        'plans' => ['save_plan'],
        default => [],
    };
    if (!in_array($action, $allowedActions, true)) {
        http_response_code(400);
        exit('Invalid admin action.');
    }
    if (in_array($role, ['editor', 'author'], true) && !in_array($action, ['save_post', 'delete_post'], true)) {
        http_response_code(403);
        exit('You do not have permission to perform this action.');
    }
    try {
        if ($action === 'save_product') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $salePrice = $_POST['sale_price'] ?? '';
            if ($name === '' || !is_numeric($_POST['price'] ?? null) || (float) $_POST['price'] < 0 || ($salePrice !== '' && (!is_numeric($salePrice) || (float) $salePrice < 0))) {
                throw new DomainException('Nama dan harga produk wajib diisi.');
            }
            $rawImageUrl = trim((string) ($_POST['image_url'] ?? ''));
            $imageUrl = normalize_image_url($rawImageUrl);
            if ($rawImageUrl !== '' && $imageUrl === null) {
                throw new DomainException('URL gambar tidak valid. Gunakan URL langsung ke file gambar dengan awalan http:// atau https://.');
            }
            $values = [
                $name, slugify($name), trim((string) ($_POST['description'] ?? '')),
                (float) $_POST['price'], ($_POST['sale_price'] ?? '') !== '' ? (float) $_POST['sale_price'] : null,
                max(0, (int) ($_POST['stock'] ?? 0)), $imageUrl,
                filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT) ?: null,
                isset($_POST['is_active']) ? 1 : 0,
            ];
            if ($id) {
                $values[] = $id;
                $stmt = $pdo->prepare('UPDATE products SET name=?, slug=?, description=?, price=?, sale_price=?, stock=?, image_url=?, category_id=?, is_active=? WHERE id=?');
            } else {
                $stmt = $pdo->prepare('INSERT INTO products (name, slug, description, price, sale_price, stock, image_url, category_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            }
            $stmt->execute($values);
            flash('Produk berhasil disimpan.');
        } elseif ($action === 'delete_product') {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([(int) $_POST['id']]);
            flash('Produk berhasil dihapus.');
        } elseif ($action === 'save_post') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) ($_POST['title'] ?? ''));
            if ($title === '') {
                throw new DomainException('Judul artikel wajib diisi.');
            }
            $status = in_array($_POST['status'] ?? '', ['draft', 'published'], true) ? $_POST['status'] : 'draft';
            $publishedAt = $status === 'published'
                ? $pdo->query('SELECT UTC_TIMESTAMP()')->fetchColumn()
                : null;
            $values = [$title, slugify(trim((string) ($_POST['slug'] ?? $title))), trim((string) ($_POST['excerpt'] ?? '')), trim((string) ($_POST['content'] ?? '')), trim((string) ($_POST['featured_image'] ?? '')), trim((string) ($_POST['seo_title'] ?? '')), trim((string) ($_POST['meta_description'] ?? '')), $status, $publishedAt];
            if ($id) {
                array_pop($values);
                $values[] = $status;
                $values[] = $id;
                if ($role === 'author') {
                    $values[] = (int) current_user()['id'];
                    $stmt = $pdo->prepare('UPDATE blog_posts SET title=?, slug=?, excerpt=?, content=?, featured_image=?, seo_title=?, meta_description=?, status=?, published_at=CASE WHEN ? = "published" AND (published_at IS NULL OR published_at > UTC_TIMESTAMP()) THEN UTC_TIMESTAMP() ELSE published_at END WHERE id=? AND author_id=?');
                } else {
                    $stmt = $pdo->prepare('UPDATE blog_posts SET title=?, slug=?, excerpt=?, content=?, featured_image=?, seo_title=?, meta_description=?, status=?, published_at=CASE WHEN ? = "published" AND (published_at IS NULL OR published_at > UTC_TIMESTAMP()) THEN UTC_TIMESTAMP() ELSE published_at END WHERE id=?');
                }
            } else {
                $values[] = (int) current_user()['id'];
                $stmt = $pdo->prepare('INSERT INTO blog_posts (title, slug, excerpt, content, featured_image, seo_title, meta_description, status, published_at, author_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            }
            $stmt->execute($values);
            flash('Artikel berhasil disimpan.');
        } elseif ($action === 'delete_post') {
            if ($role === 'author') {
                $delete = $pdo->prepare('DELETE FROM blog_posts WHERE id = ? AND author_id = ?');
                $delete->execute([(int) $_POST['id'], (int) current_user()['id']]);
            } else {
                $delete = $pdo->prepare('DELETE FROM blog_posts WHERE id = ?');
                $delete->execute([(int) $_POST['id']]);
            }
            flash('Artikel berhasil dihapus.');
        } elseif ($action === 'save_plan') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name === '' || !is_numeric($_POST['price'] ?? null) || (float) $_POST['price'] < 0) {
                throw new DomainException('Nama paket dan harga wajib diisi.');
            }
            $values = [$name, (float) $_POST['price'], max(0, (int) ($_POST['duration_days'] ?? 0)), trim((string) ($_POST['benefits'] ?? '')), trim((string) ($_POST['description'] ?? '')), isset($_POST['is_active']) ? 1 : 0];
            if ($id) {
                $values[] = $id;
                $stmt = $pdo->prepare('UPDATE membership_plans SET name=?, price=?, duration_days=?, benefits=?, description=?, is_active=? WHERE id=?');
            } else {
                $stmt = $pdo->prepare('INSERT INTO membership_plans (name, price, duration_days, benefits, description, is_active) VALUES (?, ?, ?, ?, ?, ?)');
            }
            $stmt->execute($values);
            flash('Paket membership berhasil disimpan.');
        }
    } catch (DomainException $exception) {
        flash($exception->getMessage(), 'error');
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '23000') {
            throw $exception;
        }
        flash('Data gagal disimpan karena nama/slug tersebut sudah digunakan.', 'error');
    }
    $returnQuery = ['section' => $section];
    if ($section === 'posts') {
        $returnQuery['view'] = 'write';
    }
    if ($section === 'products' && $selectedCategoryId !== null) {
        $returnQuery['category'] = $selectedCategoryId;
    }
    redirect('admin?' . http_build_query($returnQuery));
}

$productSql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON c.id=p.category_id';
$productParams = [];
if ($selectedCategoryId !== null) {
    $productSql .= ' WHERE p.category_id = ?';
    $productParams[] = $selectedCategoryId;
}
$productSql .= ' ORDER BY p.created_at DESC';
$productsQuery = $pdo->prepare($productSql);
$productsQuery->execute($productParams);
$products = $productsQuery->fetchAll();
$postsQuery = $role === 'author'
    ? $pdo->prepare('SELECT id, title, status, published_at FROM blog_posts WHERE author_id = ? ORDER BY created_at DESC')
    : $pdo->prepare('SELECT id, title, status, published_at FROM blog_posts ORDER BY created_at DESC');
$postsQuery->execute($role === 'author' ? [(int) current_user()['id']] : []);
$posts = $postsQuery->fetchAll();
$plans = $pdo->query('SELECT * FROM membership_plans ORDER BY sort_order, id')->fetchAll();
$metrics = [
    'products' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'members' => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE role="customer"')->fetchColumn(),
    'posts' => (int) $pdo->query('SELECT COUNT(*) FROM blog_posts')->fetchColumn(),
    'orders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
];
$articleAnalytics = [];
$articleAnalyticsTotals = [
    'views' => 0,
    'post_likes' => 0,
    'comments' => 0,
    'comment_likes' => 0,
    'interactions' => 0,
];
if ($section === 'posts' && $articleView === 'analytics') {
    $analyticsSql = 'SELECT p.id, p.title, p.slug, p.status, p.published_at, p.view_count,
            COALESCE(pl.like_count, 0) AS post_likes,
            COALESCE(c.comment_count, 0) AS comments,
            COALESCE(cl.like_count, 0) AS comment_likes
         FROM blog_posts p
         LEFT JOIN (
            SELECT post_id, COUNT(*) AS like_count
            FROM blog_post_likes
            GROUP BY post_id
         ) pl ON pl.post_id = p.id
         LEFT JOIN (
            SELECT post_id, COUNT(*) AS comment_count
            FROM blog_comments
            WHERE status = "approved" AND deleted_at IS NULL
            GROUP BY post_id
         ) c ON c.post_id = p.id
         LEFT JOIN (
            SELECT c.post_id, COUNT(*) AS like_count
            FROM blog_comment_likes cl
            INNER JOIN blog_comments c ON c.id = cl.comment_id
            WHERE c.status = "approved" AND c.deleted_at IS NULL
            GROUP BY c.post_id
         ) cl ON cl.post_id = p.id
         ';
    if ($role === 'author') {
        $analyticsSql .= 'WHERE p.author_id = ? ';
    }
    $analyticsSql .= 'ORDER BY p.view_count DESC, p.title ASC';
    $analyticsQuery = $pdo->prepare($analyticsSql);
    $analyticsQuery->execute($role === 'author' ? [(int) current_user()['id']] : []);
    $articleAnalytics = $analyticsQuery->fetchAll();
    foreach ($articleAnalytics as &$item) {
        $item['view_count'] = (int) $item['view_count'];
        $item['post_likes'] = (int) $item['post_likes'];
        $item['comments'] = (int) $item['comments'];
        $item['comment_likes'] = (int) $item['comment_likes'];
        $item['interactions'] = $item['post_likes'] + $item['comments'] + $item['comment_likes'];
        $articleAnalyticsTotals['views'] += $item['view_count'];
        $articleAnalyticsTotals['post_likes'] += $item['post_likes'];
        $articleAnalyticsTotals['comments'] += $item['comments'];
        $articleAnalyticsTotals['comment_likes'] += $item['comment_likes'];
        $articleAnalyticsTotals['interactions'] += $item['interactions'];
    }
    unset($item);
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin | <?= e($config['site_name']) ?></title><link rel="icon" type="image/png" href="<?= e(url('assets/images/logo.PNG?v=deprojekt-favicon-v1')) ?>"><link rel="apple-touch-icon" href="<?= e(url('assets/images/logo.PNG?v=deprojekt-favicon-v1')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/site.css?v=deprojekt-membership-logo-v1')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/roda-theme.css?v=deprojekt-article-community-v4')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin-responsive.css?v=admin-product-thumbnails-v1')) ?>"></head><body class="admin-body">
<aside class="admin-sidebar">
    <a class="brand brand-footer" href="<?= e(url()) ?>"><img class="brand-logo" src="<?= e(url('assets/images/logo.PNG')) ?>" alt=""><span>DE<span class="brand-light">PROJEKT</span></span></a>
    <span class="admin-label">WORKSPACE</span>
    <?php if (!in_array($role, ['editor', 'author'], true)): ?>
        <a class="<?= $section === 'overview' ? 'selected' : '' ?>" href="<?= e(url('admin')) ?>">◫ &nbsp; Ringkasan</a>
        <details class="admin-nav-group" data-nav-group="products">
            <summary class="<?= $section === 'products' ? 'selected' : '' ?>">◈ &nbsp; Produk</summary>
            <nav class="admin-subnav" aria-label="Kategori produk">
                <a class="<?= $section === 'products' && $selectedCategoryId === null ? 'selected' : '' ?>" href="<?= e(url('admin?section=products')) ?>">Semua produk</a>
                <?php foreach ($categories as $category): ?>
                    <a class="<?= $section === 'products' && $selectedCategoryId === (int) $category['id'] ? 'selected' : '' ?>" href="<?= e(url('admin?section=products&category=' . (int) $category['id'])) ?>"><?= e($category['name']) ?></a>
                <?php endforeach; ?>
            </nav>
        </details>
    <?php endif; ?>
    <details class="admin-nav-group" data-nav-group="articles" <?= $section === 'posts' ? 'open' : '' ?>>
        <summary class="<?= $section === 'posts' ? 'selected' : '' ?>">▤ &nbsp; Artikel</summary>
        <nav class="admin-subnav" aria-label="Menu artikel">
            <a class="<?= $section === 'posts' && $articleView === 'analytics' ? 'selected' : '' ?>" href="<?= e(url('admin?section=posts&view=analytics')) ?>">Analytics</a>
            <a class="<?= $section === 'posts' && $articleView === 'write' ? 'selected' : '' ?>" href="<?= e(url('admin?section=posts&view=write')) ?>">Tulis artikel</a>
        </nav>
    </details>
    <?php if (!in_array($role, ['editor', 'author'], true)): ?>
        <details class="admin-nav-group" data-nav-group="membership">
            <summary class="<?= $section === 'plans' ? 'selected' : '' ?>">✳ &nbsp; Membership</summary>
            <nav class="admin-subnav" aria-label="Menu membership">
                <a class="<?= $section === 'plans' ? 'selected' : '' ?>" href="<?= e(url('admin?section=plans')) ?>">Kelola paket</a>
                <a href="<?= e(url('admin/membership.php')) ?>">Kelola member</a>
            </nav>
        </details>
    <?php endif; ?>
    <a href="<?= e(url()) ?>">← &nbsp; Lihat website</a>
    <div class="admin-user"><?= e(current_user()['name']) ?><span><?= e(ucfirst(str_replace('_', ' ', current_user()['role']))) ?></span><form method="post" action="<?= e(url('logout')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button type="submit">Keluar</button></form></div>
</aside>
<main class="admin-main"><?php if ($flashMessage = take_flash()): ?><div class="flash flash-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?><div class="admin-heading"><div><span class="eyebrow">DEPROJEKT / ADMIN</span><h1><?= e($section === 'overview' ? 'Ringkasan' : ($section === 'posts' ? ($articleView === 'analytics' ? 'Analytics artikel' : 'Tulis artikel') : ucfirst($section))) ?></h1></div></div>
<?php if ($section === 'overview'): ?><div class="metric-grid"><?php foreach (['products'=>'Produk','members'=>'Member','posts'=>'Artikel','orders'=>'Pesanan'] as $key=>$label): ?><div class="metric-card"><span><?= e($label) ?></span><strong><?= $metrics[$key] ?></strong><small>Data tersimpan</small></div><?php endforeach; ?></div><div class="admin-panel"><div class="panel-heading"><h2>Mulai kelola toko</h2><a href="<?= e(url('shop')) ?>">Lihat katalog →</a></div><p>Kelola koleksi produk, artikel jurnal, dan paket membership dari satu tempat.</p><div class="admin-shortcuts"><a href="<?= e(url('admin?section=products')) ?>">Kelola produk →</a><a href="<?= e(url('admin?section=posts&view=write')) ?>">Tulis artikel →</a><a href="<?= e(url('admin?section=plans')) ?>">Atur paket →</a></div></div>
<?php elseif ($section === 'products'): ?>
    <?php
    $editingProduct = null;
    foreach ($products as $item) {
        if ((int) $item['id'] === (int) ($_GET['edit'] ?? 0)) {
            $editingProduct = $item;
            break;
        }
    }
    $productCategoryId = $editingProduct['category_id'] ?? $selectedCategoryId;
    ?>
    <div class="admin-panel">
        <div class="panel-heading">
            <h2><?= $selectedCategory ? e($selectedCategory['name']) . ' · ' : '' ?>Produk (<?= count($products) ?>)</h2>
            <?php if (!$editingProduct): ?>
                <button class="button button-dark" type="button" data-open-modal="product-modal" aria-haspopup="dialog" aria-controls="product-modal">Tambah produk <span>+</span></button>
            <?php endif; ?>
        </div>
        <?php if (!$products): ?>
            <div class="empty-state">Belum ada produk<?= $selectedCategory ? ' dalam kategori ini.' : '.' ?></div>
        <?php else: ?>
            <div class="admin-table">
                <?php foreach ($products as $item): ?>
                    <div class="table-row">
                        <span class="admin-product-item">
                            <?php if (!empty($item['image_url'])): ?>
                                <img class="admin-product-thumbnail" src="<?= e($item['image_url']) ?>" alt="<?= e('Gambar ' . $item['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="admin-product-thumbnail admin-product-thumbnail-empty" role="img" aria-label="Gambar produk belum tersedia">Tanpa gambar</span>
                            <?php endif; ?>
                            <span class="admin-product-copy"><strong><?= e($item['name']) ?></strong><small><?= e($item['category_name'] ?? 'Tanpa kategori') ?> · <?= money($item['price']) ?></small></span>
                        </span>
                        <span class="row-actions">
                            <a href="<?= e(url('admin?section=products' . ($selectedCategoryId !== null ? '&category=' . $selectedCategoryId : '') . '&edit=' . (int) $item['id'])) ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Hapus produk ini?')">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button>Hapus</button>
                            </form>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <dialog class="admin-modal" id="product-modal" aria-labelledby="product-modal-title" <?= $editingProduct ? 'data-open-on-load' : '' ?>>
        <div class="admin-modal-content">
            <div class="admin-modal-header">
                <div>
                    <span class="eyebrow">DEPROJEKT / PRODUK</span>
                    <h2 id="product-modal-title"><?= $editingProduct ? 'Edit produk' : 'Tambah produk' ?></h2>
                </div>
                <button class="admin-modal-close" type="button" data-close-modal aria-label="Tutup pop-up">×</button>
            </div>
            <form method="post" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_product">
                <input type="hidden" name="id" value="<?= (int) ($editingProduct['id'] ?? 0) ?>">
                <label>Nama produk<input required name="name" value="<?= e($editingProduct['name'] ?? '') ?>"></label>
                <label>Harga<input required type="number" name="price" min="0" value="<?= e($editingProduct['price'] ?? '') ?>"></label>
                <label>Harga diskon<input type="number" name="sale_price" min="0" value="<?= e($editingProduct['sale_price'] ?? '') ?>"></label>
                <label>Stok<input type="number" name="stock" min="0" value="<?= e($editingProduct['stock'] ?? 0) ?>"></label>
                <label>Kategori
                    <select name="category_id">
                        <option value="" <?= !$productCategoryId ? 'selected' : '' ?>>Pilih kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (int) $productCategoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>URL gambar<input name="image_url" type="url" value="<?= e($editingProduct['image_url'] ?? '') ?>" placeholder="https://..."></label>
                <label class="wide">Deskripsi<textarea name="description" rows="4"><?= e($editingProduct['description'] ?? '') ?></textarea></label>
                <label class="check-label"><input type="checkbox" name="is_active" <?= !isset($editingProduct['is_active']) || $editingProduct['is_active'] ? 'checked' : '' ?>> Aktif di katalog</label>
                <button class="button button-dark" type="submit">Simpan produk</button>
            </form>
        </div>
    </dialog>
<?php elseif ($section === 'posts' && $articleView === 'analytics'): ?>
    <div class="admin-panel article-analytics-panel" id="article-analytics">
        <div class="panel-heading"><h2>Analytics artikel</h2><span><?= count($articleAnalytics) ?> artikel</span></div>
        <div class="metric-grid analytics-metric-grid">
            <div class="metric-card"><span>Total tayangan</span><strong><?= number_format($articleAnalyticsTotals['views'], 0, ',', '.') ?></strong><small>Akumulasi kunjungan halaman</small></div>
            <div class="metric-card"><span>Suka artikel</span><strong><?= number_format($articleAnalyticsTotals['post_likes'], 0, ',', '.') ?></strong><small>Reaksi pada artikel</small></div>
            <div class="metric-card"><span>Komentar aktif</span><strong><?= number_format($articleAnalyticsTotals['comments'], 0, ',', '.') ?></strong><small>Termasuk balasan, tidak termasuk yang dihapus</small></div>
            <div class="metric-card"><span>Suka komentar</span><strong><?= number_format($articleAnalyticsTotals['comment_likes'], 0, ',', '.') ?></strong><small>Reaksi pada komentar aktif</small></div>
            <div class="metric-card"><span>Total interaksi</span><strong><?= number_format($articleAnalyticsTotals['interactions'], 0, ',', '.') ?></strong><small>Suka artikel + komentar + suka komentar</small></div>
        </div>
        <?php if (!$articleAnalytics): ?>
            <div class="empty-state">Belum ada data artikel untuk ditampilkan.</div>
        <?php else: ?>
            <div class="analytics-table-scroll">
                <table class="analytics-table">
                    <thead><tr><th>Artikel</th><th>Status</th><th>Tayangan</th><th>Suka artikel</th><th>Komentar</th><th>Suka komentar</th><th>Total interaksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($articleAnalytics as $item): ?>
                            <tr>
                                <td class="analytics-article-title">
                                    <?php if ($item['status'] === 'published' && $item['published_at'] && strtotime($item['published_at'] . ' UTC') <= time()): ?>
                                        <a href="<?= e(url('article/' . $item['slug'])) ?>"><?= e($item['title']) ?></a>
                                    <?php else: ?>
                                        <?= e($item['title']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(ucfirst($item['status'])) ?></td>
                                <td><?= number_format($item['view_count'], 0, ',', '.') ?></td>
                                <td><?= number_format($item['post_likes'], 0, ',', '.') ?></td>
                                <td><?= number_format($item['comments'], 0, ',', '.') ?></td>
                                <td><?= number_format($item['comment_likes'], 0, ',', '.') ?></td>
                                <td><strong><?= number_format($item['interactions'], 0, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php elseif ($section === 'posts'): ?>
    <div class="admin-panel"><h2><?= isset($_GET['edit']) ? 'Edit artikel' : 'Tulis artikel' ?></h2><?php $editing = null; foreach ($posts as $item) { if ((int)$item['id'] === (int)($_GET['edit'] ?? 0)) $editing = $pdo->prepare('SELECT * FROM blog_posts WHERE id=?'); if ((int)$item['id'] === (int)($_GET['edit'] ?? 0)) { $editing->execute([(int)$item['id']]); $editing = $editing->fetch(); } } ?><form method="post" class="admin-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_post"><input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>"><label>Judul<input required name="title" value="<?= e($editing['title'] ?? '') ?>"></label><label>Slug<input name="slug" value="<?= e($editing['slug'] ?? '') ?>"></label><label class="wide">Ringkasan<textarea name="excerpt" rows="2"><?= e($editing['excerpt'] ?? '') ?></textarea></label><label>Gambar URL<input type="url" name="featured_image" value="<?= e($editing['featured_image'] ?? '') ?>"></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published" <?= ($editing['status'] ?? '')==='published'?'selected':'' ?>>Publikasikan</option></select></label><label>SEO title<input name="seo_title" value="<?= e($editing['seo_title'] ?? '') ?>"></label><label>Meta description<input name="meta_description" maxlength="320" value="<?= e($editing['meta_description'] ?? '') ?>"></label><label class="wide">Isi artikel<textarea name="content" rows="12"><?= e($editing['content'] ?? '') ?></textarea></label><button class="button button-dark" type="submit">Simpan artikel</button></form></div><div class="admin-panel"><h2>Artikel</h2><div class="admin-table"><?php foreach ($posts as $item): ?>    <div class="table-row"><span><strong><?= e($item['title']) ?></strong><small><?= e(ucfirst($item['status'])) ?> · <?= e($item['published_at'] ? format_site_datetime($item['published_at'], 'd M Y H:i') : 'Belum dijadwalkan') ?></small></span><span class="row-actions"><a href="<?= e(url('admin?section=posts&view=write&edit='.(int)$item['id'])) ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus artikel ini?')"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_post"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button>Hapus</button></form></span></div><?php endforeach; ?></div></div>
<?php elseif ($section === 'plans'): ?>
    <?php
    $editingPlan = null;
    foreach ($plans as $item) {
        if ((int) $item['id'] === (int) ($_GET['edit'] ?? 0)) {
            $editingPlan = $item;
            break;
        }
    }
    ?>
    <div class="admin-panel">
        <div class="panel-heading">
            <h2>Paket membership</h2>
            <?php if (!$editingPlan): ?>
                <button class="button button-dark" type="button" data-open-modal="plan-modal" aria-haspopup="dialog" aria-controls="plan-modal">Tambah paket <span>+</span></button>
            <?php endif; ?>
        </div>
        <div class="admin-table">
            <?php foreach ($plans as $plan): ?>
                <div class="table-row">
                    <span><strong><?= e($plan['name']) ?></strong><small><?= money($plan['price']) ?> · <?= (int) $plan['duration_days'] ? (int) $plan['duration_days'] . ' hari' : 'Tanpa batas waktu' ?></small></span>
                    <a href="<?= e(url('admin?section=plans&edit=' . (int) $plan['id'])) ?>">Edit</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <dialog class="admin-modal" id="plan-modal" aria-labelledby="plan-modal-title" <?= $editingPlan ? 'data-open-on-load' : '' ?>>
        <div class="admin-modal-content">
            <div class="admin-modal-header">
                <div>
                    <span class="eyebrow">DEPROJEKT / MEMBERSHIP</span>
                    <h2 id="plan-modal-title"><?= $editingPlan ? 'Edit paket' : 'Tambah paket membership' ?></h2>
                </div>
                <button class="admin-modal-close" type="button" data-close-modal aria-label="Tutup pop-up">×</button>
            </div>
            <form method="post" class="admin-form">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_plan">
                <input type="hidden" name="id" value="<?= (int) ($editingPlan['id'] ?? 0) ?>">
                <label>Nama paket<input required name="name" value="<?= e($editingPlan['name'] ?? '') ?>"></label>
                <label>Harga<input required type="number" name="price" min="0" value="<?= e($editingPlan['price'] ?? '') ?>"></label>
                <label>Durasi (hari, 0 = tanpa batas)<input type="number" name="duration_days" min="0" value="<?= e($editingPlan['duration_days'] ?? 0) ?>"></label>
                <label class="wide">Deskripsi<input name="description" value="<?= e($editingPlan['description'] ?? '') ?>"></label>
                <label class="wide">Benefit (satu per baris)<textarea name="benefits" rows="4"><?= e($editingPlan['benefits'] ?? '') ?></textarea></label>
                <label class="check-label"><input type="checkbox" name="is_active" <?= !isset($editingPlan['is_active']) || $editingPlan['is_active'] ? 'checked' : '' ?>> Aktif</label>
                <button class="button button-dark" type="submit">Simpan paket</button>
            </form>
        </div>
    </dialog>
<?php else: ?><div class="empty-state">Bagian admin tidak tersedia.</div><?php endif; ?></main>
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

document.querySelectorAll('[data-open-modal]').forEach((button) => {
    button.addEventListener('click', () => {
        const modalId = button.getAttribute('data-open-modal');
        const dialog = modalId ? document.getElementById(modalId) : null;
        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
        }
    });
});

document.querySelectorAll('.admin-modal').forEach((dialog) => {
    dialog.querySelector('[data-close-modal]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    if (dialog.hasAttribute('data-open-on-load')) {
        dialog.showModal();
    }
});
</script>
</body></html>
