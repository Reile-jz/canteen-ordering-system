<?php
/**
 * Authentication and session security helpers.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . (defined('APP_BASE') ? APP_BASE : '') . '/actions/auth_process.php');
        exit;
    }
}

function require_role(string $role): void {
    require_login();
    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Access denied: insufficient permissions.');
    }
}

function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function current_user_role(): ?string {
    return isset($_SESSION['role']) ? (string) $_SESSION['role'] : null;
}

function current_user_shop_id(): ?int {
    return isset($_SESSION['shop_id']) ? (int) $_SESSION['shop_id'] : null;
}

function e(mixed $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(403);
        exit('Invalid or expired form token. Please reload the page and try again.');
    }
}

/**
 * Queue a one-shot message for the next page render.
 *
 * @param 'ok'|'error' $type
 */
function flash_set(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * @return array{type: string, message: string}|null
 */
function flash_get(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
        return null;
    }
    return ['type' => (string) $flash['type'], 'message' => (string) $flash['message']];
}
