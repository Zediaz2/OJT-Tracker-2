<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';

$dbOk = false;
$dbMessage = '';
$tablesReady = false;

try {
    $pdo = db();
    $pdo->query('SELECT 1');
    $dbOk = true;
    $dbMessage = 'Connected to MariaDB/MySQL (' . (app_config()['db']['name'] ?? 'ojt_tracker') . ')';

    $stmt = $pdo->query("SHOW TABLES LIKE 'user'");
    $tablesReady = (bool) $stmt->fetchColumn();
} catch (Throwable $e) {
    $dbOk = false;
    $dbMessage = $e->getMessage();
}

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OJT Tracker — Setup Status</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #0A0F1F;
            --surface: #0F1629;
            --border: #1E2942;
            --text: #E6EAF5;
            --muted: #8591AD;
            --success: #22C55E;
            --warning: #F59E0B;
            --danger: #EF4444;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 560px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
        }
        h1 { margin: 0 0 8px; font-size: 1.35rem; }
        p { margin: 0 0 16px; color: var(--muted); line-height: 1.5; }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-top: 1px solid var(--border);
            font-size: 0.95rem;
        }
        .badge {
            font-weight: 600;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 0.85rem;
        }
        .ok { color: var(--success); background: rgba(34, 197, 94, 0.12); }
        .warn { color: var(--warning); background: rgba(245, 158, 11, 0.12); }
        .err { color: var(--danger); background: rgba(239, 68, 68, 0.12); }
        code {
            background: rgba(255, 255, 255, 0.06);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.88rem;
        }
    </style>
</head>
<body>
    <main class="card">
        <h1>OJT Tracker</h1>
        <p>Phase 0 environment check (XAMPP / PHP / MariaDB).</p>

        <div class="row">
            <span>PHP Version</span>
            <span class="badge ok"><?= $e(PHP_VERSION) ?></span>
        </div>
        <div class="row">
            <span>Timezone</span>
            <span><?= $e(date_default_timezone_get()) ?></span>
        </div>
        <div class="row">
            <span>Database</span>
            <span class="badge <?= $dbOk ? 'ok' : 'err' ?>"><?= $dbOk ? 'Connected' : 'Error' ?></span>
        </div>
        <div class="row">
            <span>Schema</span>
            <span class="badge <?= $tablesReady ? 'ok' : 'warn' ?>"><?= $tablesReady ? 'Ready' : 'Not imported' ?></span>
        </div>

        <?php if (!$dbOk): ?>
            <p style="margin-top: 16px; color: var(--danger);">
                <?= $e($dbMessage) ?><br>
                Ensure MySQL is running in XAMPP and <code>database/schema.sql</code> has been imported.
            </p>
        <?php elseif (!$tablesReady): ?>
            <p style="margin-top: 16px; color: var(--warning);">
                Connected, but tables were not found. Import <code>database/schema.sql</code> in phpMyAdmin.
            </p>
        <?php else: ?>
            <p style="margin-top: 16px;">
                <?= $e($dbMessage) ?>. Phase 0 setup is ready.
            </p>
        <?php endif; ?>
    </main>
</body>
</html>
