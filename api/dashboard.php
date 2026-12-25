<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/dtr_helpers.php';
require_once __DIR__ . '/../includes/documents_helpers.php';

require_auth(true);
ensure_settings_row();
$pdo = db();

$settings = $pdo->query('SELECT * FROM `settings` WHERE id = 1 LIMIT 1')->fetch() ?: [];
$requiredHours = max(1.0, (float) ($settings['required_hours'] ?? 486));
$requiredMinutes = (int) round($requiredHours * 60);

$today = dtr_today_date();
$now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format(DateTimeInterface::ATOM);
$todayRecord = dtr_fetch_day_by_date($today) ?? [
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
];

$summary = dtr_summary_stats();
$renderedMinutes = $summary['total_minutes'];
$remainingMinutes = max(0, $requiredMinutes - $renderedMinutes);
$progressPct = min(100, (int) round(($renderedMinutes / $requiredMinutes) * 100));

// Estimated end date using average daily hours and selected work days
$estimatedEndDate = null;
$workDays = array_map('intval', array_filter(array_map('trim', explode(',', (string) ($settings['work_days'] ?? '1,2,3,4,5')))));
if (empty($workDays)) {
    $workDays = [1, 2, 3, 4, 5];
}
if ($remainingMinutes === 0 && $renderedMinutes > 0) {
    $estimatedEndDate = $today;
} elseif ($summary['avg_minutes_per_day'] > 0) {
    $neededWorkDays = (int) ceil($remainingMinutes / $summary['avg_minutes_per_day']);
    $cursor = new DateTimeImmutable($today, new DateTimeZone('Asia/Manila'));
    $counted = 0;
    $guard = 0;
    while ($counted < $neededWorkDays && $guard < 1500) {
        $cursor = $cursor->modify('+1 day');
        if (in_array((int) $cursor->format('N'), $workDays, true)) {
            $counted++;
        }
        $guard++;
    }
    $estimatedEndDate = $cursor->format('Y-m-d');
}

// Next appraisal milestone (25%, 50%, 75%, 100%)
$renderedHours = round($renderedMinutes / 60, 2);
$milestones = [];
foreach ([1 => 0.25, 2 => 0.50, 3 => 0.75, 4 => 1.00] as $q => $ratio) {
    $targetH = round($requiredHours * $ratio, 2);
    $milestones[] = [
        'quarter'      => $q,
        'target_hours' => $targetH,
        'reached'      => $renderedHours >= $targetH,
    ];
}
$nextMilestone = null;
foreach ($milestones as $m) {
    if (!$m['reached']) {
        $nextMilestone = $m;
        break;
    }
}

// Weekly hours bar chart (last 6 weeks)
$todayDt = new DateTimeImmutable($today, new DateTimeZone('Asia/Manila'));
$currentDow = (int) $todayDt->format('N');
$thisMonday = $todayDt->modify('-' . ($currentDow - 1) . ' days');
$weeklyChart = [];
for ($i = 5; $i >= 0; $i--) {
    $wStart = $thisMonday->modify("-{$i} weeks")->format('Y-m-d');
    $wEnd = $thisMonday->modify("-{$i} weeks +6 days")->format('Y-m-d');
    $wDays = dtr_fetch_days(null, $wStart, $wEnd);
    $wMins = 0;
    foreach ($wDays as $wd) {
        if ($wd['status'] === 'timed_out') {
            $wMins += $wd['rendered_minutes'];
        }
    }
    $weeklyChart[] = [
        'week_start' => $wStart,
        'label'      => substr($wStart, 5),
        'hours'      => round($wMins / 60, 2),
        'minutes'    => $wMins,
    ];
}

// Journal status: current week + missing weeks from start_date (or DTR weeks)
$currentWeekStart = $thisMonday->format('Y-m-d');
$jStmt = $pdo->query('SELECT week_start, status FROM `journals`');
$journalByWeek = [];
foreach ($jStmt->fetchAll() as $jr) {
    $journalByWeek[(string) $jr['week_start']] = (string) $jr['status'];
}
$currentWeekJournalStatus = $journalByWeek[$currentWeekStart] ?? 'missing';

$missingWeeks = [];
if (!empty($settings['start_date'])) {
    $sDt = new DateTimeImmutable((string) $settings['start_date'], new DateTimeZone('Asia/Manila'));
    $sDow = (int) $sDt->format('N');
    $cursorW = $sDt->modify('-' . ($sDow - 1) . ' days');
    $limit = 0;
    while ($cursorW->format('Y-m-d') <= $currentWeekStart && $limit < 100) {
        $ws = $cursorW->format('Y-m-d');
        if (!isset($journalByWeek[$ws])) {
            $missingWeeks[] = $ws;
        }
        $cursorW = $cursorW->modify('+1 week');
        $limit++;
    }
}

// Documents summary
$docs = documents_fetch_all(false);
$pendingDocs = array_values(array_filter(
    $docs['items'],
    static fn(array $d): bool => $d['applies'] && !$d['is_hidden'] && !in_array($d['status'], ['completed', 'na'], true)
));

// Recent DTR entries (latest 5)
$recentDtr = array_slice(dtr_fetch_days(), 0, 5);

json_ok([
    'now'          => $now,
    'today_record' => $todayRecord,
    'hours'        => [
        'rendered_minutes'  => $renderedMinutes,
        'rendered_hours'    => $renderedHours,
        'rendered_label'    => dtr_format_minutes($renderedMinutes),
        'required_hours'    => $requiredHours,
        'required_label'    => dtr_format_minutes($requiredMinutes),
        'remaining_hours'   => round($remainingMinutes / 60, 2),
        'remaining_label'   => dtr_format_minutes($remainingMinutes),
        'progress_percent'  => $progressPct,
        'completed_days'    => $summary['completed_days'],
        'incomplete_days'   => $summary['incomplete_days'],
        'avg_hours_per_day' => $summary['avg_hours_per_day'],
        'estimated_end'     => $estimatedEndDate,
    ],
    'milestones'   => $milestones,
    'next_milestone' => $nextMilestone,
    'weekly_chart' => $weeklyChart,
    'journals'     => [
        'current_week_start'  => $currentWeekStart,
        'current_week_status' => $currentWeekJournalStatus,
        'missing_weeks'       => $missingWeeks,
    ],
    'documents'    => [
        'percent'          => $docs['percent'],
        'completed_count'  => $docs['completed_count'],
        'applicable_count' => $docs['applicable_count'],
        'next_pending'     => array_slice($pendingDocs, 0, 4),
    ],
    'recent_dtr'   => $recentDtr,
]);
