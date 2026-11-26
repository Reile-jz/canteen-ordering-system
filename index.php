<?php
/**
 * Welcome page — TEMPORARY PLACEHOLDER.
 *
 * The redesigned landing page will replace this file. Everything behind it is
 * live: the shop menus, cart, checkout, receipts and the seller dashboard.
 * Keep this page public (no login required) and dependency-light.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$base = defined('APP_BASE') ? APP_BASE : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>C.O.S.T. — Canteen Ordering System and Tracker</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
  <link rel="stylesheet" href="<?= e($base) ?>/css/pages/placeholder.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar.php'; ?>

<main class="container placeholder">
  <section class="placeholder-card">
    <p class="placeholder-eyebrow">Quezon City University</p>
    <h1>C.O.S.T.</h1>
    <p class="placeholder-lead">
      Canteen Ordering System and Tracker. A new welcome page is being designed —
      the system behind it is already running.
    </p>

    <div class="placeholder-actions">
      <a class="btn" href="<?= e($base) ?>/buyer/shop_menu.php">Browse the menu</a>
      <a class="btn btn-outline" href="<?= e($base) ?>/buyer/about.php">About the system</a>
      <a class="btn btn-outline" href="<?= e($base) ?>/buyer/contacts.php">Contacts</a>
    </div>

    <p class="placeholder-note">Placeholder page · new landing design in progress</p>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
