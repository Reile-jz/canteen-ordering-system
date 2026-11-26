<?php
declare(strict_types=1);
/**
 * Cart form handler. All prices are resolved server-side by includes/cart.php.
 * Accepts both `op` (canonical) and `action` (legacy forms) for the same verbs.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

csrf_check();

$op = (string) ($_POST['op'] ?? $_POST['action'] ?? '');
if ($op === 'update') {
    $op = 'set';
}
$itemId = (int) ($_POST['item_id'] ?? 0);
$next = (string) ($_POST['next'] ?? 'menu');

if ($op === 'add') {
    $qty = max(1, (int) ($_POST['qty'] ?? 1));
    $result = cart_add($itemId, $qty);
    $shopId = cart_shop_id() ?? (int) ($_POST['shop_id'] ?? 0);
    flash_set($result === 'ok' ? 'ok' : 'error', match ($result) {
        'ok' => 'Added to your cart.',
        'unavailable' => 'That item is sold out or not available today.',
        default => 'That item is no longer available.',
    });
} elseif ($op === 'set') {
    cart_set_qty($itemId, (int) ($_POST['qty'] ?? 0));
    $shopId = cart_shop_id() ?? (int) ($_POST['shop_id'] ?? 0);
} elseif ($op === 'remove') {
    cart_remove($itemId);
    $shopId = cart_shop_id() ?? (int) ($_POST['shop_id'] ?? 0);
    flash_set('ok', 'Item removed.');
} elseif ($op === 'clear') {
    $shopId = (int) ($_POST['shop_id'] ?? 0);
    cart_clear();
    flash_set('ok', 'Cart cleared.');
} else {
    http_response_code(400);
    exit('Unknown cart action.');
}

$base = defined('APP_BASE') ? APP_BASE : '';
if ($next === 'cart') {
    header('Location: ' . $base . '/buyer/cart.php');
    exit;
}
$target = $base . '/buyer/shop_menu.php' . ($shopId > 0 ? '?shop_id=' . $shopId : '') . '#menu';
header('Location: ' . $target);
exit;
