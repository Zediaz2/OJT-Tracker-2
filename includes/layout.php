<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';

function render_head(string $title): void
{
    $csrf = e(csrf_token());
    $base = e(base_url());
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $csrf ?>">
    <meta name="base-url" content="<?= $base ?>">
    <title><?= e($title) ?> — OJT Tracker</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #0A0F1F;
            --surface: #0F1629;
            --surface-2: #141D35;
            --border: #1E2942;
            --text: #E6EAF5;
            --muted: #8591AD;
            --accent: #3B82F6;
            --accent-2: #8B5CF6;
            --gradient: linear-gradient(135deg, #3B82F6, #8B5CF6);
            --success: #22C55E;
            --warning: #F59E0B;
            --danger: #EF4444;
            --radius-card: 12px;
            --radius-input: 8px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            line-height: 1.5;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        :focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .app-shell {
            display: grid;
            grid-template-columns: 240px 1fr;
            min-height: 100vh;
            gap: 20px;
            padding: 20px;
        }
        .sidebar {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-card);
            padding: 20px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .brand {
            font-weight: 700;
            font-size: 1.05rem;
            padding: 4px 10px 14px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 8px;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: var(--radius-input);
            color: var(--muted);
            font-size: 0.94rem;
            font-weight: 500;
        }
        .nav-link:hover {
            background: var(--surface-2);
            color: var(--text);
            text-decoration: none;
        }
        .nav-link.active {
            background: var(--gradient);
            color: #fff;
        }
        .nav-spacer { flex: 1; }
        .main-content {
            max-width: 980px;
            width: 100%;
        }
        .page-header {
            margin-bottom: 20px;
        }
        .page-header h1 {
            margin: 0 0 4px;
            font-size: 1.5rem;
        }
        .page-header p {
            margin: 0;
            color: var(--muted);
            font-size: 0.95rem;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-card);
            padding: 22px;
            margin-bottom: 18px;
        }
        .card h2 {
            margin: 0 0 14px;
            font-size: 1.1rem;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 14px;
        }
        label {
            font-size: 0.88rem;
            color: var(--muted);
            font-weight: 500;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="file"] {
            width: 100%;
            padding: 10px 12px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-input);
            color: var(--text);
            font-size: 0.95rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: var(--radius-input);
            border: 1px solid transparent;
            font-size: 0.94rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary {
            background: var(--gradient);
            color: #fff;
        }
        .btn-secondary {
            background: var(--surface-2);
            border-color: var(--border);
            color: var(--text);
        }
        .btn-danger {
            background: rgba(239, 68, 68, 0.14);
            border-color: rgba(239, 68, 68, 0.35);
            color: var(--danger);
        }
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .alert {
            padding: 10px 14px;
            border-radius: var(--radius-input);
            font-size: 0.92rem;
            margin-bottom: 14px;
            display: none;
        }
        .alert.show { display: block; }
        .alert.error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #FCA5A5;
        }
        .alert.success {
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.35);
            color: #86EFAC;
        }
        .auth-wrap {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
        }
        .auth-card {
            width: 100%;
            max-width: 460px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-card);
            padding: 28px;
        }
        .auth-card h1 { margin: 0 0 6px; font-size: 1.4rem; }
        .auth-card .subtitle { margin: 0 0 20px; color: var(--muted); font-size: 0.94rem; }
        @media (max-width: 768px) {
            .app-shell { grid-template-columns: 1fr; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php
}

function render_app_start(string $title, string $activeNav = ''): void
{
    render_head($title);
    $navItems = [
        'dashboard' => ['label' => 'Dashboard', 'href' => base_url('pages/dashboard.php')],
        'account'   => ['label' => 'Account',   'href' => base_url('pages/account.php')],
    ];
    ?>
    <div class="app-shell">
        <aside class="sidebar" aria-label="Main navigation">
            <div class="brand">OJT Tracker</div>
            <?php foreach ($navItems as $key => $item): ?>
                <a class="nav-link <?= $activeNav === $key ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
            <div class="nav-spacer"></div>
            <button type="button" class="btn btn-secondary" id="logoutBtn" style="width:100%;">Log out</button>
        </aside>
        <main class="main-content">
    <?php
}

function render_app_end(array $scripts = []): void
{
    ?>
        </main>
    </div>
    <script type="module">
        import { apiPost } from '<?= e(base_url('assets/js/api.js')) ?>';
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async () => {
                logoutBtn.disabled = true;
                try {
                    const data = await apiPost('api/auth.php', { action: 'logout' });
                    window.location.href = data.redirect || '<?= e(base_url('pages/login.php')) ?>';
                } catch (err) {
                    logoutBtn.disabled = false;
                    alert(err.message || 'Logout failed.');
                }
            });
        }
    </script>
    <?php foreach ($scripts as $src): ?>
        <script type="module" src="<?= e(base_url($src)) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
    <?php
}
