<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once dirname(__DIR__) . '/includes/db.php';

$newPassword = $argv[1] ?? '';
if ($newPassword === '') {
    fwrite(STDERR, "Usage: php database/reset-password.php <new-password>\n");
    exit(1);
}

if (strlen($newPassword) < 8) {
    fwrite(STDERR, "Error: Password must be at least 8 characters.\n");
    exit(1);
}

$pdo = db();
$stmt = $pdo->query('SELECT id, email FROM `user` LIMIT 1');
$user = $stmt->fetch();

if (!$user) {
    fwrite(STDERR, "Error: No user account exists yet. Complete first-run setup in the browser.\n");
    exit(1);
}

$hash = password_hash($newPassword, PASSWORD_DEFAULT);
$upd = $pdo->prepare('UPDATE `user` SET password_hash = ? WHERE id = ?');
$upd->execute([$hash, (int) $user['id']]);

fwrite(STDOUT, "Password updated for {$user['email']}.\n");
