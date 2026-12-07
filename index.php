<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/blog.php';

$requestPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$basePath = trim($config['base_url'], '/');
if ($basePath !== '' && ($requestPath === '/' . $basePath || str_starts_with($requestPath, '/' . $basePath . '/'))) {
    $requestPath = substr($requestPath, strlen($basePath) + 1);
}
$path = trim((string) ($_GET['path'] ?? $requestPath), '/');
$path = preg_replace('#^index\.php/?#', '', $path) ?? '';
$segments = array_values(array_filter(explode('/', $path), 'strlen'));
$page = $segments[0] ?? 'home';
$slug = $segments[1] ?? '';

function render(string $title, string $view, array $data = []): void
{
    global $config, $page;
    extract($data, EXTR_SKIP);
    $showWebchat = !in_array($page, ['shop', 'product'], true);
    $navigationSection = $view === 'shop' ? 'products' : (in_array($view, ['blog', 'article'], true) ? 'journal' : '');
    $pageTitle = $title;
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/views/' . $view . '.php';
    require __DIR__ . '/includes/footer.php';
}

if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $rateKey = hash('sha256', strtolower((string) ($email ?: 'invalid')) . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $rateLimit = $pdo->prepare('SELECT attempts, window_started_at, locked_until FROM login_attempts WHERE identifier_hash = ?');
    $rateLimit->execute([$rateKey]);
    $attemptState = $rateLimit->fetch();
    if ($attemptState && $attemptState['locked_until'] && strtotime($attemptState['locked_until'] . ' UTC') > time()) {
        flash('Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.', 'error');
        redirect('login');
    }
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? AND status = "active" LIMIT 1');
    $stmt->execute([$email ?: '']);
    $user = $stmt->fetch();
    if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        $pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$rateKey]);
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        $target = $_SESSION['after_login'] ?? ($user['role'] === 'customer' ? 'dashboard' : 'admin');
        unset($_SESSION['after_login']);
        $targetPath = ltrim((string) parse_url($target, PHP_URL_PATH), '/');
        $basePath = trim($config['base_url'], '/');
        if ($basePath !== '' && str_starts_with($targetPath, $basePath . '/')) {
            $targetPath = substr($targetPath, strlen($basePath) + 1);
        }
        redirect($targetPath);
    }
    if ($attemptState && strtotime($attemptState['window_started_at'] . ' UTC') < time() - 900) {
        $pdo->prepare('DELETE FROM login_attempts WHERE identifier_hash = ?')->execute([$rateKey]);
        $attemptState = null;
    }
    $attempts = (int) ($attemptState['attempts'] ?? 0) + 1;
    $pdo->prepare(
        'INSERT INTO login_attempts (identifier_hash, attempts, window_started_at, locked_until) VALUES (?, ?, UTC_TIMESTAMP(), ?) ON DUPLICATE KEY UPDATE attempts = VALUES(attempts), window_started_at = IF(attempts = 1, UTC_TIMESTAMP(), window_started_at), locked_until = VALUES(locked_until)'
    )->execute([$rateKey, $attempts, $attempts >= 5 ? gmdate('Y-m-d H:i:s', time() + 900) : null]);
    flash('Email atau kata sandi tidak cocok.', 'error');
    redirect('login');
}

if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = (string) ($_POST['password'] ?? '');
    $planValue = trim((string) ($_POST['plan_id'] ?? ''));
    $planId = $planValue === '' ? null : filter_var($planValue, FILTER_VALIDATE_INT);
    if ($name === '' || !$email || strlen($password) < 10) {
        flash('Isi nama dan email dengan benar. Kata sandi minimal 10 karakter.', 'error');
        redirect('register');
    }
    if ($planValue !== '' && (!$planId || $planId < 1)) {
        flash('Pilihan paket membership tidak valid.', 'error');
        redirect('register');
    }

    try {
        $pdo->beginTransaction();
        if ($planId !== null) {
            $plan = $pdo->prepare('SELECT id FROM membership_plans WHERE id = ? AND is_active = 1 FOR UPDATE');
            $plan->execute([$planId]);
            if (!$plan->fetchColumn()) {
                throw new DomainException('Paket membership tidak tersedia. Silakan pilih paket lain.');
            }
        }

        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "customer")');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int) $pdo->lastInsertId();
        if ($planId !== null) {
            $membership = $pdo->prepare('INSERT INTO memberships (user_id, plan_id, status) VALUES (?, ?, "pending")');
            $membership->execute([$userId, $planId]);
        }
        $pdo->commit();

        flash($planId !== null
            ? 'Akun berhasil dibuat. Permohonan membership Anda menunggu persetujuan admin. Silakan masuk.'
            : 'Akun berhasil dibuat. Silakan masuk.');
        redirect('login');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof DomainException) {
            flash($exception->getMessage(), 'error');
            redirect('register');
        }
        if ($exception instanceof PDOException && (string) $exception->getCode() === '23000') {
            flash('Email tersebut sudah terdaftar.', 'error');
            redirect('register');
        }
        throw $exception;
    }
}

if ($page === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    verify_csrf();
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('');
}

if ($page === 'article' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $isJsonRequest = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
    $respondWithJson = static function (array $payload, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    };

    verify_csrf();
    if (!has_member_access()) {
        if ($isJsonRequest) {
            $respondWithJson(['success' => false, 'message' => 'Membership aktif diperlukan untuk ikut berdiskusi.'], 403);
        }
        flash('Membership aktif diperlukan untuk ikut berdiskusi.', 'error');
        redirect(current_user() ? 'membership' : 'register');
    }

    $postStmt = $pdo->prepare('SELECT id, slug FROM blog_posts WHERE slug = ? AND status = "published" AND published_at <= UTC_TIMESTAMP()');
    $postStmt->execute([$slug]);
    $post = $postStmt->fetch();
    if (!$post) {
        if ($isJsonRequest) {
            $respondWithJson(['success' => false, 'message' => 'Artikel tidak ditemukan.'], 404);
        }
        http_response_code(404);
        exit('Artikel tidak ditemukan.');
    }

    $postId = (int) $post['id'];
    $userId = (int) current_user()['id'];
    $redirectPath = 'article/' . $post['slug'] . '#discussion';
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'toggle_post_like') {
            $like = $pdo->prepare('INSERT IGNORE INTO blog_post_likes (post_id, user_id) VALUES (?, ?)');
            $like->execute([$postId, $userId]);
            if ($like->rowCount() === 0) {
                $pdo->prepare('DELETE FROM blog_post_likes WHERE post_id = ? AND user_id = ?')->execute([$postId, $userId]);
                $liked = false;
            } else {
                $liked = true;
            }
            $likeCount = $pdo->prepare('SELECT COUNT(*) FROM blog_post_likes WHERE post_id = ?');
            $likeCount->execute([$postId]);
            $count = (int) $likeCount->fetchColumn();
            if ($isJsonRequest) {
                $respondWithJson(['success' => true, 'liked' => $liked, 'count' => $count, 'kind' => 'post']);
            }
            flash($liked ? 'Anda menyukai artikel ini.' : 'Reaksi suka pada artikel dibatalkan.');
        } elseif ($action === 'toggle_comment_like') {
            $commentId = filter_var($_POST['comment_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$commentId || $commentId < 1) {
                throw new DomainException('Komentar tidak valid.');
            }
            $commentCheck = $pdo->prepare('SELECT id FROM blog_comments WHERE id = ? AND post_id = ? AND status = "approved" AND deleted_at IS NULL');
            $commentCheck->execute([$commentId, $postId]);
            if (!$commentCheck->fetchColumn()) {
                throw new DomainException('Komentar tidak ditemukan.');
            }
            $like = $pdo->prepare('INSERT IGNORE INTO blog_comment_likes (comment_id, user_id) VALUES (?, ?)');
            $like->execute([$commentId, $userId]);
            if ($like->rowCount() === 0) {
                $pdo->prepare('DELETE FROM blog_comment_likes WHERE comment_id = ? AND user_id = ?')->execute([$commentId, $userId]);
                $liked = false;
            } else {
                $liked = true;
            }
            $likeCount = $pdo->prepare('SELECT COUNT(*) FROM blog_comment_likes WHERE comment_id = ?');
            $likeCount->execute([$commentId]);
            $count = (int) $likeCount->fetchColumn();
            if ($isJsonRequest) {
                $respondWithJson(['success' => true, 'liked' => $liked, 'count' => $count, 'kind' => 'comment', 'id' => (int) $commentId]);
            }
            flash($liked ? 'Anda menyukai komentar ini.' : 'Reaksi suka pada komentar dibatalkan.');
        } elseif ($action === 'add_comment') {
            $body = trim((string) ($_POST['body'] ?? ''));
            if (strlen($body) > 5000) {
                throw new DomainException('Komentar maksimal 5.000 karakter.');
            }

            $parentValue = trim((string) ($_POST['parent_comment_id'] ?? ''));
            $parentId = $parentValue === '' ? null : filter_var($parentValue, FILTER_VALIDATE_INT);
            if ($parentValue !== '' && (!$parentId || $parentId < 1)) {
                throw new DomainException('Komentar balasan tidak valid.');
            }
            if ($parentId !== null) {
                $parentCheck = $pdo->prepare('SELECT id FROM blog_comments WHERE id = ? AND post_id = ? AND status = "approved" AND deleted_at IS NULL');
                $parentCheck->execute([$parentId, $postId]);
                if (!$parentCheck->fetchColumn()) {
                    throw new DomainException('Komentar yang akan dibalas tidak ditemukan.');
                }
            }

            $imageFile = $_FILES['image'] ?? null;
            $uploadError = is_array($imageFile) ? (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            $hasImage = $uploadError !== UPLOAD_ERR_NO_FILE;
            if ($body === '' && !$hasImage) {
                throw new DomainException('Tulis komentar atau pilih gambar terlebih dahulu.');
            }

            $imagePath = null;
            $storedImagePath = null;
            if ($hasImage) {
                $imagePath = store_blog_comment_image($imageFile);
                $storedImagePath = $imagePath;
            }

            $insert = $pdo->prepare('INSERT INTO blog_comments (post_id, parent_comment_id, user_id, author_name, body, image_path, status) VALUES (?, ?, ?, ?, ?, ?, "approved")');
            try {
                $insert->execute([$postId, $parentId, $userId, (string) current_user()['name'], $body, $imagePath]);
            } catch (PDOException $exception) {
                if ($storedImagePath !== null) {
                    remove_blog_comment_image($storedImagePath);
                }
                throw $exception;
            }
            flash($parentId === null ? 'Komentar berhasil ditambahkan.' : 'Balasan berhasil ditambahkan.');
        } elseif ($action === 'edit_comment') {
            $commentId = filter_var($_POST['comment_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$commentId || $commentId < 1) {
                throw new DomainException('Komentar tidak valid.');
            }

            $commentQuery = $pdo->prepare('SELECT id, user_id, body, image_path FROM blog_comments WHERE id = ? AND post_id = ? AND status = "approved" AND deleted_at IS NULL');
            $commentQuery->execute([$commentId, $postId]);
            $comment = $commentQuery->fetch(PDO::FETCH_ASSOC);
            if (!$comment || (int) $comment['user_id'] !== $userId) {
                throw new DomainException('Anda hanya dapat mengedit komentar milik sendiri.');
            }

            $body = trim((string) ($_POST['body'] ?? ''));
            if (strlen($body) > 5000) {
                throw new DomainException('Komentar maksimal 5.000 karakter.');
            }

            $imageFile = $_FILES['image'] ?? null;
            $uploadError = is_array($imageFile) ? (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            $hasImage = $uploadError !== UPLOAD_ERR_NO_FILE;
            $removeImage = isset($_POST['remove_image']) && (string) $_POST['remove_image'] === '1';
            $imagePath = $hasImage ? store_blog_comment_image($imageFile) : ($removeImage ? null : $comment['image_path']);
            if ($body === '' && $imagePath === null) {
                if ($hasImage) {
                    remove_blog_comment_image($imagePath);
                }
                throw new DomainException('Komentar harus memiliki teks atau gambar.');
            }

            try {
                $update = $pdo->prepare('UPDATE blog_comments SET body = ?, image_path = ? WHERE id = ? AND post_id = ? AND user_id = ?');
                $update->execute([$body, $imagePath, $commentId, $postId, $userId]);
            } catch (PDOException $exception) {
                if ($hasImage) {
                    remove_blog_comment_image($imagePath);
                }
                throw $exception;
            }

            if ($comment['image_path'] !== $imagePath && !remove_blog_comment_image($comment['image_path'])) {
                flash('Komentar diperbarui, tetapi gambar lama gagal dihapus.', 'error');
            } else {
                flash('Komentar berhasil diperbarui.');
            }
        } elseif ($action === 'delete_comment') {
            $commentId = filter_var($_POST['comment_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$commentId || $commentId < 1) {
                throw new DomainException('Komentar tidak valid.');
            }

            $commentQuery = $pdo->prepare('SELECT id, user_id, image_path FROM blog_comments WHERE id = ? AND post_id = ? AND status = "approved" AND deleted_at IS NULL');
            $commentQuery->execute([$commentId, $postId]);
            $comment = $commentQuery->fetch(PDO::FETCH_ASSOC);
            if (!$comment || (int) $comment['user_id'] !== $userId) {
                throw new DomainException('Anda hanya dapat menghapus komentar milik sendiri.');
            }

            $pdo->beginTransaction();
            try {
                $softDelete = $pdo->prepare('UPDATE blog_comments SET body = "", deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND post_id = ? AND user_id = ? AND deleted_at IS NULL');
                $softDelete->execute([$commentId, $postId, $userId]);
                if ($softDelete->rowCount() !== 1) {
                    throw new DomainException('Komentar tidak dapat dihapus.');
                }
                $pdo->prepare('DELETE FROM blog_comment_likes WHERE comment_id = ?')->execute([$commentId]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            $imageRemoved = remove_blog_comment_image($comment['image_path']);
            if ($imageRemoved && $comment['image_path'] !== null) {
                $pdo->prepare('UPDATE blog_comments SET image_path = NULL WHERE id = ? AND deleted_at IS NOT NULL')->execute([$commentId]);
            }
            flash(
                $imageRemoved ? 'Komentar dihapus. Waktu penghapusannya ditampilkan di diskusi.' : 'Komentar dihapus, tetapi gambar lama gagal dibersihkan.',
                $imageRemoved ? 'success' : 'error'
            );
        } else {
            http_response_code(400);
            exit('Aksi artikel tidak valid.');
        }
    } catch (DomainException $exception) {
        if ($isJsonRequest) {
            $respondWithJson(['success' => false, 'message' => $exception->getMessage()], 422);
        }
        flash($exception->getMessage(), 'error');
    } catch (BlogCommentImageStorageException $exception) {
        error_log($exception->getMessage());
        flash('Server tidak dapat menyimpan gambar komentar saat ini.', 'error');
    }

    redirect($redirectPath);
}

if ($page === 'cart' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!has_member_access()) {
        flash('Membership aktif diperlukan untuk melihat harga dan menambahkan produk ke keranjang.', 'error');
        redirect(current_user() ? 'membership' : 'register');
    }
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = max(1, min(10, (int) ($_POST['quantity'] ?? 1)));
    if ($productId) {
        $_SESSION['cart'][$productId] = min(10, (int) ($_SESSION['cart'][$productId] ?? 0) + $quantity);
        flash('Produk ditambahkan ke tas Anda.');
    }
    redirect('cart');
}

if ($page === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    verify_csrf();
    if (!has_member_access()) {
        flash('Membership aktif diperlukan untuk melihat harga dan membuat pesanan.', 'error');
        redirect('membership');
    }
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        flash('Tas belanja Anda masih kosong.', 'error');
        redirect('cart');
    }
    $ids = array_map('intval', array_keys($cart));
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price, sale_price, stock FROM products WHERE is_active = 1 AND id IN ($marks) FOR UPDATE");
    $pdo->beginTransaction();
    try {
        $stmt->execute($ids);
        $products = $stmt->fetchAll();
        $total = 0;
        foreach ($products as $product) {
            $qty = (int) $cart[$product['id']];
            if ($qty > (int) $product['stock']) {
                throw new DomainException('Stok ' . $product['name'] . ' tidak mencukupi.');
            }
            $total += (float) ($product['sale_price'] ?: $product['price']) * $qty;
        }
        if (count($products) !== count($ids)) {
            throw new DomainException('Salah satu produk sudah tidak tersedia.');
        }
        $order = $pdo->prepare('INSERT INTO orders (user_id, order_number, total_amount, status) VALUES (?, ?, ?, "pending")');
        $order->execute([current_user()['id'], 'D-' . strtoupper(bin2hex(random_bytes(4))), $total]);
        $orderId = (int) $pdo->lastInsertId();
        $line = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price) VALUES (?, ?, ?, ?, ?)');
        $stock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        foreach ($products as $product) {
            $qty = (int) $cart[$product['id']];
            $price = (float) ($product['sale_price'] ?: $product['price']);
            $line->execute([$orderId, $product['id'], $product['name'], $qty, $price]);
            $stock->execute([$qty, $product['id'], $qty]);
            if ($stock->rowCount() !== 1) {
                throw new DomainException('Stok berubah saat pesanan diproses. Silakan coba kembali.');
            }
        }
        $pdo->commit();
        unset($_SESSION['cart']);
        flash('Pesanan tercatat. Pembayaran akan dikonfirmasi oleh admin.');
        redirect('dashboard');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash($exception instanceof DomainException ? $exception->getMessage() : 'Pesanan belum dapat diproses. Silakan coba kembali.', 'error');
        if (!$exception instanceof DomainException) {
            error_log((string) $exception);
        }
        redirect('cart');
    }
}

switch ($page) {
    case 'home':
        $storePreviews = [
            [
                'name' => 'Wheels Deprojekt Vanta',
                'category' => 'Wheels',
                'image' => 'https://cdn.scalev.com/uploads/1791026589/VSfBBhIZX3PTCOAaUHCQ9g/1791026589994-1000481005.webp',
                'price' => 'Mulai Rp 2.300.000',
            ],
            [
                'name' => 'Boots Deprojekt Tegra',
                'category' => 'Boots',
                'image' => 'https://cdn.scalev.com/uploads/1789806548/x7vaV-jYsA8xBz_brrKwag/1789806549099-1000467690.webp',
                'price' => 'Rp 4.500.000',
            ],
            [
                'name' => 'Frame Warrun Z',
                'category' => 'Frame',
                'image' => 'https://cdn.scalev.com/uploads/1789803823/BYvPVJJIaDjZkNMAZQxX_A/1789803824701-1000467538.webp',
                'price' => 'Rp 1.950.000',
            ],
            [
                'name' => 'Deprojekt Vector',
                'category' => 'Helmet & Protector',
                'image' => 'https://cdn.scalev.id/uploads/1770426019/lPby18RscMYlrhYYZn3-2Q/1770426019158-17.webp',
                'price' => 'Rp 799.000',
            ],
        ];
        $posts = $pdo->query('SELECT p.title, p.slug, p.excerpt, p.featured_image, p.published_at, u.name AS article_author FROM blog_posts p JOIN users u ON u.id = p.author_id WHERE p.status = "published" AND p.published_at <= UTC_TIMESTAMP() ORDER BY p.published_at DESC LIMIT 3')->fetchAll();
        render('Perlengkapan untuk setiap putaran', 'home', compact('storePreviews', 'posts'));
        break;
    case 'shop':
        $category = trim((string) ($_GET['category'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        $categories = $pdo->query('SELECT id, name, slug FROM product_categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
        $sql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON c.id = p.category_id WHERE p.is_active = 1';
        $params = [];
        if ($category !== '') {
            $sql .= ' AND c.slug = ?';
            $params[] = $category;
        }
        if ($search !== '') {
            $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY p.is_featured DESC, p.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        render('Katalog', 'shop', ['products' => $stmt->fetchAll(), 'categories' => $categories, 'selectedCategory' => $category, 'search' => $search]);
        break;
    case 'product':
        $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN product_categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1');
        $stmt->execute([$slug]);
        $product = $stmt->fetch();
        if (!$product) {
            http_response_code(404);
            render('Produk tidak ditemukan', 'not-found');
            break;
        }
        header('Location: https://shop.deprojekt.com/deprojekt-store-2', true, 302);
        exit;
        break;
    case 'membership':
        $plans = $pdo->query('SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY sort_order, price')->fetchAll();
        render('Membership', 'membership', compact('plans'));
        break;
    case 'blog':
        $posts = $pdo->query(
            'SELECT p.title, p.slug, p.excerpt, p.featured_image, p.published_at, u.name AS article_author,
                (SELECT COUNT(*) FROM blog_post_likes pl WHERE pl.post_id = p.id) AS like_count,
                (SELECT COUNT(*) FROM blog_comments c WHERE c.post_id = p.id AND c.status = "approved" AND c.deleted_at IS NULL) AS comment_count
             FROM blog_posts p
             JOIN users u ON u.id = p.author_id
             WHERE p.status = "published" AND p.published_at <= UTC_TIMESTAMP()
             ORDER BY p.published_at DESC'
        )->fetchAll();
        render('Jurnal Deprojekt', 'blog', compact('posts'));
        break;
    case 'article':
        $stmt = $pdo->prepare('SELECT p.*, u.name AS article_author FROM blog_posts p JOIN users u ON u.id = p.author_id WHERE p.slug = ? AND p.status = "published" AND p.published_at <= UTC_TIMESTAMP()');
        $stmt->execute([$slug]);
        $post = $stmt->fetch();
        if (!$post) {
            http_response_code(404);
            render('Artikel tidak ditemukan', 'not-found');
            break;
        }
        $pdo->prepare('UPDATE blog_posts SET view_count = view_count + 1 WHERE id = ?')->execute([$post['id']]);
        $hasMemberAccess = has_member_access();
        $articlePreview = member_article_preview((string) $post['excerpt'], (string) $post['content']);
        $postLikes = 0;
        $commentCount = 0;
        $hasLikedPost = false;
        $comments = [];
        if ($hasMemberAccess) {
            $likeCount = $pdo->prepare('SELECT COUNT(*) FROM blog_post_likes WHERE post_id = ?');
            $likeCount->execute([(int) $post['id']]);
            $postLikes = (int) $likeCount->fetchColumn();
            $postLike = $pdo->prepare('SELECT 1 FROM blog_post_likes WHERE post_id = ? AND user_id = ?');
            $postLike->execute([(int) $post['id'], (int) current_user()['id']]);
            $hasLikedPost = (bool) $postLike->fetchColumn();

            $commentQuery = $pdo->prepare(
                'SELECT c.*, COALESCE(NULLIF(u.name, ""), c.author_name) AS display_name,
                    (SELECT COUNT(*) FROM blog_comment_likes cl WHERE cl.comment_id = c.id) AS like_count,
                    EXISTS(SELECT 1 FROM blog_comment_likes cl WHERE cl.comment_id = c.id AND cl.user_id = ?) AS liked_by_user
                 FROM blog_comments c
                 LEFT JOIN users u ON u.id = c.user_id
                 WHERE c.post_id = ? AND c.status = "approved"
                 ORDER BY c.created_at, c.id'
            );
            $commentQuery->execute([(int) current_user()['id'], (int) $post['id']]);
            $flatComments = $commentQuery->fetchAll();
            $commentCount = count($flatComments);
            $commentsByParent = [];
            foreach ($flatComments as $comment) {
                $commentsByParent[(int) ($comment['parent_comment_id'] ?? 0)][] = $comment;
            }
            $buildCommentTree = static function (int $parentId) use (&$buildCommentTree, $commentsByParent): array {
                $nodes = $commentsByParent[$parentId] ?? [];
                foreach ($nodes as &$node) {
                    $node['replies'] = $buildCommentTree((int) $node['id']);
                }
                unset($node);
                return $nodes;
            };
            $comments = $buildCommentTree(0);
        }
        $metaDescription = $post['meta_description'] ?: $articlePreview;
        $openGraphDescription = $post['og_description'] ?: $metaDescription;
        if (!$hasMemberAccess) {
            $metaDescription = member_article_preview((string) $metaDescription, '', 280);
            $openGraphDescription = member_article_preview((string) $openGraphDescription, '', 280);
        }
        render($post['seo_title'] ?: $post['title'], 'article', [
            'post' => $post,
            'hasMemberAccess' => $hasMemberAccess,
            'articlePreview' => $articlePreview,
            'postLikes' => $postLikes,
            'commentCount' => $commentCount,
            'hasLikedPost' => $hasLikedPost,
            'comments' => $comments,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => $post['canonical_url'] ?: absolute_url('article/' . $post['slug']),
            'robotsMeta' => ($post['robots_index'] ? 'index' : 'noindex') . ',' . ($post['robots_follow'] ? 'follow' : 'nofollow'),
            'openGraphType' => 'article',
            'openGraphTitle' => $post['og_title'] ?: $post['title'],
            'openGraphDescription' => $openGraphDescription,
            'openGraphImage' => $post['og_image'] ?: $post['featured_image'],
        ]);
        break;
    case 'login':
        render('Masuk', 'auth', ['mode' => 'login']);
        break;
    case 'register':
        $plans = $pdo->query('SELECT id, name, price, duration_days FROM membership_plans WHERE is_active = 1 ORDER BY sort_order, price')->fetchAll();
        render('Buat akun', 'auth', ['mode' => 'register', 'plans' => $plans]);
        break;
    case 'dashboard':
        require_login();
        $stmt = $pdo->prepare('SELECT o.order_number, o.total_amount, o.status, o.created_at FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC LIMIT 10');
        $stmt->execute([current_user()['id']]);
        $orders = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT m.*, mp.name AS plan_name FROM memberships m JOIN membership_plans mp ON mp.id = m.plan_id WHERE m.user_id = ? ORDER BY m.created_at DESC LIMIT 1');
        $stmt->execute([current_user()['id']]);
        $membership = $stmt->fetch();
        render('Akun saya', 'dashboard', compact('orders', 'membership'));
        break;
    case 'cart':
        $cart = $_SESSION['cart'] ?? [];
        $cartProducts = [];
        $total = 0;
        if ($cart) {
            $ids = array_map('intval', array_keys($cart));
            $stmt = $pdo->prepare('SELECT id, name, slug, price, sale_price, stock FROM products WHERE is_active = 1 AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
            $stmt->execute($ids);
            $cartProducts = $stmt->fetchAll();
            foreach ($cartProducts as $item) {
                $total += (float) ($item['sale_price'] ?: $item['price']) * (int) $cart[$item['id']];
            }
        }
        render('Tas belanja', 'cart', compact('cartProducts', 'cart', 'total'));
        break;
    case 'about':
        render('Tentang Deprojekt', 'about');
        break;
    default:
        http_response_code(404);
        render('Halaman tidak ditemukan', 'not-found');
}
