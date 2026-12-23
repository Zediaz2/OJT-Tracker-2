<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

function is_logged_in(): bool
{
    start_app_session();
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    return current_user() !== null;
}

function require_auth(bool $isApi = false): array
{
    start_app_session();
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    if ($isApi) {
        json_error('Authentication required.', 401);
    }

    if (!has_user_account()) {
        redirect('pages/setup.php');
    }
    redirect('pages/login.php');
}

function require_guest(bool $isApi = false): void
{
    if (!is_logged_in()) {
        return;
    }

    if ($isApi) {
        json_error('Already authenticated.', 400);
    }
    redirect('pages/dashboard.php');
}

function login_user(int $userId): void
{
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool) ($params['secure'] ?? false),
            (bool) ($params['httponly'] ?? true)
        );
    }
    session_destroy();
}
