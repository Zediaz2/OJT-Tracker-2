<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/dtr_helpers.php';

$user = require_auth(true);
ensure_settings_row();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function journal_week_bounds(string $dateStr): array
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr, new DateTimeZone('Asia/Manila'));
    if (!$dt) {
        $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
    }
    $dow = (int) $dt->format('N'); // 1 (Mon) .. 7 (Sun)
    $start = $dt->modify('-' . ($dow - 1) . ' days');
    $end = $start->modify('+6 days');
    return [$start->format('Y-m-d'), $end->format('Y-m-d')];
}

function journal_week_dtr_summary(string $weekStart, string $weekEnd): array
{
    $days = dtr_fetch_days(null, $weekStart, $weekEnd);
    $totalMinutes = 0;
    $notesList = [];
    foreach (array_reverse($days) as $d) {
        if ($d['status'] === 'timed_out') {
            $totalMinutes += $d['rendered_minutes'];
        }
        if (trim($d['notes']) !== '') {
            $notesList[] = $d['work_date'] . ': ' . trim($d['notes']);
        }
    }
    return [
        'total_minutes' => $totalMinutes,
        'total_hours'   => round($totalMinutes / 60, 2),
        'total_label'   => dtr_format_minutes($totalMinutes),
        'daily_notes'   => implode("\n", $notesList),
    ];
}

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');

    if ($action === 'list') {
        $stmt = $pdo->query('SELECT * FROM `journals` ORDER BY week_start DESC');
        $rows = $stmt->fetchAll();
        $pStmt = $pdo->prepare('SELECT id, file_path, caption FROM `journal_photos` WHERE journal_id = ? ORDER BY sort_order ASC, id ASC');
        foreach ($rows as &$r) {
            $dtr = journal_week_dtr_summary((string) $r['week_start'], (string) $r['week_end']);
            $r['working_hours_label'] = $dtr['total_label'];
            $r['working_minutes'] = $dtr['total_minutes'];
            $r['signed_scan_url'] = !empty($r['signed_scan_path']) ? base_url((string) $r['signed_scan_path']) : '';
            $pStmt->execute([(int) $r['id']]);
            $photos = $pStmt->fetchAll();
            $r['photos'] = array_map(static fn(array $p): array => [
                'id'      => (int) $p['id'],
                'url'     => base_url((string) $p['file_path']),
                'caption' => (string) ($p['caption'] ?? ''),
            ], $photos);
        }
        unset($r);
        json_ok(['journals' => $rows]);
    }

    if ($action === 'get_week') {
        $dateParam = trim((string) ($_GET['week_start'] ?? dtr_today_date()));
        [$weekStart, $weekEnd] = journal_week_bounds($dateParam);

        $stmt = $pdo->prepare('SELECT * FROM `journals` WHERE week_start = ? LIMIT 1');
        $stmt->execute([$weekStart]);
        $journal = $stmt->fetch();

        $photos = [];
        if ($journal) {
            $pStmt = $pdo->prepare('SELECT id, file_path, caption, sort_order FROM `journal_photos` WHERE journal_id = ? ORDER BY sort_order ASC, id ASC');
            $pStmt->execute([(int) $journal['id']]);
            foreach ($pStmt->fetchAll() as $p) {
                $photos[] = [
                    'id'      => (int) $p['id'],
                    'url'     => base_url((string) $p['file_path']),
                    'caption' => (string) ($p['caption'] ?? ''),
                ];
            }
        }

        $dtr = journal_week_dtr_summary($weekStart, $weekEnd);
        $settingsStmt = $pdo->query('SELECT * FROM `settings` WHERE id = 1 LIMIT 1');
        $settings = $settingsStmt->fetch() ?: [];

        json_ok([
            'week_start' => $weekStart,
            'week_end'   => $weekEnd,
            'journal'    => $journal ? array_merge($journal, [
                'signed_scan_url' => !empty($journal['signed_scan_path']) ? base_url((string) $journal['signed_scan_path']) : '',
            ]) : null,
            'photos'     => $photos,
            'dtr'        => $dtr,
            'profile'    => [
                'last_name'              => $user['last_name'],
                'first_name'             => $user['first_name'],
                'middle_initial'         => $user['middle_initial'],
                'campus'                 => $settings['campus'] ?? '',
                'program'                => $settings['program'] ?? '',
                'year_level'             => $settings['year_level'] ?? '',
                'section'                => $settings['section'] ?? '',
                'company'                => $settings['company'] ?? '',
                'department'             => $settings['department'] ?? '',
                'supervisor_name'        => $settings['supervisor_name'] ?? '',
                'supervisor_designation' => $settings['supervisor_designation'] ?? '',
                'journal_title'          => $settings['journal_title'] ?? 'WEEKLY JOURNAL',
                'logo_url'               => !empty($settings['logo_path']) ? base_url((string) $settings['logo_path']) : '',
            ],
        ]);
    }

    json_error('Unknown action.', 400);
}

if ($method !== 'POST') {
    json_error('Method not allowed.', 405);
}

$isMultipart = !empty($_FILES) || (isset($_SERVER['CONTENT_TYPE']) && str_contains((string) $_SERVER['CONTENT_TYPE'], 'multipart/form-data'));
$body = $isMultipart ? $_POST : read_json_body();
if (empty($body) && !$isMultipart) {
    $body = $_POST;
}
require_csrf(true, isset($body['csrf_token']) ? (string) $body['csrf_token'] : null);

$action = (string) ($body['action'] ?? 'save');

switch ($action) {
    case 'save':
        $rawStart = trim((string) ($body['week_start'] ?? ''));
        if ($rawStart === '') {
            json_error('week_start is required.');
        }
        [$weekStart, $weekEnd] = journal_week_bounds($rawStart);
        $title = trim((string) ($body['title'] ?? ''));
        $accomplishments = sanitize_journal_html((string) ($body['accomplishments'] ?? ''));
        $status = (string) ($body['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'final', 'signed'], true)) {
            json_error('Invalid journal status.');
        }

        $stmt = $pdo->prepare('SELECT id FROM `journals` WHERE week_start = ? LIMIT 1');
        $stmt->execute([$weekStart]);
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            $upd = $pdo->prepare('UPDATE `journals` SET week_end = ?, title = ?, accomplishments = ?, status = ? WHERE id = ?');
            $upd->execute([$weekEnd, $title, $accomplishments, $status, (int) $existingId]);
        } else {
            $ins = $pdo->prepare('INSERT INTO `journals` (week_start, week_end, title, accomplishments, status) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$weekStart, $weekEnd, $title, $accomplishments, $status]);
        }

        $fetch = $pdo->prepare('SELECT * FROM `journals` WHERE week_start = ? LIMIT 1');
        $fetch->execute([$weekStart]);
        $row = $fetch->fetch();

        json_ok([
            'message' => 'Journal saved.',
            'journal' => $row,
        ]);

    case 'delete':
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            json_error('Invalid journal ID.');
        }
        $stmt = $pdo->prepare('SELECT signed_scan_path FROM `journals` WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $scanPath = (string) ($stmt->fetchColumn() ?: '');
        if ($scanPath !== '' && str_starts_with($scanPath, 'uploads/journals/')) {
            $fullScan = dirname(__DIR__) . '/' . $scanPath;
            if (is_file($fullScan)) {
                @unlink($fullScan);
            }
        }
        $pStmt = $pdo->prepare('SELECT file_path FROM `journal_photos` WHERE journal_id = ?');
        $pStmt->execute([$id]);
        foreach ($pStmt->fetchAll() as $p) {
            $rel = (string) ($p['file_path'] ?? '');
            if ($rel !== '' && str_starts_with($rel, 'uploads/journal_photos/')) {
                $full = dirname(__DIR__) . '/' . $rel;
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
        $pdo->prepare('DELETE FROM `journals` WHERE id = ?')->execute([$id]);
        json_ok(['message' => 'Journal deleted.']);

    case 'upload_scan':
        $rawStart = trim((string) ($body['week_start'] ?? ''));
        if ($rawStart === '') {
            json_error('week_start is required.');
        }
        [$weekStart, $weekEnd] = journal_week_bounds($rawStart);

        if (empty($_FILES['signed_scan'])) {
            json_error('Please select a signed scan file.');
        }

        $allowed = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'image/gif'       => 'gif',
            'application/pdf' => 'pdf',
        ];

        try {
            $newPath = save_uploaded_file($_FILES['signed_scan'], 'journals', $allowed, 5 * 1024 * 1024);
        } catch (RuntimeException $e) {
            json_error($e->getMessage(), 400);
        }

        $stmt = $pdo->prepare('SELECT id, signed_scan_path FROM `journals` WHERE week_start = ? LIMIT 1');
        $stmt->execute([$weekStart]);
        $existing = $stmt->fetch();

        if ($existing) {
            $oldPath = (string) ($existing['signed_scan_path'] ?? '');
            if ($oldPath !== '' && str_starts_with($oldPath, 'uploads/journals/')) {
                $fullOld = dirname(__DIR__) . '/' . $oldPath;
                if (is_file($fullOld)) {
                    @unlink($fullOld);
                }
            }
            $upd = $pdo->prepare("UPDATE `journals` SET signed_scan_path = ?, status = 'signed' WHERE id = ?");
            $upd->execute([$newPath, (int) $existing['id']]);
        } else {
            $ins = $pdo->prepare("INSERT INTO `journals` (week_start, week_end, accomplishments, status, signed_scan_path) VALUES (?, ?, '', 'signed', ?)");
            $ins->execute([$weekStart, $weekEnd, $newPath]);
        }

        json_ok([
            'message'         => 'Signed scan uploaded.',
            'signed_scan_url' => base_url($newPath),
        ]);

    case 'remove_scan':
        $rawStart = trim((string) ($body['week_start'] ?? ''));
        if ($rawStart === '') {
            json_error('week_start is required.');
        }
        [$weekStart, $weekEnd] = journal_week_bounds($rawStart);

        $stmt = $pdo->prepare('SELECT id, signed_scan_path, status FROM `journals` WHERE week_start = ? LIMIT 1');
        $stmt->execute([$weekStart]);
        $existing = $stmt->fetch();

        if ($existing) {
            $oldPath = (string) ($existing['signed_scan_path'] ?? '');
            if ($oldPath !== '' && str_starts_with($oldPath, 'uploads/journals/')) {
                $fullOld = dirname(__DIR__) . '/' . $oldPath;
                if (is_file($fullOld)) {
                    @unlink($fullOld);
                }
            }
            $newStatus = $existing['status'] === 'signed' ? 'draft' : (string) $existing['status'];
            $upd = $pdo->prepare('UPDATE `journals` SET signed_scan_path = NULL, status = ? WHERE id = ?');
            $upd->execute([$newStatus, (int) $existing['id']]);
        }

        json_ok([
            'message' => 'Signed scan removed.',
            'status'  => $newStatus ?? 'draft',
        ]);

    case 'upload_photo':
        $rawStart = trim((string) ($body['week_start'] ?? ''));
        if ($rawStart === '') {
            json_error('week_start is required.');
        }
        [$weekStart, $weekEnd] = journal_week_bounds($rawStart);

        $filesToProcess = [];
        if (!empty($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
            $count = count($_FILES['photos']['name']);
            for ($i = 0; $i < $count; $i++) {
                $filesToProcess[] = [
                    'name'     => $_FILES['photos']['name'][$i],
                    'type'     => $_FILES['photos']['type'][$i],
                    'tmp_name' => $_FILES['photos']['tmp_name'][$i],
                    'error'    => $_FILES['photos']['error'][$i],
                    'size'     => $_FILES['photos']['size'][$i],
                ];
            }
        } elseif (!empty($_FILES['photo'])) {
            $filesToProcess[] = $_FILES['photo'];
        }

        if (empty($filesToProcess)) {
            json_error('Please select at least one photo.');
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        $stmt = $pdo->prepare('SELECT id FROM `journals` WHERE week_start = ? LIMIT 1');
        $stmt->execute([$weekStart]);
        $journalId = (int) ($stmt->fetchColumn() ?: 0);

        if ($journalId === 0) {
            $ins = $pdo->prepare("INSERT INTO `journals` (week_start, week_end, accomplishments, status) VALUES (?, ?, '', 'draft')");
            $ins->execute([$weekStart, $weekEnd]);
            $journalId = (int) $pdo->lastInsertId();
        }

        $maxSortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM `journal_photos` WHERE journal_id = ?');
        $maxSortStmt->execute([$journalId]);
        $sortOrder = (int) $maxSortStmt->fetchColumn();

        $caption = trim((string) ($body['caption'] ?? ''));
        $insPhoto = $pdo->prepare('INSERT INTO `journal_photos` (journal_id, file_path, caption, sort_order) VALUES (?, ?, ?, ?)');
        $uploaded = [];

        foreach ($filesToProcess as $file) {
            try {
                $newPath = save_uploaded_file($file, 'journal_photos', $allowed, 5 * 1024 * 1024);
            } catch (RuntimeException $e) {
                json_error($e->getMessage(), 400);
            }
            $sortOrder += 10;
            $insPhoto->execute([$journalId, $newPath, $caption, $sortOrder]);
            $uploaded[] = [
                'id'      => (int) $pdo->lastInsertId(),
                'url'     => base_url($newPath),
                'caption' => $caption,
            ];
        }

        json_ok([
            'message' => count($uploaded) . ' photo(s) uploaded.',
            'photos'  => $uploaded,
        ], 201);

    case 'update_photo_caption':
        $photoId = (int) ($body['id'] ?? 0);
        $caption = trim((string) ($body['caption'] ?? ''));
        if ($photoId <= 0) {
            json_error('Invalid photo ID.');
        }
        $upd = $pdo->prepare('UPDATE `journal_photos` SET caption = ? WHERE id = ?');
        $upd->execute([$caption, $photoId]);
        json_ok(['message' => 'Caption updated.']);

    case 'delete_photo':
        $photoId = (int) ($body['id'] ?? 0);
        if ($photoId <= 0) {
            json_error('Invalid photo ID.');
        }
        $stmt = $pdo->prepare('SELECT file_path FROM `journal_photos` WHERE id = ? LIMIT 1');
        $stmt->execute([$photoId]);
        $relPath = (string) ($stmt->fetchColumn() ?: '');
        if ($relPath !== '' && str_starts_with($relPath, 'uploads/journal_photos/')) {
            $full = dirname(__DIR__) . '/' . $relPath;
            if (is_file($full)) {
                @unlink($full);
            }
        }
        $pdo->prepare('DELETE FROM `journal_photos` WHERE id = ?')->execute([$photoId]);
        json_ok(['message' => 'Photo removed.']);

    default:
        json_error('Unknown action.', 400);
}
