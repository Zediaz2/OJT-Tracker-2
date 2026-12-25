<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/documents_helpers.php';

require_auth(true);
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $showHidden = !empty($_GET['show_hidden']);
    json_ok(documents_fetch_all($showHidden));
}

if ($method !== 'POST') {
    json_error('Method not allowed.', 405);
}

$isMultipart = isset($_FILES['file']) || (isset($_SERVER['CONTENT_TYPE']) && str_contains((string) $_SERVER['CONTENT_TYPE'], 'multipart/form-data'));
$body = $isMultipart ? $_POST : read_json_body();
if (empty($body) && !$isMultipart) {
    $body = $_POST;
}
require_csrf(true, isset($body['csrf_token']) ? (string) $body['csrf_token'] : null);

$action = (string) ($body['action'] ?? '');

switch ($action) {
    case 'update_status':
        $id = (int) ($body['id'] ?? 0);
        $status = (string) ($body['status'] ?? '');
        if ($id <= 0 || !in_array($status, ['not_started', 'in_progress', 'submitted', 'completed', 'na'], true)) {
            json_error('Invalid document ID or status.');
        }
        $completedDate = $status === 'completed' ? date('Y-m-d') : null;
        $stmt = $pdo->prepare('UPDATE `documents` SET status = ?, completed_date = COALESCE(completed_date, ?) WHERE id = ?');
        $stmt->execute([$status, $completedDate, $id]);
        json_ok(['message' => 'Status updated.', 'data' => documents_fetch_all(!empty($body['show_hidden']))]);

    case 'save_item':
        $id = (int) ($body['id'] ?? 0);
        $name = trim((string) ($body['name'] ?? ''));
        $code = trim((string) ($body['code'] ?? ''));
        $category = (string) ($body['category'] ?? 'custom');
        $status = (string) ($body['status'] ?? 'not_started');
        $dueDate = trim((string) ($body['due_date'] ?? '')) ?: null;
        $completedDate = trim((string) ($body['completed_date'] ?? '')) ?: null;
        $notes = trim((string) ($body['notes'] ?? ''));
        $required = !empty($body['required']) ? 1 : 0;

        if ($name === '') {
            json_error('Document name is required.');
        }
        if (!in_array($category, ['pre_ojt', 'during', 'after', 'custom'], true)) {
            $category = 'custom';
        }
        if (!in_array($status, ['not_started', 'in_progress', 'submitted', 'completed', 'na'], true)) {
            $status = 'not_started';
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE `documents` SET name = ?, code = ?, category = ?, required = ?, status = ?, due_date = ?, completed_date = ?, notes = ? WHERE id = ?'
            );
            $stmt->execute([$name, $code, $category, $required, $status, $dueDate, $completedDate, $notes, $id]);
            json_ok(['message' => 'Document updated.']);
        } else {
            $maxSort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM `documents`')->fetchColumn();
            $stmt = $pdo->prepare(
                'INSERT INTO `documents` (code, name, category, required, applies_when, status, due_date, completed_date, notes, sort_order)
                 VALUES (?, ?, ?, ?, \'always\', ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$code, $name, $category, $required, $status, $dueDate, $completedDate, $notes, $maxSort + 10]);
            json_ok(['message' => 'Custom document added.'], 201);
        }

    case 'toggle_sub_item':
        $id = (int) ($body['id'] ?? 0);
        $index = (int) ($body['index'] ?? -1);
        $done = !empty($body['done']);

        $stmt = $pdo->prepare('SELECT sub_checklist FROM `documents` WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $raw = (string) ($stmt->fetchColumn() ?: '');
        $list = json_decode($raw, true);
        if (!is_array($list) || !isset($list[$index])) {
            json_error('Sub-checklist item not found.');
        }
        $list[$index]['done'] = $done;
        $upd = $pdo->prepare('UPDATE `documents` SET sub_checklist = ? WHERE id = ?');
        $upd->execute([json_encode($list), $id]);
        json_ok(['message' => 'Checklist updated.']);

    case 'toggle_hidden':
        $id = (int) ($body['id'] ?? 0);
        $hidden = !empty($body['is_hidden']) ? 1 : 0;
        $stmt = $pdo->prepare('UPDATE `documents` SET is_hidden = ? WHERE id = ?');
        $stmt->execute([$hidden, $id]);
        json_ok(['message' => $hidden ? 'Item hidden.' : 'Item restored.']);

    case 'upload_file':
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0 || empty($_FILES['file'])) {
            json_error('Document ID and file are required.');
        }

        $allowed = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'image/gif'       => 'gif',
            'application/pdf' => 'pdf',
        ];

        try {
            $newPath = save_uploaded_file($_FILES['file'], 'documents', $allowed, 10 * 1024 * 1024);
        } catch (RuntimeException $e) {
            json_error($e->getMessage(), 400);
        }

        $stmt = $pdo->prepare('SELECT file_path FROM `documents` WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $oldPath = (string) ($stmt->fetchColumn() ?: '');
        if ($oldPath !== '' && str_starts_with($oldPath, 'uploads/documents/')) {
            $fullOld = dirname(__DIR__) . '/' . $oldPath;
            if (is_file($fullOld)) {
                @unlink($fullOld);
            }
        }

        $upd = $pdo->prepare('UPDATE `documents` SET file_path = ? WHERE id = ?');
        $upd->execute([$newPath, $id]);
        json_ok([
            'message'  => 'File uploaded.',
            'file_url' => base_url('api/file.php?type=document&id=' . $id),
        ]);

    default:
        json_error('Unknown action.', 400);
}
