import { apiGet, apiPost, apiPostForm, getBaseUrl } from './api.js';
import { toast } from './ui.js';

const weekPicker = document.getElementById('weekPicker');
const journalStatus = document.getElementById('journalStatus');
const accomplishments = document.getElementById('accomplishments');
const saveJournalBtn = document.getElementById('saveJournalBtn');
const importNotesBtn = document.getElementById('importNotesBtn');
const saveStatusBadge = document.getElementById('saveStatusBadge');
const printJournalLink = document.getElementById('printJournalLink');
const pageOverflowWarn = document.getElementById('pageOverflowWarn');
const charCountLabel = document.getElementById('charCountLabel');

const pName = document.getElementById('pName');
const pSchool = document.getElementById('pSchool');
const pCompany = document.getElementById('pCompany');
const pScheduleHours = document.getElementById('pScheduleHours');

const scanForm = document.getElementById('scanForm');
const scanInput = document.getElementById('scanInput');
const uploadScanBtn = document.getElementById('uploadScanBtn');
const scanPreview = document.getElementById('scanPreview');
const savedWeeksList = document.getElementById('savedWeeksList');

const photoForm = document.getElementById('photoForm');
const photoInput = document.getElementById('photoInput');
const photoCaptionInput = document.getElementById('photoCaptionInput');
const uploadPhotoBtn = document.getElementById('uploadPhotoBtn');
const photosGrid = document.getElementById('photosGrid');

let currentWeekStart = weekPicker.value;
let dailyNotesCache = '';
let autosaveTimer = null;

function updateOverflowCheck() {
    const text = accomplishments.value || '';
    const lines = text.split('\n').length;
    charCountLabel.textContent = `${text.length} characters • ${lines} lines`;
    // Warn when content likely exceeds one A4 page (~2200 chars or >28 lines)
    const exceeds = text.length > 2200 || lines > 28;
    pageOverflowWarn.classList.toggle('show', exceeds);
}

function setSaveState(label, cls = 'badge-muted') {
    saveStatusBadge.textContent = label;
    saveStatusBadge.className = `badge ${cls}`;
}

async function loadWeek(dateStr) {
    setSaveState('Loading...', 'badge-muted');
    const data = await apiGet(`api/journal.php?action=get_week&week_start=${encodeURIComponent(dateStr)}`);
    currentWeekStart = data.week_start;
    weekPicker.value = currentWeekStart;
    printJournalLink.href = `${getBaseUrl()}/pages/journal-print.php?week_start=${encodeURIComponent(currentWeekStart)}`;

    const prof = data.profile || {};
    pName.textContent = `${prof.last_name || ''}, ${prof.first_name || ''} ${prof.middle_initial || ''}`.trim();
    pSchool.textContent = [prof.campus, prof.program, prof.year_level, prof.section].filter(Boolean).join(' • ') || '—';
    pCompany.textContent = [prof.company, prof.department].filter(Boolean).join(' — ') || '—';
    pScheduleHours.textContent = `${data.week_start} to ${data.week_end} (${data.dtr?.total_label || '0h 00m'})`;

    dailyNotesCache = data.dtr?.daily_notes || '';

    const j = data.journal;
    accomplishments.value = j?.accomplishments || '';
    journalStatus.value = j?.status || 'draft';

    if (j?.signed_scan_url) {
        scanPreview.innerHTML = `<a href="${j.signed_scan_url}" target="_blank" rel="noopener">View uploaded signed scan</a>`;
    } else {
        scanPreview.textContent = 'No signed scan uploaded.';
    }

    renderPhotos(data.photos || []);
    updateOverflowCheck();
    setSaveState(j ? 'Saved' : 'New week', j ? 'badge-ok' : 'badge-muted');
}

function renderPhotos(photos) {
    if (!photos.length) {
        photosGrid.innerHTML = '<span style="color:var(--muted);font-size:0.84rem;grid-column:1/-1;">No photos attached for this week.</span>';
        return;
    }
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    photosGrid.innerHTML = photos.map((p) => `
        <div style="border:1px solid var(--border);border-radius:8px;padding:8px;background:var(--bg);display:flex;flex-direction:column;gap:6px;">
            <a href="${esc(p.url)}" target="_blank" rel="noopener">
                <img src="${esc(p.url)}" alt="Journal photo" style="width:100%;height:100px;object-fit:cover;border-radius:6px;display:block;">
            </a>
            <input type="text" value="${esc(p.caption)}" placeholder="Caption..." data-caption-id="${p.id}" style="padding:6px 8px;font-size:0.82rem;">
            <button type="button" class="btn btn-danger btn-sm" data-delete-photo="${p.id}">Remove</button>
        </div>
    `).join('');
}

async function loadSavedWeeks() {
    const data = await apiGet('api/journal.php?action=list');
    const list = data.journals || [];
    if (!list.length) {
        savedWeeksList.textContent = 'No saved journals yet.';
        return;
    }
    savedWeeksList.innerHTML = list.map((j) => `
        <button type="button" class="btn btn-secondary btn-sm" data-week="${j.week_start}" style="justify-content:space-between;width:100%;">
            <span>${j.week_start}</span>
            <span class="badge badge-muted">${j.status} • ${j.working_hours_label}</span>
        </button>
    `).join('');
}

async function saveJournal(silent = false) {
    setSaveState('Saving...', 'badge-warn');
    try {
        await apiPost('api/journal.php', {
            action: 'save',
            week_start: currentWeekStart,
            accomplishments: accomplishments.value,
            status: journalStatus.value,
        });
        setSaveState('Saved', 'badge-ok');
        if (!silent) toast('Journal saved.', 'success');
        await loadSavedWeeks();
    } catch (err) {
        setSaveState('Error', 'badge-err');
        if (!silent) toast(err.message || 'Save failed.', 'error');
    }
}

function scheduleAutosave() {
    setSaveState('Unsaved', 'badge-warn');
    if (autosaveTimer) window.clearTimeout(autosaveTimer);
    autosaveTimer = window.setTimeout(() => {
        saveJournal(true);
    }, 1200);
}

accomplishments.addEventListener('input', () => {
    updateOverflowCheck();
    scheduleAutosave();
});

journalStatus.addEventListener('change', () => saveJournal(false));
saveJournalBtn.addEventListener('click', () => saveJournal(false));

weekPicker.addEventListener('change', () => {
    if (weekPicker.value) {
        loadWeek(weekPicker.value).catch((e) => toast(e.message, 'error'));
    }
});

importNotesBtn.addEventListener('click', () => {
    if (!dailyNotesCache) {
        toast('No DTR daily notes found for this week.', 'warn');
        return;
    }
    const existing = accomplishments.value.trim();
    accomplishments.value = existing ? `${existing}\n\n${dailyNotesCache}` : dailyNotesCache;
    updateOverflowCheck();
    scheduleAutosave();
    toast('Daily notes imported.', 'success');
});

savedWeeksList.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-week]');
    if (!btn) return;
    loadWeek(btn.getAttribute('data-week')).catch((e) => toast(e.message, 'error'));
});

scanForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    if (!scanInput.files || !scanInput.files.length) {
        toast('Please select a file first.', 'warn');
        return;
    }
    const fd = new FormData();
    fd.append('action', 'upload_scan');
    fd.append('week_start', currentWeekStart);
    fd.append('signed_scan', scanInput.files[0]);

    uploadScanBtn.disabled = true;
    try {
        const data = await apiPostForm('api/journal.php', fd);
        scanPreview.innerHTML = `<a href="${data.signed_scan_url}" target="_blank" rel="noopener">View uploaded signed scan</a>`;
        journalStatus.value = 'signed';
        scanInput.value = '';
        toast(data.message || 'Signed scan uploaded.', 'success');
        await loadSavedWeeks();
    } catch (err) {
        toast(err.message || 'Upload failed.', 'error');
    } finally {
        uploadScanBtn.disabled = false;
    }
});

photoForm?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    if (!photoInput.files || !photoInput.files.length) {
        toast('Please select at least one photo.', 'warn');
        return;
    }
    const fd = new FormData();
    fd.append('action', 'upload_photo');
    fd.append('week_start', currentWeekStart);
    fd.append('caption', photoCaptionInput.value.trim());
    Array.from(photoInput.files).forEach((file) => fd.append('photos[]', file));

    uploadPhotoBtn.disabled = true;
    try {
        const data = await apiPostForm('api/journal.php', fd);
        photoInput.value = '';
        photoCaptionInput.value = '';
        toast(data.message || 'Photo(s) uploaded.', 'success');
        await loadWeek(currentWeekStart);
        await loadSavedWeeks();
    } catch (err) {
        toast(err.message || 'Photo upload failed.', 'error');
    } finally {
        uploadPhotoBtn.disabled = false;
    }
});

photosGrid?.addEventListener('change', async (ev) => {
    const input = ev.target.closest('[data-caption-id]');
    if (!input) return;
    const id = Number(input.getAttribute('data-caption-id'));
    try {
        await apiPost('api/journal.php', {
            action: 'update_photo_caption',
            id,
            caption: input.value.trim(),
        });
        toast('Caption saved.', 'success');
    } catch (err) {
        toast(err.message || 'Failed to save caption.', 'error');
    }
});

photosGrid?.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-delete-photo]');
    if (!btn) return;
    const id = Number(btn.getAttribute('data-delete-photo'));
    btn.disabled = true;
    try {
        await apiPost('api/journal.php', { action: 'delete_photo', id });
        toast('Photo removed.', 'success');
        await loadWeek(currentWeekStart);
    } catch (err) {
        toast(err.message || 'Failed to remove photo.', 'error');
        btn.disabled = false;
    }
});

Promise.all([loadWeek(currentWeekStart), loadSavedWeeks()]).catch((e) => toast(e.message, 'error'));
