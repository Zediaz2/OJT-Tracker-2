import { apiGet, apiPost, apiPostForm, getBaseUrl, showAlert, hideAlert } from './api.js';
import { toast, confirmModal } from './ui.js';

const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function createBackdrop(id, title, bodyHtml, large = true) {
    let backdrop = document.getElementById(id);
    if (backdrop) backdrop.remove();

    backdrop = document.createElement('div');
    backdrop.id = id;
    backdrop.className = 'modal-backdrop open';
    backdrop.setAttribute('role', 'dialog');
    backdrop.setAttribute('aria-modal', 'true');

    backdrop.innerHTML = `
        <div class="modal-dialog ${large ? 'modal-lg' : ''}">
            <div class="modal-header">
                <h3>${esc(title)}</h3>
                <button type="button" class="btn btn-secondary btn-sm" data-close-modal aria-label="Close modal">×</button>
            </div>
            <div>${bodyHtml}</div>
        </div>
    `;

    const close = () => {
        document.removeEventListener('keydown', onKey);
        backdrop.remove();
    };
    const onKey = (ev) => {
        if (ev.key === 'Escape') close();
    };

    backdrop.querySelector('[data-close-modal]').addEventListener('click', close);
    backdrop.addEventListener('click', (ev) => {
        if (ev.target === backdrop) close();
    });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(backdrop);

    return { backdrop, close };
}

export async function openSettingsModal() {
    const { backdrop } = createBackdrop('settingsModal', 'Settings', '<p style="color:var(--muted);">Loading settings...</p>');

    let s;
    try {
        const res = await apiGet('api/settings.php');
        s = res.settings || {};
    } catch (err) {
        backdrop.querySelector('.modal-dialog > div:last-child').innerHTML = `<p style="color:var(--danger);">${esc(err.message)}</p>`;
        return;
    }

    const workDays = String(s.work_days || '1,2,3,4,5').split(',').map((d) => d.trim());
    const days = [['1', 'Mon'], ['2', 'Tue'], ['3', 'Wed'], ['4', 'Thu'], ['5', 'Fri'], ['6', 'Sat'], ['7', 'Sun']];
    const logoSlotHtml = s.logo_url
        ? `<img src="${esc(s.logo_url)}" alt="Journal logo" style="max-height:56px;max-width:200px;object-fit:contain;">`
        : `<span style="font-size:0.84rem;color:#64748B;border:1px dashed #94A3B8;padding:8px 12px;border-radius:6px;">No logo uploaded</span>`;

    const body = backdrop.querySelector('.modal-dialog > div:last-child');
    body.innerHTML = `
        <div id="mSettingsAlert" class="alert" role="alert"></div>
        <form id="mSettingsForm" novalidate>
            <div class="grid-2">
                <div class="field"><label for="ms_company">Host Company</label><input type="text" id="ms_company" value="${esc(s.company)}"></div>
                <div class="field"><label for="ms_department">Department</label><input type="text" id="ms_department" value="${esc(s.department)}"></div>
            </div>
            <div class="grid-2">
                <div class="field"><label for="ms_supervisor">OJT Supervisor</label><input type="text" id="ms_supervisor" value="${esc(s.supervisor_name)}"></div>
                <div class="field"><label for="ms_designation">Supervisor Designation</label><input type="text" id="ms_designation" value="${esc(s.supervisor_designation)}"></div>
            </div>
            <div class="grid-3">
                <div class="field"><label for="ms_hours">Required Hours</label><input type="number" id="ms_hours" min="1" max="5000" step="0.5" value="${esc(s.required_hours || 486)}"></div>
                <div class="field"><label for="ms_start">Start Date</label><input type="date" id="ms_start" value="${esc(s.start_date)}"></div>
                <div class="field"><label for="ms_end">Target End Date</label><input type="date" id="ms_end" value="${esc(s.target_end_date)}"></div>
            </div>
            <div class="grid-2">
                <div class="field"><label for="ms_term">Term / Semester</label><input type="text" id="ms_term" value="${esc(s.term)}"></div>
                <div class="field">
                    <label>Work Days</label>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;padding-top:6px;">
                        ${days.map(([n, lbl]) => `<label style="display:inline-flex;align-items:center;gap:4px;color:var(--text);cursor:pointer;"><input type="checkbox" name="ms_work_days" value="${n}" ${workDays.includes(n) ? 'checked' : ''}><span>${lbl}</span></label>`).join('')}
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <div class="field"><label for="ms_campus">STI Campus</label><input type="text" id="ms_campus" value="${esc(s.campus)}"></div>
                <div class="field"><label for="ms_program">Program</label><input type="text" id="ms_program" value="${esc(s.program)}"></div>
            </div>
            <div class="grid-3">
                <div class="field"><label for="ms_year">Year Level</label><input type="text" id="ms_year" value="${esc(s.year_level)}"></div>
                <div class="field"><label for="ms_section">Section</label><input type="text" id="ms_section" value="${esc(s.section)}"></div>
                <div class="field"><label for="ms_jtitle">Journal Title</label><input type="text" id="ms_jtitle" value="${esc(s.journal_title || 'WEEKLY JOURNAL')}"></div>
            </div>

            <div class="field">
                <label>Live Journal Header Preview &amp; Logo (min. 200×80 px)</label>
                <div style="background:#fff;color:#111827;border:1px solid #CBD5E1;border-radius:8px;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px;">
                    <div id="msLogoSlot">${logoSlotHtml}</div>
                    <div id="msTitleSlot" style="font-weight:700;font-size:1.05rem;text-transform:uppercase;">${esc(s.journal_title || 'WEEKLY JOURNAL')}</div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <input type="file" id="msLogoInput" accept="image/jpeg,image/png,image/webp,image/gif" style="max-width:250px;">
                    <button type="button" class="btn btn-secondary btn-sm" id="msLogoUploadBtn">Upload Logo</button>
                    <button type="button" class="btn btn-danger btn-sm" id="msLogoRemoveBtn" ${s.logo_url ? '' : 'disabled'}>Remove</button>
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:18px;margin-bottom:14px;">
                <label style="display:inline-flex;align-items:center;gap:6px;color:var(--text);cursor:pointer;"><input type="checkbox" id="ms_minor" ${s.is_minor ? 'checked' : ''}><span>Minor (Parent Consent)</span></label>
                <label style="display:inline-flex;align-items:center;gap:6px;color:var(--text);cursor:pointer;"><input type="checkbox" id="ms_fee" ${s.has_training_fee ? 'checked' : ''}><span>Has Training Fee</span></label>
                <label style="display:inline-flex;align-items:center;gap:6px;color:var(--text);cursor:pointer;"><input type="checkbox" id="ms_motion" ${s.reduce_motion ? 'checked' : ''}><span>Reduce Motion</span></label>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="ms_theme">Theme</label>
                    <select id="ms_theme">
                        <option value="dark" ${s.theme !== 'light' ? 'selected' : ''}>Dark Navy</option>
                        <option value="light" ${s.theme === 'light' ? 'selected' : ''}>Light</option>
                    </select>
                </div>
                <div class="field">
                    <label for="ms_accent">Accent Color</label>
                    <input type="color" id="ms_accent" value="${esc(s.accent_color || '#3B82F6')}" style="width:64px;height:40px;padding:4px;">
                </div>
            </div>

            <div style="border-top:1px solid var(--border);padding-top:12px;margin-top:6px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <a class="btn btn-secondary btn-sm" href="${getBaseUrl()}/api/backup.php?action=download">Backup (.zip)</a>
                    <input type="file" id="msRestoreInput" accept=".zip,application/zip" style="max-width:190px;padding:6px;">
                    <button type="button" class="btn btn-danger btn-sm" id="msRestoreBtn">Restore</button>
                </div>
                <button type="submit" class="btn btn-primary" id="msSaveBtn">Save Settings</button>
            </div>
        </form>
    `;

    const alertEl = body.querySelector('#mSettingsAlert');
    const logoInput = body.querySelector('#msLogoInput');
    const logoSlot = body.querySelector('#msLogoSlot');
    const logoUploadBtn = body.querySelector('#msLogoUploadBtn');
    const logoRemoveBtn = body.querySelector('#msLogoRemoveBtn');
    const jTitleInput = body.querySelector('#ms_jtitle');
    const titleSlot = body.querySelector('#msTitleSlot');
    const themeSelect = body.querySelector('#ms_theme');
    const accentInput = body.querySelector('#ms_accent');
    const motionInput = body.querySelector('#ms_motion');

    jTitleInput.addEventListener('input', () => { titleSlot.textContent = jTitleInput.value.trim() || 'WEEKLY JOURNAL'; });
    themeSelect.addEventListener('change', () => document.documentElement.setAttribute('data-theme', themeSelect.value));
    accentInput.addEventListener('input', () => document.documentElement.style.setProperty('--accent', accentInput.value));
    motionInput.addEventListener('change', () => document.documentElement.setAttribute('data-reduce-motion', motionInput.checked ? '1' : '0'));

    logoInput.addEventListener('change', () => {
        const f = logoInput.files?.[0];
        if (f) logoSlot.innerHTML = `<img src="${URL.createObjectURL(f)}" alt="Logo preview" style="max-height:56px;max-width:200px;object-fit:contain;">`;
    });

    const uploadLogo = async () => {
        if (!logoInput.files?.length) return false;
        const fd = new FormData();
        fd.append('action', 'upload_logo');
        fd.append('logo', logoInput.files[0]);
        logoUploadBtn.disabled = true;
        try {
            const data = await apiPostForm('api/settings.php', fd);
            logoSlot.innerHTML = `<img src="${data.logo_url}?t=${Date.now()}" alt="Journal logo" style="max-height:56px;max-width:200px;object-fit:contain;">`;
            logoRemoveBtn.disabled = false;
            logoInput.value = '';
            toast(data.message || 'Logo updated.', 'success');
            return true;
        } finally {
            logoUploadBtn.disabled = false;
        }
    };

    logoUploadBtn.addEventListener('click', async () => {
        hideAlert(alertEl);
        if (!logoInput.files?.length) {
            showAlert(alertEl, 'Select a logo image first.');
            return;
        }
        try {
            await uploadLogo();
        } catch (err) {
            showAlert(alertEl, err.message || 'Logo upload failed.');
        }
    });

    logoRemoveBtn.addEventListener('click', async () => {
        logoRemoveBtn.disabled = true;
        try {
            await apiPost('api/settings.php', { action: 'remove_logo' });
            logoSlot.innerHTML = '<span style="font-size:0.84rem;color:#64748B;border:1px dashed #94A3B8;padding:8px 12px;border-radius:6px;">No logo uploaded</span>';
            toast('Logo removed.', 'success');
        } catch (err) {
            toast(err.message || 'Failed to remove logo.', 'error');
            logoRemoveBtn.disabled = false;
        }
    });

    body.querySelector('#mSettingsForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(alertEl);
        const workDaysChecked = Array.from(body.querySelectorAll('input[name="ms_work_days"]:checked')).map((el) => el.value);
        if (!workDaysChecked.length) {
            showAlert(alertEl, 'Select at least one work day.');
            return;
        }

        const saveBtn = body.querySelector('#msSaveBtn');
        saveBtn.disabled = true;
        try {
            if (logoInput.files?.length) await uploadLogo();
            await apiPost('api/settings.php', {
                action: 'save',
                company: body.querySelector('#ms_company').value,
                department: body.querySelector('#ms_department').value,
                supervisor_name: body.querySelector('#ms_supervisor').value,
                supervisor_designation: body.querySelector('#ms_designation').value,
                required_hours: body.querySelector('#ms_hours').value,
                start_date: body.querySelector('#ms_start').value,
                target_end_date: body.querySelector('#ms_end').value,
                term: body.querySelector('#ms_term').value,
                work_days: workDaysChecked,
                campus: body.querySelector('#ms_campus').value,
                program: body.querySelector('#ms_program').value,
                year_level: body.querySelector('#ms_year').value,
                section: body.querySelector('#ms_section').value,
                journal_title: jTitleInput.value || 'WEEKLY JOURNAL',
                is_minor: body.querySelector('#ms_minor').checked ? 1 : 0,
                has_training_fee: body.querySelector('#ms_fee').checked ? 1 : 0,
                theme: themeSelect.value,
                accent_color: accentInput.value,
                reduce_motion: motionInput.checked ? 1 : 0,
            });
            toast('Settings saved.', 'success');
        } catch (err) {
            showAlert(alertEl, err.message || 'Failed to save settings.');
        } finally {
            saveBtn.disabled = false;
        }
    });

    const restoreBtn = body.querySelector('#msRestoreBtn');
    const restoreInput = body.querySelector('#msRestoreInput');
    restoreBtn.addEventListener('click', async () => {
        if (!restoreInput.files?.length) {
            toast('Select a backup .zip file first.', 'warn');
            return;
        }
        const ok = await confirmModal({
            title: 'Confirm Restore',
            message: 'Restoring a backup replaces all current database records. Continue?',
            confirmText: 'Restore',
            danger: true,
        });
        if (!ok) return;

        const fd = new FormData();
        fd.append('action', 'restore');
        fd.append('backup_zip', restoreInput.files[0]);
        restoreBtn.disabled = true;
        try {
            const data = await apiPostForm('api/backup.php', fd);
            toast(data.message || 'Backup restored.', 'success');
            window.setTimeout(() => window.location.reload(), 800);
        } catch (err) {
            toast(err.message || 'Restore failed.', 'error');
            restoreBtn.disabled = false;
        }
    });
}

export async function openAccountModal() {
    const { backdrop } = createBackdrop('accountModal', 'Account', '<p style="color:var(--muted);">Loading account...</p>');

    let u;
    try {
        const res = await apiGet('api/account.php');
        u = res.user || {};
    } catch (err) {
        backdrop.querySelector('.modal-dialog > div:last-child').innerHTML = `<p style="color:var(--danger);">${esc(err.message)}</p>`;
        return;
    }

    const initials = ((u.first_name || 'U')[0] + (u.last_name || '')[0]).toUpperCase();
    const avatarUrl = u.avatar_path ? `${getBaseUrl()}/${u.avatar_path}` : '';
    const avatarHtml = avatarUrl
        ? `<img src="${esc(avatarUrl)}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">`
        : esc(initials);

    const body = backdrop.querySelector('.modal-dialog > div:last-child');
    body.innerHTML = `
        <div id="mAccountAlert" class="alert" role="alert"></div>

        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border);">
            <div id="maAvatarPreview" style="width:64px;height:64px;border-radius:50%;border:1px solid var(--border);background:var(--bg);display:grid;place-items:center;overflow:hidden;font-weight:700;">${avatarHtml}</div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="file" id="maAvatarInput" accept="image/jpeg,image/png,image/webp,image/gif" style="max-width:240px;">
                <button type="button" class="btn btn-secondary btn-sm" id="maAvatarUploadBtn">Upload (max 15 MB)</button>
                <button type="button" class="btn btn-danger btn-sm" id="maAvatarRemoveBtn" ${avatarUrl ? '' : 'disabled'}>Remove</button>
            </div>
        </div>

        <form id="maProfileForm" novalidate style="margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border);">
            <div class="grid-2">
                <div class="field"><label for="ma_fn">First Name</label><input type="text" id="ma_fn" required value="${esc(u.first_name)}"></div>
                <div class="field"><label for="ma_ln">Last Name</label><input type="text" id="ma_ln" required value="${esc(u.last_name)}"></div>
            </div>
            <div class="grid-2">
                <div class="field"><label for="ma_mi">Middle Initial</label><input type="text" id="ma_mi" maxlength="10" value="${esc(u.middle_initial)}"></div>
                <div class="field"><label for="ma_email">Email</label><input type="email" id="ma_email" required value="${esc(u.email)}"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" id="maProfileBtn">Save Profile</button>
        </form>

        <form id="maPasswordForm" novalidate>
            <div class="grid-3">
                <div class="field"><label for="ma_cur">Current Password</label><input type="password" id="ma_cur" required></div>
                <div class="field"><label for="ma_new">New Password</label><input type="password" id="ma_new" required minlength="8"></div>
                <div class="field"><label for="ma_conf">Confirm Password</label><input type="password" id="ma_conf" required minlength="8"></div>
            </div>
            <button type="submit" class="btn btn-secondary btn-sm" id="maPasswordBtn">Update Password</button>
        </form>
    `;

    const alertEl = body.querySelector('#mAccountAlert');
    const avatarInput = body.querySelector('#maAvatarInput');
    const avatarPreview = body.querySelector('#maAvatarPreview');
    const avatarUploadBtn = body.querySelector('#maAvatarUploadBtn');
    const avatarRemoveBtn = body.querySelector('#maAvatarRemoveBtn');

    avatarUploadBtn.addEventListener('click', async () => {
        hideAlert(alertEl);
        if (!avatarInput.files?.length) {
            showAlert(alertEl, 'Select an image file first.');
            return;
        }
        const fd = new FormData();
        fd.append('action', 'upload_avatar');
        fd.append('avatar', avatarInput.files[0]);
        avatarUploadBtn.disabled = true;
        try {
            const data = await apiPostForm('api/account.php', fd);
            avatarPreview.innerHTML = `<img src="${data.avatar_url}?t=${Date.now()}" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">`;
            avatarRemoveBtn.disabled = false;
            avatarInput.value = '';
            toast(data.message || 'Avatar updated.', 'success');
        } catch (err) {
            showAlert(alertEl, err.message || 'Avatar upload failed.');
        } finally {
            avatarUploadBtn.disabled = false;
        }
    });

    avatarRemoveBtn.addEventListener('click', async () => {
        hideAlert(alertEl);
        avatarRemoveBtn.disabled = true;
        try {
            await apiPost('api/account.php', { action: 'remove_avatar' });
            avatarPreview.textContent = initials;
            toast('Avatar removed.', 'success');
        } catch (err) {
            showAlert(alertEl, err.message || 'Failed to remove avatar.');
            avatarRemoveBtn.disabled = false;
        }
    });

    body.querySelector('#maProfileForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(alertEl);
        const btn = body.querySelector('#maProfileBtn');
        btn.disabled = true;
        try {
            await apiPost('api/account.php', {
                action: 'update_profile',
                first_name: body.querySelector('#ma_fn').value.trim(),
                last_name: body.querySelector('#ma_ln').value.trim(),
                middle_initial: body.querySelector('#ma_mi').value.trim(),
                email: body.querySelector('#ma_email').value.trim(),
            });
            toast('Profile updated.', 'success');
        } catch (err) {
            showAlert(alertEl, err.message || 'Profile update failed.');
        } finally {
            btn.disabled = false;
        }
    });

    body.querySelector('#maPasswordForm').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        hideAlert(alertEl);
        const btn = body.querySelector('#maPasswordBtn');
        btn.disabled = true;
        try {
            await apiPost('api/account.php', {
                action: 'change_password',
                current_password: body.querySelector('#ma_cur').value,
                new_password: body.querySelector('#ma_new').value,
                confirm_password: body.querySelector('#ma_conf').value,
            });
            body.querySelector('#maPasswordForm').reset();
            toast('Password updated.', 'success');
        } catch (err) {
            showAlert(alertEl, err.message || 'Password update failed.');
        } finally {
            btn.disabled = false;
        }
    });
}
