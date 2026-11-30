# ResFinder Makhanda
Independent student accommodation portfolio application. PHP 8.1+, MySQL/MariaDB, HTML, CSS, JavaScript. All seeded listings are fictional.

## Windows / XAMPP installation
1. Install XAMPP with PHP 8.1 or newer. Start Apache and MySQL in XAMPP Control Panel.
2. Extract this folder into `C:\xampp\htdocs\ResFinder-Makhanda`.
3. Open `http://localhost/phpmyadmin`, select Import and import `database/resfinder.sql` into a fresh installation. It creates the database and tables. Do not reimport over an existing installation.
4. Open the project folder in VS Code. Check `config.php` (defaults are local XAMPP root with blank password; never use these in production).
5. In VS Code PowerShell terminal, from the project directory, run `& C:\xampp\php\php.exe seed.php`. Copy the three randomly generated demo passwords from the terminal. Seed only once on an empty database.
6. Open `http://localhost/ResFinder-Makhanda/`. Sign in with student@example.test, landlord@example.test or admin@example.test and the corresponding generated password. You can also register a new student or landlord.
7. Follow documentation/TESTING.md to verify the workflows.

If Apache uses another port, include it in the URL. If MySQL is unavailable, check the service and credentials. Maps need internet access for Leaflet and OpenStreetMap tiles. The application otherwise uses local assets.

## GitHub
Open Source Control in VS Code, initialise repository, commit, then Publish to GitHub. Never commit real credentials or personal data. `config.php` is a local demo configuration; change it locally only and avoid committing changes. No real student information is needed for this demo.

## Scope and limitations
Implemented: account registration/login, role-specific dashboards, listing creation/editing and moderation, search by name/area and rent/amenities, favourites, comparisons, map pins, budget calculator, applications and decisions with room availability updates. Approval is platform moderation, not proof of accreditation. Distances and coordinates are manually supplied, not routed. Listings use graphic placeholders, not property photographs. Image uploads, formal accreditation verification, viewing bookings, messaging, lease/payment management, analytics and maintenance are not implemented. Admin can view users but not suspend them. No live hosting or production readiness is claimed.

Security baseline: prepared SQL statements, password hashing, CSRF checks, escaped HTML, ownership checks and role checks. Before public deployment add HTTPS, rate limiting, email verification, password recovery, restricted DB credentials, privacy/retention policies, audit logging, stronger validation, moderation and security testing. Do not collect ID documents in this demo.

## Verification
PHP syntax and JavaScript syntax checked. MySQL and PDO MySQL driver were unavailable in the build environment; database integration and browser workflows require local testing. See testing checklist.

## Database Configuration

1. Copy `config.example.php` and rename the copy to `config.php`.
2. Update the database credentials to match your local MySQL configuration.
3. Import `database/resfinder.sql` using phpMyAdmin.
4. Start Apache and MySQL through XAMPP.
5. Open the project through localhost.

The `config.php` file is excluded from version control to protect database credentials.