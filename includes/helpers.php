<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize_journal_html(?string $html): string
{
    $raw = (string) $html;
    if (trim($raw) === '') {
        return '';
    }
    $clean = strip_tags($raw, '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><div><span>');
    // Strip event handlers (on*=...) and javascript: URIs
    $clean = (string) preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
    $clean = (string) preg_replace('/javascript\s*:/i', '', $clean);
    return $clean;
}

function base_url(string $path = ''): string
{
    $base = rtrim((string) (app_config()['app']['base_path'] ?? '/OJT-Tracker-2'), '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base : $base . '/' . $path;
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : base_url($path);
    header('Location: ' . $target);
    exit;
}

function json_ok(array $data = [], int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $status = 400): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function has_user_account(): bool
{
    $stmt = db()->query('SELECT COUNT(*) FROM `user`');
    return (int) $stmt->fetchColumn() > 0;
}

function ensure_settings_row(): void
{
    $stmt = db()->query('SELECT COUNT(*) FROM `settings` WHERE id = 1');
    if ((int) $stmt->fetchColumn() === 0) {
        db()->exec('INSERT INTO `settings` (id) VALUES (1)');
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT id, email, last_name, first_name, middle_initial, avatar_path, created_at, updated_at
         FROM `user` WHERE id = ? LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function save_uploaded_file(array $file, string $subdir, array $allowedMimes, int $maxBytes = 2097152): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed.');
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        $mb = round($maxBytes / 1048576, 1);
        throw new RuntimeException("File size must be between 1 byte and {$mb} MB.");
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Invalid upload source.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    if (!is_string($mime) || !isset($allowedMimes[$mime])) {
        throw new RuntimeException('Unsupported file type.');
    }

    $ext = $allowedMimes[$mime];
    $safeSubdir = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', $subdir), '/');
    $targetDir = dirname(__DIR__) . '/uploads' . ($safeSubdir !== '' ? '/' . $safeSubdir : '');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Failed to prepare upload directory.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $targetDir . '/' . $filename;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        throw new RuntimeException('Failed to store uploaded file.');
    }

    return 'uploads/' . ($safeSubdir !== '' ? $safeSubdir . '/' : '') . $filename;
}
