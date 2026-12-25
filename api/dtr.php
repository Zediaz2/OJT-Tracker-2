<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/dtr_helpers.php';

require_auth(true);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'state');

    if ($action === 'state') {
        $today = dtr_today_date();
        $todayRecord = dtr_fetch_day_by_date($today);
        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format(DateTimeInterface::ATOM);

        json_ok([
            'now'          => $now,
            'today'        => $today,
            'today_record' => $todayRecord ?? [
                'id'               => null,
                'work_date'        => $today,
                'time_in'          => null,
                'time_out'         => null,
                'notes'            => '',
                'is_manual'        => false,
                'edit_reason'      => '',
                'status'           => 'not_timed_in',
                'is_incomplete'    => false,
                'breaks'           => [],
                'break_minutes'    => 0,
                'rendered_minutes' => 0,
                'rendered_label'   => '0h 00m',
            ],
            'summary'      => dtr_summary_stats(),
        ]);
    }

    if ($action === 'list') {
        $month = trim((string) ($_GET['month'] ?? ''));
        if ($month !== '' && !preg_match('/^\d{4}-\d{2}$/', $month)) {
            json_error('Invalid month format (expected YYYY-MM).');
        }
        $days = dtr_fetch_days($month !== '' ? $month : null);
        $monthMinutes = 0;
        foreach ($days as $d) {
            if ($d['status'] === 'timed_out') {
                $monthMinutes += $d['rendered_minutes'];
            }
        }
        json_ok([
            'days'          => $days,
            'total_minutes' => $monthMinutes,
            'total_label'   => dtr_format_minutes($monthMinutes),
            'summary'       => dtr_summary_stats(),
        ]);
    }

    if ($action === 'export_csv') {
        $month = trim((string) ($_GET['month'] ?? ''));
        if ($month !== '' && !preg_match('/^\d{4}-\d{2}$/', $month)) {
            json_error('Invalid month format.');
        }
        $days = dtr_fetch_days($month !== '' ? $month : null);
        $filename = 'dtr-' . ($month !== '' ? $month : 'all') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Time In', 'Time Out', 'Break (min)', 'Rendered (min)', 'Rendered (hrs)', 'Status', 'Manual/Edited', 'Edit Reason', 'Notes']);

        $csvSafe = static function (string $val): string {
            if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $val;
            }
            return $val;
        };

        foreach ($days as $d) {
            fputcsv($out, [
                $d['work_date'],
                $d['time_in'] ?? '',
                $d['time_out'] ?? '',
                $d['break_minutes'],
                $d['rendered_minutes'],
                $d['rendered_label'],
                $d['status'],
                $d['is_manual'] ? 'Yes' : 'No',
                $csvSafe($d['edit_reason']),
                $csvSafe($d['notes']),
            ]);
        }
        fclose($out);
        exit;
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
$today = dtr_today_date();
$nowDt = dtr_now_datetime();
$pdo = db();

switch ($action) {
    case 'time_in':
        $existing = dtr_fetch_day_by_date($today);
        if ($existing !== null) {
            json_error('You have already timed in today.', 409);
        }
        $stmt = $pdo->prepare('INSERT INTO `dtr_days` (work_date, time_in) VALUES (?, ?)');
        $stmt->execute([$today, $nowDt]);
        json_ok([
            'message'      => 'Timed in.',
            'today_record' => dtr_fetch_day_by_date($today),
        ], 201);

    case 'break_start':
        $existing = dtr_fetch_day_by_date($today);
        if ($existing === null || $existing['status'] !== 'working') {
            json_error('Cannot start a break unless you are currently working.', 409);
        }
        $stmt = $pdo->prepare('INSERT INTO `dtr_breaks` (dtr_day_id, break_start) VALUES (?, ?)');
        $stmt->execute([$existing['id'], $nowDt]);
        json_ok([
            'message'      => 'Break started.',
            'today_record' => dtr_fetch_day_by_date($today),
        ]);

    case 'break_end':
        $existing = dtr_fetch_day_by_date($today);
        if ($existing === null || $existing['status'] !== 'on_break') {
            json_error('You are not currently on a break.', 409);
        }
        $stmt = $pdo->prepare('UPDATE `dtr_breaks` SET break_end = ? WHERE dtr_day_id = ? AND break_end IS NULL ORDER BY id DESC LIMIT 1');
        $stmt->execute([$nowDt, $existing['id']]);
        json_ok([
            'message'      => 'Break ended.',
            'today_record' => dtr_fetch_day_by_date($today),
        ]);

    case 'time_out':
        $existing = dtr_fetch_day_by_date($today);
        if ($existing === null || $existing['time_in'] === null) {
            json_error('You have not timed in today.', 409);
        }
        if ($existing['status'] === 'on_break') {
            json_error('End your break before timing out.', 409);
        }
        if ($existing['status'] !== 'working') {
            json_error('You have already timed out today.', 409);
        }
        $stmt = $pdo->prepare('UPDATE `dtr_days` SET time_out = ? WHERE id = ?');
        $stmt->execute([$nowDt, $existing['id']]);
        json_ok([
            'message'      => 'Timed out.',
            'today_record' => dtr_fetch_day_by_date($today),
            'summary'      => dtr_summary_stats(),
        ]);

    case 'update_notes':
        $workDate = trim((string) ($body['work_date'] ?? $today));
        $notes = trim((string) ($body['notes'] ?? ''));
        $existing = dtr_fetch_day_by_date($workDate);
        if ($existing === null) {
            json_error('No DTR record found for that date.', 404);
        }
        $stmt = $pdo->prepare('UPDATE `dtr_days` SET notes = ? WHERE id = ?');
        $stmt->execute([$notes, $existing['id']]);
        json_ok([
            'message'      => 'Notes saved.',
            'today_record' => dtr_fetch_day_by_date($workDate),
        ]);

    case 'save_manual':
        $workDate = trim((string) ($body['work_date'] ?? ''));
        $timeInStr = trim((string) ($body['time_in'] ?? ''));
        $timeOutStr = trim((string) ($body['time_out'] ?? ''));
        $notes = trim((string) ($body['notes'] ?? ''));
        $editReason = trim((string) ($body['edit_reason'] ?? ''));
        $rawBreaks = $body['breaks'] ?? [];

        $dtDate = DateTimeImmutable::createFromFormat('Y-m-d', $workDate);
        if (!$dtDate || $dtDate->format('Y-m-d') !== $workDate) {
            json_error('Valid work date (YYYY-MM-DD) is required.');
        }
        if ($editReason === '') {
            json_error('An edit reason is required for manual entries or corrections.');
        }

        $parseTime = static function (string $date, string $time, string $label): string {
            if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
                json_error("{$label} must be a valid time (HH:MM).");
            }
            return $date . ' ' . (strlen($time) === 5 ? $time . ':00' : $time);
        };

        if ($timeInStr === '') {
            json_error('Time In is required.');
        }
        $timeInDt = $parseTime($workDate, $timeInStr, 'Time In');
        $timeOutDt = $timeOutStr !== '' ? $parseTime($workDate, $timeOutStr, 'Time Out') : null;

        if ($timeOutDt !== null && strtotime($timeOutDt) <= strtotime($timeInDt)) {
            json_error('Time Out must be after Time In.');
        }

        $cleanBreaks = [];
        if (is_array($rawBreaks)) {
            foreach ($rawBreaks as $idx => $brk) {
                $bs = trim((string) ($brk['break_start'] ?? ''));
                $be = trim((string) ($brk['break_end'] ?? ''));
                if ($bs === '' && $be === '') {
                    continue;
                }
                if ($bs === '' || $be === '') {
                    json_error('Each break must have both a start and end time.');
                }
                $bsDt = $parseTime($workDate, $bs, 'Break start');
                $beDt = $parseTime($workDate, $be, 'Break end');
                if (strtotime($beDt) <= strtotime($bsDt)) {
                    json_error('Break end must be after break start.');
                }
                if (strtotime($bsDt) < strtotime($timeInDt) || ($timeOutDt !== null && strtotime($beDt) > strtotime($timeOutDt))) {
                    json_error('Breaks must fall within Time In and Time Out.');
                }
                $cleanBreaks[] = ['break_start' => $bsDt, 'break_end' => $beDt];
            }
        }

        $pdo->beginTransaction();
        try {
            $existing = dtr_fetch_day_by_date($workDate);
            if ($existing !== null) {
                $dayId = $existing['id'];
                $upd = $pdo->prepare(
                    'UPDATE `dtr_days` SET time_in = ?, time_out = ?, notes = ?, is_manual = 1, edit_reason = ? WHERE id = ?'
                );
                $upd->execute([$timeInDt, $timeOutDt, $notes, $editReason, $dayId]);
                $pdo->prepare('DELETE FROM `dtr_breaks` WHERE dtr_day_id = ?')->execute([$dayId]);
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO `dtr_days` (work_date, time_in, time_out, notes, is_manual, edit_reason) VALUES (?, ?, ?, ?, 1, ?)'
                );
                $ins->execute([$workDate, $timeInDt, $timeOutDt, $notes, $editReason]);
                $dayId = (int) $pdo->lastInsertId();
            }

            if (!empty($cleanBreaks)) {
                $bIns = $pdo->prepare('INSERT INTO `dtr_breaks` (dtr_day_id, break_start, break_end) VALUES (?, ?, ?)');
                foreach ($cleanBreaks as $cb) {
                    $bIns->execute([$dayId, $cb['break_start'], $cb['break_end']]);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        json_ok([
            'message' => 'DTR record saved.',
            'record'  => dtr_fetch_day_by_date($workDate),
        ]);

    case 'delete_day':
        $id = (int) ($body['id'] ?? 0);
        if ($id <= 0) {
            json_error('Invalid DTR record ID.');
        }
        $stmt = $pdo->prepare('DELETE FROM `dtr_days` WHERE id = ?');
        $stmt->execute([$id]);
        json_ok(['message' => 'DTR record deleted.']);

    default:
        json_error('Unknown action.', 400);
}
