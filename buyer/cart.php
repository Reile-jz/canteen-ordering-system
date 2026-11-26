<?php
declare(strict_types=1);
/**
 * Cart — session-based, one shop per order.
 *
 * Guests can review their cart; checkout is where login is required
 * (COST Decisions.pdf).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/cart.php';

$base = defined('APP_BASE') ? APP_BASE : '';

$lines = cart_lines();
$shopId = cart_shop_id();
$count = cart_count();
$subtotal = cart_total();
$shop = $shopId !== null
    ? db_one('SELECT shop_id, shop_name, is_open FROM shops WHERE shop_id = ?', [$shopId])
    : null;
$flash = flash_get();
$hasUnavailable = false;
foreach ($lines as $line) {
    if ((int) $line['is_available_today'] !== 1 || (int) $line['stock'] <= 0) {
        $hasUnavailable = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cart - C.O.S.T.</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
  <link rel="stylesheet" href="<?= e($base) ?>/css/pages/cart.css">
</head>
<body>
<?php require dirname(__DIR__) . '/includes/navbar.php'; ?>

<main class="container page">
  <h1>Your Cart</h1>

  <?php if ($flash !== null): ?>
    <p class="notice <?= $flash['type'] === 'ok' ? 'notice-ok' : 'notice-error' ?>"><?= e($flash['message']) ?></p>
  <?php endif; ?>

  <?php if ($shop === null || $lines === []): ?>
    <div class="card empty-cart">
      <p>Your cart is empty.</p>
      <a class="btn" href="<?= e($base) ?>/buyer/shop_menu.php">Browse the shop menu</a>
    </div>
  <?php else: ?>

    <p class="muted">Ordering from <strong><?= e((string) $shop['shop_name']) ?></strong>
      <?php if ((int) $shop['is_open'] !== 1): ?><span class="badge badge-out">Closed</span><?php endif; ?>
      &middot; one shop per order.</p>

    <?php if ($hasUnavailable): ?>
      <p class="notice notice-error">One or more items are no longer available today. Remove them before checking out.</p>
    <?php endif; ?>

    <div class="cart-layout">
      <div class="table-wrap">
        <table class="cart-table">
          <thead>
            <tr>
              <th scope="col">Item</th>
              <th scope="col">Price</th>
              <th scope="col">Qty</th>
              <th scope="col">Line total</th>
              <th scope="col"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lines as $line): ?>
              <?php
                $id = (int) $line['item_id'];
                $qty = (int) $line['quantity'];
                $available = (int) $line['is_available_today'] === 1 && (int) $line['stock'] > 0;
              ?>
              <tr>
                <td>
                  <strong><?= e((string) $line['item_name']) ?></strong>
                  <?php if (!$available): ?><br><span class="badge badge-out">Unavailable today</span><?php endif; ?>
                </td>
                <td>&#8369;<?= number_format((float) $line['price'], 2) ?></td>
                <td>
                  <form class="qty-form" method="post" action="<?= e($base) ?>/actions/cart_process.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="set">
                    <input type="hidden" name="next" value="cart">
                    <input type="hidden" name="item_id" value="<?= $id ?>">
                    <label class="sr-only" for="cart-qty-<?= $id ?>">Quantity for <?= e((string) $line['item_name']) ?></label>
                    <input id="cart-qty-<?= $id ?>" type="number" name="qty" value="<?= $qty ?>"
                           min="0" max="<?= (int) $line['stock'] ?>" inputmode="numeric">
                    <button class="btn btn-small" type="submit">Update</button>
                  </form>
                  <form method="post" action="<?= e($base) ?>/actions/cart_process.php" class="remove-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="remove">
                    <input type="hidden" name="next" value="cart">
                    <input type="hidden" name="item_id" value="<?= $id ?>">
                    <button class="link-button" type="submit">Remove</button>
                  </form>
                </td>
                <td>&#8369;<?= number_format((float) $line['line_total'], 2) ?></td>
                <td></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <aside class="card cart-summary">
        <h2>Summary</h2>
        <dl class="summary-rows">
          <div><dt>Items</dt><dd><?= $count ?></dd></div>
          <div><dt>Subtotal</dt><dd>&#8369;<?= number_format($subtotal, 2) ?></dd></div>
        </dl>
        <p class="muted">Payment and pickup time are chosen at checkout.</p>
        <a class="btn btn-block<?= $hasUnavailable ? ' is-disabled' : '' ?>"
           href="<?= e($base) ?>/buyer/checkout.php"
           <?= $hasUnavailable ? 'aria-disabled="true"' : '' ?>>Proceed to checkout</a>
        <?php if (current_user_role() === null): ?>
          <p class="muted small">You will be asked to log in or sign up at checkout.</p>
        <?php endif; ?>
        <a class="link-button" href="<?= e($base) ?>/buyer/shop_menu.php?shop_id=<?= (int) $shop['shop_id'] ?>">Continue shopping</a>
        <form method="post" action="<?= e($base) ?>/actions/cart_process.php" class="clear-form">
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="clear">
          <input type="hidden" name="next" value="cart">
          <button class="link-button danger" type="submit">Clear cart</button>
        </form>
      </aside>
    </div>

  <?php endif; ?>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
