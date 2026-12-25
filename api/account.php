<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';

$user = require_auth(true);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    json_ok(['user' => $user]);
}

if ($method !== 'POST') {
    json_error('Method not allowed.', 405);
}

$isMultipart = isset($_FILES['avatar']) || (isset($_SERVER['CONTENT_TYPE']) && str_contains((string) $_SERVER['CONTENT_TYPE'], 'multipart/form-data'));
$body = $isMultipart ? $_POST : read_json_body();
if (empty($body) && !$isMultipart) {
    $body = $_POST;
}

require_csrf(true, isset($body['csrf_token']) ? (string) $body['csrf_token'] : null);

$action = (string) ($body['action'] ?? '');

switch ($action) {
    case 'update_profile':
        $firstName = trim((string) ($body['first_name'] ?? ''));
        $lastName = trim((string) ($body['last_name'] ?? ''));
        $middleInitial = trim((string) ($body['middle_initial'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            json_error('First name and last name are required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Please enter a valid email address.');
        }
        if (strlen($middleInitial) > 10) {
            json_error('Middle initial must be 10 characters or fewer.');
        }

        $stmt = db()->prepare(
            'UPDATE `user` SET first_name = ?, last_name = ?, middle_initial = ?, email = ? WHERE id = ?'
        );
        $stmt->execute([$firstName, $lastName, $middleInitial, $email, (int) $user['id']]);

        json_ok([
            'message' => 'Profile updated.',
            'user'    => current_user(),
        ]);

    case 'change_password':
        $currentPassword = (string) ($body['current_password'] ?? '');
        $newPassword = (string) ($body['new_password'] ?? '');
        $confirmPassword = (string) ($body['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '') {
            json_error('Current and new passwords are required.');
        }
        if (strlen($newPassword) < 8) {
            json_error('New password must be at least 8 characters.');
        }
        if ($newPassword !== $confirmPassword) {
            json_error('New passwords do not match.');
        }

        $stmt = db()->prepare('SELECT password_hash FROM `user` WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
            json_error('Current password is incorrect.', 401);
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = db()->prepare('UPDATE `user` SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, (int) $user['id']]);

        json_ok(['message' => 'Password updated.']);

    case 'upload_avatar':
        if (empty($_FILES['avatar'])) {
            json_error('Please select an image file.');
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        try {
            $newPath = save_uploaded_file($_FILES['avatar'], 'avatars', $allowed, 15 * 1024 * 1024);
        } catch (RuntimeException $e) {
            json_error($e->getMessage(), 400);
        }

        $oldPath = (string) ($user['avatar_path'] ?? '');
        if ($oldPath !== '' && str_starts_with($oldPath, 'uploads/avatars/')) {
            $fullOld = dirname(__DIR__) . '/' . $oldPath;
            if (is_file($fullOld)) {
                @unlink($fullOld);
            }
        }

        $stmt = db()->prepare('UPDATE `user` SET avatar_path = ? WHERE id = ?');
        $stmt->execute([$newPath, (int) $user['id']]);

        json_ok([
            'message'     => 'Avatar updated.',
            'avatar_path' => $newPath,
            'avatar_url'  => base_url($newPath),
        ]);

    case 'remove_avatar':
        $oldPath = (string) ($user['avatar_path'] ?? '');
        if ($oldPath !== '' && str_starts_with($oldPath, 'uploads/avatars/')) {
            $fullOld = dirname(__DIR__) . '/' . $oldPath;
            if (is_file($fullOld)) {
                @unlink($fullOld);
            }
        }

        $stmt = db()->prepare('UPDATE `user` SET avatar_path = NULL WHERE id = ?');
        $stmt->execute([(int) $user['id']]);

        json_ok(['message' => 'Avatar removed.']);

    default:
        json_error('Unknown action.', 400);
}
