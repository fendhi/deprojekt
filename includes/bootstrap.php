<?php
declare(strict_types=1);

date_default_timezone_set('UTC');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

$config = require __DIR__ . '/../config/config.php';
$projectRoot = realpath(__DIR__ . '/..');
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
if ($config['base_url'] === '' && $projectRoot && $documentRoot && str_starts_with($projectRoot, $documentRoot)) {
    $config['base_url'] = str_replace(DIRECTORY_SEPARATOR, '/', substr($projectRoot, strlen($documentRoot)));
    $config['base_url'] = rtrim($config['base_url'], '/');
}
if ($config['base_url'] === '') {
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    foreach (['/membership/join.php', '/admin/index.php', '/index.php', '/sitemap.php'] as $entryPoint) {
        if (str_ends_with($scriptName, $entryPoint)) {
            $config['base_url'] = rtrim(substr($scriptName, 0, -strlen($entryPoint)), '/');
            break;
        }
    }
}
try {
    $pdo = require __DIR__ . '/../config/database.php';
} catch (PDOException $exception) {
    http_response_code(503);
    exit('Database connection unavailable. Check your local database settings.');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_site_datetime(string $value, string $format = 'd M Y'): string
{
    $datetime = new DateTimeImmutable($value, new DateTimeZone('UTC'));
    return $datetime->setTimezone(new DateTimeZone('Asia/Jakarta'))->format($format);
}

function url(string $path = ''): string
{
    global $config;
    return rtrim($config['base_url'], '/') . '/' . ltrim($path, '/');
}

function absolute_url(string $path = ''): string
{
    $target = url($path);
    if (preg_match('#^https?://#i', $target)) {
        return $target;
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/' . ltrim($target, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your session expired. Please go back and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function has_member_access(): bool
{
    static $access = null;
    if ($access !== null) {
        return $access;
    }

    $user = current_user();
    if (!$user) {
        return $access = false;
    }
    if (in_array($user['role'] ?? '', ['super_admin', 'admin', 'editor', 'author'], true)) {
        return $access = true;
    }

    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT 1 FROM memberships
         WHERE user_id = ? AND status = "active"
           AND (starts_at IS NULL OR starts_at <= UTC_TIMESTAMP())
           AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP())
         LIMIT 1'
    );
    $stmt->execute([(int) $user['id']]);
    return $access = (bool) $stmt->fetchColumn();
}

function require_login(): void
{
    if (!current_user()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('login');
    }
}

function require_admin(): void
{
    require_login();
    if (!in_array(current_user()['role'] ?? '', ['super_admin', 'admin', 'editor', 'author'], true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['_flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $message = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $message;
}

function money(int|float|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: bin2hex(random_bytes(4));
}

function normalize_image_url(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    $parts = parse_url($value);
    if (!is_array($parts)) {
        return null;
    }

    $host = strtolower((string) ($parts['host'] ?? ''));
    $googleImageResult = preg_match('/(^|\.)google\.[a-z]{2,3}(\.[a-z]{2})?$/', $host) === 1
        && ($parts['path'] ?? '') === '/imgres';
    if ($googleImageResult) {
        parse_str((string) ($parts['query'] ?? ''), $query);
        if (isset($query['imgurl']) && is_string($query['imgurl'])) {
            $value = trim($query['imgurl']);
        }
    }

    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true) || filter_var($value, FILTER_VALIDATE_URL) === false) {
        return null;
    }

    return $value;
}

function membership_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Menunggu persetujuan',
        'active' => 'Aktif',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Ditolak',
        default => ucfirst($status),
    };
}

function member_article_preview(string $excerpt, string $content = '', int $limit = 420): string
{
    $text = trim($excerpt !== '' ? $excerpt : strip_tags($content));
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? $text);
    if ($text === '' || $limit < 1) {
        return '';
    }
    if (mb_strlen($text, 'UTF-8') <= $limit) {
        return $text;
    }

    $preview = mb_substr($text, 0, $limit, 'UTF-8');
    $preview = preg_replace('/\s+\S*$/u', '', $preview) ?? $preview;
    return rtrim($preview) . '…';
}
