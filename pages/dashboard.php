<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth();
render_app_start('Dashboard', 'dashboard');
?>
<div class="page-header">
    <h1>Dashboard</h1>
    <p>Welcome, <?= e($user['first_name'] . ' ' . $user['last_name']) ?>.</p>
</div>

<section class="card">
    <h2>Authentication Active</h2>
    <p style="color:var(--muted);margin:0;">
        Phase 1 (Account and security) is active. Full Dashboard widgets will be built in Phase 7.
        You can manage your profile, avatar, and password on the <a href="<?= e(base_url('pages/account.php')) ?>">Account</a> page.
    </p>
</section>
<?php render_app_end(); ?>
