<?php
/**
 * Reset a seller (or any) account password from the command line.
 *
 *   php reset_seller_password.php seller@example.com "NewPassword123"
 *
 * Pass the email and the new password as arguments, or run it with no
 * arguments to be prompted. CLI only — it returns 404 in a browser.
 * Nothing is stored in plain text: only password_hash() output is written.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("This utility can only be run from the command line.\n");
}

$configFile = __DIR__ . '/db_config.local.php';
if (!is_file($configFile)) {
    // Fall back to the app's own config folder.
    $configFile = dirname(__DIR__) . '/includes/db_config.local.php';
}
if (!is_file($configFile)) {
    fwrite(STDERR, "Missing db_config.local.php.\n");
    exit(1);
}
$config = require $configFile;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli(
        (string) $config['host'],
        (string) $config['username'],
        (string) $config['password'],
        (string) $config['database'],
        (int) ($config['port'] ?? 3306)
    );
    $db->set_charset('utf8mb4');

    $email = strtolower(trim((string) ($argv[1] ?? '')));
    if ($email === '') {
        fwrite(STDOUT, "Account email: ");
        $email = strtolower(trim((string) fgets(STDIN)));
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('A valid email address is required.');
    }

    $password = (string) ($argv[2] ?? '');
    if ($password === '') {
        fwrite(STDOUT, "New password (min 8 chars): ");
        $password = rtrim((string) fgets(STDIN), "\r\n");
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        throw new RuntimeException('The password must be between 8 and 72 characters.');
    }

    $find = $db->prepare('SELECT user_id, full_name, role, shop_id FROM users WHERE email = ? LIMIT 1');
    $find->bind_param('s', $email);
    $find->execute();
    $user = $find->get_result()->fetch_assoc();
    if (!$user) {
        throw new RuntimeException('No account exists with that email.');
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $update = $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
    $update->bind_param('si', $hash, $user['user_id']);
    $update->execute();

    fwrite(STDOUT, "Password updated for {$user['full_name']} ({$user['role']}"
        . ($user['shop_id'] !== null ? ", shop #{$user['shop_id']}" : '') . ").\n");
} catch (Throwable $error) {
    fwrite(STDERR, 'RESET FAILED: ' . $error->getMessage() . "\n");
    exit(1);
}
