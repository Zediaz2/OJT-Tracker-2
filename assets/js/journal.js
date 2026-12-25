import { apiGet, apiPost, apiPostForm, getBaseUrl } from './api.js';
import { toast, confirmModal } from './ui.js';

const workspace = document.getElementById('journalWorkspace');
const newJournalBtn = document.getElementById('newJournalBtn');
const journalCardsContainer = document.getElementById('journalCardsContainer');
const journalCountBadge = document.getElementById('journalCountBadge');

const weekPicker = document.getElementById('weekPicker');
const weekEndDisplay = document.getElementById('weekEndDisplay');
const workingHoursDisplay = document.getElementById('workingHoursDisplay');
const journalStatus = document.getElementById('journalStatus');
const journalTitle = document.getElementById('journalTitle');
const saveJournalBtn = document.getElementById('saveJournalBtn');
const importNotesBtn = document.getElementById('importNotesBtn');
const saveStatusBadge = document.getElementById('saveStatusBadge');
const printJournalLink = document.getElementById('printJournalLink');
const pageOverflowWarn = document.getElementById('pageOverflowWarn');
const charCountLabel = document.getElementById('charCountLabel');

const rteToolbar = document.getElementById('rteToolbar');
const rteBlockSelect = document.getElementById('rteBlockSelect');
const rteEditor = document.getElementById('rteEditor');

const pName = document.getElementById('pName');
const pSchool = document.getElementById('pSchool');
const pCompany = document.getElementById('pCompany');

const photoDropzone = document.getElementById('photoDropzone');
const photoInput = document.getElementById('photoInput');
const photosGrid = document.getElementById('photosGrid');

const scanForm = document.getElementById('scanForm');
const scanInput = document.getElementById('scanInput');
const uploadScanBtn = document.getElementById('uploadScanBtn');
const removeScanBtn = document.getElementById('removeScanBtn');
const scanPreview = document.getElementById('scanPreview');

const defaultWeek = workspace.getAttribute('data-default-week') || '';
let currentWeekStart = defaultWeek;
let dailyNotesCache = '';
let autosaveTimer = null;

const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function setSaveState(label, cls = 'badge-muted') {
    saveStatusBadge.textContent = label;
    saveStatusBadge.className = `badge ${cls}`;
}

function updateOverflowCheck() {
    const plain = rteEditor.innerText || '';
    const lines = plain.split('\n').length;
    charCountLabel.textContent = `${plain.length} characters • ${lines} lines`;
    const exceeds = plain.length > 2200 || lines > 28;
    pageOverflowWarn.classList.toggle('show', exceeds);
}

function renderPhotos(photos) {
    if (!photos.length) {
        photosGrid.innerHTML = '<span style="color:var(--muted);font-size:0.84rem;grid-column:1/-1;">No photos attached for this week.</span>';
        return;
    }
    photosGrid.innerHTML = photos.map((p) => `
        <div style="border:1px solid var(--border);border-radius:8px;padding:8px;background:var(--bg);display:flex;flex-direction:column;gap:6px;">
            <a href="${esc(p.url)}" target="_blank" rel="noopener">
                <img src="${esc(p.url)}" alt="Journal photo" style="width:100%;height:110px;object-fit:cover;border-radius:6px;display:block;">
            </a>
            <input type="text" value="${esc(p.caption)}" placeholder="Caption..." data-caption-id="${p.id}" style="padding:6px 8px;font-size:0.82rem;">
            <button type="button" class="btn btn-danger btn-sm" data-delete-photo="${p.id}">Remove</button>
        </div>
    `).join('');
}

async function loadJournalCards() {
    const data = await apiGet('api/journal.php?action=list');
    const list = data.journals || [];
    journalCountBadge.textContent = String(list.length);

    if (!list.length) {
        journalCardsContainer.innerHTML = '<p style="color:var(--muted);margin:0;font-size:0.9rem;">No saved weekly journals yet. Start writing in the editor on the left.</p>';
        return;
    }

    const total = list.length;
    journalCardsContainer.innerHTML = list.map((j, idx) => {
        const num = total - idx;
        const heading = j.title ? esc(j.title) : `Week of ${esc(j.week_start)}`;
        const statusCls = j.status === 'signed' ? 'badge-ok' : (j.status === 'final' ? 'badge-warn' : 'badge-muted');
        const isActive = j.week_start === currentWeekStart;
        const photos = j.photos || [];
        const thumbs = photos.length
            ? `<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
                ${photos.slice(0, 4).map((p) => `<img src="${esc(p.url)}" alt="Attachment" style="width:48px;height:36px;object-fit:cover;border-radius:5px;border:1px solid var(--border);">`).join('')}
                ${photos.length > 4 ? `<span class="badge badge-muted">+${photos.length - 4}</span>` : ''}
               </div>`
            : '';

        return `
            <article class="card journal-card" style="margin-bottom:0;padding:14px;${isActive ? 'border-color:var(--accent);' : ''}">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;flex-wrap:wrap;">
                    <div>
                        <div style="font-size:0.72rem;font-weight:700;color:var(--muted);letter-spacing:0.04em;text-transform:uppercase;">JOURNAL #${num}</div>
                        <div style="font-weight:700;font-size:0.98rem;">${heading}</div>
                    </div>
                    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                        <span class="badge badge-muted">${esc(j.working_hours_label)}</span>
                        <span class="badge ${statusCls}">${esc(j.status)}</span>
                    </div>
                </div>

                <div style="font-size:0.8rem;color:var(--muted);margin-top:4px;">${esc(j.week_start)} — ${esc(j.week_end)}</div>

                <div class="journal-card-preview" style="max-height:110px;font-size:0.86rem;margin:8px 0;padding:8px 0;">
                    ${j.accomplishments || '<span style="color:var(--muted);">No accomplishments written yet.</span>'}
                </div>
                ${thumbs}

                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:8px;">
                    <span style="font-size:0.76rem;color:var(--muted);">${photos.length} photo(s)</span>
                    <div style="display:flex;gap:6px;">
                        <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" href="${getBaseUrl()}/pages/journal-print.php?week_start=${encodeURIComponent(j.week_start)}">Export</a>
                        <button type="button" class="btn btn-secondary btn-sm" data-edit-week="${esc(j.week_start)}">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm" data-delete-journal="${j.id}">Delete</button>
                    </div>
                </div>
            </article>
        `;
    }).join('');
}

async function loadWeek(dateStr) {
    setSaveState('Loading...', 'badge-muted');

    const data = await apiGet(`api/journal.php?action=get_week&week_start=${encodeURIComponent(dateStr)}`);
    currentWeekStart = data.week_start;
    weekPicker.value = currentWeekStart;
    weekEndDisplay.value = data.week_end;
    workingHoursDisplay.value = data.dtr?.total_label || '0h 00m';
    printJournalLink.href = `${getBaseUrl()}/pages/journal-print.php?week_start=${encodeURIComponent(currentWeekStart)}`;

    const prof = data.profile || {};
    pName.textContent = `${prof.last_name || ''}, ${prof.first_name || ''} ${prof.middle_initial || ''}`.trim();
    pSchool.textContent = [prof.campus, prof.program, prof.year_level, prof.section].filter(Boolean).join(' • ') || '—';
    pCompany.textContent = [prof.company, prof.department].filter(Boolean).join(' — ') || '—';

    dailyNotesCache = data.dtr?.daily_notes || '';

    const j = data.journal;
    journalTitle.value = j?.title || '';
    rteEditor.innerHTML = j?.accomplishments || '';
    journalStatus.value = j?.status || 'draft';

    if (j?.signed_scan_url) {
        scanPreview.innerHTML = `<a href="${esc(j.signed_scan_url)}" target="_blank" rel="noopener">View uploaded signed scan</a>`;
        removeScanBtn.disabled = false;
    } else {
        scanPreview.textContent = 'No signed scan uploaded.';
        removeScanBtn.disabled = true;
    }

    renderPhotos(data.photos || []);
    updateOverflowCheck();
    setSaveState(j ? 'Saved' : 'New week', j ? 'badge-ok' : 'badge-muted');
}

async function saveJournal(silent = false) {
    setSaveState('Saving...', 'badge-warn');
    try {
        await apiPost('api/journal.php', {
            action: 'save',
            week_start: currentWeekStart,
            title: journalTitle.value.trim(),
            accomplishments: rteEditor.innerHTML,
            status: journalStatus.value,
        });
        setSaveState('Saved', 'badge-ok');
        if (!silent) toast('Journal saved.', 'success');
        await loadJournalCards();
    } catch (err) {
        setSaveState('Error', 'badge-err');
        if (!silent) toast(err.message || 'Save failed.', 'error');
    }
}

function scheduleAutosave() {
    setSaveState('Unsaved', 'badge-warn');
    if (autosaveTimer) window.clearTimeout(autosaveTimer);
    autosaveTimer = window.setTimeout(() => saveJournal(true), 1200);
}

rteToolbar.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-cmd]');
    if (!btn) return;
    const cmd = btn.getAttribute('data-cmd');
    rteEditor.focus();
    document.execCommand(cmd, false, null);
    updateOverflowCheck();
    scheduleAutosave();
});

rteBlockSelect.addEventListener('change', () => {
    rteEditor.focus();
    document.execCommand('formatBlock', false, rteBlockSelect.value);
    scheduleAutosave();
});

rteEditor.addEventListener('input', () => {
    updateOverflowCheck();
    scheduleAutosave();
});

journalTitle.addEventListener('input', scheduleAutosave);
journalStatus.addEventListener('change', () => saveJournal(false));
saveJournalBtn.addEventListener('click', () => saveJournal(false));

weekPicker.addEventListener('change', () => {
    if (weekPicker.value) {
        Promise.all([loadWeek(weekPicker.value), loadJournalCards()]).catch((e) => toast(e.message, 'error'));
    }
});

newJournalBtn.addEventListener('click', () => {
    loadWeek(defaultWeek).then(loadJournalCards).catch((e) => toast(e.message, 'error'));
});

importNotesBtn.addEventListener('click', () => {
    if (!dailyNotesCache) {
        toast('No DTR daily notes found for this week.', 'warn');
        return;
    }
    const linesHtml = dailyNotesCache.split('\n').map((l) => `<p>${esc(l)}</p>`).join('');
    rteEditor.innerHTML = (rteEditor.innerHTML.trim() ? rteEditor.innerHTML : '') + linesHtml;
    updateOverflowCheck();
    scheduleAutosave();
    toast('Daily notes imported.', 'success');
});

journalCardsContainer.addEventListener('click', async (ev) => {
    const editBtn = ev.target.closest('[data-edit-week]');
    if (editBtn) {
        await loadWeek(editBtn.getAttribute('data-edit-week'));
        await loadJournalCards();
        return;
    }

    const delBtn = ev.target.closest('[data-delete-journal]');
    if (delBtn) {
        const id = Number(delBtn.getAttribute('data-delete-journal'));
        const ok = await confirmModal({
            title: 'Delete Weekly Journal',
            message: 'Delete this weekly journal and its attached photos?',
            confirmText: 'Delete',
            danger: true,
        });
        if (!ok) return;
        try {
            await apiPost('api/journal.php', { action: 'delete', id });
            toast('Journal deleted.', 'success');
            await Promise.all([loadWeek(currentWeekStart), loadJournalCards()]);
        } catch (err) {
            toast(err.message || 'Delete failed.', 'error');
        }
    }
});

async function uploadPhotoFiles(fileList) {
    if (!fileList || !fileList.length) return;
    const fd = new FormData();
    fd.append('action', 'upload_photo');
    fd.append('week_start', currentWeekStart);
    Array.from(fileList).forEach((f) => fd.append('photos[]', f));

    try {
        const data = await apiPostForm('api/journal.php', fd);
        toast(data.message || 'Photo(s) uploaded.', 'success');
        await Promise.all([loadWeek(currentWeekStart), loadJournalCards()]);
    } catch (err) {
        toast(err.message || 'Photo upload failed.', 'error');
    }
}

photoDropzone.addEventListener('click', () => photoInput.click());
photoDropzone.addEventListener('keydown', (ev) => {
    if (ev.key === 'Enter' || ev.key === ' ') {
        ev.preventDefault();
        photoInput.click();
    }
});
photoInput.addEventListener('change', () => {
    uploadPhotoFiles(photoInput.files);
    photoInput.value = '';
});
photoDropzone.addEventListener('dragover', (ev) => {
    ev.preventDefault();
    photoDropzone.classList.add('dragover');
});
photoDropzone.addEventListener('dragleave', () => photoDropzone.classList.remove('dragover'));
photoDropzone.addEventListener('drop', (ev) => {
    ev.preventDefault();
    photoDropzone.classList.remove('dragover');
    uploadPhotoFiles(ev.dataTransfer.files);
});

photosGrid.addEventListener('change', async (ev) => {
    const input = ev.target.closest('[data-caption-id]');
    if (!input) return;
    try {
        await apiPost('api/journal.php', {
            action: 'update_photo_caption',
            id: Number(input.getAttribute('data-caption-id')),
            caption: input.value.trim(),
        });
        toast('Caption saved.', 'success');
    } catch (err) {
        toast(err.message || 'Failed to save caption.', 'error');
    }
});

photosGrid.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-delete-photo]');
    if (!btn) return;
    btn.disabled = true;
    try {
        await apiPost('api/journal.php', { action: 'delete_photo', id: Number(btn.getAttribute('data-delete-photo')) });
        toast('Photo removed.', 'success');
        await Promise.all([loadWeek(currentWeekStart), loadJournalCards()]);
    } catch (err) {
        toast(err.message || 'Failed to remove photo.', 'error');
        btn.disabled = false;
    }
});

scanForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    if (!scanInput.files?.length) {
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
        scanPreview.innerHTML = `<a href="${esc(data.signed_scan_url)}" target="_blank" rel="noopener">View uploaded signed scan</a>`;
        removeScanBtn.disabled = false;
        journalStatus.value = 'signed';
        scanInput.value = '';
        toast(data.message || 'Signed scan uploaded.', 'success');
        await loadJournalCards();
    } catch (err) {
        toast(err.message || 'Upload failed.', 'error');
    } finally {
        uploadScanBtn.disabled = false;
    }
});

removeScanBtn.addEventListener('click', async () => {
    const ok = await confirmModal({
        title: 'Remove Signed Scan',
        message: 'Remove the uploaded signed scan for this week?',
        confirmText: 'Remove',
        danger: true,
    });
    if (!ok) return;

    removeScanBtn.disabled = true;
    try {
        const data = await apiPost('api/journal.php', {
            action: 'remove_scan',
            week_start: currentWeekStart,
        });
        scanPreview.textContent = 'No signed scan uploaded.';
        if (data.status) journalStatus.value = data.status;
        toast(data.message || 'Signed scan removed.', 'success');
        await loadJournalCards();
    } catch (err) {
        toast(err.message || 'Failed to remove signed scan.', 'error');
        removeScanBtn.disabled = false;
    }
});

Promise.all([loadWeek(currentWeekStart), loadJournalCards()]).catch((e) => toast(e.message || 'Failed to load journals.', 'error'));
