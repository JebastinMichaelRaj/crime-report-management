# Crime Report Management System

A web application where **citizens file crime complaints online** and **police officers track and update investigations digitally**. Built with **PHP 8** and **MySQL** (PDO), no framework required.

## 1. What the system does

| Role | What they can do |
|---|---|
| **Citizen** | Register, sign in, file a complaint with evidence (JPG, PNG, PDF), add more evidence later, follow the investigation timeline, track a complaint with its reference number and email without signing in |
| **Police officer** | See assigned cases and the unassigned pool, take a case, change status, write public or internal notes, set priority, download evidence, export CSV |
| **Administrator** | Everything an officer can do, plus assign cases to officers, create officer accounts, change roles, disable accounts, read the audit log |

### Case lifecycle
`Submitted` -> `Under review` -> `Investigating` -> `Resolved` -> `Closed` (or `Rejected`).
Every change is stored as a timeline entry with the person, time and note. Internal notes are visible to staff only.

## 2. Advanced features

- **Role-based access control** with row-level scoping: a citizen only ever sees their own complaints, an officer sees assigned and unassigned cases (`scope()` in `includes/bootstrap.php`).
- **Security**: bcrypt password hashing, prepared statements everywhere, CSRF tokens on every form, output escaping, session ID regeneration at login, account lockout for 15 minutes after 5 failed logins, HttpOnly/SameSite cookies.
- **Secure evidence handling**: real MIME check with `finfo`, 5 MB limit, random stored file names, PHP execution blocked in `uploads/`, downloads only through `download.php` after an access check.
- **Dashboard** with live statistics, category chart and monthly trend (Chart.js).
- **Search, filters and pagination** by reference, title, location, status, category and priority. Critical cases sort first.
- **Public tracking page** that needs both the reference number and the filing email.
- **Audit log** of logins, filings, status changes, assignments, downloads, exports and role changes.
- **CSV export** with protection against spreadsheet formula injection.
- **Transactions** when a complaint and its first timeline entry are created.

## 3. Project structure

```
crime-report-management/
├── database/schema.sql      Tables: users, complaints, evidence, case_updates, audit_logs
├── database/upgrade_v2.sql  stations, notifications, map and 2FA columns
├── includes/
│   ├── bootstrap.php        Config, PDO, helpers, CSRF, access scope, upload handler
│   ├── header.php / footer.php
├── assets/style.css
├── uploads/                 Evidence files (execution blocked by .htaccess)
├── index.php                Landing page and quick tracking
├── register.php  login.php  logout.php  install.php
├── dashboard.php            Role-aware statistics and charts
├── complaint_new.php        File a complaint
├── complaints.php           List with search, filters, pagination
├── complaint_view.php       Case file, timeline, evidence, officer and admin actions
├── download.php             Protected evidence download
├── track.php                Public tracking
├── users.php  audit.php  export.php   Admin and staff tools
├── stations.php  workload.php         Multi-station and workload balancing (admin)
├── notifications.php                  In-app notifications
├── security.php  verify_2fa.php       Two-factor login
├── report.php  includes/pdf.php       PDF case reports
└── sample-output.html       Static preview of the project output
```

## 4. Database design

- `users` (role: citizen / officer / admin, lockout fields)
- `complaints` (reference number, category, priority, status, `citizen_id`, `assigned_to`)
- `evidence` (many files per complaint)
- `case_updates` (timeline, with `is_internal` flag)
- `audit_logs`

Relations: a citizen has many complaints, an officer has many assigned complaints, a complaint has many evidence files and many timeline entries.

## 5. Setup

1. Install XAMPP, WAMP or any stack with **PHP 8.1+** and **MySQL/MariaDB**. Enable the `fileinfo` and `pdo_mysql` extensions (on by default in XAMPP).
2. Copy the folder into `htdocs` (or your web root).
3. Import the database **in this order**: `database/schema.sql`, then `database/upgrade_v2.sql` (phpMyAdmin Import, or `mysql -u root -p < file.sql`). The upgrade adds stations, map coordinates, notifications and two-factor login, and creates one default station.
4. Edit the `DB_*` constants at the top of `includes/bootstrap.php` if your credentials differ.
5. Visit `http://localhost/crime-report-management/install.php` to create the first administrator, then **delete `install.php`**.
6. Sign in as admin. Open **Stations** to add or rename your police stations, then **Users** to add officers (each officer belongs to one station).
7. Register a citizen account from the home page and file a test complaint.

Existing v1 installs: just import `upgrade_v2.sql` once. Existing officers are placed in the default station.

Make sure the `uploads/` folder is writable by the web server. For production, use HTTPS and move `uploads/` outside the web root.

## 6. Typical walkthrough

1. A citizen files "Two-wheeler stolen" and receives `CRM-2026-XXXXXX`.
2. The admin assigns it to an officer (or an officer takes it from the pool).
3. The officer sets the status to *Investigating* and adds notes, some internal.
4. The citizen sees public updates on the case page, or on the tracking page without signing in.
5. The officer marks it *Resolved*, then *Closed*. The admin exports reports as CSV.

## 7. Sample output

Open `sample-output.html` in a browser to see the admin dashboard and a case file with sample data.

## 8. Version 2 features (the former future-work list)

### 8.1 Multi-station support
Admins manage stations on **Stations**. Citizens choose the police station when filing. Officers only see cases from their own station (plus cases assigned to them). Admins see all stations and can only assign a case to officers of the case's station.

### 8.2 Officer workload balancing
Open cases are scored by priority (critical 4, high 3, medium 2, low 1). With `AUTO_ASSIGN = true` in `includes/bootstrap.php`, every new complaint goes to the officer with the lowest score at that station. Admins can also click **Auto-assign by workload** on a case, or **Assign all by workload** on the **Workload** page, which also shows each officer's load.

### 8.3 Map-based location picker
Citizens drop a pin on an OpenStreetMap map (Leaflet) or use their current location when filing. Latitude and longitude are stored with the complaint and shown on the case page and in the PDF report. The map libraries and tiles load from the internet.

### 8.4 Email and SMS notifications
Every important event creates an in-app notification (bell with an unread count, page **Notifications**): complaint received, officer assigned, status updates (internal notes never notify the citizen), new complaint waiting for an officer.
- **Email**: set `MAIL_ENABLED = true` and `MAIL_FROM` in `includes/bootstrap.php`. PHP's `mail()` must be configured (for XAMPP, set up `sendmail`/SMTP in `php.ini`).
- **SMS**: set `SMS_API_URL` and `SMS_API_KEY` for your SMS provider. The request is a POST with `key`, `to` and `message`. Adjust `sms_send()` if your provider uses different field names.

### 8.5 PDF case reports
**Download PDF report** on any case file creates a PDF with details, description, evidence list and the full timeline. It uses a small built-in PDF writer (`includes/pdf.php`), so no Composer packages are needed. Citizens get a report without internal notes; staff get internal notes marked INTERNAL.

### 8.6 Two-factor login (TOTP)
Open **Security**, set up an account in Google Authenticator, Authy or Microsoft Authenticator using the shown key, and confirm with a code. After that, sign-in asks for a 6-digit code after the password (5 wrong attempts cancel the sign-in). Turning it off needs the password and a current code. Officers and admins should switch it on.

## 9. Ideas for next steps

Assigning cases between stations, SLA reminders for stale cases, QR codes for the 2FA key, multi-language interface, anonymous tip submission.
