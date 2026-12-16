# Student Management System
PHP + MySQL + Bootstrap 5, with Student, Employer and Administrator portals.

## Requirements
- XAMPP with PHP 8.1 or newer (Apache + MySQL/MariaDB)
- Internet access in the browser (Bootstrap, icons and Chart.js load from cdn.jsdelivr.net)

## Run it with XAMPP
1. Copy the `sms` folder into `C:\xampp\htdocs\` (macOS: `/Applications/XAMPP/htdocs/`, Linux: `/opt/lampp/htdocs/`).
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open http://localhost/phpmyadmin, choose **Import**, and import `database/schema.sql`. It creates the `sms_db` database.
4. Import `database/seed.sql` the same way (sample data and logins).
5. Open http://localhost/sms/

macOS/Linux only: make uploads writable, e.g. `sudo chown -R daemon: sms/uploads` (use your Apache user).

## Database connection
Edit `config/database.php` if your MySQL user or password differ from the XAMPP default (`root`, empty).
Other options (session timeout, lockout, upload size) are in `config/config.php`.

## Sample accounts
| Portal | Email | Password | Note |
|---|---|---|---|
| Admin | admin@sms.test | Admin@123 | Super Admin |
| Admin | registrar@sms.test | Admin@123 | Limited role |
| Student | amina@sms.test | Student@123 | Has grades |
| Student | brian@sms.test | Student@123 | |
| Employer | hr@savannatech.test | Employer@123 | Approved |
| Employer | jobs@lakeview.test | Employer@123 | Waiting for approval |

**These passwords are public. Change or remove these accounts before real use.**

## Typical workflow
1. Admin adds departments, programs, courses, academic years and semesters.
2. Students register (or are added by the admin). Admin enrols them in courses and enters grades.
3. Employers register; the admin checks the document and approves them.
4. Employers post jobs; the admin approves each job (editing a job sends it back for approval).
5. Students apply with a CV; employers update the status or send an interview invitation.

## Folders
    admin/ student/ employer/   pages for each role
    auth/                       login, registration, password reset
    shared/                     messages, notifications, transcript, downloads, password
    includes/                   security, layout, forms, PDF/Excel export
    config/                     settings and database connection
    database/                   schema.sql, seed.sql
    uploads/public              profile pictures and logos
    uploads/private             CVs and verification documents (permission-checked downloads)
    tests/                      automated tests

## Behaviour worth knowing
- **Grading:** A 70-100 (4.0), B 60-69 (3.0), C 50-59 (2.0), D 40-49 (1.0), F below 40. Change in `grade_for()` in `includes/init.php`.
  GPA is per semester; CGPA is all graded courses, weighted by credits.
- **Password reset:** XAMPP cannot send email until you configure it. While testing on the same computer, the reset
  link is shown on screen. Set `SHOW_RESET_LINK_ON_LOCALHOST` to `false` before going live (important behind a proxy or tunnel).
- **Salaries** are shown in KES (`salary()` in `includes/jobs.php`).

## Before going live
Set a MySQL password, use HTTPS, turn off `display_errors`, configure email, delete `tests/` and the sample accounts,
and confirm that http://yoursite/sms/uploads/private/ is refused (needs Apache `AllowOverride All`, the XAMPP default).

## Tests
`tests/*.py` (needs Python with `requests` and `openpyxl`, and `php` on the PATH with `pdo_sqlite`):
`cd tests && python3 test_auth.py && python3 test_admin.py && python3 test_portals.py`.
They run against a temporary **SQLite** copy of the schema, not MySQL, so also click through once on XAMPP.
