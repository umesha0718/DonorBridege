# DonorBridge — Parts 1 and 2

A partial source-code snapshot of the DonorBridge blood donation coordination project.

## Included

### Part 1: Home and donor accounts
- index.php: home page
- login.php: donor login
- register.php: donor registration with validation and consent choices
- assets/css/style.css, home-navigation.css, stock.css and pages.css

### Part 2: Dashboard and preferences
- dashboard.php: account dashboard, donor profile and role-specific navigation
- update-preferences.php: authenticated donor availability and consent updates, with CSRF checks and consent timestamps
- logout.php: POST-only logout with CSRF verification and session cleanup
- assets/css/dashboard.css: responsive dashboard styling

## This is not the complete application

These files are a source-code milestone, not a standalone runnable application. The database connection file (db.php), database schema and records are deliberately excluded. The included donor features depend on the users, donors and districts tables and a configured PHP/MySQL environment.

The dashboard uses stock.css, which is already included as a shared stylesheet. Login now has its dashboard destination in this snapshot. Links to staff/admin pages, donation alerts, SMS preferences, donor search, blood requests and stock management lead to features not included here. SMS integration is paused in the main project.

GitHub Pages does not execute PHP. Uploading this source does not deploy a working login or registration website. Use the complete project in a configured PHP/MySQL environment to run these features.

## Excluded private and later-stage files

Database credentials, exports and personal records, API keys, SMS configuration, sessions, administrator setup tools, hospital pages, donor search, alerts and stock management are excluded.

No account passwords or sample login credentials are supplied. Do not add real donor information or private configuration. The .gitignore uses an allowlist for the selected source files; expand it deliberately when adding future milestones.
