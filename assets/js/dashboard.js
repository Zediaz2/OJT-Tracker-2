import { apiGet, apiPost } from './api.js';
import { toast, confirmModal } from './ui.js';

const CIRCUMFERENCE = 2 * Math.PI * 54;
const progressRingCircle = document.getElementById('progressRingCircle');
const progressRingPct = document.getElementById('progressRingPct');
const hRendered = document.getElementById('hRendered');
const hRequired = document.getElementById('hRequired');
const hRemaining = document.getElementById('hRemaining');
const incompleteWarn = document.getElementById('incompleteWarn');

const dashDot = document.getElementById('dashDot');
const dashStatusBadge = document.getElementById('dashStatusBadge');
const dashTodayTimer = document.getElementById('dashTodayTimer');
const dBtnTimeIn = document.getElementById('dBtnTimeIn');
const dBtnBreakStart = document.getElementById('dBtnBreakStart');
const dBtnBreakEnd = document.getElementById('dBtnBreakEnd');
const dBtnTimeOut = document.getElementById('dBtnTimeOut');

const statDays = document.getElementById('statDays');
const statAvg = document.getElementById('statAvg');
const statEstEnd = document.getElementById('statEstEnd');
const statNextAppraisal = document.getElementById('statNextAppraisal');

const weeklyBarChart = document.getElementById('weeklyBarChart');
const jCurrentStatus = document.getElementById('jCurrentStatus');
const jMissingWeeks = document.getElementById('jMissingWeeks');
const dPercentLabel = document.getElementById('dPercentLabel');
const dPendingList = document.getElementById('dPendingList');
const recentDtrBody = document.getElementById('recentDtrBody');

let serverOffsetMs = 0;
let todayRecord = null;

function formatMinutes(mins) {
    const m = Math.max(0, Math.floor(mins));
    return `${Math.floor(m / 60)}h ${String(m % 60).padStart(2, '0')}m`;
}

function updateLiveTimer() {
    if (!todayRecord || !todayRecord.time_in) {
        dashTodayTimer.textContent = '0h 00m';
        return;
    }
    if (todayRecord.status === 'timed_out') {
        dashTodayTimer.textContent = todayRecord.rendered_label || '0h 00m';
        return;
    }
    const nowMs = Date.now() + serverOffsetMs;
    const inMs = new Date(todayRecord.time_in.replace(' ', 'T') + '+08:00').getTime();
    let breakMs = (todayRecord.break_minutes || 0) * 60000;
    const openBreak = (todayRecord.breaks || []).find((b) => b.break_start && !b.break_end);
    if (openBreak) {
        breakMs += Math.max(0, nowMs - new Date(openBreak.break_start.replace(' ', 'T') + '+08:00').getTime());
    }
    dashTodayTimer.textContent = formatMinutes((nowMs - inMs - breakMs) / 60000);
}

function renderChart(weeks) {
    const maxHours = Math.max(40, ...weeks.map((w) => w.hours));
    weeklyBarChart.innerHTML = weeks.map((w) => {
        const hPct = Math.round((w.hours / maxHours) * 100);
        return `
            <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end;">
                <span style="font-size:0.76rem;color:var(--muted);">${w.hours}h</span>
                <div style="width:100%;max-width:42px;height:${Math.max(4, hPct)}%;background:var(--gradient);border-radius:6px 6px 2px 2px;transition:height 350ms var(--ease-out);"></div>
                <span style="font-size:0.75rem;color:var(--muted);">${w.label}</span>
            </div>
        `;
    }).join('');
}

async function loadDashboard() {
    const data = await apiGet('api/dashboard.php');
    if (data.now) serverOffsetMs = new Date(data.now).getTime() - Date.now();

    const hrs = data.hours || {};
    const pct = hrs.progress_percent || 0;
    progressRingCircle.style.strokeDashoffset = String(CIRCUMFERENCE * (1 - pct / 100));
    progressRingPct.textContent = `${pct}%`;
    hRendered.textContent = hrs.rendered_label || '0h 00m';
    hRequired.textContent = hrs.required_label || '486h 00m';
    hRemaining.textContent = hrs.remaining_label || '486h 00m';

    if (hrs.incomplete_days > 0) {
        incompleteWarn.style.display = 'block';
        incompleteWarn.textContent = `${hrs.incomplete_days} incomplete DTR day(s) excluded from totals.`;
    } else {
        incompleteWarn.style.display = 'none';
    }

    todayRecord = data.today_record;
    const statusMap = {
        not_timed_in: { label: 'Not Timed In', cls: 'badge-muted', dot: '' },
        working:      { label: 'Working',      cls: 'badge-ok',    dot: 'is-working' },
        on_break:     { label: 'On Break',     cls: 'badge-warn',  dot: 'is-break' },
        timed_out:    { label: 'Timed Out',    cls: 'badge-muted', dot: '' },
    };
    const meta = statusMap[todayRecord.status] || statusMap.not_timed_in;
    dashStatusBadge.className = `badge ${meta.cls}`;
    dashStatusBadge.textContent = meta.label;
    dashDot.className = `status-dot ${meta.dot}`;

    dBtnTimeIn.disabled = todayRecord.status !== 'not_timed_in';
    dBtnBreakStart.disabled = todayRecord.status !== 'working';
    dBtnBreakEnd.disabled = todayRecord.status !== 'on_break';
    dBtnTimeOut.disabled = todayRecord.status !== 'working';
    updateLiveTimer();

    statDays.textContent = String(hrs.completed_days || 0);
    statAvg.textContent = `${hrs.avg_hours_per_day || 0} hrs`;
    statEstEnd.textContent = hrs.estimated_end || 'Need more data';
    statNextAppraisal.textContent = data.next_milestone
        ? `Q${data.next_milestone.quarter} (${data.next_milestone.target_hours}h)`
        : 'All reached';

    renderChart(data.weekly_chart || []);

    const j = data.journals || {};
    jCurrentStatus.textContent = j.current_week_status || 'missing';
    jMissingWeeks.textContent = (j.missing_weeks || []).length
        ? `Missing weeks: ${j.missing_weeks.join(', ')}`
        : 'No missing weekly journals.';

    const docs = data.documents || {};
    dPercentLabel.textContent = `${docs.percent || 0}% (${docs.completed_count || 0}/${docs.applicable_count || 0})`;
    const pending = docs.next_pending || [];
    dPendingList.innerHTML = pending.length
        ? pending.map((p) => `<li>${p.name}</li>`).join('')
        : '<li>All applicable documents completed!</li>';

    const recent = data.recent_dtr || [];
    recentDtrBody.innerHTML = recent.length
        ? recent.map((r) => `
            <tr>
                <td><strong>${r.work_date}</strong></td>
                <td>${r.time_in ? r.time_in.slice(11, 16) : '—'}</td>
                <td>${r.time_out ? r.time_out.slice(11, 16) : '—'}</td>
                <td><strong>${r.rendered_label}</strong></td>
                <td><span class="badge ${r.status === 'incomplete' ? 'badge-err' : 'badge-muted'}">${r.status}</span></td>
            </tr>
        `).join('')
        : '<tr><td colspan="5" style="color:var(--muted);text-align:center;">No DTR entries yet. Click Time In to begin!</td></tr>';
}

async function punch(action) {
    try {
        const res = await apiPost('api/dtr.php', { action });
        toast(res.message || 'Updated.', 'success');
        await loadDashboard();
    } catch (err) {
        toast(err.message || 'Action failed.', 'error');
    }
}

dBtnTimeIn.addEventListener('click', () => punch('time_in'));
dBtnBreakStart.addEventListener('click', () => punch('break_start'));
dBtnBreakEnd.addEventListener('click', () => punch('break_end'));
dBtnTimeOut.addEventListener('click', async () => {
    const ok = await confirmModal({
        title: 'Confirm Time Out',
        message: 'Are you sure you want to time out for today?',
        confirmText: 'Time Out',
        danger: true,
    });
    if (ok) await punch('time_out');
});

loadDashboard().catch((err) => toast(err.message || 'Failed to load dashboard.', 'error'));
window.setInterval(updateLiveTimer, 1000);
