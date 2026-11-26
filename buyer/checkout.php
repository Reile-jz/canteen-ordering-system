<?php
declare(strict_types=1);
/**
 * Checkout — login required (rulebook: login is only requested at checkout).
 * Layout follows the shop2-main checkout view.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

require_role('buyer');

$base = defined('APP_BASE') ? APP_BASE : '';
$lines = cart_lines();
$count = cart_count();
$total = cart_total();
$shopId = cart_shop_id();

if ($lines === [] || $shopId === null) {
    header('Location: ' . $base . '/buyer/shop_menu.php#menu');
    exit;
}
$shop = db_one('SELECT shop_id, shop_name FROM shops WHERE shop_id = ?', [$shopId]);
$displayName = (string) ($shop['shop_name'] ?? 'Canteen');
$stallNo = $shopId === 1 ? '01' : '02';
$error = $_SESSION['checkout_error'] ?? null;
unset($_SESSION['checkout_error']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout — <?= e($displayName) ?> | C.O.S.T.</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
  <link rel="stylesheet" href="<?= e($base) ?>/css/pages/shop.css">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <div class="platform-bar"><div class="wrap platform-bar-inner">
    <a class="brand" href="<?= e($base) ?>/index.php"><span class="brand-qcu">QCU</span><span class="brand-divider" aria-hidden="true"></span><span class="brand-cost">C.O.S.T.</span></a>
    <span class="platform-tag">Order &amp; Pick up</span>
  </div></div>
  <header class="shop-header"><div class="wrap shop-header-inner">
    <a class="shop-name" href="<?= e($base) ?>/buyer/shop_menu.php?shop_id=<?= $shopId ?>"><?= e($displayName) ?></a>
    <p class="shop-where">QCU Canteen<strong>Shop #<?= $shopId ?></strong></p>
  </div></header>

  <main id="main" tabindex="-1">
    <?php if ($error !== null): ?><div class="wrap"><p class="notice notice-error"><?= e($error) ?></p></div><?php endif; ?>

    <section class="view" data-view="checkout">
      <div class="wrap page-head">
        <p class="eyebrow">03 / Ready for pickup</p>
        <h1 class="display">Checkout</h1>
        <p class="lead">A few details, then we'll get cooking. Logged in as <?= e($_SESSION['full_name'] ?? '') ?>.</p>
      </div>

      <form id="checkout-form" class="wrap checkout-grid" method="post" action="<?= e($base) ?>/actions/order_process.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="checkout-main">
          <h2 class="h2">Who's picking up?</h2>
          <div class="field">
            <label for="pickup-name">Pickup name <span aria-hidden="true">*</span></label>
            <input id="pickup-name" name="pickup_name" type="text" maxlength="100" required value="<?= e($_SESSION['full_name'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="pickup-phone">Mobile number <span aria-hidden="true">*</span></label>
            <input id="pickup-phone" name="mobile_number" type="tel" inputmode="tel" maxlength="25" required placeholder="0917 555 0142">
            <p class="help">Used only if the stall needs to contact you about this order.</p>
          </div>

          <hr>
          <div class="section-head"><h2 class="h2">Counter pickup</h2><span class="label accent">Free</span></div>
          <p class="strong">Main Canteen – Stall <?= $stallNo ?></p>
          <fieldset class="choices">
            <legend class="sr-only">Pickup time</legend>
            <label class="choice is-selected"><input type="radio" name="when" value="asap" checked><span><strong>As soon as possible</strong><small>Average prep 10 minutes</small></span></label>
            <label class="choice"><input type="radio" name="when" value="later"><span><strong>Pick a time</strong><small>Choose a time during shop hours</small></span></label>
          </fieldset>
          <div class="field" id="time-field" hidden>
            <label for="pickup-time">Pickup time <span aria-hidden="true">*</span></label>
            <input id="pickup-time" name="pickup_time" type="time" min="07:00" max="16:30">
          </div>
          <p class="help">Shop hours: 7:00 AM–4:30 PM</p>
          <div class="field">
            <label for="notes">Note to the stall (optional)</label>
            <input id="notes" name="order_notes" type="text" maxlength="500" placeholder="e.g. No onions, extra sauce">
          </div>

          <hr>
          <h2 class="h2">Payment method</h2>
          <fieldset class="choices">
            <legend class="sr-only">Payment method</legend>
            <label class="choice is-selected pay-choice"><input type="radio" name="payment_method" value="Counter" checked><span><strong>Pay at the counter</strong><small>Prepare the total when you pick up</small></span></label>
            <label class="choice pay-choice"><input type="radio" name="payment_method" value="E-Wallet"><span><strong>E-wallet</strong><small>Upload your payment proof below</small></span></label>
          </fieldset>
          <div class="field" id="proof-field" hidden>
            <label for="payment-proof">Payment proof <span aria-hidden="true">*</span></label>
            <input id="payment-proof" name="payment_proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">
            <p class="help">JPEG, PNG, WebP or PDF, up to 5 MB.</p>
          </div>
        </div>

        <div class="checkout-side">
          <div class="section-head"><h2 class="h2">One last look</h2><a class="edit-link" href="<?= e($base) ?>/buyer/shop_menu.php?shop_id=<?= $shopId ?>#cart">Edit cart</a></div>
          <?php require __DIR__ . '/../includes/cart_summary.php'; ?>
          <p class="after">After placing your order, keep the order number and show it at Stall <?= $stallNo ?> when you pick up.</p>
          <button class="btn btn-primary btn-wide" type="submit"><span>Place pickup order</span><span>₱<?= number_format($total, 2) ?> →</span></button>
        </div>
      </form>
    </section>
  </main>

  <footer class="site-footer"><div class="wrap footer-inner">
    <span class="mono">QCU / C.O.S.T.</span><span><?= e($displayName) ?> · Main Canteen – Stall <?= $stallNo ?></span>
  </div></footer>
  <script>
    (function () {
      var when = Array.prototype.slice.call(document.querySelectorAll('input[name="when"]'));
      var pay = Array.prototype.slice.call(document.querySelectorAll('input[name="payment_method"]'));
      function sync() {
        var later = when.some(function (r) { return r.checked && r.value === 'later'; });
        document.getElementById('time-field').hidden = !later;
        var wallet = pay.some(function (r) { return r.checked && r.value === 'E-Wallet'; });
        document.getElementById('proof-field').hidden = !wallet;
      }
      when.concat(pay).forEach(function (r) { r.addEventListener('change', sync); });
      sync();
    })();
  </script>
</body>
</html>
