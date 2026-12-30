# DonorBridge

DonorBridge is a PHP and MySQL web application that helps connect blood donors with hospital staff. It brings donor search, blood requests and basic hospital stock updates into one place, with donor consent and in-app alerts supporting the coordination process.

[View the online demo](https://donorbridge-demo.great-site.net/)

The demonstration uses fictional records. Availability may vary while hosting issues are being resolved.

## Features

- Donor registration, login, profile editing and password changes.
- Donor availability, search consent and alert preferences.
- Hospital staff registration and administrator approval.
- Potential donor search by blood group, district and donation history.
- Blood request creation, verification, fulfillment and cancellation.
- In-app donation alerts with read status.
- Hospital stock counts with update timestamps and change history.
- Donation-date recording by hospital staff and personal donor history.
- Responsive layouts for desktop and mobile browsers.

## User roles

| Role | Main responsibilities |
|---|---|
| Donor | Manage profile and consent, receive in-app alerts and view donation history. |
| Hospital staff | Search potential donors and manage their assigned hospital's requests, stock and donation records. |
| Administrator | Review staff accounts and approve hospital assignments. |

## Technology

- HTML and CSS
- PHP with PDO and server-side sessions
- MySQL / MariaDB
- Git and GitHub
- XAMPP for local development

## Local setup

1. Install PHP 8.0 or newer with `pdo_mysql` and `mbstring`, and a MySQL-compatible database server. XAMPP can provide the local environment.
2. Clone or download this repository.
3. Create an empty database and import `database/schema.sql` using phpMyAdmin or your database client.
4. Copy `db.example.php` to `db.php` and enter your local database hostname, database name, username and password.
5. Populate the `districts` table and add an active hospital record through your database administration tool. The schema contains table definitions only; it does not include reference data or user accounts. Registration and hospital assignment require the appropriate reference records.
6. On Windows with XAMPP installed at `C:\xampp`, run `setup-admin.ps1` in PowerShell to create the first administrator. It prompts privately for a password and creates the account `admin@example.com`. It will not create another administrator when one already exists. Review the setup files if you need a different administrator email or PHP installation path.
7. From the project folder, start the local PHP development server:

   ```sh
   php -S 127.0.0.1:8000
   ```

8. Open `http://127.0.0.1:8000/` in your browser. Register a donor or staff account; staff access requires administrator approval and an active hospital assignment.

The PHP development server is intended for local use. Hosted installations require their own database credentials and HTTPS configuration. Do not upload local backups or administrator setup scripts to the public website directory.

## Matching and privacy

Potential donor matching currently supports **whole blood** and requires:

- An active donor account.
- An exact blood-group match and the same district.
- Availability, search consent and alert consent enabled.
- First-time donor status with no last-donation date, or at least four calendar months since the recorded last donation.

Request matching additionally requires an open, unexpired request belonging to the staff member's hospital. Search and matching results withhold donor phone numbers and email addresses.

These rules identify potential matches only. They do not determine medical eligibility or transfusion compatibility; hospital screening is still required.

## Alerts and stock information

Alerts are saved inside DonorBridge and can be viewed after the donor logs in. SMS and email delivery are not enabled in this release.

Stock figures are staff-reported totals, not live inventory guarantees. Each update records its time and change history. Missing stock records mean **not recorded**, not zero. Actual availability must be confirmed with the hospital.

## Project status

The main donor, staff and administrator workflows have been exercised with sample data through manual testing. A cross-device hosting issue, where one phone received a 404 response, remains under investigation. This repository does not claim production readiness or clinical validation.

Keep database credentials, personal donor information, session files and private SQL backups outside version control. Use fictional data when demonstrating the application.
!/README.md