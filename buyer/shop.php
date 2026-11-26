<?php
declare(strict_types=1);
/**
 * Legacy URL. The canonical shop page is buyer/shop_menu.php (same template
 * for both shops). Old links and bookmarks are forwarded with shop_id kept.
 */
require_once __DIR__ . '/../includes/auth.php';

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = (int) ($_GET['shop_id'] ?? 0);
$target = $base . '/buyer/shop_menu.php' . ($shopId > 0 ? '?shop_id=' . $shopId : '');
header('Location: ' . $target, true, 301);
exit;
