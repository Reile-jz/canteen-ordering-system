<?php
declare(strict_types=1);
/**
 * About the website (main dashboard). Public page — login is only required
 * at checkout.
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/dbh.php';

$base = defined('APP_BASE') ? APP_BASE : '';
$shops = db_all('SELECT shop_id, shop_name, is_open FROM shops ORDER BY shop_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>About C.O.S.T. — QCU Canteen Ordering</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
</head>
<body>
<?php require dirname(__DIR__) . '/includes/navbar.php'; ?>

<main class="container page">
  <p class="eyebrow">About the website</p>
  <h1>C.O.S.T.</h1>
  <p class="lead">Canteen Ordering System and Tracker — a QCU project that lets students order from the campus canteens ahead of time and track the order until pickup.</p>

  <section class="card" style="margin-bottom:20px">
    <h2>What it solves</h2>
    <p>The lunch break is short and the canteen queue is long. C.O.S.T. moves the ordering step online: pick a shop, add dishes from that shop's menu, choose a pickup time, and pay at the counter or in advance by e-wallet. The seller sees the order immediately and moves it through Pending → Preparing → Ready → Completed.</p>
    <p class="muted">Only orders for the current school day are accepted, so the menu always reflects what is actually available today.</p>
  </section>

  <section class="card" style="margin-bottom:20px">
    <h2>How ordering works</h2>
    <ol class="guide" style="margin:0;padding-left:1.2rem;display:grid;gap:.6rem">
      <li><strong>Browse one shop.</strong> Every order belongs to a single canteen; switching shops clears the cart first.</li>
      <li><strong>Add dishes and check the cart.</strong> Stock and “available today” are set by the seller each morning.</li>
      <li><strong>Log in and check out.</strong> Pick ASAP or a time between 7:00 AM and 4:30 PM, then choose counter payment or e-wallet.</li>
      <li><strong>Track and pick up.</strong> Your order number is on the e-receipt; show it at the counter when the order is Ready.</li>
    </ol>
  </section>

  <section class="card" style="margin-bottom:20px">
    <h2>The shops</h2>
    <div class="grid">
      <?php foreach ($shops as $shop): ?>
        <article class="card">
          <h3><?= e((string) $shop['shop_name']) ?></h3>
          <p class="muted"><?= (int) $shop['is_open'] === 1 ? 'Open for orders today' : 'Closed right now' ?></p>
          <a class="btn btn-small" href="<?= e($base) ?>/buyer/shop_menu.php?shop_id=<?= (int) $shop['shop_id'] ?>">View menu</a>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <h2>Frequently asked</h2>
    <details style="border-bottom:1px solid var(--line);padding:.7rem 0">
      <summary style="cursor:pointer;font-weight:600">Can I order from both shops in one order?</summary>
      <p class="muted" style="margin:.5rem 0 0">No. One order belongs to one shop. Adding a dish from the other shop clears the cart after you confirm.</p>
    </details>
    <details style="border-bottom:1px solid var(--line);padding:.7rem 0">
      <summary style="cursor:pointer;font-weight:600">Do I need an account to browse?</summary>
      <p class="muted" style="margin:.5rem 0 0">No. The welcome page, shop menus, this page and the contact form are public. You log in — or sign up as a buyer — at checkout.</p>
    </details>
    <details style="border-bottom:1px solid var(--line);padding:.7rem 0">
      <summary style="cursor:pointer;font-weight:600">How do I pay by e-wallet?</summary>
      <p class="muted" style="margin:.5rem 0 0">Choose E-wallet at checkout and upload a screenshot or PDF of the transfer. The seller verifies it and the receipt shows “Paid”. Counter payment stays “Unpaid” until you pay at pickup.</p>
    </details>
    <details style="padding:.7rem 0">
      <summary style="cursor:pointer;font-weight:600">Can I cancel?</summary>
      <p class="muted" style="margin:.5rem 0 0">Buyers may cancel while the order is still Pending. Once the seller starts preparing it, ask the stall directly.</p>
    </details>
  </section>

  <p style="margin-top:20px"><a class="btn" href="<?= e($base) ?>/buyer/shop_menu.php">Browse the menu</a> <a class="btn btn-ghost-outline" href="<?= e($base) ?>/buyer/contacts.php">Contact us</a></p>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
