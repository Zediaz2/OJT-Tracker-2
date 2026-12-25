<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/dtr_helpers.php';

$user = require_auth();
ensure_settings_row();
$pdo = db();

$rawDate = trim((string) ($_GET['week_start'] ?? dtr_today_date()));
$dt = DateTimeImmutable::createFromFormat('Y-m-d', $rawDate, new DateTimeZone('Asia/Manila')) ?: new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$dow = (int) $dt->format('N');
$weekStart = $dt->modify('-' . ($dow - 1) . ' days')->format('Y-m-d');
$weekEnd = (new DateTimeImmutable($weekStart))->modify('+6 days')->format('Y-m-d');

$stmt = $pdo->prepare('SELECT * FROM `journals` WHERE week_start = ? LIMIT 1');
$stmt->execute([$weekStart]);
$journal = $stmt->fetch() ?: ['accomplishments' => ''];

$photos = [];
if (!empty($journal['id'])) {
    $pStmt = $pdo->prepare('SELECT file_path, caption FROM `journal_photos` WHERE journal_id = ? ORDER BY sort_order ASC, id ASC');
    $pStmt->execute([(int) $journal['id']]);
    $photos = $pStmt->fetchAll();
}

$settings = $pdo->query('SELECT * FROM `settings` WHERE id = 1 LIMIT 1')->fetch() ?: [];

$days = dtr_fetch_days(null, $weekStart, $weekEnd);
$weekMinutes = 0;
foreach ($days as $d) {
    if ($d['status'] === 'timed_out') {
        $weekMinutes += $d['rendered_minutes'];
    }
}
$hoursLabel = dtr_format_minutes($weekMinutes);
$logoUrl = !empty($settings['logo_path']) ? base_url((string) $settings['logo_path']) : '';
$title = (string) ($settings['journal_title'] ?? 'WEEKLY JOURNAL');
if ($title === '') {
    $title = 'WEEKLY JOURNAL';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Weekly Journal — <?= e($weekStart) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e5e7eb;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
        }
        .toolbar {
            max-width: 210mm;
            margin: 12px auto;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .toolbar button {
            padding: 8px 16px;
            border: 1px solid #334155;
            background: #1e293b;
            color: #fff;
            border-radius: 6px;
            cursor: pointer;
            font-size: 10pt;
        }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 24px;
            background: #fff;
            padding: 14mm;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
        }
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .doc-header img {
            max-height: 58px;
            max-width: 210px;
            object-fit: contain;
        }
        .doc-title {
            font-size: 16pt;
            font-weight: 700;
            text-transform: uppercase;
            text-align: right;
        }
        table.info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9.8pt;
        }
        table.info-grid td {
            border: 1px solid #111827;
            padding: 6px 8px;
            vertical-align: top;
        }
        .lbl {
            display: block;
            font-size: 7.5pt;
            color: #4b5563;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .accomplishments-box {
            border: 1px solid #111827;
            flex: 1;
            display: flex;
            flex-direction: column;
            margin-bottom: 14px;
        }
        .accomplishments-head {
            border-bottom: 1px solid #111827;
            padding: 6px 8px;
            background: #f3f4f6;
        }
        .accomplishments-head strong {
            display: block;
            font-size: 10pt;
            text-transform: uppercase;
        }
        .accomplishments-head small {
            font-size: 8.5pt;
            color: #374151;
        }
        .accomplishments-body {
            padding: 10px;
            font-size: 10pt;
            line-height: 1.5;
        }
        .accomplishments-body p { margin: 0 0 6px; }
        .accomplishments-body ul, .accomplishments-body ol { margin: 4px 0 8px 18px; padding: 0; }
        .doc-footer {
            display: grid;
            grid-template-columns: 1fr 1fr 140px;
            gap: 16px;
            align-items: end;
            padding-top: 10px;
            font-size: 9.5pt;
        }
        .sig-line {
            border-top: 1px solid #111827;
            padding-top: 4px;
            text-align: center;
            font-size: 8.5pt;
        }
        .form-code {
            margin-top: 10px;
            font-size: 8pt;
            color: #4b5563;
            text-align: right;
        }
        .photo-sheet {
            page-break-before: always;
        }
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8mm;
        }
        .photo-card {
            border: 1px solid #111827;
            padding: 3.5mm;
            background: #fff;
            break-inside: avoid;
            page-break-inside: avoid;
            display: flex;
            flex-direction: column;
            gap: 2.5mm;
        }
        .photo-card img {
            width: 100%;
            height: 72mm;
            object-fit: contain;
            background: #f8fafc;
            display: block;
        }
        .photo-caption {
            font-size: 9pt;
            color: #111827;
            text-align: center;
            word-break: break-word;
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <div class="sheet">
        <div class="doc-header">
            <div>
                <?php if ($logoUrl !== ''): ?>
                    <img src="<?= e($logoUrl) ?>" alt="STI Logo">
                <?php else: ?>
                    <strong>STI</strong>
                <?php endif; ?>
            </div>
            <div class="doc-title"><?= e($title) ?></div>
        </div>

        <table class="info-grid">
            <tr>
                <td style="width:38%;"><span class="lbl">Last Name</span><?= e($user['last_name']) ?></td>
                <td style="width:42%;"><span class="lbl">First Name</span><?= e($user['first_name']) ?></td>
                <td style="width:20%;"><span class="lbl">M.I.</span><?= e($user['middle_initial']) ?></td>
            </tr>
            <tr>
                <td><span class="lbl">STI Campus</span><?= e($settings['campus'] ?? '') ?></td>
                <td><span class="lbl">Program</span><?= e($settings['program'] ?? '') ?></td>
                <td><span class="lbl">Year Level / Section</span><?= e(trim(($settings['year_level'] ?? '') . ' ' . ($settings['section'] ?? ''))) ?></td>
            </tr>
            <tr>
                <td colspan="2"><span class="lbl">Host Company</span><?= e($settings['company'] ?? '') ?></td>
                <td><span class="lbl">Department Assigned To</span><?= e($settings['department'] ?? '') ?></td>
            </tr>
            <tr>
                <td colspan="2"><span class="lbl">Schedule (Date)</span><?= e($weekStart . ' to ' . $weekEnd) ?></td>
                <td><span class="lbl">Number of Working Hours</span><?= e($hoursLabel) ?></td>
            </tr>
        </table>

        <div class="accomplishments-box">
            <div class="accomplishments-head">
                <strong>Weekly Accomplishments</strong>
                <small>List down the tasks performed, skills learned, and key accomplishments for the week.</small>
            </div>
            <div class="accomplishments-body"><?= sanitize_journal_html($journal['accomplishments'] ?? '') ?></div>
        </div>

        <div class="doc-footer">
            <div>
                <div style="margin-bottom:24px;">Reviewed by:</div>
                <div class="sig-line"><?= e($settings['supervisor_name'] ?? 'OJT Supervisor') ?></div>
            </div>
            <div>
                <div style="margin-bottom:24px;">&nbsp;</div>
                <div class="sig-line">OJT Supervisor Signature</div>
            </div>
            <div>
                <div style="margin-bottom:24px;">&nbsp;</div>
                <div class="sig-line">Date</div>
            </div>
        </div>

        <div class="form-code">FT-CRD-167-00</div>
    </div>

    <?php if (!empty($photos)): ?>
        <div class="sheet photo-sheet">
            <div class="doc-header">
                <div>
                    <strong>WEEKLY PHOTO DOCUMENTATION</strong><br>
                    <span style="font-size:9pt;color:#4b5563;">
                        <?= e($user['last_name'] . ', ' . $user['first_name']) ?> • <?= e($weekStart . ' to ' . $weekEnd) ?>
                    </span>
                </div>
                <div class="doc-title" style="font-size:12pt;"><?= e($title) ?></div>
            </div>

            <div class="photo-grid">
                <?php foreach ($photos as $photo): ?>
                    <figure class="photo-card" style="margin:0;">
                        <img src="<?= e(base_url((string) $photo['file_path'])) ?>" alt="Weekly documentation photo">
                        <?php if (trim((string) ($photo['caption'] ?? '')) !== ''): ?>
                            <figcaption class="photo-caption"><?= e((string) $photo['caption']) ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
