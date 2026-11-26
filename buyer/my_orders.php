<?php
declare(strict_types=1);
/** Buyer order history + status tracker + cancel while Pending. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';

require_role('buyer');

$base = defined('APP_BASE') ? APP_BASE : '';
$orders = db_all(
    'SELECT o.order_id, o.total_amount, o.pickup_time, o.order_status, o.payment_status,
            o.payment_method, o.created_at, s.shop_id, s.shop_name
       FROM orders o JOIN shops s ON s.shop_id = o.shop_id
      WHERE o.buyer_id = ?
      ORDER BY o.order_id DESC LIMIT 100',
    [current_user_id()]
);
$steps = ['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Orders — C.O.S.T.</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar.php'; ?>
<main class="container page">
  <h1>My orders</h1>
  <p class="muted">Status flow: Pending → Preparing → Ready → Completed / Cancelled.</p>

  <?php if ($orders === []): ?>
    <p class="notice notice-ok">You have not placed an order yet. <a href="<?= e($base) ?>/buyer/shop_menu.php">Browse the menu</a>.</p>
  <?php else: ?>
    <?php foreach ($orders as $order): ?>
      <?php $isCancelled = $order['order_status'] === 'Cancelled'; ?>
      <article class="card" style="margin-bottom:16px">
        <div class="head-row">
          <h2 style="margin:0">Order #<?= (int) $order['order_id'] ?></h2>
          <span class="badge"><?= e($order['order_status']) ?></span>
        </div>
        <p class="muted">
          <?= e($order['shop_name']) ?>
          · ₱<?= number_format((float) $order['total_amount'], 2) ?>
          · Pickup: <?= $order['pickup_time'] !== null ? e($order['pickup_time']) : 'As soon as possible' ?>
          · Payment: <?= e($order['payment_method']) ?> / <?= e($order['payment_status']) ?>
        </p>
        <?php if (!$isCancelled): ?>
          <ol class="tracker" style="display:flex;gap:18px;list-style:none;padding:0;flex-wrap:wrap">
            <?php foreach ($steps as $i => $step): ?>
              <?php $done = array_search($order['order_status'], $steps, true) >= $i; ?>
              <li class="<?= $done ? 'is-complete' : '' ?>"><?= e($step) ?></li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
        <p>
          <a class="btn btn-small" href="<?= e($base) ?>/buyer/e_receipt.php?order_id=<?= (int) $order['order_id'] ?>">E-receipt</a>
          <?php if ($order['order_status'] === 'Pending'): ?>
            <form method="post" action="<?= e($base) ?>/actions/order_process.php" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="op" value="cancel">
              <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
              <button class="btn btn-small btn-danger" type="submit">Cancel order</button>
            </form>
          <?php endif; ?>
        </p>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
