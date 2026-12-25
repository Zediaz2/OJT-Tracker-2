<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

require_auth();
ensure_settings_row();

$stmt = db()->query('SELECT * FROM `settings` WHERE id = 1 LIMIT 1');
$settings = $stmt->fetch() ?: [];
$workDays = array_filter(array_map('trim', explode(',', (string) ($settings['work_days'] ?? '1,2,3,4,5'))));
$logoUrl = !empty($settings['logo_path']) ? base_url((string) $settings['logo_path']) : '';

$dayLabels = [
    '1' => 'Mon',
    '2' => 'Tue',
    '3' => 'Wed',
    '4' => 'Thu',
    '5' => 'Fri',
    '6' => 'Sat',
    '7' => 'Sun',
];

render_app_start('Settings', 'settings');
?>
<div class="page-header">
    <div>
        <h1>Settings</h1>
        <p>Configure OJT details, journal header profile, document conditions, and appearance.</p>
    </div>
    <button type="submit" form="settingsForm" class="btn btn-primary" id="saveSettingsTopBtn">Save Settings</button>
</div>

<div id="settingsAlert" class="alert" role="alert"></div>

<form id="settingsForm" class="stagger" novalidate>
    <section class="card">
        <h2>OJT Details</h2>
        <div class="grid-2">
            <div class="field">
                <label for="company">Host Company</label>
                <input type="text" id="company" name="company" value="<?= e($settings['company'] ?? '') ?>" placeholder="e.g. Acme Tech Corp.">
            </div>
            <div class="field">
                <label for="department">Department Assigned To</label>
                <input type="text" id="department" name="department" value="<?= e($settings['department'] ?? '') ?>" placeholder="e.g. IT / Software Engineering">
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="supervisor_name">OJT Supervisor Name</label>
                <input type="text" id="supervisor_name" name="supervisor_name" value="<?= e($settings['supervisor_name'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="supervisor_designation">Supervisor Designation</label>
                <input type="text" id="supervisor_designation" name="supervisor_designation" value="<?= e($settings['supervisor_designation'] ?? '') ?>" placeholder="e.g. Senior Developer">
            </div>
        </div>

        <div class="grid-3">
            <div class="field">
                <label for="required_hours">Required Hours</label>
                <input type="number" id="required_hours" name="required_hours" min="1" max="5000" step="0.5" required value="<?= e((string) ($settings['required_hours'] ?? '486')) ?>">
            </div>
            <div class="field">
                <label for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date" value="<?= e($settings['start_date'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="target_end_date">Target End Date (optional)</label>
                <input type="date" id="target_end_date" name="target_end_date" value="<?= e($settings['target_end_date'] ?? '') ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="term">Term / Semester</label>
                <input type="text" id="term" name="term" value="<?= e($settings['term'] ?? '') ?>" placeholder="e.g. 2nd Term SY 2025-2026">
            </div>
            <div class="field">
                <label>Work Days</label>
                <div style="display:flex;flex-wrap:wrap;gap:10px;padding-top:6px;">
                    <?php foreach ($dayLabels as $num => $label): ?>
                        <?php $dayKey = (string) $num; ?>
                        <label style="display:inline-flex;align-items:center;gap:6px;color:var(--text);cursor:pointer;">
                            <input type="checkbox" name="work_days[]" value="<?= e($dayKey) ?>" <?= in_array($dayKey, $workDays, true) ? 'checked' : '' ?>>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <h2>Journal Profile &amp; Header Preview</h2>
        <div class="grid-2">
            <div class="field">
                <label for="campus">STI Campus</label>
                <input type="text" id="campus" name="campus" value="<?= e($settings['campus'] ?? '') ?>" placeholder="e.g. STI College ...">
            </div>
            <div class="field">
                <label for="program">Program</label>
                <input type="text" id="program" name="program" value="<?= e($settings['program'] ?? '') ?>" placeholder="e.g. BSIT / BSCpE / BSCS">
            </div>
        </div>

        <div class="grid-3">
            <div class="field">
                <label for="year_level">Year Level</label>
                <input type="text" id="year_level" name="year_level" value="<?= e($settings['year_level'] ?? '') ?>" placeholder="e.g. 4th Year">
            </div>
            <div class="field">
                <label for="section">Section</label>
                <input type="text" id="section" name="section" value="<?= e($settings['section'] ?? '') ?>" placeholder="e.g. BT701">
            </div>
            <div class="field">
                <label for="journal_title">Journal Title</label>
                <input type="text" id="journal_title" name="journal_title" value="<?= e($settings['journal_title'] ?? 'WEEKLY JOURNAL') ?>">
            </div>
        </div>

        <div class="field" style="margin-top:8px;">
            <label>Live Journal Header Preview</label>
            <div id="journalHeaderPreview" style="background:#fff;color:#111827;border:1px solid #CBD5E1;border-radius:8px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:84px;">
                <div id="previewLogoSlot" style="display:flex;align-items:center;min-width:160px;min-height:56px;">
                    <?php if ($logoUrl !== ''): ?>
                        <img src="<?= e($logoUrl) ?>" alt="Journal logo" style="max-height:60px;max-width:220px;object-fit:contain;">
                    <?php else: ?>
                        <span style="font-size:0.84rem;color:#64748B;border:1px dashed #94A3B8;padding:10px 14px;border-radius:6px;">No logo uploaded</span>
                    <?php endif; ?>
                </div>
                <div id="previewTitleSlot" style="font-weight:700;font-size:1.2rem;letter-spacing:0.03em;text-align:right;text-transform:uppercase;">
                    <?= e($settings['journal_title'] ?? 'WEEKLY JOURNAL') ?>
                </div>
            </div>
        </div>

        <div class="field" style="margin-top:14px;margin-bottom:0;">
            <label for="logoInput">Journal Logo (min. 200×80 px — JPG, PNG, WEBP, GIF, max 2 MB)</label>
            <div id="logoAlert" class="alert" role="alert"></div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <input type="file" id="logoInput" accept="image/jpeg,image/png,image/webp,image/gif" style="max-width:280px;">
                <button type="button" class="btn btn-secondary" id="logoUploadBtn">Upload Logo</button>
                <button type="button" class="btn btn-danger" id="logoRemoveBtn" <?= $logoUrl === '' ? 'disabled' : '' ?>>Remove Logo</button>
            </div>
        </div>
    </section>

    <section class="card">
        <h2>Document Conditions</h2>
        <p style="color:var(--muted);font-size:0.9rem;margin:0 0 12px;">
            Used by the Documents checklist to show the matching STI consent form.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:24px;">
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--text);cursor:pointer;">
                <input type="checkbox" id="is_minor" name="is_minor" value="1" <?= !empty($settings['is_minor']) ? 'checked' : '' ?>>
                <span>Trainee is a minor (use Parent Consent form)</span>
            </label>
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--text);cursor:pointer;">
                <input type="checkbox" id="has_training_fee" name="has_training_fee" value="1" <?= !empty($settings['has_training_fee']) ? 'checked' : '' ?>>
                <span>Training includes a fee</span>
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Appearance</h2>
        <div class="grid-3">
            <div class="field">
                <label for="theme">Theme</label>
                <select id="theme" name="theme">
                    <option value="dark" <?= ($settings['theme'] ?? 'dark') === 'dark' ? 'selected' : '' ?>>Dark Navy</option>
                    <option value="light" <?= ($settings['theme'] ?? 'dark') === 'light' ? 'selected' : '' ?>>Light</option>
                </select>
            </div>
            <div class="field">
                <label for="accent_color">Accent Color</label>
                <div style="display:flex;gap:10px;align-items:center;">
                    <input type="color" id="accent_color" name="accent_color" value="<?= e($settings['accent_color'] ?? '#3B82F6') ?>" style="width:54px;height:40px;padding:4px;border-radius:8px;border:1px solid var(--border);background:var(--bg);cursor:pointer;">
                    <code id="accentHexLabel"><?= e($settings['accent_color'] ?? '#3B82F6') ?></code>
                </div>
            </div>
            <div class="field" style="justify-content:center;">
                <label style="display:inline-flex;align-items:center;gap:8px;color:var(--text);cursor:pointer;margin-top:16px;">
                    <input type="checkbox" id="reduce_motion" name="reduce_motion" value="1" <?= !empty($settings['reduce_motion']) ? 'checked' : '' ?>>
                    <span>Reduce motion &amp; animations</span>
                </label>
            </div>
        </div>
    </section>

    <div style="display:flex;justify-content:flex-end;margin-bottom:20px;">
        <button type="submit" class="btn btn-primary" id="saveSettingsBtn">Save Settings</button>
    </div>
</form>

<section class="card">
    <h2>Data Backup &amp; Restore</h2>
    <p style="color:var(--muted);margin:0 0 14px;">
        Download a full ZIP backup of your database and uploaded files, or restore from a previous backup.
    </p>
    <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <a class="btn btn-secondary" href="<?= e(base_url('api/backup.php?action=download')) ?>">Download Backup (.zip)</a>
        <form id="restoreForm" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <input type="file" id="restoreInput" name="backup_zip" accept=".zip,application/zip" style="max-width:260px;">
            <button type="submit" class="btn btn-danger" id="restoreBtn">Restore Backup</button>
        </form>
    </div>
</section>

<?php render_app_end(['assets/js/settings.js']); ?>
