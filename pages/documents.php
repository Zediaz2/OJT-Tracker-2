<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_auth();
render_app_start('Documents', 'documents');
?>
<div class="page-header">
    <div>
        <h1>Documents Checklist</h1>
        <p>Track Pre-OJT, During OJT, and After OJT STI &amp; company requirements.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:var(--text);">
            <input type="checkbox" id="showHiddenToggle">
            <span>Show hidden</span>
        </label>
        <button type="button" class="btn btn-primary" id="addDocBtn">+ Add Custom Item</button>
    </div>
</div>

<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:8px;">
        <strong>Overall Completion</strong>
        <span id="docProgressLabel" style="font-weight:700;">0% (0 / 0)</span>
    </div>
    <div style="height:10px;background:var(--bg);border:1px solid var(--border);border-radius:999px;overflow:hidden;">
        <div id="docProgressBar" style="height:100%;width:0%;background:var(--gradient);transition:width 300ms var(--ease-out);"></div>
    </div>
</section>

<div id="documentsContainer" class="stagger">
    <section class="card"><p style="color:var(--muted);margin:0;">Loading checklist...</p></section>
</div>

<!-- Add / Edit Document Modal -->
<div class="modal-backdrop" id="docModal" role="dialog" aria-modal="true" aria-labelledby="docModalTitle">
    <div class="modal-dialog" style="max-width:520px;">
        <div class="modal-header">
            <h3 id="docModalTitle">Edit Document</h3>
            <button type="button" class="btn btn-secondary btn-sm" id="closeDocModalBtn" aria-label="Close">×</button>
        </div>
        <div id="docModalAlert" class="alert" role="alert"></div>
        <form id="docForm" novalidate>
            <input type="hidden" id="d_id" value="0">
            <div class="grid-2">
                <div class="field">
                    <label for="d_name">Document Name</label>
                    <input type="text" id="d_name" required>
                </div>
                <div class="field">
                    <label for="d_code">Form Code (optional)</label>
                    <input type="text" id="d_code" placeholder="e.g. FT-CRD-135-01">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="d_category">Stage</label>
                    <select id="d_category">
                        <option value="pre_ojt">Pre-OJT</option>
                        <option value="during">During OJT</option>
                        <option value="after">After OJT</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>
                <div class="field">
                    <label for="d_status">Status</label>
                    <select id="d_status">
                        <option value="not_started">Not started</option>
                        <option value="in_progress">In progress</option>
                        <option value="submitted">Submitted</option>
                        <option value="completed">Completed</option>
                        <option value="na">N/A</option>
                    </select>
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="d_due_date">Due Date</label>
                    <input type="date" id="d_due_date">
                </div>
                <div class="field">
                    <label for="d_completed_date">Completed Date</label>
                    <input type="date" id="d_completed_date">
                </div>
            </div>
            <div class="field">
                <label for="d_notes">Notes</label>
                <textarea id="d_notes" rows="2"></textarea>
            </div>
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--text);margin-bottom:14px;cursor:pointer;">
                <input type="checkbox" id="d_required" checked>
                <span>Required item</span>
            </label>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" id="cancelDocModalBtn">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveDocBtn">Save</button>
            </div>
        </form>
    </div>
</div>

<input type="file" id="hiddenFileInput" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" style="display:none;">

<?php render_app_end(['assets/js/documents.js']); ?>
