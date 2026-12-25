<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_auth();
render_app_start('Dashboard', 'dashboard');
?>
<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p>Welcome back, <?= e($user['first_name'] . ' ' . $user['last_name']) ?>. Here is your OJT overview.</p>
    </div>
</div>

<div class="stagger">
    <!-- Top Row: Progress Ring + Today Status -->
    <div class="grid-2">
        <section class="card card-interactive">
            <h2>OJT Hours Progress</h2>
            <div style="display:flex;align-items:center;gap:22px;flex-wrap:wrap;">
                <svg width="132" height="132" viewBox="0 0 132 132" aria-label="Hours progress ring">
                    <defs>
                        <linearGradient id="ringGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#3B82F6"/>
                            <stop offset="100%" stop-color="#8B5CF6"/>
                        </linearGradient>
                    </defs>
                    <circle cx="66" cy="66" r="54" fill="none" stroke="var(--border)" stroke-width="11"/>
                    <circle id="progressRingCircle" cx="66" cy="66" r="54" fill="none" stroke="url(#ringGrad)" stroke-width="11"
                            stroke-linecap="round" stroke-dasharray="339.29" stroke-dashoffset="339.29"
                            transform="rotate(-90 66 66)" style="transition:stroke-dashoffset 600ms var(--ease-out);"/>
                    <text id="progressRingPct" x="66" y="72" text-anchor="middle" fill="var(--text)" font-size="22" font-weight="700">0%</text>
                </svg>
                <div style="display:flex;flex-direction:column;gap:6px;font-size:0.94rem;">
                    <div><span style="color:var(--muted);">Rendered:</span> <strong id="hRendered">0h 00m</strong></div>
                    <div><span style="color:var(--muted);">Required:</span> <strong id="hRequired">486h 00m</strong></div>
                    <div><span style="color:var(--muted);">Remaining:</span> <strong id="hRemaining">486h 00m</strong></div>
                    <div id="incompleteWarn" style="color:var(--warning);font-size:0.84rem;display:none;"></div>
                </div>
            </div>
        </section>

        <section class="card card-interactive">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h2 style="margin:0;">Today's Status</h2>
                <div style="display:flex;align-items:center;gap:8px;">
                    <span class="status-dot" id="dashDot"></span>
                    <span class="badge badge-muted" id="dashStatusBadge">Loading...</span>
                </div>
            </div>
            <div style="font-size:1.75rem;font-weight:700;margin-bottom:12px;" id="dashTodayTimer">0h 00m</div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary btn-sm" id="dBtnTimeIn" disabled>Time In</button>
                <button type="button" class="btn btn-secondary btn-sm" id="dBtnBreakStart" disabled>Start Break</button>
                <button type="button" class="btn btn-secondary btn-sm" id="dBtnBreakEnd" disabled>End Break</button>
                <button type="button" class="btn btn-danger btn-sm" id="dBtnTimeOut" disabled>Time Out</button>
            </div>
        </section>
    </div>

    <!-- Stats Row -->
    <div class="grid-4" style="margin-bottom:18px;">
        <div class="card" style="margin-bottom:0;">
            <div style="color:var(--muted);font-size:0.84rem;">Days Attended</div>
            <div style="font-size:1.5rem;font-weight:700;margin-top:4px;" id="statDays">0</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="color:var(--muted);font-size:0.84rem;">Avg Hours / Day</div>
            <div style="font-size:1.5rem;font-weight:700;margin-top:4px;" id="statAvg">0 hrs</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="color:var(--muted);font-size:0.84rem;">Estimated End Date</div>
            <div style="font-size:1.25rem;font-weight:700;margin-top:6px;" id="statEstEnd">—</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div style="color:var(--muted);font-size:0.84rem;">Next Appraisal</div>
            <div style="font-size:1.25rem;font-weight:700;margin-top:6px;" id="statNextAppraisal">—</div>
        </div>
    </div>

    <!-- Weekly Chart + Journals & Docs -->
    <div class="grid-2">
        <section class="card">
            <h2>Weekly Hours (Last 6 Weeks)</h2>
            <div id="weeklyBarChart" style="display:flex;align-items:flex-end;gap:12px;height:160px;padding-top:14px;"></div>
        </section>

        <section class="card">
            <h2>Journals &amp; Documents</h2>
            <div style="display:flex;flex-direction:column;gap:12px;font-size:0.92rem;">
                <div>
                    <span style="color:var(--muted);">Current Week Journal:</span>
                    <strong id="jCurrentStatus">—</strong>
                    <div id="jMissingWeeks" style="color:var(--warning);font-size:0.83rem;margin-top:4px;"></div>
                </div>
                <div style="padding-top:10px;border-top:1px solid var(--border);">
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Documents Completion</span>
                        <strong id="dPercentLabel">0%</strong>
                    </div>
                    <ul id="dPendingList" style="margin:8px 0 0;padding-left:18px;color:var(--muted);font-size:0.86rem;"></ul>
                </div>
            </div>
        </section>
    </div>

    <!-- Recent DTR -->
    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h2 style="margin:0;">Recent DTR Entries</h2>
            <a class="btn btn-secondary btn-sm" href="<?= e(base_url('pages/dtr.php')) ?>">View All</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Rendered</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="recentDtrBody">
                    <tr><td colspan="5" style="color:var(--muted);text-align:center;">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php render_app_end(['assets/js/dashboard.js']); ?>
