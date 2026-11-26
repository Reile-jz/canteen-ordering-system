<?php
declare(strict_types=1);
/**
 * Contacts (main dashboard). Public inquiry form; messages go to
 * contact_messages with shop_id NULL or the selected shop.
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/dbh.php';

$base = defined('APP_BASE') ? APP_BASE : '';
$shops = db_all('SELECT shop_id, shop_name FROM shops ORDER BY shop_id');
$flash = flash_get();
$selectedShop = (int) ($_GET['shop_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contacts — C.O.S.T.</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
</head>
<body>
<?php require dirname(__DIR__) . '/includes/navbar.php'; ?>

<main class="container page">
  <p class="eyebrow">Get in touch</p>
  <h1>Contacts</h1>
  <p class="lead">Ask about the website, an order, or a specific canteen. Messages sent to a shop appear in that seller's inbox.</p>

  <?php if ($flash !== null): ?>
    <p class="notice <?= $flash['type'] === 'ok' ? 'notice-ok' : 'notice-error' ?>"><?= e($flash['message']) ?></p>
  <?php endif; ?>

  <div class="cart-layout" style="display:grid;gap:20px;grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <section class="card">
      <h2>Send an inquiry</h2>
      <form method="post" action="<?= e($base) ?>/actions/contact_process.php">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="main">
        <div class="field">
          <label for="sender_name">Your name</label>
          <input id="sender_name" name="sender_name" type="text" maxlength="100" required value="<?= e($_SESSION['full_name'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="sender_email">Email</label>
          <input id="sender_email" name="sender_email" type="email" maxlength="150" required>
        </div>
        <div class="field">
          <label for="shop_id">Send to</label>
          <select id="shop_id" name="shop_id">
            <option value="0" <?= $selectedShop === 0 ? 'selected' : '' ?>>C.O.S.T. website (general)</option>
            <?php foreach ($shops as $shop): ?>
              <option value="<?= (int) $shop['shop_id'] ?>" <?= $selectedShop === (int) $shop['shop_id'] ? 'selected' : '' ?>><?= e((string) $shop['shop_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="subject">Subject</label>
          <input id="subject" name="subject" type="text" maxlength="150" placeholder="e.g. Order #12 pickup time">
        </div>
        <div class="field">
          <label for="message">Message</label>
          <textarea id="message" name="message" rows="5" maxlength="2000" required></textarea>
        </div>
        <button class="btn" type="submit">Send message</button>
      </form>
    </section>

    <aside class="card">
      <h2>Canteen information</h2>
      <ul class="contact-list" style="list-style:none;padding:0;margin:0">
        <li style="display:flex;justify-content:space-between;gap:1rem;padding:.7rem 0;border-bottom:1px solid var(--line)">
          <span class="muted">Location</span><span>QCU Main Canteen</span>
        </li>
        <li style="display:flex;justify-content:space-between;gap:1rem;padding:.7rem 0;border-bottom:1px solid var(--line)">
          <span class="muted">Hours</span><span>Mon–Fri, 7:00 AM–4:30 PM</span>
        </li>
        <li style="display:flex;justify-content:space-between;gap:1rem;padding:.7rem 0;border-bottom:1px solid var(--line)">
          <span class="muted">Pickup</span><span>Counter only</span>
        </li>
        <?php foreach ($shops as $shop): ?>
          <li style="display:flex;justify-content:space-between;gap:1rem;padding:.7rem 0;border-bottom:1px solid var(--line)">
            <span class="muted">Shop #<?= (int) $shop['shop_id'] ?></span>
            <a href="<?= e($base) ?>/buyer/shop_menu.php?shop_id=<?= (int) $shop['shop_id'] ?>"><?= e((string) $shop['shop_name']) ?> →</a>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="muted small" style="margin-top:1rem">For an order already placed, include the order number so the seller can find it faster.</p>
    </aside>
  </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
