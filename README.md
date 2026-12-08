# Mavambo SchoolOS

PHP/MySQL school administration portal for Zimbabwean secondary schools. It is being built module by module: account security, learner records, academics, attendance, fees and finance, communications, reports, and school configuration.

## Local development

This computer has XAMPP 8.2.12 and MariaDB 10.4.32 running on port 3306. MariaDB is the MySQL-compatible database shipped with XAMPP. If another database process already owns port 3306, keep that server running and do not start a second XAMPP MySQL service.

On Windows, double-click `Start Mavambo Portal.vbs` to start the PHP server with `public` as its web root and open `http://127.0.0.1:8000`. Only portal entry points, actions and static assets are web-accessible; PHP pages, database scripts, configuration and logs remain outside the web root. It checks the configured database host/port and shows a message if XAMPP MySQL or PHP needs attention. Start the MySQL service from the XAMPP Control Panel first. If an older PHP server is already on port 8000, stop it before restarting Mavambo with the protected web root. The PowerShell implementation is in `start-portal.ps1` for review. On first open, create the school administrator account in the browser. Use a unique password of at least 12 characters; do not share it.

To start manually, run `php -S 127.0.0.1:8000 -t public server-router.php` from this directory. Keep the web root set to `public` so database, logs and configuration files cannot be served directly.

After signing in, configure the school profile, term calendar and class groups. Mark exactly one term as current before enrolling learners or confirming a CSV import; the portal will not guess a term when the calendar is unset. Create each form/stream class before enrolling learners into it. Leave the stream blank for a single unstreamed form.

For a fresh database, import `database/schema.sql`. Existing installations apply any missing scripts in order from `database/migrations/`. Library, welfare, admissions, inventory, ZIMSEC examination entries, staffing, payroll, boarding, sign-in rate limits, transport, activities, operating expenses and annual census data add migrations `010_library.sql` through `023_school_census_facilities.sql`. In phpMyAdmin, select `mavambo_school`, open **Import**, choose each missing file in order, then press **Import**. These scripts use `IF NOT EXISTS` for their tables.

Connection values can be set with `SCHOOL_DB_HOST`, `SCHOOL_DB_PORT`, `SCHOOL_DB_NAME`, `SCHOOL_DB_USER`, and `SCHOOL_DB_PASSWORD`. A git-ignored `config.local.php` can hold local development credentials. Environment variables take precedence.

## Deploying on Vercel

Vercel must run PHP for this project; it cannot serve PHP source as a static file. The repository includes a FrankenPHP `Dockerfile` and `Caddyfile`; Vercel detects a root-level Dockerfile and selects the **Container** preset when no other framework preset is active. Keep the Vercel project root at the repository root and redeploy the latest commit. If the project already has another preset, switch its Framework Preset to **Container**. The public document root is `/app/public`; the PHP app itself stays outside that web root.

Before enabling real school accounts, provision a managed MySQL/MariaDB database that accepts connections from the deployment, import `database/schema.sql` and every required migration, and add these as encrypted Vercel Project Environment Variables for **Production** (and Preview only if needed): `SCHOOL_DB_HOST`, `SCHOOL_DB_PORT`, `SCHOOL_DB_NAME`, `SCHOOL_DB_USER`, and `SCHOOL_DB_PASSWORD`. Do not use `127.0.0.1`, XAMPP's local database, or the `root` account: in Vercel, localhost refers to the deployed container. Use a restricted database account and a strong password. Set `SCHOOL_APP_ENV=production`; only set `SCHOOL_SETUP_KEY` temporarily if the empty database requires first-admin setup, then remove it. Redeploy after changing environment variables.

Vercel's container filesystem is temporary and each PHP container has its own file sessions. Configure a shared, durable session store before relying on logins at scale; the current app uses PHP file sessions, so this deployment is suitable for a technical preview until session storage is made shared. Keep private records and backups in managed database/object storage, not in the container. HTTPS is supplied by Vercel; production mode marks the session cookie secure. Never commit database credentials, backups, or real learner data.

## Current modules

- Secure first-administrator setup, password login with session and database-backed rate limits, logout, role checks, session hardening, CSRF protection, browser security headers and private/no-store dynamic responses
- Role-scoped teacher dashboard learner and attendance totals based on current class/subject assignments; fee totals appear only for roles with fee access
- Administrator-only filtered audit log for record changes, sensitive learner/attendance/finance exports, actors, timestamps and collapsed event details
- Staff accounts with role assignment, initial and reset-password change enforcement, active-administrator protection during concurrent role changes and school profile settings
- Staff daily attendance register with check-in/out times, leave requests, leadership approval, overlap checks and review history
- Confidential school payroll with USD/ZiG salary settings, non-overlapping draft periods, itemized earnings/deductions, a preparer who cannot approve their own run, payment by someone other than the approver, payment references and staff-only paid payslips
- Boarding rooms/dormitories, gender-aware active learner allocation, capacity checks, room moves and retained move-out history; consented guardians can view linked learner boarding details
- Fleet vehicles, inspection/insurance dates, route stops/times, seat-limited learner assignments, move history and daily outbound/return bus registers; guardians see only linked learner routes and recent register updates
- Co-curricular sports, clubs and academic/cultural/service groups; learner membership, capacity limits, meetings/fixtures/trips, attendance and results; teachers manage only activities assigned to them as patron, while guardians see linked learner participation
- Learner directory with search, filters, pagination, profiles, create/update, status changes, class history and CSV export; CSV bulk import with template download, row validation, duplicate checks, preview, and all-or-nothing enrolment creation
- Administrator/head class progression for selected cohorts, tied to destination school-term dates and configured destination classes, with retained class history and Form 6 completion
- Parent/legal guardian contact and consent recording; changing/removing linked contact details or moving consent away from Granted revokes the old portal link and requires verification/relinking before access can be restored
- Academic setup for Forms 1–6, optional class streams, teacher/class-subject assignments, O-Level/A-Level subject catalog and school terms; enrolment requires exactly one configured current term, and concurrent term changes are serialized
- Class/date attendance registers with Present, Absent, Late and Excused statuses, using the learner's dated class enrollment for the register date
- Assessment creation and mark entry scoped to classes, terms, subjects and assigned teachers; mark rosters use learner enrolments overlapping the assessment term instead of matching the learner’s current form/stream alone
- School-configurable O-Level/A-Level grade scales, term report cards, attendance summaries and teacher/head comments
- Term timetables with class, teacher, period-time and venue conflict checks
- Library catalog and loan register with copy availability, one open loan per learner/title, active learner issue checks, due dates, overdue indicators, returns and audit history
- Confidential welfare and discipline incident reporting, teacher class-assignment scope, leadership review, follow-up assignment, recorded outcomes and guardian contact history
- Admissions register with application review, waitlist, offer expiry, acceptance, decision history and transactional learner enrollment into current or upcoming configured terms
- School stores inventory for receipts, issues, write-offs and signed adjustments, with stock locks, non-negative balance protection, reorder alerts and immutable movement history
- ZIMSEC O-Level/A-Level school-side entry registers with configurable sessions, offered subjects, formal/nonformal and self/BEAM details, repeat-subject references, review CSV, controlled school submission status and audited restoration of withdrawn entries during an open window
- Announcement drafts, audience-targeted publication, read receipts, and school calendar events
- Guardian portal logins linked to consented learner contacts, with scoped learner attendance, results, and current-term itemized fee statements showing charges, receipts, reversals, and separate USD/ZiG balances
- Fee schedules by term, category, form and currency; learner balances; USD and ZiG transactions; numbered receipts; immutable reversals and audit history
- School operating expenses with submission, independent administrator/head approval, payment recording by someone other than the approver, USD/ZiG totals, filtered CSV export, and retained review/payment history
- Annual finance report for administrators, heads and bursars, netting reversed fee receipts and comparing fee receipts with paid operating expenses and payroll by currency
- Administrator/head school-census preparation summary with as-of-date Form 1–6 enrolment by sex, age bands, school-profile gaps, enrolment data-quality checks, manually captured aggregate counts, and school facility/resilience indicators; it is not an official ED 46 submission
- Administrator-only SQL database backup download with a consistent InnoDB snapshot, audit logging, and restore guidance
- Administrator deployment-readiness page checking live schema coverage, database engine/account, HTTPS, application mode, school profile and backup requests
- MySQL/MariaDB schema and migrations for terms, subjects, classes, assessments, attendance, fees, users, announcements and library loans
- Zimbabwe-oriented Forms 1–6 and O-Level/A-Level language, with separate USD/ZiG ledgers

## Privacy and production readiness

Learner records are personal information and may belong to children. The portal records guardian consent method and reference and applies role-based limits to learner details. Schools must configure their own approved privacy notice and lawful basis, verify guardian authority, meet licensing and data-protection obligations, and decide retention periods before using real learner data. Refer to the [Cyber and Data Protection Act](https://zimlii.org/akn/zw/act/2021/5/eng%402022-03-11) and [POTRAZ implementation guidance for children’s personal information](https://www.veritaszim.net/node/7801).

The current local MariaDB root account has no password. A separate limited application account could not be created because MariaDB returned an Aria system-table checksum error. The portal is for local development only until that database issue is repaired, a limited account is created, authentication is fully administered, HTTPS and protected off-device backup storage are configured, and the remaining workflows are completed. The administrator backup download contains private learner, guardian and staff records plus password hashes; store it in an access-controlled location. Do not use this local setup for real learner data.

Payroll note: the portal stores salary snapshots, earnings, deductions, approvals and payment references. It does not calculate PAYE, NSSA or other statutory amounts automatically; the school must verify current Zimbabwe requirements and enter approved payroll items before approving a run.
