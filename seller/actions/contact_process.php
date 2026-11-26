<?php
declare(strict_types=1);
/**
 * Inquiry form handler for the main dashboard and each shop page.
 * Guests may send an inquiry; the message lands in contact_messages and the
 * relevant seller sees it in their Inbox.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';

csrf_check();

$base = defined('APP_BASE') ? APP_BASE : '';
$name = trim((string) ($_POST['sender_name'] ?? ''));
$email = trim((string) ($_POST['sender_email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));
$shopId = (int) ($_POST['shop_id'] ?? 0);
$next = (string) ($_POST['next'] ?? 'main');

$back = $next === 'shop' && $shopId > 0
    ? $base . '/buyer/shop_menu.php?shop_id=' . $shopId
    : $base . '/buyer/contacts.php';

$fail = function (string $why) use ($back): never {
    flash_set('error', $why);
    header('Location: ' . $back);
    exit;
};

if ($name === '' || mb_strlen($name) > 100) {
    $fail('Please enter your name (100 characters or fewer).');
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $fail('Please enter a valid email address.');
}
if ($message === '' || mb_strlen($message) > 2000) {
    $fail('Please write a message (up to 2000 characters).');
}
if (mb_strlen($subject) > 150) {
    $fail('The subject is too long.');
}
if ($shopId > 0 && db_value('SELECT 1 FROM shops WHERE shop_id = ?', [$shopId]) === null) {
    $shopId = 0;
}

db_exec(
    'INSERT INTO contact_messages (shop_id, sender_name, sender_email, subject, message)
     VALUES (?, ?, ?, ?, ?)',
    [$shopId > 0 ? $shopId : null, $name, $email, $subject !== '' ? $subject : null, $message]
);

flash_set('ok', 'Your inquiry was sent. The canteen team will reply by email.');
header('Location: ' . $back);
exit;
