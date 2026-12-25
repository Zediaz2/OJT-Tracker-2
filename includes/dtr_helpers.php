<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function dtr_today_date(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
}

function dtr_now_datetime(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d H:i:s');
}

function dtr_format_minutes(int $minutes): string
{
    if ($minutes < 0) {
        $minutes = 0;
    }
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    return sprintf('%dh %02dm', $hours, $mins);
}

/**
 * Computes state, break minutes, and rendered minutes for a single DTR day.
 */
function dtr_compute_day(array $day, array $breaks, ?string $todayDate = null): array
{
    $todayDate ??= dtr_today_date();
    $workDate = (string) ($day['work_date'] ?? '');
    $timeIn = $day['time_in'] ?? null;
    $timeOut = $day['time_out'] ?? null;

    $openBreak = null;
    $completedBreakMinutes = 0;

    foreach ($breaks as $brk) {
        $bStart = $brk['break_start'] ?? null;
        $bEnd = $brk['break_end'] ?? null;
        if ($bStart && $bEnd) {
            $diff = (int) floor((strtotime($bEnd) - strtotime($bStart)) / 60);
            if ($diff > 0) {
                $completedBreakMinutes += $diff;
            }
        } elseif ($bStart && !$bEnd) {
            $openBreak = $brk;
        }
    }

    $isIncomplete = false;
    $renderedMinutes = 0;
    $status = 'not_timed_in';

    if ($timeIn === null) {
        $status = 'not_timed_in';
    } elseif ($timeOut !== null) {
        $status = 'timed_out';
        $gross = (int) floor((strtotime($timeOut) - strtotime($timeIn)) / 60);
        $renderedMinutes = max(0, $gross - $completedBreakMinutes);
    } elseif ($workDate < $todayDate) {
        $status = 'incomplete';
        $isIncomplete = true;
        $renderedMinutes = 0; // Excluded from totals until fixed
    } elseif ($openBreak !== null) {
        $status = 'on_break';
    } else {
        $status = 'working';
    }

    return [
        'id'               => (int) $day['id'],
        'work_date'        => $workDate,
        'time_in'          => $timeIn,
        'time_out'         => $timeOut,
        'notes'            => (string) ($day['notes'] ?? ''),
        'is_manual'        => (bool) ($day['is_manual'] ?? false),
        'edit_reason'      => (string) ($day['edit_reason'] ?? ''),
        'status'           => $status,
        'is_incomplete'    => $isIncomplete,
        'breaks'           => $breaks,
        'break_minutes'    => $completedBreakMinutes,
        'rendered_minutes' => $renderedMinutes,
        'rendered_label'   => dtr_format_minutes($renderedMinutes),
    ];
}

function dtr_fetch_days(?string $month = null, ?string $startDate = null, ?string $endDate = null): array
{
    $pdo = db();
    $where = [];
    $params = [];

    if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month)) {
        $where[] = 'work_date LIKE ?';
        $params[] = $month . '-%';
    }
    if ($startDate !== null && $endDate !== null) {
        $where[] = 'work_date BETWEEN ? AND ?';
        $params[] = $startDate;
        $params[] = $endDate;
    }

    $sql = 'SELECT * FROM `dtr_days`';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY work_date DESC, id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $days = $stmt->fetchAll();

    if (empty($days)) {
        return [];
    }

    $ids = array_map(static fn(array $r): int => (int) $r['id'], $days);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $bStmt = $pdo->prepare("SELECT * FROM `dtr_breaks` WHERE dtr_day_id IN ({$placeholders}) ORDER BY break_start ASC, id ASC");
    $bStmt->execute($ids);

    $breaksByDay = [];
    foreach ($bStmt->fetchAll() as $brk) {
        $breaksByDay[(int) $brk['dtr_day_id']][] = $brk;
    }

    $today = dtr_today_date();
    $result = [];
    foreach ($days as $day) {
        $dayId = (int) $day['id'];
        $result[] = dtr_compute_day($day, $breaksByDay[$dayId] ?? [], $today);
    }

    return $result;
}

function dtr_fetch_day_by_date(string $workDate): ?array
{
    $stmt = db()->prepare('SELECT * FROM `dtr_days` WHERE work_date = ? LIMIT 1');
    $stmt->execute([$workDate]);
    $day = $stmt->fetch();
    if (!$day) {
        return null;
    }

    $bStmt = db()->prepare('SELECT * FROM `dtr_breaks` WHERE dtr_day_id = ? ORDER BY break_start ASC, id ASC');
    $bStmt->execute([(int) $day['id']]);
    $breaks = $bStmt->fetchAll();

    return dtr_compute_day($day, $breaks, dtr_today_date());
}

function dtr_summary_stats(): array
{
    $all = dtr_fetch_days();
    $totalMinutes = 0;
    $completedDays = 0;
    $incompleteDays = 0;

    foreach ($all as $day) {
        if ($day['is_incomplete']) {
            $incompleteDays++;
            continue;
        }
        if ($day['status'] === 'timed_out') {
            $totalMinutes += $day['rendered_minutes'];
            $completedDays++;
        }
    }

    $avgMinutesPerDay = $completedDays > 0 ? (int) round($totalMinutes / $completedDays) : 0;

    return [
        'total_minutes'       => $totalMinutes,
        'total_hours'         => round($totalMinutes / 60, 2),
        'total_label'         => dtr_format_minutes($totalMinutes),
        'completed_days'      => $completedDays,
        'incomplete_days'     => $incompleteDays,
        'avg_minutes_per_day' => $avgMinutesPerDay,
        'avg_hours_per_day'   => round($avgMinutesPerDay / 60, 2),
    ];
}
