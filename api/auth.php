<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';

start_app_session();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'status';
    if ($action === 'status') {
        json_ok([
            'setup_required' => !has_user_account(),
            'authenticated'  => is_logged_in(),
            'csrf_token'     => csrf_token(),
        ]);
    }
    json_error('Unknown action.', 400);
}

if ($method !== 'POST') {
    json_error('Method not allowed.', 405);
}

$body = read_json_body();
if (empty($body)) {
    $body = $_POST;
}

require_csrf(true, isset($body['csrf_token']) ? (string) $body['csrf_token'] : null);

$action = (string) ($body['action'] ?? '');

switch ($action) {
    case 'setup':
        if (has_user_account()) {
            json_error('Setup is locked. An account already exists.', 403);
        }

        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $confirm = (string) ($body['password_confirm'] ?? '');
        $firstName = trim((string) ($body['first_name'] ?? ''));
        $lastName = trim((string) ($body['last_name'] ?? ''));
        $middleInitial = trim((string) ($body['middle_initial'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            json_error('First name and last name are required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Please enter a valid email address.');
        }
        if (strlen($password) < 8) {
            json_error('Password must be at least 8 characters.');
        }
        if ($password !== $confirm) {
            json_error('Passwords do not match.');
        }
        if (strlen($middleInitial) > 10) {
            json_error('Middle initial must be 10 characters or fewer.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $pdo = db();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO `user` (id, email, password_hash, last_name, first_name, middle_initial)
                 VALUES (1, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$email, $hash, $lastName, $firstName, $middleInitial]);

            ensure_settings_row();
            $pdo->commit();
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_error('Setup is locked. An account already exists.', 403);
        }

        login_user(1);
        json_ok([
            'message'  => 'Account created successfully.',
            'redirect' => base_url('pages/dashboard.php'),
        ], 201);

    case 'login':
        if (!has_user_account()) {
            json_error('No account found. Complete first-run setup first.', 400);
        }

        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($email === '' || $password === '') {
            json_error('Email and password are required.');
        }

        $stmt = db()->prepare('SELECT id, password_hash FROM `user` WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            json_error('Invalid email or password.', 401);
        }

        login_user((int) $user['id']);
        json_ok([
            'message'  => 'Logged in.',
            'redirect' => base_url('pages/dashboard.php'),
        ]);

    case 'logout':
        require_auth(true);
        logout_user();
        json_ok([
            'message'  => 'Logged out.',
            'redirect' => base_url('pages/login.php'),
        ]);

    default:
        json_error('Unknown action.', 400);
}
