<?php

if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent()) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function currentUserId(): int
{
    return isLoggedIn() ? (int) $_SESSION['user_id'] : 0;
}

function requireLogin(string $loginUrl = '../login.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function csrfToken(string $sessionKey = 'csrf_token'): string
{
    if (empty($_SESSION[$sessionKey]) || !is_string($_SESSION[$sessionKey])) {
        $_SESSION[$sessionKey] = bin2hex(random_bytes(32));
    }

    return $_SESSION[$sessionKey];
}

function verifyCsrfToken(?string $token, string $sessionKey = 'csrf_token'): bool
{
    if (
        empty($_SESSION[$sessionKey]) ||
        !is_string($_SESSION[$sessionKey]) ||
        !is_string($token) ||
        $token === ''
    ) {
        return false;
    }

    return hash_equals($_SESSION[$sessionKey], $token);
}
