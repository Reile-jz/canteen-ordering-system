<?php
/**
 * Seller dashboard shell — same look as the buyer shop pages (shop2-main).
 *
 * Usage:
 *   require __DIR__ . '/../includes/seller_shell.php';
 *   seller_head('Orders', 'orders', 'Orders', 'Today at the counter', 'Only your shop’s orders appear here.');
 *   ... content inside <main> ...
 *   seller_foot();
 */
declare(strict_types=1);

if (!function_exists('seller_head')) {
    /**
     * Prints the document head, platform bar, shop header, tab nav and
     * opens <main>. $active is one of: orders, menu, stock, sales, inbox.
     */
    function seller_head(string $title, string $active, string $eyebrow, string $heading, string $lead = ''): void
    {
        $base = defined('APP_BASE') ? APP_BASE : '';
        $shopId = current_user_shop_id();
        $shop = $shopId !== null
            ? db_one('SELECT shop_name, is_open FROM shops WHERE shop_id = ?', [$shopId])
            : null;
        $shopName = (string) ($shop['shop_name'] ?? 'Your shop');
        $isOpen = (int) ($shop['is_open'] ?? 0) === 1;
        $flash = flash_get();
        $tabs = [
            'orders' => ['Orders', '/seller/orders.php'],
            'menu'   => ['Menu', '/seller/menu.php'],
            'stock'  => ['Stock', '/seller/stock.php'],
            'sales'  => ['Sales', '/seller/sales.php'],
            'inbox'  => ['Inbox', '/seller/contacts.php'],
        ];
        ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="theme-color" content="#930400" />
  <title><?= e($title) ?> | <?= e($shopName) ?> — C.O.S.T.</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css" />
  <link rel="stylesheet" href="<?= e($base) ?>/css/pages/shop.css" />
  <link rel="stylesheet" href="<?= e($base) ?>/css/pages/seller.css" />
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
      <span class="platform-tag">Seller dashboard</span>
    </div>
  </div>

  <header class="shop-header">
    <div class="wrap shop-header-inner">
      <div>
        <a class="shop-name" href="<?= e($base) ?>/seller/orders.php"><?= e($shopName) ?></a>
        <p class="shop-where" style="text-align:left">Signed in as <strong><?= e((string) ($_SESSION['full_name'] ?? '')) ?></strong></p>
      </div>
      <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
        <span class="open-pill <?= $isOpen ? '' : 'is-closed' ?>">
          <span class="dot" aria-hidden="true"></span>
          <span><?= $isOpen ? 'Shop open' : 'Shop closed' ?></span>
        </span>
        <form method="post" action="<?= e($base) ?>/actions/seller_process.php" class="no-print">
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="shop_toggle">
          <input type="hidden" name="back" value="<?= e($active . '.php') ?>">
          <button class="btn btn-small btn-ghost" type="submit"><?= $isOpen ? 'Close shop' : 'Open shop' ?></button>
        </form>
        <a class="btn btn-small btn-ghost" href="<?= e($base) ?>/actions/auth_process.php?logout=1">Log out</a>
      </div>
    </div>
  </header>

  <nav class="tabs" aria-label="Seller sections">
    <div class="wrap tabs-inner">
      <?php foreach ($tabs as $key => [$label, $path]): ?>
        <a href="<?= e($base) . $path ?>" <?= $key === $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="<?= e($base) ?>/buyer/shop_menu.php?shop_id=<?= (int) $shopId ?>" target="_blank" rel="noopener">View shop ↗</a>
    </div>
  </nav>

  <main id="main" class="seller-main" tabindex="-1">
    <?php if ($flash !== null): ?>
      <div class="wrap" style="padding-top:1rem">
        <p class="notice <?= $flash['type'] === 'ok' ? 'notice-ok' : 'notice-error' ?>"><?= e($flash['message']) ?></p>
      </div>
    <?php endif; ?>
    <div class="wrap seller-page">
      <p class="eyebrow"><?= e($eyebrow) ?></p>
      <h1 class="display small"><?= e($heading) ?></h1>
      <?php if ($lead !== ''): ?><p class="lead"><?= e($lead) ?></p><?php endif; ?>
    </div>
    <div class="wrap">
        <?php
    }

    function seller_foot(): void
    {
        $base = defined('APP_BASE') ? APP_BASE : '';
        ?>
    </div>
  </main>

  <footer class="site-footer">
    <div class="wrap footer-inner">
      <span class="mono">QCU / C.O.S.T.</span>
      <span>Seller dashboard</span>
      <nav class="footer-links" style="display:flex;gap:16px">
        <a href="<?= e($base) ?>/buyer/about.php">About</a>
        <a href="<?= e($base) ?>/buyer/contacts.php">Contacts</a>
      </nav>
    </div>
  </footer>
</body>
</html>
        <?php
    }

    /** CSS class for an order status pill. */
    function status_pill(string $status): string
    {
        return match ($status) {
            'Pending' => 'pill-pending',
            'Preparing' => 'pill-preparing',
            'Ready' => 'pill-ready',
            'Completed' => 'pill-completed',
            'Cancelled' => 'pill-cancelled',
            default => 'pill-completed',
        };
    }

    /** CSS class for a payment status pill. */
    function payment_pill(string $status): string
    {
        return match ($status) {
            'Unpaid' => 'pill-unpaid',
            'For verification' => 'pill-verification',
            'Paid' => 'pill-paid',
            default => 'pill-unpaid',
        };
    }
}
