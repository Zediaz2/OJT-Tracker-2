<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';

require_auth(false);

$type = (string) ($_GET['type'] ?? '');
$id = (int) ($_GET['id'] ?? 0);

if ($type !== 'document' || $id <= 0) {
    http_response_code(400);
    exit('Invalid file request.');
}

$stmt = db()->prepare('SELECT file_path FROM `documents` WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$relPath = (string) ($stmt->fetchColumn() ?: '');

if ($relPath === '' || !str_starts_with($relPath, 'uploads/documents/')) {
    http_response_code(404);
    exit('File not found.');
}

$fullPath = dirname(__DIR__) . '/' . $relPath;
if (!is_file($fullPath)) {
    http_response_code(404);
    exit('File not found on disk.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($fullPath));
header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
