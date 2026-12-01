# Carewell Hospital Management System

Carewell is a PHP 8.3 and Oracle MySQL 8.4 application for managing multiple hospital workspaces. The browser interface is in English. Dates use Asia/Dhaka and billing uses BDT.

## Open the installed workspace

| Service | Local address |
| --- | --- |
| Carewell | http://127.0.0.1:8080 |
| phpMyAdmin | http://127.0.0.1:8081 |
| Oracle MySQL | 127.0.0.1, port 3307, database `carewell` |

Run `.\start.ps1` from this folder after restarting Windows. The launcher starts the installed database and both local PHP servers. The opening page offers Patient, Doctor, Pharmacist and Super Admin portals. Selecting a role in local demo mode opens a designated fictional account. Choose **Switch portal** to return. Use **Account sign in** for an account provisioned by the hospital.

The generated Super Admin and database credentials are stored on this computer in `%LOCALAPPDATA%\Carewell\credentials.txt`. Use the `carewell_manager` credentials for phpMyAdmin. The runtime, local database files and phpMyAdmin configuration are under `%LOCALAPPDATA%\Carewell`. The local project configuration points to this directory.

## Hospital administration

1. Open **Hospital network** as Super Admin. Select **Add hospital**, enter the campus name, city and bed capacity, then create its first hospital administrator.
2. Choose **Open** on a hospital to switch workspaces. The network directory shows staff, patients, occupied beds and bed capacity for each hospital.
3. Open **Staff access** to add users or disable an account. Hospital administrators manage their own hospital’s clinical, reception and pharmacy users.
4. Register a doctor and patient before booking an appointment, admitting the patient or recording a visit. New hospitals start with empty directories.

| Role | Workspace capabilities |
| --- | --- |
| Super Admin | Provision hospitals, switch workspaces, appoint hospital administrators, manage staff and use hospital modules |
| Administrator | Manage records, billing, clinical visits, inventory and staff at one hospital |
| Reception | Register patients, read the doctor directory, book appointments, manage admissions and invoices |
| Clinician | Access patient and doctor directories, appointments, clinical visits, admissions and laboratory orders |
| Pharmacist | Manage pharmacy inventory and stock movements |

## Patient, doctor and pharmacy portals

From a patient or doctor profile, a hospital administrator can choose **Create portal login** and assign credentials. In private mode users sign in with their linked account. A doctor sees patients assigned through appointments, admissions or prior visits. The doctor can start consultations, record visits, order tests and issue a medicine prescription. A patient can book an appointment, read completed lab reports, see prescription instructions and view personal invoices. A pharmacist confirms dispensing against an issued prescription. This records a stock issue and updates the prescription status together. Each prescription represents one medicine.

## Daily workflows

- **Appointments** supports scheduling, check-in, consultation progress, completion and cancellation. A patient or physician can have one active appointment per time slot.
- **Admissions** assigns one patient per bed. Discharge frees the bed for reassignment.
- **Clinical visits** stores the clinician’s recorded reason, findings, care plan and optional follow-up date. Open a patient profile to view its appointment history and clinical visits.
- **Laboratory** tracks orders from request to completion. Completing an order requires a result.
- **Pharmacy** supports opening quantities, reorder levels, prices and stock receipts/issues. Open an item and choose **Move stock**. Its history shows quantities, references and closing balances.
- **Billing** creates single-charge invoices, records paid/unpaid status and prints an invoice from its details. Revenue summaries total paid invoices by invoice date.
- **Reports** shows daily appointment counts, invoice totals and current bed occupancy according to the user’s access. Directory exports include all matching rows across pages.
- **Audit log** displays the latest 100 recorded administrative and record changes in the selected hospital. Audit events persist in MySQL.
- Press **Ctrl K** to search accessible hospital records. The bell opens low-stock and pending lab notifications.

## Install a separate private instance

Use a fresh MySQL database and `demo=0` for a private installation. Local demo mode gives loopback clients a shortcut to a demo Super Admin session. The bundled local launcher is for development and demonstration.

1. Install PHP 8.3 with PDO MySQL and mbstring, Oracle MySQL 8.4 and phpMyAdmin.
2. Using a MySQL administrator account in phpMyAdmin, create a database with the `utf8mb4` character set. Select it and import `database/schema.sql`.
3. Create a database-specific MySQL account for the web application with SELECT, INSERT, UPDATE and DELETE privileges. Copy `config/example.php` to `config/local.php` and fill in the server address, database and app account credentials. Keep this file outside the web document root.
4. Run the setup command below from the project root with a database account that also has schema creation and migration privileges. The setup creates the initial Super Admin and first hospital. Running setup again preserves existing users and records.
5. Point the web server document root at **public**. Use HTTPS and a restricted management network for deployment. Configure database backups and verify restoration on another instance before using live records.

Example PowerShell initialization using environment overrides:

```powershell
$env:HMS_DB_USER = 'your_schema_manager'
$env:HMS_DB_PASSWORD = Read-Host 'Schema manager password' -MaskInput
$env:HMS_ADMIN_EMAIL = 'admin@your-hospital.example'
$env:HMS_ADMIN_PASSWORD = Read-Host 'Initial Super Admin password (12–72 bytes)' -MaskInput
C:\xampp\php\php.exe bin\setup.php
Remove-Item Env:HMS_DB_USER, Env:HMS_DB_PASSWORD, Env:HMS_ADMIN_PASSWORD
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

The example uses PowerShell 7. The configuration accepts `HMS_DB_HOST`, `HMS_DB_PORT`, `HMS_DB_NAME`, `HMS_DB_USER`, `HMS_DB_PASSWORD` and `HMS_DEMO`. phpMyAdmin can export the selected database as an SQL backup and import it into a fresh database.

## Project layout

| Path | Purpose |
| --- | --- |
| public/ | Browser entry point, PHP API, JavaScript, stylesheet and local image |
| src/bootstrap.php | Database connection and shared account helpers |
| src/catalog.json | Record definitions, field choices and role permissions |
| src/demo.json | Fictional demo records |
| database/schema.sql | MySQL tables, foreign keys and indexes |
| bin/setup.php | Schema initialization and first account creation |
| test/workflows.php | HTTP integration tests against a disposable demo database |

The API checks session identity, CSRF tokens, hospital scope and role permissions. Writes use transactions, hospital-level locking and record versions to detect conflicting updates. Passwords are hashed using PHP’s password API. Each hospital has its own patient and clinical record relationships enforced by composite foreign keys.

## Verification

Point `HMS_TEST_URL` at a **disposable loopback demo installation** and run `php test/workflows.php`. Each run creates an isolated hospital, test staff and sample records. Tests exercise hospital boundaries, login, restricted roles, deactivation, appointment and bed conflicts, stale edits, visits, lab completion, invoices and inventory movement history.

The installed build was also exercised in Microsoft Edge at desktop and mobile viewport sizes, including patient registration, navigation, global search, CSV download and phpMyAdmin sign-in. Capacity and high-availability testing for live hospital deployment remain separate work.

## Product references

The scheduling and registration workflows were informed by [Oracle Health Patient Administration](https://docs.oracle.com/en/industries/health/health-patient-administration/about-ohpa/index.html). The relationship between scheduling and billing was informed by [Epic Access & Revenue Cycle](https://www.epic.com/software/access-and-revenue-cycle/). The application runs independently of those products.

The campus banner uses [photography hosted on Unsplash](https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d).
