# OJT Tracker: Implementation Plan

Single-user, localhost-only OJT tracker for an STI student trainee.
Stack: HTML, CSS, vanilla JavaScript, PHP, MariaDB/MySQL on XAMPP.

---

## 0. Rules for the AI Agent (read every session)

This file is the source of truth for the project.

**Before writing any code**
1. Read this whole file.
2. Check **§10 Current Status** for the active phase and next task.
3. Read the latest entries in **§11 Phase Log** and **§12 Side Updates**.
4. Check for developer changes made outside agent sessions (`git status`, `git log`, `git diff`). Record any unlogged change in §12 before continuing.

**While working**
- Work only on the active phase. Put new ideas in §13 Backlog.
- Do not add frameworks, CDNs or libraries without the developer's approval.
- Do not overwrite or revert the developer's manual changes. Ask if they conflict with the plan.
- Do not change the database schema without updating §4 and adding a migration file.
- If the plan is wrong or unclear, say so and ask. Do not silently deviate.

**After working (required, a task is not done without this)**
1. Tick the completed checkboxes.
2. Add a §11 entry (planned work) or a §12 entry (anything outside the phase plan).
3. Update §10.
4. Commit: `phase-N: short description` or `side: short description`.

A phase is complete only when its acceptance checks pass **and the developer confirms**.

Log entries are append-only. Never delete or rewrite old ones.

---

## 1. Scope

| Module | Purpose |
|---|---|
| Dashboard | One view of all OJT data |
| Daily Time Record (DTR) | Time in, break start/end, time out |
| Weekly Journal | Write and export journals in the STI layout |
| Documents | Checklist of school and company requirements |
| Settings | OJT details and document customization |
| User Account | Login, profile, password |

**Out of scope:** multiple users, roles, registration after first setup, online hosting, email sending.

---

## 2. Architecture

- **Frontend:** HTML5, CSS3 (custom properties, grid, flexbox), JavaScript ES modules.
- **Backend:** PHP JSON API using PDO prepared statements.
- **Database:** MariaDB/MySQL (included in XAMPP), `utf8mb4`.
- **PDF export:** a print-styled page plus the browser's "Save as PDF".
- **Offline first:** fonts and icons stored in `assets/`.
- **Time zone:** `Asia/Manila`. The server clock is the source of truth for punches.

```
htdocs/ojt-tracker/
├── IMPLEMENTATION_PLAN.md
├── AGENTS.md
├── index.php              # redirects to setup, login or app
├── .htaccess              # "Require local"; block config, database, docs
├── pages/                 # setup, login, dashboard, dtr, journal,
│                          # journal-print, documents, settings, account
├── api/                   # auth, dtr, journal, documents, settings, account, dashboard
├── includes/              # db, auth_guard, csrf, helpers, layout
├── config/config.php      # DB credentials (git-ignored)
├── assets/css/            # tokens, base, components, animations, print
├── assets/js/             # api.js, ui.js, one module per page
├── assets/fonts/  assets/icons/
├── uploads/               # logo and document scans (git-ignored, no PHP execution)
└── database/              # schema.sql, migrations/
```

**API response format:** `{ "ok": true, "data": {} }` or `{ "ok": false, "error": "message" }`

---

## 3. Security (local, but still required)

- Passwords use `password_hash()` / `password_verify()`.
- Every page and API except setup and login requires a session.
- Every write request needs a CSRF token.
- Uploads: check MIME type and size, rename files, allow only JPG, PNG, WEBP, GIF, PDF.
- Escape all user text on output.
- `Require local` in `.htaccess`, so other devices on the Wi-Fi cannot open the app.
- These files contain personal data. Never commit `uploads/`, config or database dumps.

---

## 4. Database

| Table | Main columns |
|---|---|
| `user` (one row) | id, email, password_hash, last_name, first_name, middle_initial, avatar_path |
| `settings` (one row) | campus, program, year_level, section, company, department, supervisor_name, supervisor_designation, required_hours, start_date, target_end_date, work_days, logo_path, journal_title, is_minor, has_training_fee, term |
| `dtr_days` | id, work_date (unique), time_in, time_out, notes, is_manual, edit_reason |
| `dtr_breaks` | id, dtr_day_id, break_start, break_end |
| `journals` | id, week_start (unique), week_end, accomplishments, status (draft/final/signed), signed_scan_path |
| `documents` | id, code, name, category, required, applies_when, status, due_date, completed_date, file_path, notes, sort_order |
| `appraisals` | id, quarter (1-4), rating, evaluation_date, file_path |

Store punches as full `DATETIME`. Calculate totals in minutes; do not store them.

---

## 5. Business Rules

### DTR
States: `Not timed in → Working ⇄ On break → Working → Timed out`

- Only the valid next action is enabled.
- Rendered minutes = (time out − time in) − all breaks.
- No time out while on break; end the break first.
- One record per date. Block double clicks and duplicates.
- A forgotten time out is flagged "Incomplete" and excluded from totals until fixed.
- Manual add or edit requires a reason and is marked as edited.
- Ask for confirmation before time out.

### Hours and milestones
- Required hours are configurable (developer's current value: **486**).
- Performance appraisals are due at each quarter of required hours (PO-CRD-009-01). For 486: **121.5, 243, 364.5, 486**.
- Estimated end date uses average daily hours and selected work days.

### Grade estimate (optional, label it "Estimate")
- Supervisor rating = average of the four quarterly ratings.
- Final = supervisor rating × 0.75 + adviser rating × 0.25.
- ⚠️ The policy's grading table and the appraisal form (FT-CRD-133-02) use **different rating bands** (for example, Excellent starts at 97.50 vs 98). Ask the OJT Adviser which applies before showing an equivalent grade.

---

## 6. Module Specifications

### Dashboard
- Animated progress ring: rendered, required, remaining hours.
- Today's status card with a live timer and Time In / Break / Time Out buttons.
- Days attended, average hours per day, estimated end date.
- Weekly hours bar chart (hand-built SVG or CSS).
- Next appraisal milestone.
- Journal status: current week and any missing weeks.
- Document completion percentage and next pending items.
- Recent DTR entries.
- Friendly empty states for a new install.

### Daily Time Record
- Live clock, action buttons, today's timeline.
- History table with month filter and totals.
- Manual entry and correction form.
- Printable monthly DTR and CSV export.

### Weekly Journal (match FT-CRD-167-00)
- Header: logo (left), configurable title (right).
- Grid rows:
  1. Last Name, First Name, MI
  2. STI Campus, Program, Year Level, Section
  3. Host Company, Department Assigned To
  4. Schedule (Date), Number of Working Hours
- "Weekly Accomplishments" with the template's instruction line.
- Footer: Reviewed by, OJT Supervisor Signature, Date, and the form code.
- Profile fields auto-fill from Account and Settings; dates and hours from the DTR.
- "Import daily notes" button pulls that week's DTR notes into the editor.
- Autosave drafts, show save status, warn when content exceeds one A4 page.
- Status: Draft → Final → Signed (with optional scan upload).

### Documents
Each item has a status (Not started, In progress, Submitted, Completed, N/A), dates, notes and an optional file. Progress counts only items that apply. The developer can add, edit and hide items.

| Stage | Item | Reference / condition |
|---|---|---|
| Pre-OJT | Endorsement Letter | FT-CRD-135-01 |
| Pre-OJT | Application Letter | FT-CRD-137-01 |
| Pre-OJT | Resume / CV | |
| Pre-OJT | Student Consent, with fee | FT-CRD-138-01, adult and has fee |
| Pre-OJT | Student Consent, without fee | FT-CRD-139-01, adult and no fee |
| Pre-OJT | Parent Consent, with fee | FT-CRD-130-00, minor and has fee |
| Pre-OJT | Parent Consent, without fee | FT-CRD-131-00, minor and no fee |
| Pre-OJT | Consent form notarized | Policy requirement |
| Pre-OJT | Medical Certificate | Physical and psychological, DOH-accredited, max 2 years old |
| Pre-OJT | Notarized MOA | FT-CRD-128-01 |
| Pre-OJT | Orientation attended | |
| Pre-OJT | Approved Training Plan | FT-CRD-175-00 (BSCpE) or 176-00 (BSIT/BSCS/BSIS/ACT/ITP), by program |
| Pre-OJT | Performance Appraisal form given to supervisor | FT-CRD-133-02 |
| During | Daily Time Record, certified by supervisor | |
| During | Weekly Journals | Auto-count from Journal module |
| During | Performance Appraisal Q1, Q2, Q3, Q4 | Four separate items |
| After | Exit interview | |
| After | Certificate of Completion | From the company |
| After | Integration Paper | FT-CRD-127-01 |
| After | Company brochure / pamphlet | Integration Paper appendix |

Open question: the policy says the consent form is signed by parents, guardian or spouse, while the templates separate adult-student and minor forms. **Confirm with the OJT Adviser** which the developer needs.

The Proposal Letter (FT-CRD-134-01) is signed by the Program Head, so it is an optional item only.

For the Integration Paper, show a sub-checklist: Company Profile, Summary (max 3 pages), Assessment A-E, Appendices A-G.

### Settings
- **OJT:** company, department, supervisor, required hours, start date, work days, term.
- **Journal profile:** campus, program, year level, section, logo (min 200×80 px), title.
- **Conditions:** minor or adult, with or without training fee.
- **Appearance:** dark/light theme, accent color, reduce motion.
- **Data:** backup (database plus uploads, as ZIP) and restore with confirmation.
- Live preview of the journal header.

### User Account
- First-run setup creates the only account, then setup is locked.
- Login, logout, change password, edit name and email, avatar.
- Lost password: a local reset script run from the command line only.

---

## 7. Design System

Continue the previous tracker's look: dark navy, floating sidebar, bordered cards, blue-to-purple gradient.

| Token | Starting value |
|---|---|
| Background | `#0A0F1F` |
| Surface | `#0F1629` |
| Border | `#1E2942` |
| Text / muted | `#E6EAF5` / `#8591AD` |
| Accent gradient | `#3B82F6 → #8B5CF6` |
| Success / warning / danger | `#22C55E` / `#F59E0B` / `#EF4444` |
| Radius | 12px cards, 8px inputs |

Font: Inter, stored locally. Sidebar: Dashboard, Daily Time Record, Weekly Journal, Documents, then Settings and Account.

**Animations** (150-400 ms, animate `transform` and `opacity` where possible)
- Page fade and slide in; staggered card entrance.
- Progress ring fill and number count-up.
- Sliding active indicator in the sidebar.
- Button press, card hover lift.
- Pulsing status dot while working.
- Checklist check-mark draw; toast and modal transitions.
- Respect `prefers-reduced-motion` and the app's reduce-motion setting.

Must work at 1366×768 and up, and stay usable at phone width. Keyboard focus must be visible.

---

## 8. Development Phases

### Phase 0: Setup
- [x] Folder structure, `.gitignore`, `git init`
- [x] `schema.sql`, config, database connection
- [x] `.htaccess` rules
- [x] README with XAMPP setup steps

**Accept:** app loads at `http://localhost/ojt-tracker/`; database connects; config is not readable in the browser.

### Phase 1: Account and security
- [x] First-run setup, login, logout
- [x] Session guard, CSRF
- [x] Account page

**Accept:** pages redirect when logged out; a second account cannot be created.

### Phase 2: Design system and layout
- [ ] CSS tokens and components
- [ ] Sidebar layout, toasts, modals, animations

**Accept:** all pages share one layout; reduced motion works.

### Phase 3: Settings
- [ ] All settings fields, logo upload, journal header preview

**Accept:** values persist after restart; invalid uploads are rejected.

### Phase 4: DTR
- [ ] Punch state machine and API
- [ ] History, manual correction, print, CSV

**Accept:** 8:00 in, 12:00-13:00 break, 17:00 out = 8h 00m; invalid actions are refused; refresh keeps the current state.

### Phase 5: Weekly Journal
- [ ] Editor, autosave, auto-fill, note import
- [ ] A4 print layout

**Accept:** printed PDF matches the STI template on one A4 page; hours match the DTR.

### Phase 6: Documents
- [ ] Seed checklist, conditions, uploads, custom items

**Accept:** switching minor/fee settings shows the right consent form; percentage is correct; uploaded files open only when logged in.

### Phase 7: Dashboard
- [ ] All widgets, milestones, estimated end date, empty states

**Accept:** every number matches its source module.

### Phase 8: Backup, polish, final test
- [ ] Backup and restore
- [ ] Full walkthrough in Chrome and Edge, responsive and keyboard check
- [ ] Optional: light theme, grade estimate

**Accept:** restore into an empty database returns all data.

---

## 9. Definition of Done (every task)
- No PHP warnings or console errors.
- Input validated on both client and server.
- Loading, empty and error states handled.
- Tested on XAMPP.
- This file updated.

---

## 10. Current Status

- **Active phase:** 1
- **State:** Awaiting XAMPP verification and developer confirmation
- **Next task:** Test first-run setup, login/logout, CSRF, and account page on XAMPP, then start Phase 2 (Design system and layout)
- **Blockers:** None
- **Questions for adviser:** consent form signer (§6); rating bands (§5)
- **Last updated:** 2026-12-23

---

## 11. Phase Log

Newest at the bottom.

```
### [YYYY-MM-DD] Phase N: title
- Done:
- Files changed:
- Database changes:
- How it was tested:
- Deviations from plan and why:
- Known issues:
- Next:
```

### [2026-12-23] Phase 0: Setup
- Done: Created project folder structure, `.gitignore`, initialized git repo, wrote `database/schema.sql`, `config/config.example.php`, `config/config.php` (git-ignored), `includes/db.php`, `.htaccess` rules (root, `config/`, `database/`, `includes/`, `uploads/`), `README.md`, and Phase 0 `index.php` status check.
- Files changed: `.gitignore`, `.htaccess`, `README.md`, `index.php`, `config/.htaccess`, `config/config.example.php`, `database/.htaccess`, `database/schema.sql`, `database/migrations/.gitkeep`, `includes/.htaccess`, `includes/db.php`, `uploads/.htaccess`, `uploads/.gitkeep`, `IMPLEMENTATION_PLAN.md`
- Database changes: Added `database/schema.sql` with `user`, `settings`, `dtr_days`, `dtr_breaks`, `journals`, `documents`, `appraisals` tables (`utf8mb4`).
- How it was tested: Ran `C:\xampp\php\php.exe -l` on `index.php`, `includes/db.php`, `config/config.php`, `config/config.example.php` (all passed with no syntax errors) and `git status -s` to confirm `config/config.php` is ignored. Live Apache/MySQL check on XAMPP pending developer verification.
- Deviations from plan and why: Workspace directory is `OJT-Tracker-2` instead of `ojt-tracker`; `config.example.php` and `README.md` reflect `/OJT-Tracker-2`. Added `theme`, `accent_color`, `reduce_motion` columns to `settings`, and `sub_checklist`, `is_hidden` to `documents` in `schema.sql` to match §6 specifications.
- Known issues: None.
- Next: Developer imports `database/schema.sql` and verifies `http://localhost/OJT-Tracker-2/` in browser; then proceed to Phase 1 (Account and security).

### [2026-12-23] Phase 1: Account and security
- Done: Added git `origin` remote (`https://github.com/Zediaz2/OJT-Tracker-2.git`). Built session-based auth guard, CSRF token generation/verification, JSON/upload helpers, `api/auth.php` (status, single-account setup, login, logout), `api/account.php` (profile update, password change, avatar upload/remove), `includes/layout.php`, `assets/js/api.js`, `pages/setup.php`, `pages/login.php`, `pages/account.php`, `pages/dashboard.php` placeholder, updated `index.php` router, and added CLI-only `database/reset-password.php`.
- Files changed: `index.php`, `includes/helpers.php`, `includes/csrf.php`, `includes/auth_guard.php`, `includes/layout.php`, `api/auth.php`, `api/account.php`, `assets/js/api.js`, `pages/setup.php`, `pages/login.php`, `pages/account.php`, `pages/dashboard.php`, `database/reset-password.php`, `IMPLEMENTATION_PLAN.md`
- Database changes: None (uses `user` and `settings` tables from Phase 0 `schema.sql`).
- How it was tested: Ran `C:\xampp\php\php.exe -l` across all 15 `.php` files (all passed with no syntax errors). Live browser/DB acceptance check on XAMPP pending developer verification.
- Deviations from plan and why: Added a minimal `pages/dashboard.php` placeholder as the authenticated redirect target and basic shared styling in `includes/layout.php` ahead of Phase 2's full design system.
- Known issues: None.
- Next: Verify Phase 1 acceptance checks on XAMPP (logged-out redirects, setup lock after first account, account page updates), then proceed to Phase 2 (Design system and layout).

---

## 12. Side Updates

Anything outside the phase plan: developer's manual edits, hotfixes, design tweaks, new requests.

```
### [YYYY-MM-DD] SU-001: title
- Made by: Developer / Agent
- What changed:
- Why:
- Files changed:
- Affects phase(s):
- Plan sections updated:
```

### [2026-12-23] Phase 0: Setup
- Done: Created project folder structure, `.gitignore`, initialized git repo, wrote `database/schema.sql`, `config/config.example.php`, `config/config.php` (git-ignored), `includes/db.php`, `.htaccess` rules (root, `config/`, `database/`, `includes/`, `uploads/`), `README.md`, and Phase 0 `index.php` status check.
- Files changed: `.gitignore`, `.htaccess`, `README.md`, `index.php`, `config/.htaccess`, `config/config.example.php`, `database/.htaccess`, `database/schema.sql`, `database/migrations/.gitkeep`, `includes/.htaccess`, `includes/db.php`, `uploads/.htaccess`, `uploads/.gitkeep`, `IMPLEMENTATION_PLAN.md`
- Database changes: Added `database/schema.sql` with `user`, `settings`, `dtr_days`, `dtr_breaks`, `journals`, `documents`, `appraisals` tables (`utf8mb4`).
- How it was tested: Ran `C:\xampp\php\php.exe -l` on `index.php`, `includes/db.php`, `config/config.php`, `config/config.example.php` (all passed with no syntax errors) and `git status -s` to confirm `config/config.php` is ignored. Live Apache/MySQL check on XAMPP pending developer verification.
- Deviations from plan and why: Workspace directory is `OJT-Tracker-2` instead of `ojt-tracker`; `config.example.php` and `README.md` reflect `/OJT-Tracker-2`. Added `theme`, `accent_color`, `reduce_motion` columns to `settings`, and `sub_checklist`, `is_hidden` to `documents` in `schema.sql` to match §6 specifications.
- Known issues: None.
- Next: Developer imports `database/schema.sql` and verifies `http://localhost/OJT-Tracker-2/` in browser; then proceed to Phase 1 (Account and security).

### [2026-12-23] Phase 1: Account and security
- Done: Added git `origin` remote (`https://github.com/Zediaz2/OJT-Tracker-2.git`). Built session-based auth guard, CSRF token generation/verification, JSON/upload helpers, `api/auth.php` (status, single-account setup, login, logout), `api/account.php` (profile update, password change, avatar upload/remove), `includes/layout.php`, `assets/js/api.js`, `pages/setup.php`, `pages/login.php`, `pages/account.php`, `pages/dashboard.php` placeholder, updated `index.php` router, and added CLI-only `database/reset-password.php`.
- Files changed: `index.php`, `includes/helpers.php`, `includes/csrf.php`, `includes/auth_guard.php`, `includes/layout.php`, `api/auth.php`, `api/account.php`, `assets/js/api.js`, `pages/setup.php`, `pages/login.php`, `pages/account.php`, `pages/dashboard.php`, `database/reset-password.php`, `IMPLEMENTATION_PLAN.md`
- Database changes: None (uses `user` and `settings` tables from Phase 0 `schema.sql`).
- How it was tested: Ran `C:\xampp\php\php.exe -l` across all 15 `.php` files (all passed with no syntax errors). Live browser/DB acceptance check on XAMPP pending developer verification.
- Deviations from plan and why: Added a minimal `pages/dashboard.php` placeholder as the authenticated redirect target and basic shared styling in `includes/layout.php` ahead of Phase 2's full design system.
- Known issues: None.
- Next: Verify Phase 1 acceptance checks on XAMPP (logged-out redirects, setup lock after first account, account page updates), then proceed to Phase 2 (Design system and layout).

**Developer shortcut:** tell the agent "log side update: ..." and it writes the entry.

---

## 13. Backlog
- Holiday and absence marking
- Tardiness tracking against a set schedule
- Auto-filled letters and consent forms from the STI templates
- Integration Paper draft builder
