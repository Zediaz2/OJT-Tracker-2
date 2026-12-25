import { apiGet, apiPost, getBaseUrl, showAlert, hideAlert } from './api.js';
import { toast, confirmModal } from './ui.js';

const todayDot = document.getElementById('todayDot');
const todayStatusBadge = document.getElementById('todayStatusBadge');
const todayDateLabel = document.getElementById('todayDateLabel');
const liveClock = document.getElementById('liveClock');
const todayWorkedTimer = document.getElementById('todayWorkedTimer');
const todayTimeline = document.getElementById('todayTimeline');

const btnTimeIn = document.getElementById('btnTimeIn');
const btnBreakStart = document.getElementById('btnBreakStart');
const btnBreakEnd = document.getElementById('btnBreakEnd');
const btnTimeOut = document.getElementById('btnTimeOut');

const todayNotes = document.getElementById('todayNotes');
const saveNotesBtn = document.getElementById('saveNotesBtn');

const monthFilter = document.getElementById('monthFilter');
const monthTotalLabel = document.getElementById('monthTotalLabel');
const dtrTableBody = document.getElementById('dtrTableBody');
const printDtrBtn = document.getElementById('printDtrBtn');
const exportCsvLink = document.getElementById('exportCsvLink');

const manualModal = document.getElementById('manualModal');
const manualForm = document.getElementById('manualForm');
const manualAlert = document.getElementById('manualAlert');
const openManualBtn = document.getElementById('openManualBtn');
const closeManualBtn = document.getElementById('closeManualBtn');
const cancelManualBtn = document.getElementById('cancelManualBtn');
const addBreakRowBtn = document.getElementById('addBreakRowBtn');
const breaksContainer = document.getElementById('breaksContainer');
const saveManualBtn = document.getElementById('saveManualBtn');

let serverOffsetMs = 0;
let todayRecord = null;
let loadedDays = [];

function formatTimeOnly(dtStr) {
    if (!dtStr) return '—';
    return dtStr.slice(11, 16);
}

function formatMinutes(mins) {
    const m = Math.max(0, Math.floor(mins));
    const h = Math.floor(m / 60);
    const rem = m % 60;
    return `${h}h ${String(rem).padStart(2, '0')}m`;
}

function computeLiveWorkedMinutes(rec) {
    if (!rec || !rec.time_in) return 0;
    if (rec.status === 'timed_out') return rec.rendered_minutes || 0;
    if (rec.status === 'incomplete') return 0;

    const nowMs = Date.now() + serverOffsetMs;
    const inMs = new Date(rec.time_in.replace(' ', 'T') + '+08:00').getTime();
    let breakMs = (rec.break_minutes || 0) * 60000;

    const openBreak = (rec.breaks || []).find((b) => b.break_start && !b.break_end);
    if (openBreak) {
        const bsMs = new Date(openBreak.break_start.replace(' ', 'T') + '+08:00').getTime();
        breakMs += Math.max(0, nowMs - bsMs);
    }

    return Math.max(0, Math.floor((nowMs - inMs - breakMs) / 60000));
}

function updateClockAndTimer() {
    const now = new Date(Date.now() + serverOffsetMs);
    const formatted = now.toLocaleTimeString('en-GB', {
        timeZone: 'Asia/Manila',
        hour12: false,
    });
    liveClock.textContent = formatted;
    if (todayRecord) {
        todayWorkedTimer.textContent = formatMinutes(computeLiveWorkedMinutes(todayRecord));
    }
}

function renderToday(rec) {
    todayRecord = rec;
    todayDateLabel.textContent = rec.work_date || '';

    const statusMap = {
        not_timed_in: { label: 'Not Timed In', cls: 'badge-muted', dot: '' },
        working:      { label: 'Working',      cls: 'badge-ok',    dot: 'is-working' },
        on_break:     { label: 'On Break',     cls: 'badge-warn',  dot: 'is-break' },
        timed_out:    { label: 'Timed Out',    cls: 'badge-muted', dot: '' },
        incomplete:   { label: 'Incomplete',   cls: 'badge-err',   dot: '' },
    };

    const meta = statusMap[rec.status] || statusMap.not_timed_in;
    todayStatusBadge.className = `badge ${meta.cls}`;
    todayStatusBadge.textContent = meta.label;
    todayDot.className = `status-dot ${meta.dot}`;

    btnTimeIn.disabled = rec.status !== 'not_timed_in';
    btnBreakStart.disabled = rec.status !== 'working';
    btnBreakEnd.disabled = rec.status !== 'on_break';
    btnTimeOut.disabled = rec.status !== 'working';

    todayNotes.value = rec.notes || '';
    saveNotesBtn.disabled = rec.status === 'not_timed_in';

    const chips = [];
    if (rec.time_in) chips.push(`<span>In: <strong>${formatTimeOnly(rec.time_in)}</strong></span>`);
    (rec.breaks || []).forEach((b, i) => {
        const end = b.break_end ? formatTimeOnly(b.break_end) : 'ongoing';
        chips.push(`<span>Break ${i + 1}: <strong>${formatTimeOnly(b.break_start)} – ${end}</strong></span>`);
    });
    if (rec.time_out) chips.push(`<span>Out: <strong>${formatTimeOnly(rec.time_out)}</strong></span>`);
    todayTimeline.innerHTML = chips.length ? chips.join('') : '<span>No punches recorded today yet.</span>';

    updateClockAndTimer();
}

function renderTable(days, totalLabel) {
    loadedDays = days;
    monthTotalLabel.textContent = totalLabel || '0h 00m';

    if (!days.length) {
        dtrTableBody.innerHTML = '<tr><td colspan="8" style="color:var(--muted);text-align:center;">No DTR records for this month.</td></tr>';
        return;
    }

    const statusBadge = (d) => {
        if (d.status === 'incomplete') return '<span class="badge badge-err">Incomplete</span>';
        if (d.status === 'working') return '<span class="badge badge-ok">Working</span>';
        if (d.status === 'on_break') return '<span class="badge badge-warn">On Break</span>';
        if (d.is_manual) return '<span class="badge badge-warn">Edited</span>';
        return '<span class="badge badge-ok">Complete</span>';
    };

    dtrTableBody.innerHTML = days.map((d) => {
        const breaksText = (d.breaks || []).map((b) => `${formatTimeOnly(b.break_start)}–${b.break_end ? formatTimeOnly(b.break_end) : '...'}`).join(', ') || '—';
        const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        return `
            <tr>
                <td><strong>${esc(d.work_date)}</strong></td>
                <td>${esc(formatTimeOnly(d.time_in))}</td>
                <td>${esc(breaksText)}</td>
                <td>${esc(formatTimeOnly(d.time_out))}</td>
                <td><strong>${esc(d.rendered_label)}</strong></td>
                <td>${statusBadge(d)}</td>
                <td style="max-width:220px;">${esc(d.notes || '—')}</td>
                <td class="no-print" style="white-space:nowrap;">
                    <button type="button" class="btn btn-secondary btn-sm" data-edit-id="${d.id}">Edit</button>
                    <button type="button" class="btn btn-danger btn-sm" data-delete-id="${d.id}">Delete</button>
                </td>
            </tr>
        `;
    }).join('');
}

async function loadState() {
    const data = await apiGet('api/dtr.php?action=state');
    if (data.now) {
        serverOffsetMs = new Date(data.now).getTime() - Date.now();
    }
    renderToday(data.today_record);
}

async function loadHistory() {
    const month = monthFilter.value;
    exportCsvLink.href = `${getBaseUrl()}/api/dtr.php?action=export_csv&month=${encodeURIComponent(month)}`;
    const data = await apiGet(`api/dtr.php?action=list&month=${encodeURIComponent(month)}`);
    renderTable(data.days || [], data.total_label || '0h 00m');
}

async function refreshAll() {
    await Promise.all([loadState(), loadHistory()]);
}

async function performPunch(action, btn) {
    btn.disabled = true;
    try {
        const data = await apiPost('api/dtr.php', { action });
        toast(data.message || 'Updated.', 'success');
        await refreshAll();
    } catch (err) {
        toast(err.message || 'Action failed.', 'error');
        await loadState();
    }
}

btnTimeIn.addEventListener('click', () => performPunch('time_in', btnTimeIn));
btnBreakStart.addEventListener('click', () => performPunch('break_start', btnBreakStart));
btnBreakEnd.addEventListener('click', () => performPunch('break_end', btnBreakEnd));
btnTimeOut.addEventListener('click', async () => {
    const ok = await confirmModal({
        title: 'Confirm Time Out',
        message: 'Are you sure you want to time out for today?',
        confirmText: 'Time Out',
        danger: true,
    });
    if (ok) {
        await performPunch('time_out', btnTimeOut);
    }
});

saveNotesBtn.addEventListener('click', async () => {
    if (!todayRecord || !todayRecord.work_date) return;
    saveNotesBtn.disabled = true;
    try {
        await apiPost('api/dtr.php', {
            action: 'update_notes',
            work_date: todayRecord.work_date,
            notes: todayNotes.value,
        });
        toast('Notes saved.', 'success');
        await loadHistory();
    } catch (err) {
        toast(err.message || 'Failed to save notes.', 'error');
    } finally {
        saveNotesBtn.disabled = false;
    }
});

monthFilter.addEventListener('change', () => loadHistory().catch((e) => toast(e.message, 'error')));
printDtrBtn.addEventListener('click', () => window.print());

function addBreakRow(start = '', end = '') {
    const row = document.createElement('div');
    row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:center;';
    row.innerHTML = `
        <input type="time" class="brk-start" value="${start}" aria-label="Break start">
        <input type="time" class="brk-end" value="${end}" aria-label="Break end">
        <button type="button" class="btn btn-danger btn-sm">×</button>
    `;
    row.querySelector('button').addEventListener('click', () => row.remove());
    breaksContainer.appendChild(row);
}

function openManualModal(day = null) {
    hideAlert(manualAlert);
    breaksContainer.innerHTML = '';
    if (day) {
        document.getElementById('m_work_date').value = day.work_date || '';
        document.getElementById('m_time_in').value = day.time_in ? day.time_in.slice(11, 16) : '';
        document.getElementById('m_time_out').value = day.time_out ? day.time_out.slice(11, 16) : '';
        document.getElementById('m_edit_reason').value = day.edit_reason || '';
        document.getElementById('m_notes').value = day.notes || '';
        (day.breaks || []).forEach((b) => {
            addBreakRow(b.break_start ? b.break_start.slice(11, 16) : '', b.break_end ? b.break_end.slice(11, 16) : '');
        });
    } else {
        manualForm.reset();
        document.getElementById('m_work_date').value = todayRecord?.work_date || '';
    }
    manualModal.classList.add('open');
}

function closeManualModal() {
    manualModal.classList.remove('open');
}

openManualBtn.addEventListener('click', () => openManualModal(null));
closeManualBtn.addEventListener('click', closeManualModal);
cancelManualBtn.addEventListener('click', closeManualModal);
addBreakRowBtn.addEventListener('click', () => addBreakRow());

dtrTableBody.addEventListener('click', async (ev) => {
    const editBtn = ev.target.closest('[data-edit-id]');
    if (editBtn) {
        const id = Number(editBtn.getAttribute('data-edit-id'));
        const day = loadedDays.find((d) => d.id === id);
        if (day) openManualModal(day);
        return;
    }

    const delBtn = ev.target.closest('[data-delete-id]');
    if (delBtn) {
        const id = Number(delBtn.getAttribute('data-delete-id'));
        const ok = await confirmModal({
            title: 'Delete DTR Record',
            message: 'Delete this DTR record permanently?',
            confirmText: 'Delete',
            danger: true,
        });
        if (!ok) return;
        try {
            await apiPost('api/dtr.php', { action: 'delete_day', id });
            toast('Record deleted.', 'success');
            await refreshAll();
        } catch (err) {
            toast(err.message || 'Delete failed.', 'error');
        }
    }
});

manualForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    hideAlert(manualAlert);

    const breaks = Array.from(breaksContainer.children).map((row) => ({
        break_start: row.querySelector('.brk-start').value,
        break_end: row.querySelector('.brk-end').value,
    }));

    const payload = {
        action: 'save_manual',
        work_date: document.getElementById('m_work_date').value,
        time_in: document.getElementById('m_time_in').value,
        time_out: document.getElementById('m_time_out').value,
        edit_reason: document.getElementById('m_edit_reason').value.trim(),
        notes: document.getElementById('m_notes').value,
        breaks,
    };

    if (!payload.edit_reason) {
        showAlert(manualAlert, 'Edit reason is required.');
        return;
    }

    saveManualBtn.disabled = true;
    try {
        const data = await apiPost('api/dtr.php', payload);
        toast(data.message || 'Saved.', 'success');
        closeManualModal();
        await refreshAll();
    } catch (err) {
        showAlert(manualAlert, err.message || 'Failed to save record.');
    } finally {
        saveManualBtn.disabled = false;
    }
});

refreshAll().catch((err) => toast(err.message || 'Failed to load DTR.', 'error'));
window.setInterval(updateClockAndTimer, 1000);
