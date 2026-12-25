<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/dtr_helpers.php';

require_auth();
$today = dtr_today_date();
$dt = new DateTimeImmutable($today, new DateTimeZone('Asia/Manila'));
$dow = (int) $dt->format('N');
$defaultWeekStart = $dt->modify('-' . ($dow - 1) . ' days')->format('Y-m-d');

render_app_start('Weekly Journal', 'journal');
?>
<div class="page-header no-print">
    <div>
        <h1>Weekly Journal</h1>
        <p>Write, autosave, and export your STI Weekly Journal (FT-CRD-167-00).</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <span class="badge badge-muted" id="saveStatusBadge">Ready</span>
        <a class="btn btn-secondary" id="printJournalLink" target="_blank" rel="noopener" href="<?= e(base_url('pages/journal-print.php?week_start=' . $defaultWeekStart)) ?>">Print / Save as PDF</a>
    </div>
</div>

<div class="grid-2" style="grid-template-columns:minmax(0,2fr) minmax(260px,1fr);align-items:start;">
    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
            <div class="field" style="margin:0;">
                <label for="weekPicker">Week Starting (Monday)</label>
                <input type="date" id="weekPicker" value="<?= e($defaultWeekStart) ?>" style="width:auto;">
            </div>
            <div class="field" style="margin:0;">
                <label for="journalStatus">Status</label>
                <select id="journalStatus" style="width:auto;">
                    <option value="draft">Draft</option>
                    <option value="final">Final</option>
                    <option value="signed">Signed</option>
                </select>
            </div>
        </div>

        <div id="pageOverflowWarn" class="alert error" role="alert">
            Content may exceed one A4 page. Consider trimming before exporting to PDF.
        </div>

        <!-- Auto-filled summary preview -->
        <div style="background:var(--bg);border:1px solid var(--border);border-radius:8px;padding:12px 14px;margin-bottom:14px;font-size:0.88rem;">
            <div class="grid-2" style="gap:8px;">
                <div><span style="color:var(--muted);">Trainee:</span> <strong id="pName">—</strong></div>
                <div><span style="color:var(--muted);">STI:</span> <strong id="pSchool">—</strong></div>
                <div><span style="color:var(--muted);">Company:</span> <strong id="pCompany">—</strong></div>
                <div><span style="color:var(--muted);">Schedule &amp; Hours:</span> <strong id="pScheduleHours">—</strong></div>
            </div>
        </div>

        <div class="field">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <label for="accomplishments">Weekly Accomplishments</label>
                <button type="button" class="btn btn-secondary btn-sm" id="importNotesBtn">Import daily notes</button>
            </div>
            <p style="margin:0 0 6px;color:var(--muted);font-size:0.83rem;">
                Summarize the tasks, skills learned, and accomplishments during the covered week.
            </p>
            <textarea id="accomplishments" rows="13" placeholder="Write your weekly accomplishments..."></textarea>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
            <span style="color:var(--muted);font-size:0.83rem;" id="charCountLabel">0 characters</span>
            <button type="button" class="btn btn-primary" id="saveJournalBtn">Save Journal</button>
        </div>
    </section>

    <div style="display:flex;flex-direction:column;gap:18px;">
        <section class="card" style="margin-bottom:0;">
            <h2>Weekly Photos (Print Appendix)</h2>
            <p style="margin:0 0 10px;color:var(--muted);font-size:0.84rem;">
                Attach photos of your tasks/outputs. They print clearly on a dedicated A4 photo page.
            </p>
            <form id="photoForm" style="display:flex;flex-direction:column;gap:8px;">
                <input type="file" id="photoInput" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                <input type="text" id="photoCaptionInput" placeholder="Optional caption for uploaded photo(s)">
                <button type="submit" class="btn btn-secondary btn-sm" id="uploadPhotoBtn">Upload Photo(s)</button>
            </form>
            <div id="photosGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px;margin-top:12px;"></div>
        </section>

        <section class="card" style="margin-bottom:0;">
            <h2>Signed Scan (Optional)</h2>
            <form id="scanForm" style="display:flex;flex-direction:column;gap:10px;">
                <input type="file" id="scanInput" name="signed_scan" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf">
                <button type="submit" class="btn btn-secondary btn-sm" id="uploadScanBtn">Upload Signed Scan</button>
            </form>
            <div id="scanPreview" style="margin-top:10px;font-size:0.86rem;color:var(--muted);">No signed scan uploaded.</div>
        </section>

        <section class="card" style="margin-bottom:0;">
            <h2>Saved Weeks</h2>
            <div id="savedWeeksList" style="display:flex;flex-direction:column;gap:8px;font-size:0.88rem;color:var(--muted);">
                Loading...
            </div>
        </section>
    </div>
</div>

<?php render_app_end(['assets/js/journal.js']); ?>
