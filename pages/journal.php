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
        <p>Write, preview photos, and export in the STI Weekly Journal template (FT-CRD-167-00).</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <span class="badge badge-muted" id="saveStatusBadge">Ready</span>
        <a class="btn btn-secondary" id="printJournalLink" target="_blank" rel="noopener" href="<?= e(base_url('pages/journal-print.php?week_start=' . $defaultWeekStart)) ?>">Print / Save as PDF</a>
        <button type="button" class="btn btn-primary" id="newJournalBtn">+ New Journal</button>
    </div>
</div>

<div class="grid-2" id="journalWorkspace" data-default-week="<?= e($defaultWeekStart) ?>" style="grid-template-columns:minmax(0,1.2fr) minmax(320px,0.8fr);align-items:start;">
    <!-- Left Column: Content Editor & Photo Preview -->
    <section class="card" style="margin-bottom:0;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <h2 style="margin:0;">Journal Editor</h2>
            <button type="button" class="btn btn-primary btn-sm" id="saveJournalBtn">Save Journal</button>
        </div>

        <div class="grid-4" style="margin-bottom:12px;">
            <div class="field" style="margin:0;">
                <label for="weekPicker">Week Start</label>
                <input type="date" id="weekPicker" value="<?= e($defaultWeekStart) ?>">
            </div>
            <div class="field" style="margin:0;">
                <label for="weekEndDisplay">Week End</label>
                <input type="date" id="weekEndDisplay" readonly style="opacity:0.75;">
            </div>
            <div class="field" style="margin:0;">
                <label for="workingHoursDisplay">DTR Hours</label>
                <input type="text" id="workingHoursDisplay" readonly style="opacity:0.85;">
            </div>
            <div class="field" style="margin:0;">
                <label for="journalStatus">Status</label>
                <select id="journalStatus">
                    <option value="draft">Draft</option>
                    <option value="final">Final</option>
                    <option value="signed">Signed</option>
                </select>
            </div>
        </div>

        <div class="field">
            <label for="journalTitle">Journal Title (optional)</label>
            <input type="text" id="journalTitle" placeholder="e.g. Week 1 — Orientation &amp; Setup">
        </div>

        <div id="pageOverflowWarn" class="alert error" role="alert">
            Content may exceed one A4 page. Consider trimming before exporting to PDF.
        </div>

        <div class="field">
            <label>Weekly Accomplishments</label>
            <div class="rte-wrap">
                <div class="rte-toolbar" id="rteToolbar">
                    <button type="button" class="rte-btn" data-cmd="bold" title="Bold"><strong>B</strong></button>
                    <button type="button" class="rte-btn" data-cmd="italic" title="Italic"><em>I</em></button>
                    <button type="button" class="rte-btn" data-cmd="underline" title="Underline"><u>U</u></button>
                    <span class="rte-sep"></span>
                    <button type="button" class="rte-btn" data-cmd="justifyLeft" title="Align Left">Left</button>
                    <button type="button" class="rte-btn" data-cmd="justifyCenter" title="Align Center">Center</button>
                    <button type="button" class="rte-btn" data-cmd="justifyRight" title="Align Right">Right</button>
                    <span class="rte-sep"></span>
                    <button type="button" class="rte-btn" data-cmd="insertUnorderedList" title="Bullet List">• List</button>
                    <button type="button" class="rte-btn" data-cmd="insertOrderedList" title="Numbered List">1. List</button>
                    <span class="rte-sep"></span>
                    <select id="rteBlockSelect" style="width:auto;padding:4px 8px;font-size:0.83rem;">
                        <option value="P">Normal</option>
                        <option value="H2">Heading</option>
                        <option value="H3">Subheading</option>
                    </select>
                    <button type="button" class="rte-btn" data-cmd="removeFormat" title="Clear formatting">Clear</button>
                    <div style="flex:1;"></div>
                    <button type="button" class="btn btn-secondary btn-sm" id="importNotesBtn">Import daily notes</button>
                </div>
                <div id="rteEditor" class="rte-editor" contenteditable="true" data-placeholder="Summarize the tasks performed during the week and how they were accomplished..."></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px;">
                <span style="color:var(--muted);font-size:0.82rem;" id="charCountLabel">0 characters</span>
            </div>
        </div>

        <div class="field" style="margin-top:14px;margin-bottom:0;">
            <label>Documentation Photos (previewed below &amp; printed on Page 2)</label>
            <div class="dropzone" id="photoDropzone" tabindex="0" role="button" aria-label="Click or drag and drop images to attach">
                <div style="font-weight:600;color:var(--accent);">Click to attach</div>
                <div style="font-size:0.83rem;color:var(--muted);margin-top:2px;">or drag &amp; drop images here (JPG, PNG, WEBP, GIF — added, not replaced)</div>
                <input type="file" id="photoInput" accept="image/jpeg,image/png,image/webp,image/gif" multiple style="display:none;">
            </div>
            <div id="photosGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;margin-top:12px;"></div>
        </div>
    </section>

    <!-- Right Column: Top Card (Profile & Signed Scan) + Bottom Card (Saved Journals) -->
    <div style="display:flex;flex-direction:column;gap:14px;">
        <section class="card" style="margin-bottom:0;">
            <h2>Trainee &amp; Signed Scan</h2>
            <div style="display:flex;flex-direction:column;gap:6px;font-size:0.88rem;padding-bottom:12px;margin-bottom:12px;border-bottom:1px solid var(--border);">
                <div><span style="color:var(--muted);">Trainee:</span> <strong id="pName">—</strong></div>
                <div><span style="color:var(--muted);">STI:</span> <strong id="pSchool">—</strong></div>
                <div><span style="color:var(--muted);">Company:</span> <strong id="pCompany">—</strong></div>
            </div>
            <label style="display:block;margin-bottom:6px;">Signed Hardcopy Scan (Optional)</label>
            <form id="scanForm" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="file" id="scanInput" name="signed_scan" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" style="flex:1;min-width:140px;">
                <button type="submit" class="btn btn-secondary btn-sm" id="uploadScanBtn">Upload</button>
                <button type="button" class="btn btn-danger btn-sm" id="removeScanBtn" disabled>Remove</button>
            </form>
            <div id="scanPreview" style="margin-top:8px;font-size:0.84rem;color:var(--muted);">No signed scan uploaded.</div>
        </section>

        <section class="card" style="margin-bottom:0;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h2 style="margin:0;">Saved Weekly Journals</h2>
                <span class="badge badge-muted" id="journalCountBadge">0</span>
            </div>
            <div id="journalCardsContainer" style="display:flex;flex-direction:column;gap:12px;max-height:560px;overflow-y:auto;padding-right:2px;">
                <p style="color:var(--muted);margin:0;">Loading weekly journals...</p>
            </div>
        </section>
    </div>
</div>

<?php render_app_end(['assets/js/journal.js']); ?>
