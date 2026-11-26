<?php
declare(strict_types=1);
/**
 * Shop page — ONE template for both shops (rulebook: isang template para sa stall 1 & 2).
 *
 * Design: preserved shop2-main layout (css/pages/shop.css).
 * Backend: category grouping by display_order, one-shop cart rule, live stock
 * and "available today" flags, per-shop about + inquiry form.
 *
 * Guests may browse and add to the cart; login is only demanded at checkout.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

$base = defined('APP_BASE') ? APP_BASE : '';
$role = current_user_role();

$shops = db_all('SELECT shop_id, shop_code, shop_name, is_open FROM shops ORDER BY shop_id');
$shopId = (int) ($_GET['shop_id'] ?? 0);
if ($shopId <= 0 && $shops !== []) {
    $shopId = (int) $shops[0]['shop_id'];
}

$shop = null;
foreach ($shops as $candidate) {
    if ((int) $candidate['shop_id'] === $shopId) {
        $shop = $candidate;
        break;
    }
}

if ($shop === null) {
    http_response_code(404);
    exit('Shop not found.');
}

$shopId = (int) $shop['shop_id'];
$displayName = (string) $shop['shop_name'];
$stallNo = str_pad((string) $shopId, 2, '0', STR_PAD_LEFT);
$isOpen = (int) $shop['is_open'] === 1;
$heroImage = $shopId === 2 ? 'canteen2.jpg' : 'chicken.jpg';

$categories = db_all(
    'SELECT category_id, category_name FROM categories
      WHERE shop_id = ? AND is_active = 1
   ORDER BY display_order, category_id',
    [$shopId]
);
$items = db_all(
    'SELECT item_id, category_id, item_name, description, price, stock, is_available_today, image_path
       FROM shop_items
      WHERE shop_id = ? AND is_active = 1
   ORDER BY item_name',
    [$shopId]
);
$byCategory = [];
$looseItems = [];
foreach ($items as $item) {
    $catId = (int) ($item['category_id'] ?? 0);
    if ($catId > 0) {
        $byCategory[$catId][] = $item;
    } else {
        $looseItems[] = $item;
    }
}

$lines = cart_lines();
$count = cart_count();
$total = cart_total();
$cartShopId = cart_shop_id();
$cartElsewhere = $cartShopId !== null && $cartShopId !== $shopId;
$cartShopName = $cartElsewhere ? (string) db_value('SELECT shop_name FROM shops WHERE shop_id = ?', [$cartShopId]) : '';
$cartItems = cart_get()['items'];
$flash = flash_get();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#930400" />
  <title><?= e($displayName) ?> | QCU C.O.S.T. Shop #<?= $shopId ?></title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css" />
  <link rel="stylesheet" href="<?= e($base) ?>/css/pages/shop.css" />
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <div class="platform-bar">
    <div class="wrap platform-bar-inner">
      <a class="brand" href="<?= e($base) ?>/index.php" aria-label="QCU C.O.S.T. home">
        <span class="brand-qcu">QCU</span>
        <span class="brand-divider" aria-hidden="true"></span>
        <span class="brand-cost">C.O.S.T.</span>
      </a>
      <span class="platform-tag">Order &amp; Pick up</span>
    </div>
  </div>

  <header class="shop-header">
    <div class="wrap shop-header-inner">
      <a class="shop-name" href="#overview" data-tab="overview"><?= e($displayName) ?></a>
      <p class="shop-where">QCU Canteen<strong>Shop #<?= $shopId ?></strong></p>
    </div>
  </header>

  <nav class="tabs" aria-label="Order steps">
    <div class="wrap tabs-inner">
      <a href="#overview" data-tab="overview">Overview</a>
      <a href="#menu" data-tab="menu">Menu</a>
      <a href="#cart" data-tab="cart">Cart <span class="tab-count">(<span data-cart-count><?= $count ?></span>)</span></a>
      <?php if ($role === 'buyer'): ?>
        <a href="<?= e($base) ?>/buyer/checkout.php">Checkout</a>
        <a href="<?= e($base) ?>/buyer/my_orders.php">My orders</a>
      <?php elseif ($role === 'seller'): ?>
        <a href="<?= e($base) ?>/seller/orders.php">Seller dashboard</a>
      <?php else: ?>
        <a href="#login" id="login-open">Log in to check out</a>
      <?php endif; ?>
    </div>
  </nav>

  <main id="main" tabindex="-1">
    <?php if ($flash !== null): ?>
      <div class="wrap"><p class="notice <?= $flash['type'] === 'ok' ? 'notice-ok' : 'notice-error' ?>"><?= e($flash['message']) ?></p></div>
    <?php endif; ?>

    <?php if ($cartElsewhere): ?>
      <div class="wrap">
        <div class="notice notice-info">
          <p>Your cart has items from <strong><?= e($cartShopName) ?></strong>. A cart can only hold one shop at a time.</p>
          <form method="post" action="<?= e($base) ?>/actions/cart_process.php">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="clear">
            <input type="hidden" name="shop_id" value="<?= $shopId ?>">
            <button class="btn btn-small btn-danger" type="submit">Clear cart and switch shop</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <section class="view" id="view-overview" data-view="overview" aria-labelledby="overview-title">
      <div class="wrap overview-grid">
        <div class="overview-copy">
          <div class="overview-top">
            <p class="eyebrow">Your campus lunch stop</p>
            <span class="open-pill <?= $isOpen ? '' : 'is-closed' ?>">
              <span class="dot" aria-hidden="true"></span>
              <span><?= $isOpen ? 'Open for orders' : 'Currently closed' ?></span>
            </span>
          </div>
          <h1 id="overview-title" class="display">Good food. Between classes.</h1>
          <p class="lead"><?= e($displayName) ?> — QCU Canteen Shop #<?= $shopId ?>. Order ahead from the official menu, then show your order number at the counter when you pick up.</p>
        </div>
        <figure class="overview-photo">
          <img src="<?= e($base) ?>/assets/shop/<?= e($heroImage) ?>" alt="" />
        </figure>
        <div class="facts">
          <div class="fact-row">
            <div><p class="label">Canteen hours</p><p class="fact">7:00 AM–4:30 PM</p></div>
            <div><p class="label">Average prep</p><p class="fact">10 minutes</p></div>
          </div>
          <div class="fact-row counter-row">
            <div><p class="label">Find your counter</p><p class="fact fact-light">Main Canteen – Stall <?= e($stallNo) ?></p></div>
            <span class="big-num" aria-hidden="true"><?= e($stallNo) ?></span>
          </div>
        </div>
        <div class="cta">
          <h2 class="h2">Less waiting. More eating.</h2>
          <p class="muted">Choose your meal → Log in at checkout → Place your order → Pay at the counter or upload e-wallet proof.</p>
          <a class="btn btn-primary btn-wide" href="#menu"><span>Explore the menu</span><span aria-hidden="true">→</span></a>
          <a class="cart-link" href="#cart" <?= $count > 0 ? '' : 'hidden' ?>>Your cart: <span data-cart-items-text><?= $count ?> items</span> · <span data-cart-total>₱<?= number_format($total, 2) ?></span> →</a>
        </div>
      </div>

      <div class="wrap about-grid">
        <section aria-labelledby="about-shop-title">
          <p class="eyebrow">About this shop</p>
          <h2 class="h2" id="about-shop-title"><?= e($displayName) ?></h2>
          <p><?= $shopId === 2
              ? 'Kainah Diner serves the QCU Main Canteen’s rice meals, pancit canton and budget snacks. Everything is cooked in small batches each morning, so the menu you see is the menu available today.'
              : 'Canteen 1 serves the QCU Main Canteen’s breakfast plates, lunch rice meals and afternoon snacks, prepared fresh each school day.' ?></p>
          <p class="muted">Ordering online only reserves your food. Payment is settled at the counter, or in advance through e-wallet with a proof upload.</p>
          <ul class="contact-list">
            <li><span class="label">Location</span><span>QCU Main Canteen · Stall <?= e($stallNo) ?></span></li>
            <li><span class="label">Hours</span><span>Monday–Friday, 7:00 AM–4:30 PM</span></li>
            <li><span class="label">Pickup</span><span>Counter pickup only</span></li>
            <li><span class="label">Payment</span><span>Cash at counter or e-wallet</span></li>
          </ul>
        </section>
        <section class="contact" aria-labelledby="contact-shop-title">
          <p class="eyebrow">Contact this shop</p>
          <h2 class="h2" id="contact-shop-title">Send an inquiry</h2>
          <p class="muted">Questions about ingredients, bulk orders or an existing order? Message the stall and the seller will see it in their dashboard.</p>
          <form method="post" action="<?= e($base) ?>/actions/contact_process.php">
            <?= csrf_field() ?>
            <input type="hidden" name="shop_id" value="<?= $shopId ?>">
            <input type="hidden" name="next" value="shop">
            <div class="field">
              <label for="shop-contact-name">Your name</label>
              <input id="shop-contact-name" name="sender_name" type="text" maxlength="100" required value="<?= e($_SESSION['full_name'] ?? '') ?>">
            </div>
            <div class="field">
              <label for="shop-contact-email">Email</label>
              <input id="shop-contact-email" name="sender_email" type="email" maxlength="150" required>
            </div>
            <div class="field">
              <label for="shop-contact-subject">Subject</label>
              <input id="shop-contact-subject" name="subject" type="text" maxlength="150" placeholder="e.g. Is the sisig spicy?">
            </div>
            <div class="field">
              <label for="shop-contact-message">Message</label>
              <textarea id="shop-contact-message" name="message" rows="4" maxlength="2000" required></textarea>
            </div>
            <button class="btn btn-primary" type="submit">Send inquiry</button>
          </form>
        </section>
      </div>

      <div class="wrap">
        <section class="more-shops" aria-labelledby="more-heading">
          <h2 class="h2" id="more-heading">Other canteen shop</h2>
          <div class="shop-options">
            <?php foreach ($shops as $other): ?>
              <?php if ((int) $other['shop_id'] === $shopId) { continue; } ?>
              <article>
                <span class="label">Shop #<?= (int) $other['shop_id'] ?></span>
                <h3><?= e((string) $other['shop_name']) ?></h3>
                <span class="soon"><?= (int) $other['is_open'] === 1 ? 'Open for orders' : 'Currently closed' ?></span>
                <a class="btn btn-small" href="<?= e($base) ?>/buyer/shop_menu.php?shop_id=<?= (int) $other['shop_id'] ?>">View menu</a>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    </section>

    <section class="view" id="view-menu" data-view="menu" aria-labelledby="menu-title" hidden>
      <div class="wrap page-head">
        <p class="eyebrow">01 / Choose your food</p>
        <h1 class="display" id="menu-title">The menu</h1>
        <p class="lead">Official menu · Counter pickup at Stall <?= e($stallNo) ?> · Average prep 10 minutes.</p>
        <?php if (!$isOpen): ?>
          <p class="notice notice-info"><?= e($displayName) ?> is closed right now. You can browse today’s menu; ordering reopens when the seller opens the shop.</p>
        <?php endif; ?>
        <?php if ($categories !== []): ?>
          <nav class="jump" aria-label="Menu categories">
            <?php foreach ($categories as $i => $cat): ?>
              <?php if (($byCategory[(int) $cat['category_id']] ?? []) === []) { continue; } ?>
              <a href="#cat-<?= (int) $cat['category_id'] ?>" data-jump="cat-<?= (int) $cat['category_id'] ?>" class="<?= $i === 0 ? 'is-active' : '' ?>"><?= e((string) $cat['category_name']) ?> ↓</a>
            <?php endforeach; ?>
          </nav>
        <?php endif; ?>
      </div>

      <div class="wrap menu-grid">
        <div class="menu-col">
          <?php if ($items === []): ?>
            <p class="notice notice-error">This shop has no items on the menu yet.</p>
          <?php endif; ?>

          <?php foreach ($categories as $cat): ?>
            <?php $catId = (int) $cat['category_id']; ?>
            <?php if (($byCategory[$catId] ?? []) === []) { continue; } ?>
            <section class="menu-section" id="cat-<?= $catId ?>" aria-labelledby="heading-<?= $catId ?>">
              <div class="section-head">
                <h2 class="h2" id="heading-<?= $catId ?>"><?= e((string) $cat['category_name']) ?></h2>
                <span class="label"><?= count($byCategory[$catId]) ?> choices</span>
              </div>
              <?php foreach ($byCategory[$catId] as $item): ?>
                <?php require __DIR__ . '/../includes/shop_item_card.php'; ?>
              <?php endforeach; ?>
            </section>
          <?php endforeach; ?>

          <?php if ($looseItems !== []): ?>
            <section class="menu-section" id="cat-other" aria-labelledby="heading-other">
              <div class="section-head"><h2 class="h2" id="heading-other">Other</h2></div>
              <?php foreach ($looseItems as $item): ?>
                <?php require __DIR__ . '/../includes/shop_item_card.php'; ?>
              <?php endforeach; ?>
            </section>
          <?php endif; ?>
        </div>

        <div class="side-col">
          <?php require __DIR__ . '/../includes/cart_summary.php'; ?>
          <a class="btn btn-primary btn-wide view-cart-btn" href="#cart"><span>View cart · <span data-cart-items-text><?= $count ?> items</span></span><span><span data-cart-total>₱<?= number_format($total, 2) ?></span> →</span></a>
          <p class="tiny muted center">Counter pickup · Cash or e-wallet</p>
        </div>
      </div>
      <div class="wrap"><p class="allergy">Food allergy? Ask the stall team about ingredients before ordering.</p></div>
    </section>

    <section class="view" id="view-cart" data-view="cart" aria-labelledby="cart-title" hidden>
      <div class="wrap page-head">
        <p class="eyebrow">02 / Check your order</p>
        <div class="head-row"><h1 class="display" id="cart-title">Your cart</h1><span class="label" data-cart-items-text><?= $count ?> items</span></div>
        <p class="muted"><?= e($displayName) ?> · QCU Canteen / Shop #<?= $shopId ?></p>
      </div>
      <div class="wrap cart-grid">
        <div class="cart-main">
          <?php if ($lines === []): ?>
            <div class="cart-empty">
              <p class="h2">Your cart is empty.</p>
              <p class="muted">Pick something from the menu to get started.</p>
              <a class="btn btn-primary" href="#menu">Browse the menu</a>
            </div>
          <?php else: ?>
            <ul class="cart-list">
              <?php foreach ($lines as $line): ?>
                <li class="cart-row">
                  <img src="<?= e($base) ?>/<?= e(cart_image($line)) ?>" alt="" />
                  <div class="info"><h3><?= e((string) $line['item_name']) ?></h3><span>₱<?= number_format((float) $line['price'], 2) ?> each</span></div>
                  <strong class="line-price">₱<?= number_format((float) $line['line_total'], 2) ?></strong>
                  <form method="post" action="<?= e($base) ?>/actions/cart_process.php" class="qty-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="set">
                    <input type="hidden" name="item_id" value="<?= (int) $line['item_id'] ?>">
                    <input type="hidden" name="shop_id" value="<?= $shopId ?>">
                    <button type="submit" name="qty" value="<?= (int) $line['quantity'] - 1 ?>" aria-label="Decrease quantity">−</button>
                    <output><?= (int) $line['quantity'] ?></output>
                    <button type="submit" name="qty" value="<?= (int) $line['quantity'] + 1 ?>" aria-label="Increase quantity">+</button>
                  </form>
                  <form method="post" action="<?= e($base) ?>/actions/cart_process.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="remove">
                    <input type="hidden" name="item_id" value="<?= (int) $line['item_id'] ?>">
                    <input type="hidden" name="shop_id" value="<?= $shopId ?>">
                    <button class="remove" type="submit">Remove</button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <p class="back-link-wrap"><a class="back-link" href="#menu">← Add more from the menu</a></p>
          <section class="pickup-info">
            <p class="eyebrow">Counter pickup</p>
            <h2 class="h2">Main Canteen – Stall <?= e($stallNo) ?></h2>
            <p class="muted">Average prep: 10 minutes. Keep your order number for pickup.</p>
          </section>
        </div>
        <div class="cart-side">
          <?php require __DIR__ . '/../includes/cart_summary.php'; ?>
          <a class="btn btn-primary btn-wide" href="<?= e($base) ?>/buyer/checkout.php"><span>Continue to checkout</span><span>₱<?= number_format($total, 2) ?> →</span></a>
          <p class="tiny muted center">Log in is required at checkout.</p>
        </div>
      </div>
    </section>
  </main>

  <a class="sticky-cart" id="sticky-cart" href="#cart" <?= $count > 0 ? '' : 'hidden' ?>>
    <span>View cart · <span data-cart-items-text><?= $count ?> items</span></span>
    <strong data-cart-total>₱<?= number_format($total, 2) ?></strong>
  </a>

  <footer class="site-footer">
    <div class="wrap footer-inner">
      <span class="mono">QCU / C.O.S.T.</span>
      <span><?= e($displayName) ?> · Main Canteen – Stall <?= e($stallNo) ?></span>
      <nav class="footer-links" style="display:flex;gap:16px">
        <a href="<?= e($base) ?>/buyer/about.php">About</a>
        <a href="<?= e($base) ?>/buyer/contacts.php">Contacts</a>
      </nav>
    </div>
  </footer>
  <script src="<?= e($base) ?>/js/shop.js"></script>
  <?php require __DIR__ . '/../includes/login_dialog.php'; ?>
</body>
</html>
