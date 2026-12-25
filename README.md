# OJT Tracker — Setup & User Guide

A private, localhost-only OJT tracker for an STI student trainee. Everything runs locally on your laptop using **XAMPP** (no internet required once installed, and no one else on Wi-Fi can access your data).

---

## Part 1: Setting Up on Your Laptop (First Time Only)

### Step 1: Install XAMPP
1. Download and install **XAMPP** (PHP 8.2+) for Windows from https://www.apachefriends.org/.
2. Open the **XAMPP Control Panel**.
3. Click **Start** next to **Apache** and **Start** next to **MySQL** (both should turn green).

### Step 2: Copy the Project Folder
1. Place the `OJT-Tracker-2` folder inside XAMPP's `htdocs` folder:
   ```text
   C:\xampp\htdocs\OJT-Tracker-2\
   ```
   > **Note:** Make sure the folder is named `OJT-Tracker-2` (or if you rename it, update `base_path` in Step 3).

### Step 3: Create Your Config File
1. Open `C:\xampp\htdocs\OJT-Tracker-2\config\`.
2. Make a copy of `config.example.php` and rename the copy to **`config.php`**.
3. Open `config.php` — for a standard XAMPP install, the default settings already work out of the box:
   - `host`: `127.0.0.1`
   - `name`: `ojt_tracker`
   - `user`: `root`
   - `pass`: *(empty)*
   - `base_path`: `/OJT-Tracker-2` *(change this only if you renamed the folder)*

### Step 4: Open the App & Create Your Account
1. Open Chrome or Edge and go to:
   ```text
   http://localhost/OJT-Tracker-2/
   ```
2. On first visit, the app **automatically creates** the database and all required tables for you (no manual SQL import needed).
3. You will be taken to the **First-Run Setup** page:
   - Enter your **First Name**, **Last Name**, **Middle Initial**, **Email**, and a **Password** (minimum 8 characters).
   - Click **Create Account**.
   - Once your account is created, setup locks permanently so no second account can be created.

### Step 5: Configure Your OJT Settings
1. After logging in, click **Settings** in the left sidebar (it opens as a modal).
2. Fill in your details:
   - **OJT Details:** Host Company, Department, Supervisor Name & Designation, Required Hours (e.g. `486`), Start Date, Term, and your **Work Days** (e.g. Mon–Fri).
   - **Journal Profile:** STI Campus, Program (e.g. BSIT, BSCpE), Year Level, Section, Journal Title, and upload your **STI / Header Logo** (minimum 200×80 px).
   - **Document Conditions:** Check **Minor** and/or **Has Training Fee** if applicable — this automatically selects the right STI consent form in your Documents checklist.
   - **Appearance:** Choose **Dark Navy** or **Light** theme, accent color, or **Reduce Motion**.
3. Click **Save Settings**.

---

## Part 2: How to Use Each Module

### 1. Dashboard
Your home overview showing:
- **OJT Hours Progress:** Animated progress ring with Rendered, Required, and Remaining hours.
- **Today's Status:** Live timer and quick **Time In / Start Break / End Break / Time Out** buttons.
- **Key Stats:** Days attended, average hours per day, **Estimated End Date** (based on your average hours and selected work days), and your **Next Appraisal** milestone (25%, 50%, 75%, 100%).
- **Weekly Hours Chart, Journals & Documents Summary, and Recent DTR Entries.**

### 2. Daily Time Record (DTR)
- Click **Time In** when you start work, **Start Break / End Break** for lunch/breaks, and **Time Out** when you finish (it asks for confirmation first).
- **Daily Notes:** Write what you worked on each day and click **Save Notes** — you can import these directly into your Weekly Journal later.
- **Manual Entry / Edit:** Forgot to punch or need to fix a time? Click **+ Manual Entry** or **Edit** on any row, enter the times, and provide an **Edit Reason**.
- **Export / Print:** Filter by month, click **Print Monthly DTR**, or click **Export CSV**.

### 3. Weekly Journal (`FT-CRD-167-00`)
- **Left Side (Editor):**
  - Pick the **Week Start**, add an optional **Journal Title**, and write your **Weekly Accomplishments** using the Rich Text Editor (Bold, Italic, Underline, alignment, bullet/numbered lists, headings).
  - Click **Import daily notes** to pull that week's DTR notes into the editor.
  - Changes **autosave** automatically (watch the badge at the top), and a warning appears if your text gets too long for one A4 page.
  - **Documentation Photos:** Drag & drop or click to attach photos of your work/outputs, add captions, and preview them.
- **Right Side:**
  - Top card shows your auto-filled trainee/school/company details and lets you upload or remove a **Signed Hardcopy Scan** (optional).
  - Bottom card lists all your **Saved Weekly Journals** as cards with **Export**, **Edit**, and **Delete** buttons.
- **Print / Save as PDF:**
  - Click **Print / Save as PDF** (or **Export** on any card).
  - **Page 1** formats your journal in the official STI `FT-CRD-167-00` layout with your DTR hours auto-filled.
  - **Page 2** prints your attached documentation photos cleanly in a 2-column grid with captions.
  - In the browser print dialog, choose **Save as PDF** (or select your printer).

### 4. Documents Checklist
- Tracks all **Pre-OJT**, **During OJT**, and **After OJT** STI & company requirements.
- Automatically shows the right consent form based on your **Minor** and **Training Fee** settings.
- Update statuses (`Not started`, `In progress`, `Submitted`, `Completed`, `N/A`), check off **Integration Paper** sub-items, upload scanned copies (only accessible while logged in), hide items you don't need, or add custom items.

### 5. Account & Password Reset
- Click **Account** in the sidebar to update your name, email, password, or upload an avatar (up to 15 MB).
- **If you ever forget your password:** Open Command Prompt / PowerShell in `C:\xampp\htdocs\OJT-Tracker-2` and run:
  ```powershell
  C:\xampp\php\php.exe database\reset-password.php YourNewPasswordHere
  ```

### 6. Backup & Restore (Important!)
- Open **Settings** → click **Backup (.zip)** regularly to save a full copy of your database and all uploaded files/photos to your computer or cloud drive.
- If you ever move to a new laptop or reinstall XAMPP, select your `.zip` file and click **Restore** to bring everything back.

---

## Note Before Sending This Project to Someone Else
Do **not** include your personal `config/config.php` or your personal files inside `uploads/` (keep only `.htaccess` and `.gitkeep` in `uploads/`). That way, when she copies the folder and follows Part 1, she starts completely fresh with her own account and database.
