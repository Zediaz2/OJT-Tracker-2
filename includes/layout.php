<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';

function app_appearance_settings(): array
{
    $defaults = [
        'theme'         => 'dark',
        'accent_color'  => '#3B82F6',
        'reduce_motion' => 0,
    ];

    try {
        $stmt = db()->query('SELECT theme, accent_color, reduce_motion FROM `settings` WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch();
        if (is_array($row)) {
            return array_merge($defaults, $row);
        }
    } catch (Throwable $e) {
        // Fallback to defaults before DB/settings are initialized
    }

    return $defaults;
}

function nav_icon(string $name): string
{
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
        'dtr'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>',
        'journal'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
        'documents' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="15" x2="15" y2="15"/></svg>',
        'settings'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'account'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    ];
    return $icons[$name] ?? '';
}

function render_head(string $title): void
{
    $csrf = e(csrf_token());
    $base = e(base_url());
    $appearance = app_appearance_settings();
    $theme = ($appearance['theme'] ?? 'dark') === 'light' ? 'light' : 'dark';
    $reduceMotion = !empty($appearance['reduce_motion']) ? '1' : '0';
    $accent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($appearance['accent_color'] ?? ''))
        ? (string) $appearance['accent_color']
        : '#3B82F6';
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>" data-reduce-motion="<?= e($reduceMotion) ?>" style="--accent: <?= e($accent) ?>;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $csrf ?>">
    <meta name="base-url" content="<?= $base ?>">
    <title><?= e($title) ?> — OJT Tracker</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/animations.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/print.css')) ?>" media="print">
</head>
<body>
    <?php
}

function render_app_start(string $title, string $activeNav = ''): void
{
    render_head($title);
    $user = current_user();
    $primaryNav = [
        'dashboard' => ['label' => 'Dashboard',         'href' => base_url('pages/dashboard.php'), 'ready' => true],
        'dtr'       => ['label' => 'Daily Time Record', 'href' => base_url('pages/dtr.php'),       'ready' => is_file(dirname(__DIR__) . '/pages/dtr.php')],
        'journal'   => ['label' => 'Weekly Journal',    'href' => base_url('pages/journal.php'),   'ready' => is_file(dirname(__DIR__) . '/pages/journal.php')],
        'documents' => ['label' => 'Documents',         'href' => base_url('pages/documents.php'), 'ready' => is_file(dirname(__DIR__) . '/pages/documents.php')],
    ];
    $secondaryNav = [
        'settings'  => ['label' => 'Settings',          'href' => base_url('pages/settings.php'),  'ready' => is_file(dirname(__DIR__) . '/pages/settings.php')],
        'account'   => ['label' => 'Account',           'href' => base_url('pages/account.php'),   'ready' => true],
    ];
    $initials = $user
        ? strtoupper(substr((string) $user['first_name'], 0, 1) . substr((string) $user['last_name'], 0, 1))
        : 'U';
    $avatarUrl = ($user && !empty($user['avatar_path'])) ? base_url((string) $user['avatar_path']) : '';
    ?>
    <header class="mobile-topbar no-print">
        <div style="display:flex;align-items:center;gap:10px;">
            <span class="brand-mark">OT</span>
            <span class="brand-text">OJT Tracker</span>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" id="mobileMenuBtn" aria-expanded="false" aria-controls="appSidebar">
            Menu
        </button>
    </header>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-shell">
        <aside class="sidebar no-print" id="appSidebar" aria-label="Main navigation">
            <div class="sidebar-brand">
                <span class="brand-mark">OT</span>
                <span class="brand-text">OJT Tracker</span>
            </div>

            <nav class="sidebar-nav">
                <?php foreach ($primaryNav as $key => $item): ?>
                    <?php if ($item['ready']): ?>
                        <a class="nav-link <?= $activeNav === $key ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
                            <?= nav_icon($key) ?>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php else: ?>
                        <span class="nav-link" style="opacity:0.45;cursor:not-allowed;" title="Available in a later phase">
                            <?= nav_icon($key) ?>
                            <span><?= e($item['label']) ?></span>
                        </span>
                    <?php endif; ?>
                <?php endforeach; ?>

                <div class="sidebar-divider"></div>

                <?php foreach ($secondaryNav as $key => $item): ?>
                    <button type="button" class="nav-link <?= $activeNav === $key ? 'active' : '' ?>" data-open-modal="<?= e($key) ?>">
                        <?= nav_icon($key) ?>
                        <span><?= e($item['label']) ?></span>
                    </button>
                <?php endforeach; ?>
            </nav>

            <div class="nav-spacer"></div>

            <?php if ($user): ?>
                <div class="sidebar-user">
                    <div class="sidebar-avatar">
                        <?php if ($avatarUrl !== ''): ?>
                            <img src="<?= e($avatarUrl) ?>" alt="Avatar">
                        <?php else: ?>
                            <?= e($initials) ?>
                        <?php endif; ?>
                    </div>
                    <div class="sidebar-user-meta">
                        <div class="sidebar-user-name"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></div>
                        <div class="sidebar-user-role">Student Trainee</div>
                    </div>
                </div>
            <?php endif; ?>

            <button type="button" class="btn btn-secondary" id="logoutBtn" style="width:100%;">Log out</button>
        </aside>
        <main class="main-content page-animate">
    <?php
}

function render_app_end(array $scripts = []): void
{
    ?>
        </main>
    </div>
    <script type="module">
        import { apiPost } from '<?= e(base_url('assets/js/api.js')) ?>';
        import { initLayout, toast } from '<?= e(base_url('assets/js/ui.js')) ?>';
        import { openSettingsModal, openAccountModal } from '<?= e(base_url('assets/js/app-modals.js')) ?>';

        initLayout();

        document.querySelectorAll('[data-open-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const sidebar = document.getElementById('appSidebar');
                const backdrop = document.getElementById('sidebarBackdrop');
                sidebar?.classList.remove('open');
                backdrop?.classList.remove('open');

                const target = btn.getAttribute('data-open-modal');
                if (target === 'settings') openSettingsModal();
                if (target === 'account') openAccountModal();
            });
        });

        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async () => {
                logoutBtn.disabled = true;
                try {
                    const data = await apiPost('api/auth.php', { action: 'logout' });
                    window.location.href = data.redirect || '<?= e(base_url('pages/login.php')) ?>';
                } catch (err) {
                    logoutBtn.disabled = false;
                    toast(err.message || 'Logout failed.', 'error');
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
