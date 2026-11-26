<?php
/**
 * Login / Sign-up / Role redirect.
 *
 * This single file is the form handler described in COST Decisions.pdf.
 * Buyers self-register. Sellers are created only by setup_sellers.php and
 * can never be created through this public form.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$base = defined('APP_BASE') ? APP_BASE : '';
$error = '';
$mode = isset($_GET['mode']) && $_GET['mode'] === 'signup' ? 'signup' : 'login';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: ' . $base . '/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_once __DIR__ . '/../includes/dbh.php';

    $action = $_POST['action'] ?? '';

    if ($action === 'signup') {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $error = 'Please enter a valid name and email address.';
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Password must be between 8 and 72 characters.';
        } elseif (db_value('SELECT 1 FROM users WHERE email = ?', [$email]) !== null) {
            $error = 'That email is already registered. Please log in.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            db_exec(
                'INSERT INTO users (full_name, email, password_hash, role, shop_id) VALUES (?, ?, ?, ?, NULL)',
                [$name, $email, $hash, 'buyer']
            );
            $_SESSION['user_id'] = db_last_id();
            $_SESSION['role'] = 'buyer';
            $_SESSION['full_name'] = $name;
            session_regenerate_id(true);
            header('Location: ' . $base . '/buyer/shop_menu.php');
            exit;
        }
        $mode = 'signup';
    } elseif ($action === 'login') {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = db_one('SELECT user_id, full_name, email, password_hash, role, shop_id FROM users WHERE email = ?', [$email]);

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } else {
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['role'] = (string) $user['role'];
            $_SESSION['full_name'] = (string) $user['full_name'];
            $_SESSION['shop_id'] = $user['shop_id'] === null ? null : (int) $user['shop_id'];
            session_regenerate_id(true);
            $target = $_SESSION['role'] === 'seller'
                ? '/seller/orders.php'
                : '/buyer/shop_menu.php';
            header('Location: ' . $base . $target);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $mode === 'signup' ? 'Sign up' : 'Log in' ?> — C.O.S.T.</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
</head>
<body>
<?php require __DIR__ . '/../includes/navbar.php'; ?>
<main class="container page">
  <section class="card form-card">
    <h1><?= $mode === 'signup' ? 'Create account' : 'Welcome back' ?></h1>
    <p class="muted"><?= $mode === 'signup' ? 'Buyers may register here. Seller accounts are issued by the system administrator.' : 'Log in to order or to manage your shop.' ?></p>

    <?php if ($error !== ''): ?>
      <p class="notice notice-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e($base) ?>/actions/auth_process.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $mode === 'signup' ? 'signup' : 'login' ?>">
      <?php if ($mode === 'signup'): ?>
        <div class="field">
          <label for="full_name">Full name</label>
          <input id="full_name" name="full_name" type="text" maxlength="100" required value="<?= e($_POST['full_name'] ?? '') ?>">
        </div>
      <?php endif; ?>
      <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="150" required value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" minlength="8" required>
      </div>
      <button class="btn" type="submit"><?= $mode === 'signup' ? 'Create account' : 'Log in' ?></button>
    </form>

    <p class="muted">
      <?php if ($mode === 'signup'): ?>
        Already registered? <a href="<?= e($base) ?>/actions/auth_process.php">Log in</a>
      <?php else: ?>
        No account yet? <a href="<?= e($base) ?>/actions/auth_process.php?mode=signup">Sign up</a>
      <?php endif; ?>
    </p>
  </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
