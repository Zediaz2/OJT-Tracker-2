# OJT Tracker

Single-user, localhost-only OJT tracker for an STI student trainee.
Built with HTML5, CSS3, vanilla JavaScript (ES modules), PHP, and MariaDB/MySQL on XAMPP.

## XAMPP Setup Steps

1. **Place the project in XAMPP `htdocs`**
   - Folder: `C:\xampp\htdocs\OJT-Tracker-2\` (or `ojt-tracker/`).
   - Start **Apache** and **MySQL** in the XAMPP Control Panel.

2. **Create the database**
   - Open phpMyAdmin at `http://localhost/phpmyadmin`.
   - Import `database/schema.sql`, or run via MySQL CLI:
     ```powershell
     C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
     ```

3. **Configure database credentials**
   - Copy `config/config.example.php` to `config/config.php`.
   - Update `db.host`, `db.name`, `db.user`, `db.pass`, and `app.base_path` if needed.
   - `config/config.php` is git-ignored and blocked from direct browser access by `.htaccess`.

4. **Verify in your browser**
   - Open `http://localhost/OJT-Tracker-2/`.
   - Confirm the database connection succeeds.
   - Confirm `http://localhost/OJT-Tracker-2/config/config.php` returns `403 Forbidden`.

## Security Notes

- Access is restricted to `localhost` via `Require local` in `.htaccess`.
- `uploads/` disables PHP execution and directory listing.
- Never commit `config/config.php`, `uploads/`, or database dumps.
