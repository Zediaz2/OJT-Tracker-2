<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth();
render_app_start('Account', 'account');

$avatarUrl = !empty($user['avatar_path']) ? base_url($user['avatar_path']) : '';
?>
<div class="page-header">
    <h1>User Account</h1>
    <p>Manage your trainee profile, avatar, and password.</p>
</div>

<section class="card">
    <h2>Avatar</h2>
    <div id="avatarAlert" class="alert" role="alert"></div>
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
        <div id="avatarPreview" style="width:72px;height:72px;border-radius:50%;border:1px solid var(--border);background:var(--bg);display:grid;place-items:center;overflow:hidden;font-weight:700;font-size:1.25rem;color:var(--muted);">
            <?php if ($avatarUrl !== ''): ?>
                <img src="<?= e($avatarUrl) ?>" alt="Profile avatar" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <?= e(strtoupper(substr((string) $user['first_name'], 0, 1) . substr((string) $user['last_name'], 0, 1))) ?>
            <?php endif; ?>
        </div>
        <form id="avatarForm" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" style="max-width:260px;">
            <button type="submit" class="btn btn-primary" id="avatarUploadBtn">Upload</button>
            <button type="button" class="btn btn-danger" id="avatarRemoveBtn" <?= $avatarUrl === '' ? 'disabled' : '' ?>>Remove</button>
        </form>
    </div>
</section>

<section class="card">
    <h2>Profile Details</h2>
    <div id="profileAlert" class="alert" role="alert"></div>
    <form id="profileForm" novalidate>
        <div class="grid-2">
            <div class="field">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" required value="<?= e($user['first_name']) ?>">
            </div>
            <div class="field">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" required value="<?= e($user['last_name']) ?>">
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="middle_initial">Middle Initial</label>
                <input type="text" id="middle_initial" name="middle_initial" maxlength="10" value="<?= e($user['middle_initial']) ?>">
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e($user['email']) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary" id="profileSubmit">Save Profile</button>
    </form>
</section>

<section class="card">
    <h2>Change Password</h2>
    <div id="passwordAlert" class="alert" role="alert"></div>
    <form id="passwordForm" novalidate>
        <div class="field">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="new_password">New Password (min. 8 characters)</label>
                <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="field">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
            </div>
        </div>
        <button type="submit" class="btn btn-primary" id="passwordSubmit">Update Password</button>
    </form>
</section>

<script type="module">
    import { apiPost, apiPostForm, showAlert, hideAlert } from '<?= e(base_url('assets/js/api.js')) ?>';

    const profileForm = document.getElementById('profileForm');
    const profileAlert = document.getElementById('profileAlert');
    const profileSubmit = document.getElementById('profileSubmit');

    profileForm.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(profileAlert);
        const payload = Object.fromEntries(new FormData(profileForm).entries());
        payload.action = 'update_profile';

        profileSubmit.disabled = true;
        try {
            const data = await apiPost('api/account.php', payload);
            showAlert(profileAlert, data.message || 'Profile updated.', 'success');
        } catch (err) {
            showAlert(profileAlert, err.message || 'Failed to update profile.');
        } finally {
            profileSubmit.disabled = false;
        }
    });

    const passwordForm = document.getElementById('passwordForm');
    const passwordAlert = document.getElementById('passwordAlert');
    const passwordSubmit = document.getElementById('passwordSubmit');

    passwordForm.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(passwordAlert);
        const payload = Object.fromEntries(new FormData(passwordForm).entries());
        payload.action = 'change_password';

        if ((payload.new_password || '').length < 8) {
            showAlert(passwordAlert, 'New password must be at least 8 characters.');
            return;
        }
        if (payload.new_password !== payload.confirm_password) {
            showAlert(passwordAlert, 'New passwords do not match.');
            return;
        }

        passwordSubmit.disabled = true;
        try {
            const data = await apiPost('api/account.php', payload);
            passwordForm.reset();
            showAlert(passwordAlert, data.message || 'Password updated.', 'success');
        } catch (err) {
            showAlert(passwordAlert, err.message || 'Failed to update password.');
        } finally {
            passwordSubmit.disabled = false;
        }
    });

    const avatarForm = document.getElementById('avatarForm');
    const avatarInput = document.getElementById('avatarInput');
    const avatarAlert = document.getElementById('avatarAlert');
    const avatarPreview = document.getElementById('avatarPreview');
    const avatarUploadBtn = document.getElementById('avatarUploadBtn');
    const avatarRemoveBtn = document.getElementById('avatarRemoveBtn');

    avatarForm.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(avatarAlert);
        if (!avatarInput.files || avatarInput.files.length === 0) {
            showAlert(avatarAlert, 'Please choose an image file first.');
            return;
        }

        const fd = new FormData();
        fd.append('action', 'upload_avatar');
        fd.append('avatar', avatarInput.files[0]);

        avatarUploadBtn.disabled = true;
        try {
            const data = await apiPostForm('api/account.php', fd);
            avatarPreview.innerHTML = `<img src="${data.avatar_url}?t=${Date.now()}" alt="Profile avatar" style="width:100%;height:100%;object-fit:cover;">`;
            avatarRemoveBtn.disabled = false;
            avatarInput.value = '';
            showAlert(avatarAlert, data.message || 'Avatar updated.', 'success');
        } catch (err) {
            showAlert(avatarAlert, err.message || 'Upload failed.');
        } finally {
            avatarUploadBtn.disabled = false;
        }
    });

    avatarRemoveBtn.addEventListener('click', async () => {
        hideAlert(avatarAlert);
        avatarRemoveBtn.disabled = true;
        try {
            const data = await apiPost('api/account.php', { action: 'remove_avatar' });
            const fn = document.getElementById('first_name').value.trim().charAt(0).toUpperCase();
            const ln = document.getElementById('last_name').value.trim().charAt(0).toUpperCase();
            avatarPreview.textContent = (fn + ln) || 'U';
            showAlert(avatarAlert, data.message || 'Avatar removed.', 'success');
        } catch (err) {
            showAlert(avatarAlert, err.message || 'Failed to remove avatar.');
            avatarRemoveBtn.disabled = false;
        }
    });
</script>
<?php render_app_end(); ?>
