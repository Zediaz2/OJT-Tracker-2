<?php
declare(strict_types=1);

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token = null): bool
{
    start_app_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '') {
        return false;
    }

    $provided = $token
        ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
        ?? ($_POST['csrf_token'] ?? null);

    if (!is_string($provided) || $provided === '') {
        return false;
    }

    return hash_equals($sessionToken, $provided);
}

function require_csrf(bool $isApi = true, ?string $token = null): void
{
    if (verify_csrf($token)) {
        return;
    }

    if ($isApi) {
        json_error('Invalid or missing CSRF token.', 403);
    }

    http_response_code(403);
    exit('Invalid or missing CSRF token.');
}
