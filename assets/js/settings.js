import { apiPost, apiPostForm, showAlert, hideAlert } from './api.js';
import { toast, confirmModal } from './ui.js';

const settingsForm = document.getElementById('settingsForm');
const settingsAlert = document.getElementById('settingsAlert');
const saveBtn = document.getElementById('saveSettingsBtn');

const journalTitleInput = document.getElementById('journal_title');
const previewTitleSlot = document.getElementById('previewTitleSlot');
const previewLogoSlot = document.getElementById('previewLogoSlot');

const themeSelect = document.getElementById('theme');
const accentInput = document.getElementById('accent_color');
const accentHexLabel = document.getElementById('accentHexLabel');
const reduceMotionInput = document.getElementById('reduce_motion');

const logoInput = document.getElementById('logoInput');
const logoAlert = document.getElementById('logoAlert');
const logoUploadBtn = document.getElementById('logoUploadBtn');
const logoRemoveBtn = document.getElementById('logoRemoveBtn');
const saveTopBtn = document.getElementById('saveSettingsTopBtn');

// Live preview updates
journalTitleInput?.addEventListener('input', () => {
    const val = journalTitleInput.value.trim() || 'WEEKLY JOURNAL';
    previewTitleSlot.textContent = val;
});

themeSelect?.addEventListener('change', () => {
    document.documentElement.setAttribute('data-theme', themeSelect.value);
});

accentInput?.addEventListener('input', () => {
    accentHexLabel.textContent = accentInput.value.toUpperCase();
    document.documentElement.style.setProperty('--accent', accentInput.value);
});

reduceMotionInput?.addEventListener('change', () => {
    document.documentElement.setAttribute('data-reduce-motion', reduceMotionInput.checked ? '1' : '0');
});

async function uploadSelectedLogo() {
    hideAlert(logoAlert);
    if (!logoInput.files || logoInput.files.length === 0) {
        return false;
    }

    const fd = new FormData();
    fd.append('action', 'upload_logo');
    fd.append('logo', logoInput.files[0]);

    logoUploadBtn.disabled = true;
    try {
        const data = await apiPostForm('api/settings.php', fd);
        previewLogoSlot.innerHTML = `<img src="${data.logo_url}?t=${Date.now()}" alt="Journal logo" style="max-height:60px;max-width:220px;object-fit:contain;">`;
        logoRemoveBtn.disabled = false;
        logoInput.value = '';
        toast(data.message || 'Logo updated.', 'success');
        return true;
    } catch (err) {
        const msg = err.message || 'Logo upload failed.';
        showAlert(logoAlert, msg);
        toast(msg, 'error');
        throw err;
    } finally {
        logoUploadBtn.disabled = false;
    }
}

logoInput?.addEventListener('change', () => {
    hideAlert(logoAlert);
    const file = logoInput.files?.[0];
    if (!file) return;
    const objectUrl = URL.createObjectURL(file);
    previewLogoSlot.innerHTML = `<img src="${objectUrl}" alt="Journal logo preview" style="max-height:60px;max-width:220px;object-fit:contain;">`;
});

settingsForm?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    hideAlert(settingsAlert);

    const fd = new FormData(settingsForm);
    const workDays = fd.getAll('work_days[]');
    if (workDays.length === 0) {
        showAlert(settingsAlert, 'Please select at least one work day.');
        return;
    }

    const payload = {
        action: 'save',
        company: fd.get('company') || '',
        department: fd.get('department') || '',
        supervisor_name: fd.get('supervisor_name') || '',
        supervisor_designation: fd.get('supervisor_designation') || '',
        required_hours: fd.get('required_hours') || '486',
        start_date: fd.get('start_date') || '',
        target_end_date: fd.get('target_end_date') || '',
        term: fd.get('term') || '',
        work_days: workDays,
        campus: fd.get('campus') || '',
        program: fd.get('program') || '',
        year_level: fd.get('year_level') || '',
        section: fd.get('section') || '',
        journal_title: fd.get('journal_title') || 'WEEKLY JOURNAL',
        is_minor: fd.has('is_minor') ? 1 : 0,
        has_training_fee: fd.has('has_training_fee') ? 1 : 0,
        theme: fd.get('theme') || 'dark',
        accent_color: fd.get('accent_color') || '#3B82F6',
        reduce_motion: fd.has('reduce_motion') ? 1 : 0,
    };

    saveBtn.disabled = true;
    if (saveTopBtn) saveTopBtn.disabled = true;
    try {
        if (logoInput.files && logoInput.files.length > 0) {
            await uploadSelectedLogo();
        }
        const data = await apiPost('api/settings.php', payload);
        toast(data.message || 'Settings saved.', 'success');
    } catch (err) {
        showAlert(settingsAlert, err.message || 'Failed to save settings.');
    } finally {
        saveBtn.disabled = false;
        if (saveTopBtn) saveTopBtn.disabled = false;
    }
});

logoUploadBtn?.addEventListener('click', async () => {
    if (!logoInput.files || logoInput.files.length === 0) {
        showAlert(logoAlert, 'Please select a logo image file first.');
        return;
    }
    try {
        await uploadSelectedLogo();
    } catch {
        // Error already displayed by uploadSelectedLogo
    }
});

logoRemoveBtn?.addEventListener('click', async () => {
    hideAlert(logoAlert);
    logoRemoveBtn.disabled = true;
    try {
        const data = await apiPost('api/settings.php', { action: 'remove_logo' });
        previewLogoSlot.innerHTML = '<span style="font-size:0.84rem;color:#64748B;border:1px dashed #94A3B8;padding:10px 14px;border-radius:6px;">No logo uploaded</span>';
        toast(data.message || 'Logo removed.', 'success');
    } catch (err) {
        toast(err.message || 'Failed to remove logo.', 'error');
        logoRemoveBtn.disabled = false;
    }
});

const restoreForm = document.getElementById('restoreForm');
const restoreInput = document.getElementById('restoreInput');
const restoreBtn = document.getElementById('restoreBtn');

restoreForm?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    if (!restoreInput.files || !restoreInput.files.length) {
        toast('Please select a backup .zip file first.', 'warn');
        return;
    }

    const ok = await confirmModal({
        title: 'Confirm Restore',
        message: 'Restoring a backup will replace all current database records. Continue?',
        confirmText: 'Restore Backup',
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
        window.setTimeout(() => window.location.reload(), 900);
    } catch (err) {
        toast(err.message || 'Restore failed.', 'error');
    } finally {
        restoreBtn.disabled = false;
    }
});
