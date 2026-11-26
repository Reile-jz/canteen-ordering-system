<?php
/**
 * One-time command-line setup for the two pre-created seller accounts.
 *
 * Run after importing 01_schema.sql and 02_seed_shops_and_shop2_menu.sql:
 *   php setup_sellers.php
 *
 * The script generates strong random passwords and stores only password_hash()
 * output. It never creates seller accounts through the public sign-up form.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("This setup utility can only be run from the command line.\n");
}

$configFile = __DIR__ . '/db_config.local.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Missing db_config.local.php. Copy db_config.example.php and configure it first.\n");
    exit(1);
}

$config = require $configFile;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli(
        $config['host'],
        $config['username'],
        $config['password'],
        $config['database'],
        (int)($config['port'] ?? 3306)
    );
    $db->set_charset('utf8mb4');

    $shops = [
        ['STALL-1', 'Shop #1'],
        ['STALL-2', 'Shop #2'],
    ];

    // Prepare once; each account is linked to the shop by its stable code.
    $findShop = $db->prepare('SELECT shop_id FROM shops WHERE shop_code = ? LIMIT 1');
    $findSeller = $db->prepare("SELECT user_id FROM users WHERE role = 'seller' AND shop_id = ? LIMIT 1");
    $insertSeller = $db->prepare(
        "INSERT INTO users (full_name, email, password_hash, role, shop_id)
         VALUES (?, ?, ?, 'seller', ?)"
    );

    $db->begin_transaction();
    $created = [];

    foreach ($shops as [$shopCode, $label]) {
        fwrite(STDOUT, "\n{$label} seller account ({$shopCode})\n");
        fwrite(STDOUT, "Seller full name: ");
        $fullName = trim((string)fgets(STDIN));
        fwrite(STDOUT, "Seller email: ");
        $email = strtolower(trim((string)fgets(STDIN)));

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("A valid full name and email are required for {$label}.");
        }

        $findShop->bind_param('s', $shopCode);
        $findShop->execute();
        $shop = $findShop->get_result()->fetch_assoc();
        if (!$shop) {
            throw new RuntimeException("{$shopCode} is missing. Import the shop seed file first.");
        }
        $shopId = (int)$shop['shop_id'];

        $findSeller->bind_param('i', $shopId);
        $findSeller->execute();
        if ($findSeller->get_result()->fetch_assoc()) {
            throw new RuntimeException("A seller account is already assigned to {$label}. No accounts were changed.");
        }

        // URL-safe random password, shown once so the team can hand it to the seller.
        $temporaryPassword = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
        $passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
        $insertSeller->bind_param('sssi', $fullName, $email, $passwordHash, $shopId);
        $insertSeller->execute();

        $created[] = [
            'shop' => $label,
            'name' => $fullName,
            'email' => $email,
            'password' => $temporaryPassword,
        ];
    }

    $db->commit();

    fwrite(STDOUT, "\nSUCCESS: both seller accounts were created. Save these temporary credentials securely now.\n");
    foreach ($created as $account) {
        fwrite(STDOUT, "\n{$account['shop']}\nName: {$account['name']}\nEmail: {$account['email']}\nTemporary password: {$account['password']}\n");
    }
    fwrite(STDOUT, "\nDo not commit or upload these credentials. Change each password after first login.\n");
} catch (Throwable $error) {
    if (isset($db) && $db instanceof mysqli) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
    }
    fwrite(STDERR, "SETUP FAILED: " . $error->getMessage() . "\n");
    exit(1);
}
