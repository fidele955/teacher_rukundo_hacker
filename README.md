# Future King LMS

Future King is a secure PHP/MySQL learning management system with student, teacher and administrator roles.

## Requirements

- XAMPP PHP 8.1+ with PDO MySQL
- MySQL 8 or MariaDB
- Apache

## Installation

1. Start MySQL and Apache from the XAMPP control panel.
2. Import `database/future_king_db.sql` in phpMyAdmin or with:
   `C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\php_project\database\future_king_db.sql`
3. Import `database/sample_subjects.sql` the same way to add the sample programming subjects, courses, exams, and practice questions.
4. Open `http://localhost/php_project/`.
5. The sample administrator is `admin` / `password`.

New student registrations remain in `pending` status until an administrator approves
them from **Student Accounts** in the admin area.

Students can track material completion by course, save bookmarks, view assignment and
exam deadlines, read administrator announcements, and update their name, email, and
password from the dashboard. Administrators publish announcements from **Announcements**.
For an existing database, run `database/student_features_migration.sql` once to create
the feature tables.

Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` environment variables in production. The sample password hash is the standard Laravel bcrypt sample and should be replaced; create a real administrator through MySQL or by registration and role update.

## Security Notes

- Protected routes require server-side role checks.
- Passwords use `password_hash()` and `password_verify()`.
- PDO prepared statements are used for database access.
- Forms use CSRF tokens.
- Login attempts are rate-limited.
- Uploads are MIME and size checked and stored outside the public document root where possible.
- Exam timers are enforced from the server-recorded attempt end time.
- Full-screen and tab events are monitoring signals, not a device lockdown.

Configure HTTPS and secure cookies for production. Keep database credentials outside public source control and test backups regularly.
