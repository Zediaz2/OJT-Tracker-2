<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

start_app_session();
if (has_user_account()) {
    if (is_logged_in()) {
        redirect('pages/dashboard.php');
    }
    redirect('pages/login.php');
}

render_head('First-Run Setup');
?>
<main class="auth-wrap">
    <section class="auth-card">
        <h1>Welcome to OJT Tracker</h1>
        <p class="subtitle">Create your single student trainee account. Setup locks permanently afterward.</p>

        <div id="setupAlert" class="alert" role="alert"></div>

        <form id="setupForm" novalidate>
            <div class="grid-2">
                <div class="field">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" required autocomplete="given-name">
                </div>
                <div class="field">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" required autocomplete="family-name">
                </div>
            </div>

            <div class="field">
                <label for="middle_initial">Middle Initial (optional)</label>
                <input type="text" id="middle_initial" name="middle_initial" maxlength="10">
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="email">
            </div>

            <div class="field">
                <label for="password">Password (min. 8 characters)</label>
                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            </div>

            <div class="field">
                <label for="password_confirm">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary" id="setupSubmit" style="width:100%;">Create Account</button>
        </form>
    </section>
</main>
<script type="module">
    import { apiPost, showAlert, hideAlert } from '<?= e(base_url('assets/js/api.js')) ?>';

    const form = document.getElementById('setupForm');
    const alertEl = document.getElementById('setupAlert');
    const submitBtn = document.getElementById('setupSubmit');

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(alertEl);

        const fd = new FormData(form);
        const payload = Object.fromEntries(fd.entries());
        payload.action = 'setup';

        if (!payload.first_name?.trim() || !payload.last_name?.trim()) {
            showAlert(alertEl, 'First name and last name are required.');
            return;
        }
        if ((payload.password || '').length < 8) {
            showAlert(alertEl, 'Password must be at least 8 characters.');
            return;
        }
        if (payload.password !== payload.password_confirm) {
            showAlert(alertEl, 'Passwords do not match.');
            return;
        }

        submitBtn.disabled = true;
        try {
            const data = await apiPost('api/auth.php', payload);
            window.location.href = data.redirect || '<?= e(base_url('pages/dashboard.php')) ?>';
        } catch (err) {
            showAlert(alertEl, err.message || 'Setup failed.');
            submitBtn.disabled = false;
        }
    });
</script>
</body>
</html>
