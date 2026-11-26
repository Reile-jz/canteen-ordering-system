<?php
/**
 * Seller account manager — command line only.
 *
 * The database stores only password_hash() output, so a seller password can
 * never be "looked up": it can only be reset. This tool is the safe way to do
 * that, and to hand a shop over to a new person.
 *
 * Usage:
 *   php manage_seller.php list
 *   php manage_seller.php reset   <email> "<new password>"
 *   php manage_seller.php replace <shop_id> "<Full name>" <email> "<new password>"
 *   php manage_seller.php add     <shop_id> "<Full name>" <email> "<new password>"
 *   php manage_seller.php remove  <shop_id> yes
 *
 * `replace` is the normal path when a seller leaves: the shop keeps its
 * shop_id, categories, menu and order history, and only the login changes.
 * `add` is only for a shop that has no seller yet.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("This utility can only be run from the command line.\n");
}

$configFile = __DIR__ . '/db_config.local.php';
if (!is_file($configFile)) {
    $configFile = dirname(__DIR__) . '/includes/db_config.local.php';
}
if (!is_file($configFile)) {
    fwrite(STDERR, "Missing db_config.local.php.\n");
    exit(1);
}
$config = require $configFile;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function usage(): void
{
    fwrite(STDOUT, <<<TXT
Seller account manager

  php manage_seller.php list
  php manage_seller.php reset   <email> "<new password>"
  php manage_seller.php replace <shop_id> "<Full name>" <email> "<new password>"
  php manage_seller.php add     <shop_id> "<Full name>" <email> "<new password>"
  php manage_seller.php remove  <shop_id> yes

  list     Show every shop and which seller account owns it.
  reset    Set a new password for an existing seller.
  replace  Hand a shop to a new person (same shop_id, orders and menu kept).
  add      Create the seller for a shop that has none yet.
  remove   Delete a seller account after they leave (add "yes" to confirm).

TXT);
}

function fail(string $message): never
{
    fwrite(STDERR, "ERROR: {$message}\n");
    exit(1);
}

/** @return string a password that satisfies the app's 8–72 character rule */
function ask_password(?string $given): string
{
    $password = $given ?? '';
    if ($password === '') {
        fwrite(STDOUT, "New password (8-72 characters, visible while typing): ");
        $password = rtrim((string) fgets(STDIN), "\r\n");
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        fail('The password must be between 8 and 72 characters.');
    }
    return $password;
}

function check_email(string $email): string
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        fail('A valid email address is required.');
    }
    return $email;
}

function check_name(string $name): string
{
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 100) {
        fail('A seller name is required (100 characters or fewer).');
    }
    return $name;
}

/** Ensures no other account already uses this email. */
function assert_email_free(mysqli $db, string $email, ?int $exceptUserId = null): void
{
    $sql = 'SELECT user_id FROM users WHERE email = ?';
    $params = [$email];
    $types = 's';
    if ($exceptUserId !== null) {
        $sql .= ' AND user_id <> ?';
        $params[] = $exceptUserId;
        $types .= 'i';
    }
    $stmt = $db->prepare($sql . ' LIMIT 1');
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc() !== null) {
        fail("The email {$email} is already used by another account.");
    }
}

function find_shop(mysqli $db, int $shopId): array
{
    $stmt = $db->prepare('SELECT shop_id, shop_code, shop_name FROM shops WHERE shop_id = ? LIMIT 1');
    $stmt->bind_param('i', $shopId);
    $stmt->execute();
    $shop = $stmt->get_result()->fetch_assoc();
    if (!$shop) {
        fail("Shop #{$shopId} does not exist. Run `list` to see the shops.");
    }
    return $shop;
}

function find_seller_for_shop(mysqli $db, int $shopId): ?array
{
    $stmt = $db->prepare(
        "SELECT user_id, full_name, email, shop_id FROM users WHERE role = 'seller' AND shop_id = ? LIMIT 1"
    );
    $stmt->bind_param('i', $shopId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ?: null;
}

function create_seller(mysqli $db, int $shopId, string $name, string $email, string $password): void
{
    assert_email_free($db, $email);
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare(
        "INSERT INTO users (full_name, email, password_hash, role, shop_id)
         VALUES (?, ?, ?, 'seller', ?)"
    );
    $stmt->bind_param('sssi', $name, $email, $hash, $shopId);
    $stmt->execute();
}

try {
    $db = new mysqli(
        (string) $config['host'],
        (string) $config['username'],
        (string) $config['password'],
        (string) $config['database'],
        (int) ($config['port'] ?? 3306)
    );
    $db->set_charset('utf8mb4');

    $command = strtolower(trim((string) ($argv[1] ?? '')));
    $args = array_slice($argv, 2);

    switch ($command) {
        case 'list':
            $shops = $db->query(
                "SELECT s.shop_id, s.shop_code, s.shop_name, s.is_open,
                        u.user_id, u.full_name, u.email
                   FROM shops s
                   LEFT JOIN users u ON u.shop_id = s.shop_id AND u.role = 'seller'
               ORDER BY s.shop_id"
            )->fetch_all(MYSQLI_ASSOC);

            fwrite(STDOUT, str_pad('SHOP', 6) . str_pad('CODE', 12) . str_pad('NAME', 18)
                . str_pad('STATUS', 9) . str_pad('SELLER', 20) . "EMAIL\n");
            fwrite(STDOUT, str_repeat('-', 96) . "\n");
            foreach ($shops as $shop) {
                fwrite(STDOUT,
                    str_pad('#' . $shop['shop_id'], 6)
                    . str_pad((string) $shop['shop_code'], 12)
                    . str_pad((string) $shop['shop_name'], 18)
                    . str_pad((int) $shop['is_open'] === 1 ? 'open' : 'closed', 9)
                    . str_pad($shop['email'] !== null ? (string) $shop['full_name'] : '(none)', 20)
                    . ($shop['email'] !== null ? (string) $shop['email'] : '-')
                    . "\n"
                );
            }
            break;

        case 'reset':
            $email = check_email((string) ($args[0] ?? ''));
            if ($email === '') {
                usage();
                exit(1);
            }
            $password = ask_password($args[1] ?? null);

            $stmt = $db->prepare("SELECT user_id, full_name, shop_id FROM users WHERE email = ? AND role = 'seller' LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $seller = $stmt->get_result()->fetch_assoc();
            if (!$seller) {
                fail("No seller account exists with the email {$email}.");
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $update = $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $update->bind_param('si', $hash, $seller['user_id']);
            $update->execute();

            fwrite(STDOUT, "Password updated for {$seller['full_name']} (shop #{$seller['shop_id']}).\n");
            break;

        case 'replace':
            $shopId = (int) ($args[0] ?? 0);
            $name = check_name((string) ($args[1] ?? ''));
            $email = check_email((string) ($args[2] ?? ''));
            $password = ask_password($args[3] ?? null);
            $shop = find_shop($db, $shopId);
            $current = find_seller_for_shop($db, $shopId);
            assert_email_free($db, $email, $current['user_id'] ?? null);

            if ($current === null) {
                create_seller($db, $shopId, $name, $email, $password);
                fwrite(STDOUT, "Created the first seller for {$shop['shop_name']} (#{$shopId}): {$name} <{$email}>.\n");
                break;
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $update = $db->prepare(
                "UPDATE users SET full_name = ?, email = ?, password_hash = ? WHERE user_id = ? AND role = 'seller'"
            );
            $update->bind_param('sssi', $name, $email, $hash, $current['user_id']);
            $update->execute();

            fwrite(STDOUT, "Shop #{$shopId} ({$shop['shop_name']}) handed from "
                . "{$current['full_name']} <{$current['email']}> to {$name} <{$email}>.\n");
            fwrite(STDOUT, "Menu, stock, orders and sales stayed with the shop.\n");
            break;

        case 'add':
            $shopId = (int) ($args[0] ?? 0);
            $name = check_name((string) ($args[1] ?? ''));
            $email = check_email((string) ($args[2] ?? ''));
            $password = ask_password($args[3] ?? null);
            $shop = find_shop($db, $shopId);
            if (find_seller_for_shop($db, $shopId) !== null) {
                fail("Shop #{$shopId} already has a seller. Use `replace` to change the person.");
            }
            create_seller($db, $shopId, $name, $email, $password);
            fwrite(STDOUT, "Created seller {$name} <{$email}> for {$shop['shop_name']} (#{$shopId}).\n");
            break;

        case 'remove':
            $shopId = (int) ($args[0] ?? 0);
            $confirm = strtolower((string) ($args[1] ?? ''));
            $shop = find_shop($db, $shopId);
            $seller = find_seller_for_shop($db, $shopId);
            if ($seller === null) {
                fail("Shop #{$shopId} has no seller account to remove.");
            }
            if ($confirm !== 'yes') {
                fail("Nothing was removed. Re-run with `remove {$shopId} yes` to confirm.");
            }

            $check = $db->prepare('SELECT COUNT(*) AS total FROM orders WHERE buyer_id = ?');
            $check->bind_param('i', $seller['user_id']);
            $check->execute();
            $orders = (int) $check->get_result()->fetch_assoc()['total'];
            if ($orders > 0) {
                fail("{$seller['full_name']} has {$orders} order(s) as a buyer. Use `replace` instead so history stays intact.");
            }

            $delete = $db->prepare("DELETE FROM users WHERE user_id = ? AND role = 'seller'");
            $delete->bind_param('i', $seller['user_id']);
            $delete->execute();
            fwrite(STDOUT, "Removed {$seller['full_name']} <{$seller['email']}> from {$shop['shop_name']} (#{$shopId}).\n");
            fwrite(STDOUT, "The shop now has no seller; logins for it will fail until you run `add`.\n");
            break;

        case '':
        case 'help':
        case '-h':
        case '--help':
            usage();
            break;

        default:
            usage();
            fail("Unknown command: {$command}");
    }
} catch (Throwable $error) {
    fail($error->getMessage());
}
