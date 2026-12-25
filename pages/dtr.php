<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/dtr_helpers.php';

require_auth();
$currentMonth = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m');

render_app_start('Daily Time Record', 'dtr');
?>
<div class="page-header no-print">
    <div>
        <h1>Daily Time Record</h1>
        <p>Track daily punches, breaks, manual corrections, and monthly exports (Asia/Manila).</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="button" class="btn btn-secondary" id="openManualBtn">+ Manual Entry</button>
    </div>
</div>

<div class="stagger">
    <section class="card no-print">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
            <div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                    <span class="status-dot" id="todayDot"></span>
                    <span class="badge badge-muted" id="todayStatusBadge">Loading...</span>
                    <span style="color:var(--muted);font-size:0.88rem;" id="todayDateLabel"></span>
                </div>
                <div style="font-size:2rem;font-weight:700;letter-spacing:-0.02em;" id="liveClock">--:--:--</div>
                <div style="color:var(--muted);font-size:0.9rem;margin-top:4px;">
                    Worked today: <strong id="todayWorkedTimer" style="color:var(--text);">0h 00m</strong>
                </div>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <button type="button" class="btn btn-primary" id="btnTimeIn" disabled>Time In</button>
                <button type="button" class="btn btn-secondary" id="btnBreakStart" disabled>Start Break</button>
                <button type="button" class="btn btn-secondary" id="btnBreakEnd" disabled>End Break</button>
                <button type="button" class="btn btn-danger" id="btnTimeOut" disabled>Time Out</button>
            </div>
        </div>

        <div id="todayTimeline" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);display:flex;gap:12px;flex-wrap:wrap;font-size:0.88rem;color:var(--muted);"></div>

        <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
            <div class="field" style="margin-bottom:10px;">
                <label for="todayNotes">Today's Daily Notes (can be imported into Weekly Journal)</label>
                <textarea id="todayNotes" rows="2" placeholder="What did you work on today?"></textarea>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" id="saveNotesBtn" disabled>Save Notes</button>
        </div>
    </section>

    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
            <div>
                <h2 style="margin:0;">DTR History</h2>
                <p style="margin:2px 0 0;color:var(--muted);font-size:0.88rem;">
                    Monthly Total: <strong id="monthTotalLabel" style="color:var(--text);">0h 00m</strong>
                </p>
            </div>

            <div class="no-print" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="month" id="monthFilter" value="<?= e($currentMonth) ?>" style="width:auto;">
                <button type="button" class="btn btn-secondary btn-sm" id="printDtrBtn">Print Monthly DTR</button>
                <a class="btn btn-secondary btn-sm" id="exportCsvLink" href="<?= e(base_url('api/dtr.php?action=export_csv&month=' . $currentMonth)) ?>">Export CSV</a>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Breaks</th>
                        <th>Time Out</th>
                        <th>Rendered</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody id="dtrTableBody">
                    <tr><td colspan="8" style="color:var(--muted);text-align:center;">Loading records...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Manual Entry / Correction Modal -->
<div class="modal-backdrop" id="manualModal" role="dialog" aria-modal="true" aria-labelledby="manualModalTitle">
    <div class="modal-dialog" style="max-width:540px;">
        <div class="modal-header">
            <h3 id="manualModalTitle">Manual Entry / Correction</h3>
            <button type="button" class="btn btn-secondary btn-sm" id="closeManualBtn" aria-label="Close modal">×</button>
        </div>
        <div id="manualAlert" class="alert" role="alert"></div>
        <form id="manualForm" novalidate>
            <div class="grid-3">
                <div class="field">
                    <label for="m_work_date">Work Date</label>
                    <input type="date" id="m_work_date" required>
                </div>
                <div class="field">
                    <label for="m_time_in">Time In</label>
                    <input type="time" id="m_time_in" required>
                </div>
                <div class="field">
                    <label for="m_time_out">Time Out</label>
                    <input type="time" id="m_time_out">
                </div>
            </div>

            <div class="field">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <label>Breaks</label>
                    <button type="button" class="btn btn-secondary btn-sm" id="addBreakRowBtn">+ Add Break</button>
                </div>
                <div id="breaksContainer" style="display:flex;flex-direction:column;gap:8px;margin-top:6px;"></div>
            </div>

            <div class="field">
                <label for="m_edit_reason">Edit Reason (required)</label>
                <input type="text" id="m_edit_reason" required placeholder="e.g. Forgot to time out, corrected break">
            </div>

            <div class="field">
                <label for="m_notes">Notes</label>
                <textarea id="m_notes" rows="2"></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" id="cancelManualBtn">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveManualBtn">Save Record</button>
            </div>
        </form>
    </div>
</div>

<?php render_app_end(['assets/js/dtr.js']); ?>
