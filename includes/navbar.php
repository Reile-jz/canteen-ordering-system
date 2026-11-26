<?php
/**
 * Shared navigation bar. Requires includes/auth.php to be loaded first.
 *
 * COST Decisions: login lives in a navbar popup so the welcome page stays
 * public; buyers are only forced to log in at checkout. The popup degrades to
 * the standalone auth page when JavaScript is unavailable.
 */
declare(strict_types=1);

require_once __DIR__ . '/cart.php';

$base = defined('APP_BASE') ? APP_BASE : '';
$role = current_user_role();
$name = $_SESSION['full_name'] ?? '';
$authUrl = e($base) . '/actions/auth_process.php';
$cartCount = $role === 'seller' ? 0 : cart_count();
?>
<nav class="navbar">
  <a class="navbar-brand" href="<?= e($base) ?>/index.php">C.O.S.T.</a>
  <ul class="navbar-links">
    <li><a href="<?= e($base) ?>/index.php">Welcome</a></li>
    <li><a href="<?= e($base) ?>/buyer/about.php">About</a></li>
    <li><a href="<?= e($base) ?>/buyer/contacts.php">Contacts</a></li>
    <?php if ($role === 'seller'): ?>
      <li><a href="<?= e($base) ?>/seller/orders.php">Orders</a></li>
      <li><a href="<?= e($base) ?>/seller/menu.php">Menu</a></li>
      <li><a href="<?= e($base) ?>/seller/stock.php">Stock</a></li>
      <li><a href="<?= e($base) ?>/seller/sales.php">Sales</a></li>
      <li><a href="<?= e($base) ?>/seller/contacts.php">Inbox</a></li>
    <?php else: ?>
      <li><a href="<?= e($base) ?>/buyer/shop_menu.php">Shop Menu</a></li>
      <li><a href="<?= e($base) ?>/buyer/cart.php">Cart<?= $cartCount > 0 ? ' (' . $cartCount . ')' : '' ?></a></li>
      <?php if ($role === 'buyer'): ?>
        <li><a href="<?= e($base) ?>/buyer/my_orders.php">My Orders</a></li>
      <?php endif; ?>
    <?php endif; ?>
  </ul>
  <div class="navbar-account">
    <?php if ($role !== null): ?>
      <span class="navbar-user"><?= e($name) ?></span>
      <a class="btn btn-ghost" href="<?= $authUrl ?>?logout=1">Log out</a>
    <?php else: ?>
      <a class="btn btn-ghost" href="<?= $authUrl ?>" data-open-login>Log in / Sign up</a>
    <?php endif; ?>
  </div>
</nav>

<?php require __DIR__ . '/login_dialog.php'; ?>
