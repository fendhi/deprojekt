<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/includes/bootstrap.php';
if ($argc < 3) {
    fwrite(STDERR, "Usage: php create_admin.php <name> <email>\n");
    exit(1);
}
$name = trim($argv[1]);
$email = filter_var($argv[2], FILTER_VALIDATE_EMAIL);
if ($name === '' || !$email) {
    fwrite(STDERR, "Provide a name and valid email address.\n");
    exit(1);
}
fwrite(STDOUT, 'Password (minimum 12 characters): ');
if (!function_exists('posix_isatty') || !posix_isatty(STDIN)) {
    fwrite(STDERR, "Run this command from an interactive terminal so the password can be hidden.\n");
    exit(1);
}
exec('stty -echo');
try {
    $password = rtrim((string) fgets(STDIN), "\r\n");
} finally {
    exec('stty echo');
    fwrite(STDOUT, PHP_EOL);
}
if (strlen($password) < 12) {
    fwrite(STDERR, "Password must be at least 12 characters.\n");
    exit(1);
}
$stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "super_admin")');
$stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Super Admin created: {$email}\n");
