<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

start_app_session();
if (!has_user_account()) {
    redirect('pages/setup.php');
}
require_guest();

render_head('Sign In');
?>
<main class="auth-wrap">
    <section class="auth-card">
        <h1>Sign In</h1>
        <p class="subtitle">OJT Tracker — Local Workspace</p>

        <div id="loginAlert" class="alert" role="alert"></div>

        <form id="loginForm" novalidate>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="email">
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primary" id="loginSubmit" style="width:100%;">Sign In</button>
        </form>
    </section>
</main>
<script type="module">
    import { apiPost, showAlert, hideAlert } from '<?= e(base_url('assets/js/api.js')) ?>';

    const form = document.getElementById('loginForm');
    const alertEl = document.getElementById('loginAlert');
    const submitBtn = document.getElementById('loginSubmit');

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(alertEl);

        const fd = new FormData(form);
        const payload = Object.fromEntries(fd.entries());
        payload.action = 'login';

        if (!payload.email?.trim() || !payload.password) {
            showAlert(alertEl, 'Email and password are required.');
            return;
        }

        submitBtn.disabled = true;
        try {
            const data = await apiPost('api/auth.php', payload);
            window.location.href = data.redirect || '<?= e(base_url('pages/dashboard.php')) ?>';
        } catch (err) {
            showAlert(alertEl, err.message || 'Invalid credentials.');
            submitBtn.disabled = false;
        }
    });
</script>
</body>
</html>
