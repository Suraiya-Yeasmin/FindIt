# FindIt – Smart Lost & Found Management System

> **Lost Something? Find It. Return Something? Make Someone's Day.**

FindIt is a PHP and MySQL web application for reporting lost and found belongings, searching listings, suggesting possible matches, submitting ownership claims, and moderating reports through an administrator panel. It is designed as a university Web Engineering course project.

## Technology stack

- Frontend: HTML5, CSS3, JavaScript, Bootstrap 5, Font Awesome
- Backend: PHP 8+ (PDO)
- Database: MySQL / MariaDB (InnoDB, utf8mb4)
- Local environment: XAMPP (Apache + MySQL)

## Accounts and administrator setup

There is no public administrator registration and no default administrator password. Create the single administrator using the CLI installer after importing the database. The installer refuses to create an administrator if one already exists. A unique generated database key also prevents a second admin row.

The database includes sample student accounts for demonstration. Change or remove demo credentials before any public deployment.

## Installation on XAMPP (Windows)

1. Install XAMPP with PHP 8+ and MySQL/MariaDB.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Extract the project folder to `C:\xampp\htdocs\FindIt`. The main `index.php` should be at `C:\xampp\htdocs\FindIt\index.php`.
4. Open `http://localhost/phpmyadmin`.
5. Select **Import**, choose `FindIt/database/database.sql`, and import it. The script creates the `findit_db` database.
6. Open `includes/config.php` and confirm the database settings. Default XAMPP settings are `localhost`, database `findit_db`, username `root`, and an empty password.
7. Ensure `assets/uploads/` is writable by Apache. Keep script execution disabled in that directory.
8. Visit `http://localhost/FindIt/`.

### Important database warning

`database/database.sql` is a **fresh-install/reset script**. It contains `DROP TABLE IF EXISTS` and will erase existing FindIt tables and records when re-imported. Export a backup from phpMyAdmin before importing it again. Never re-import it after you have entered real project data unless you intentionally want to reset the database.

## Main workflows to demonstrate

1. Register using a valid student ID and exact official roster name. The student must consent to face-image collection or choose manual verification.
2. Submit a Lost item report.
3. Sign in as a different user and submit a matching Found item report.
4. Open the possible-match suggestion and explain that the score is a rule-based suggestion, not proof of ownership.
5. Submit a claim with identifying details.
6. Sign in as the administrator and review student enrollment approvals and claims.
7. Approve or reject the claim and show the resulting status and notifications.
8. Review the admin statistics and audit log.

A suggested end-to-end walkthrough and presentation checklist are available in `docs/DEMO-AND-SUBMISSION-CHECKLIST.md`.


## Student-ID restricted registration

Self-registration is restricted to the 38 student IDs supplied for this FindIt deployment. A registration succeeds only when the submitted University ID exists in `approved_students`, the submitted official name matches that roster entry (case-insensitive, whitespace-normalized), and that ID has not already been used. Each approved ID can create one account only. Gmail is a contact/login address only; no SMTP or OTP verification is used. New accounts start with `approval_status='pending'`.

For a **fresh installation**, import the updated `database/database.sql`; it creates and seeds the `approved_students` whitelist. For an **existing installation**, back up the database and run `database/migrations/002_student_id_whitelist.sql` once after the previous location migration. Do not run the migration more than once. The roster is intentionally not shown publicly. Administrators should update the whitelist only when the university confirms a student change.

The official roster name and student ID are locked on the user profile after registration. A student who has already registered should use the login page rather than attempting to register again.

## Project structure

```text
FindIt/
├── index.php, browse.php, item-details.php, about.php, contact.php, faq.php
├── auth/          Registration, login, logout
├── user/          User dashboard, reports, claims, messages, profile
├── admin/         Admin dashboard, users, items, claims, categories, moderation
├── actions/       POST/AJAX handlers
├── includes/      Configuration, PDO, shared functions, layout components
├── assets/        CSS, JavaScript, favicon, uploaded item images
├── database/      MySQL schema and demonstration data
├── docs/          ER diagram and project documentation
└── tests/         HTTP end-to-end test suite
```

## Secure student enrollment changes

- Gmail SMTP, App Password configuration, OTP registration and the OTP verification endpoint have been removed.
- Registration requires official name, University ID, Gmail contact address, password confirmation, and informed consent.
- The browser captures a face photo, previews it, and allows retaking. A manual verification path is available when camera access fails.
- Images are encrypted at rest with AES-256-GCM and stored outside `htdocs` in `C:\\xampp\\findit_private\\biometric`. The 32-byte key is stored in `C:\\xampp\\findit_private\\biometric.key`; back it up securely and never commit it.
- Only authenticated administrators can decrypt and view enrollment images. Images are not stored under the public uploads directory. Administrators can permanently delete an image from the approval queue.
- Face photos are not treated as proof of identity. The administrator must compare the image and official records, or complete in-person verification.
- The project does not currently perform automated face detection or biometric matching. The browser checks image format/dimensions only; this is not equivalent to confirming a face is present. No insecure image-similarity matching is used. If automated face detection becomes mandatory, integrate a maintained detector (for example, MediaPipe Tasks Vision Face Detector) with pinned local assets and model files, then test false positives/negatives and privacy implications before deployment.
- The database permits only one administrator through a unique generated column on `users.role`. There is no public admin registration.
- Student approval is available only in `admin/approvals.php`, with an explicit manual-review confirmation. The admin queue records actions in both `student_admin_audit` and the existing `admin_logs`.
- Login accepts University ID or email, rejects pending/rejected/suspended users, regenerates the session ID, applies CSRF checks and session inactivity expiry, and logout is POST-only.
- The face consent version is stored with the enrollment record. Define and publish a full retention/privacy policy before collecting real biometric data.

## Existing database migration

Back up the database first. For an existing installation, apply migrations in order if not already applied: `001_add_item_coordinates.sql`, `002_student_id_whitelist.sql`, `003_gmail_otp_admin_approval.sql` (historical schema prerequisite only), `004_private_live_location_sharing.sql`, then `005_secure_student_enrollment.sql` and `006_persistent_login_rate_limit.sql`. Migration 005 adds the one-admin constraint and biometric/audit tables, then drops the obsolete OTP staging table. Migration 006 adds persistent login throttling. It does not drop FindIt item/user tables. If more than one administrator already exists, consolidate to one before applying migration 005 or the unique constraint will fail.

Rollback: restore the database backup for a full rollback. To remove only the enrollment feature after deployment, first stop registration, securely delete biometric files and key as required by your retention policy, then drop `student_admin_audit` and `student_biometrics`, remove the generated admin key/index/column, and restore the prior auth files. Do not delete biometric keys while encrypted records must remain readable.

## Manual test checklist

- Register a student with an approved roster name/ID; verify `approval_status=pending`.
- Re-register the same University ID; confirm the unique constraint/application check blocks it.
- Capture an image, preview it, retake it, submit; verify the encrypted file exists outside `htdocs`.
- Deny camera permission; choose manual verification and submit; verify `verification_status=manual_review`.
- Attempt login while pending; verify the pending-approval message.
- Approve from the admin queue after manual comparison; confirm student login works.
- Reject an application; confirm login is blocked with a rejection message.
- Suspend an approved student; confirm login is blocked. Reactivate and retest.
- Open admin URLs while signed out and while logged in as a student; verify denial.
- Run `php scripts/install-admin.php --create-admin` a second time; verify it refuses.
- Test lost/found reporting, search/filter, claims, claim management, moderation, analytics and activity logs with the existing sample data.

## Security controls implemented in the codebase

- Password hashing and verification
- PDO prepared statements
- CSRF token validation for state-changing requests
- Output escaping to reduce XSS risk
- Session cookie hardening and session ID regeneration
- Role and ownership checks on protected operations
- File upload type/size validation and randomized filenames
- Generic error pages and server-side validation

Security should still be reviewed and tested in the actual XAMPP environment before any public deployment.

## Automated test suite

The project includes `tests/e2e_test.py`, an HTTP-level test suite that exercises registration, authentication, reporting, matching, claims, notifications, and admin workflows.

Prerequisites:

```bash
pip install requests pillow
```

Run the application in XAMPP, import a fresh demo database if needed (see the destructive-import warning), then run:

```bash
python tests/e2e_test.py http://localhost/FindIt
```

The test script also uses the MySQL command-line client with the default XAMPP `root`/empty-password setup. If your local database credentials differ, update the test helper before running it. Record the actual pass/fail output in your submission report; do not claim tests passed unless you have run them.

## Before course submission

- Replace the generic campus locations with locations relevant to your institution, if appropriate.
- Add your real team/member and course details to the report and presentation.
- Use your own screenshots from the running application.
- Verify the demo accounts and all workflows on your own machine.
- Test the layout at desktop and mobile widths.
- Do not publish real personal data or private contact information in demonstration records.
- Keep the included demo credentials restricted to local demonstration use.

## Current limitations

- Matching is rule/keyword-based; it does not compare images or understand every synonym.
- Notifications are in-app rather than email/SMS push notifications.
- Bootstrap, Font Awesome, and fonts are loaded from CDNs, so full styling requires internet access.
- Testimonials and seed records are demonstration content.
- Seed item records do not include uploaded photographs; add suitable demo images through the application before presenting.

## Appearance customization
The top navigation includes an Appearance menu with five themes (Classic Blue, Emerald, Violet, Rose, and Dark) and font-size controls (85%–120%). Preferences are saved locally in the browser and can be restored with **Reset appearance**. See `docs/APPEARANCE-CUSTOMIZATION.md`.

## Location maps (new)

FindIt now supports map pins on Lost/Found reports, one-time browser GPS selection, an Explore Map page, lost/found markers, and nearby-radius filtering. The default map engine is Leaflet + OpenStreetMap, so the map works without a Google API key. To enable Google Maps, create a Google Maps JavaScript API key in Google Cloud, enable billing and the Maps JavaScript API, restrict the key to your local/deployed website referrers, then set `FINDIT_GOOGLE_MAPS_API_KEY` in your PHP environment (or set `GOOGLE_MAPS_API_KEY` in `includes/config.php`). Never commit an unrestricted production API key. For a quick local test, replace the empty fallback in `includes/config.php` with `define('GOOGLE_MAPS_API_KEY', 'YOUR_RESTRICTED_KEY');` and keep the key restricted to `http://localhost/FindIt/*` (and `http://127.0.0.1/FindIt/*` if you use that address).

### Existing database upgrade
If you already have a FindIt database, back it up and run `database/migrations/001_add_item_coordinates.sql` exactly once in phpMyAdmin. For a fresh install, the updated `database/database.sql` already includes the coordinate columns. Public map markers are rounded to three decimal places for privacy. Older reports without coordinates continue to work and appear in Browse Items, but do not have map pins until edited and pinned.

Location access requires localhost or HTTPS and the user's explicit browser permission. FindIt does not continuously track users; current location is used only after the user presses the location button.


## Gmail OTP and administrator approval (new)
New student registrations follow this sequence:
1. The submitted full name and student ID must match the approved student roster.
2. A six-digit OTP is sent to the student's Gmail address. It expires after five minutes and is limited to five verification attempts.
3. After OTP verification, the account is created with `approval_status = pending`.
4. An administrator approves or rejects the registration from **Admin → User Management**. Pending and rejected accounts cannot log in.
5. Existing demo/admin accounts remain approved by default.

### Gmail SMTP configuration
Use a Gmail **App Password**, not your normal Gmail password. Enable 2-Step Verification on the Gmail account first, then create an App Password in your Google Account security settings. Configure these environment variables for the PHP/Apache process:

- `FINDIT_SMTP_USER` — the Gmail address used to send verification messages.
- `FINDIT_SMTP_APP_PASSWORD` — the 16-character Google App Password (spaces may be omitted).
- Optional: `FINDIT_SMTP_HOST` (default `smtp.gmail.com`), `FINDIT_SMTP_PORT` (default `587`), `FINDIT_SMTP_FROM_NAME` (default `FindIt`).

Do not commit SMTP credentials to GitHub or place them in public source files. If the SMTP variables are missing or email delivery fails, registration will not proceed.

### Upgrade an existing database
Back up `findit_db`, then run `database/migrations/003_gmail_otp_admin_approval.sql` **once** in phpMyAdmin. Fresh installations should import the updated `database/database.sql` instead. The migration creates the OTP staging table and adds `approval_status`; existing users are marked approved by default.


## Admin Login and Private Live Location (v1.3)
- Registration and login pages now include a dedicated Admin Login entry. It uses the same secure login backend; only accounts with the database role `admin` are redirected to the admin dashboard.
- After a claim is approved, the finder can optionally share live GPS coordinates with the approved claimant. The claimant can open Google Maps directions. Sharing is restricted to those two users, expires after 60 minutes, and can be stopped by the finder.
- Apply `database/migrations/004_private_live_location_sharing.sql` once in phpMyAdmin. Do not re-import `database.sql` on an existing installation.
- Browser geolocation requires permission and a secure context (localhost is allowed). Keep the location-sharing page open for live updates.
