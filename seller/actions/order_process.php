<?php
declare(strict_types=1);
/**
 * Order form handler.
 * Rulebook status flow: Pending > Preparing > Ready > Completed/Cancelled.
 * Payment flow: Unpaid > For verification > Paid.
 * Stock deduction timing (decision): stock is reserved when the order is
 * placed, inside this transaction, and returned if the order is cancelled.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

csrf_check();
require_role('buyer');

$base = defined('APP_BASE') ? APP_BASE : '';

// Buyer cancellation is allowed only while the order is Pending.
// Stock was reserved when the order was placed, so cancelling returns it.
if (($_POST['op'] ?? '') === 'cancel') {
    $cancelId = (int) ($_POST['order_id'] ?? 0);
    try {
        db()->begin_transaction();
        $changed = db_exec(
            "UPDATE orders SET order_status = 'Cancelled'
              WHERE order_id = ? AND buyer_id = ? AND order_status = 'Pending'",
            [$cancelId, current_user_id()]
        );
        if ($changed === 1) {
            $shopId = (int) db_value('SELECT shop_id FROM orders WHERE order_id = ?', [$cancelId]);
            order_restore_stock($cancelId, $shopId);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollback();
        error_log('C.O.S.T. buyer cancel failed: ' . $e->getMessage());
    }
    header('Location: ' . $base . '/buyer/my_orders.php');
    exit;
}

$fail = function (string $message): never {
    $_SESSION['checkout_error'] = $message;
    header('Location: ' . (defined('APP_BASE') ? APP_BASE : '') . '/buyer/checkout.php');
    exit;
};

$lines = cart_lines();
$shopId = cart_shop_id();
if ($lines === [] || $shopId === null) {
    $fail('Your cart is empty. Add something from the menu first.');
}

$name = trim((string) ($_POST['pickup_name'] ?? ''));
$mobile = trim((string) ($_POST['mobile_number'] ?? ''));
$digits = preg_replace('/[\s-]/', '', $mobile) ?? '';
$notes = trim((string) ($_POST['order_notes'] ?? ''));
$when = (string) ($_POST['when'] ?? 'asap');
$time = (string) ($_POST['pickup_time'] ?? '');
$method = (string) ($_POST['payment_method'] ?? 'Counter');

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    $fail('Please enter a valid pickup name.');
}
if (!preg_match('/^(?:\+63|0)9\d{9}$/', $digits)) {
    $fail('Enter a valid PH mobile number, e.g. 0917 555 0142.');
}
if ($when === 'later') {
    if ($time === '' || $time < '07:00' || $time > '16:30') {
        $fail('Choose a pickup time between 7:00 AM and 4:30 PM.');
    }
} else {
    $time = null;
}
if (!in_array($method, ['Counter', 'E-Wallet'], true)) {
    $fail('Choose a valid payment method.');
}

// --- payment proof upload (text-safe validation, no visual inspection) ---
$proofPath = null;
if ($method === 'E-Wallet') {
    if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
        $fail('Upload your payment proof for e-wallet orders.');
    }
    $file = $_FILES['payment_proof'];
    if ($file['size'] > 5 * 1024 * 1024 || $file['size'] === 0) {
        $fail('Payment proof must be between 1 byte and 5 MB.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
    }
    if (!isset($allowed[$mime])) {
        $fail('Payment proof must be a JPEG, PNG, WebP or PDF file.');
    }
    $uploadDir = dirname(__DIR__) . '/assets/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $filename = 'proof_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
        $fail('Could not save the payment proof. Please try again.');
    }
    $proofPath = 'assets/uploads/' . $filename;
}

$total = cart_total();
$paymentStatus = $method === 'E-Wallet' ? 'For verification' : 'Unpaid';

try {
    db()->begin_transaction();
    // Reserve stock first. The conditional update fails instead of overselling
    // if someone else took the last serving a second earlier.
    foreach ($lines as $line) {
        $reserved = db_exec(
            'UPDATE shop_items SET stock = stock - ?
              WHERE item_id = ? AND shop_id = ? AND stock >= ? AND is_available_today = 1',
            [(int) $line['quantity'], (int) $line['item_id'], $shopId, (int) $line['quantity']]
        );
        if ($reserved !== 1) {
            throw new RuntimeException('Stock ran out for item ' . (int) $line['item_id']);
        }
    }

    db_exec(
        'INSERT INTO orders
           (buyer_id, shop_id, total_amount, pickup_time, pickup_name, mobile_number, order_notes,
            order_status, payment_method, payment_status, payment_proof_path)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            current_user_id(), $shopId, $total, $time, $name, $mobile,
            $notes !== '' ? $notes : null, 'Pending', $method, $paymentStatus, $proofPath,
        ]
    );
    $orderId = db_last_id();
    foreach ($lines as $line) {
        db_exec(
            'INSERT INTO order_items
               (order_id, shop_id, menu_item_id, item_name_snapshot, unit_price, quantity, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $orderId, $shopId, (int) $line['item_id'], (string) $line['item_name'],
                (float) $line['price'], (int) $line['quantity'], (float) $line['line_total'],
            ]
        );
    }
    db()->commit();
} catch (Throwable $e) {
    db()->rollback();
    error_log('C.O.S.T. order insert failed: ' . $e->getMessage());
    $fail(str_contains($e->getMessage(), 'Stock ran out')
        ? 'Someone just took the last serving of an item in your cart. Please review your cart and try again.'
        : 'The order could not be saved. Please try again.');
}

cart_clear();
header('Location: ' . $base . '/buyer/e_receipt.php?order_id=' . $orderId);
exit;
