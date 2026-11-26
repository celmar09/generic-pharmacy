# Generic Pharmacy Sales and Inventory Management System

A local, database driven pharmacy workspace built with PHP, MySQL, HTML, CSS, and JavaScript. It is designed for Apache and MySQL through XAMPP and does not require a framework or paid service.

## Requirements

- XAMPP with PHP 8.1 or newer
- Apache and MySQL / MariaDB enabled
- PHP extensions `pdo_mysql` and `mbstring`
- A web browser on the same computer

The application uses PHP sessions, PDO prepared statements, password hashes, server side validation, role checks, and CSRF tokens. Medicine batches are tracked separately so sales can use the earliest unexpired stock first.

## Install with XAMPP

1. Install XAMPP and open the XAMPP Control Panel.
2. Start **Apache** and **MySQL**.
3. Copy the `generic-pharmacy` project folder into XAMPP's `htdocs` folder. For a standard Windows installation, the destination is `C:\xampp\htdocs\generic-pharmacy`.
4. Open `http://localhost/phpmyadmin/` in a browser.
5. Import `generic-pharmacy/database/database.sql` once into a new, empty installation. The SQL creates and selects the `generic_pharmacy_db` database, its tables, indexes, relationships, and sample medicine and inventory records. It does not add example sales.
6. Open `http://localhost/generic-pharmacy/`.
7. Sign in with the initial administrator account below. Change the temporary password before using other modules.

Import the SQL file only once into a fresh database. It creates the tables and sample catalog data; it is not a reset script.

## Database connection

The default XAMPP connection is:

- Host: `127.0.0.1`
- Port: `3306`
- Database: `generic_pharmacy_db`
- Username: `root`
- Password: blank

If your local MySQL settings differ, set the following environment variables for Apache, or change the corresponding fallback values in `config/database.php`:

- `PHARMACY_DB_HOST`
- `PHARMACY_DB_PORT`
- `PHARMACY_DB_NAME`
- `PHARMACY_DB_USER`
- `PHARMACY_DB_PASSWORD`

The project folder is expected to be named `generic-pharmacy` under the web root. To use another URL path, set `PHARMACY_BASE_URL` (for example, `/pharmacy`). Keep database credentials in local server configuration and do not put them in browser facing code.

## Initial administrator

The first application connection creates an administrator account if the `users` table is empty. PHP `password_hash()` stores its password hash.

- Username: `admin`
- Temporary password: `Admin@123!`

The temporary account requires a password change at first sign in. Choose a new password with at least 12 characters. Create pharmacist and cashier accounts from **User management** after signing in. Staff can also request an account from the sign-in page; registrations default to cashier access and remain inactive until an administrator approves them.

## Requested cashier account

The installed database includes the requested staff account. Its password is stored as a PHP password hash, and the account must change its password at first sign-in.

- Username: `john25`
- Temporary password: `gudiajohn`
- Role: Cashier / pharmacy staff
## Main modules

- **Overview:** database backed medicine and stock counts, low stock and expiration alerts, recent sales, today's revenue, a seven day sales chart, and current month totals.
- **Medicines and categories:** search and filter medicines, edit catalog details, set prices and reorder levels, mark prescription required medicines, and organize categories. Medicine records with sales, prescription, or stock history are archived when removed.
- **Inventory:** receive batches, correct counts with a reason, and review stock movement history. Quantity changes cannot make a batch negative.
- **Point of sale:** add multiple medicines to a cart, record payment, calculate change, and save a receipt. Prices are reloaded from MySQL during checkout. Stock is locked and deducted in one database transaction; expired stock is excluded and the earliest unexpired batch is used first.
- **Prescriptions:** register patient, doctor, date, medicines, instructions, and quantities. New prescriptions remain pending until a pharmacist verifies or rejects them. Prescription medicine sales require a verified prescription and cannot exceed the remaining prescribed quantity.
- **Expiration monitoring:** review 30, 60, and 90 day views or expired batches. Administrators and pharmacists can record removed quantities and reasons.
- **Sales transactions and receipts:** search completed transactions, review item and batch details, and print receipts. Cashiers see their own transaction history.
- **Sales reports:** view revenue, transaction totals, daily detail, and best selling medicines by any date range, with daily, weekly, and monthly quick views. Reports can be printed.
- **User management and settings:** administer user accounts and roles; each user can change their password.

## Role access

- **Administrator:** full access to the application and user accounts.
- **Pharmacist:** medicine and inventory view, stock receiving and adjustments, prescription verification, sales, expiration monitoring, and reports.
- **Cashier / pharmacy staff:** medicine availability, sales processing, verified prescription selection, receipt printing, own sales history, and expiration viewing.

Only users with the pharmacist role can mark prescriptions verified. Cashiers cannot receive stock, change medicine records, manage user accounts, or open reports.

## Acceptance checks

After setup, use a development copy of the database to check sign in and role restrictions, medicine and category changes, incoming stock, stock adjustments, checkout quantity limits, batch expiry exclusion, prescription verification, receipt printing, sales filters, report totals, and low stock / expiry alerts. For stock and sales checks, use small quantities and test batches so the counts are easy to compare. The database transaction rolls back the whole sale if validation or stock deduction fails.

## Project layout

```text
generic-pharmacy/
├── assets/
│   ├── css/app.css
│   └── js/app.js
├── config/database.php
├── database/database.sql
├── includes/
│   ├── auth.php
│   ├── bootstrap.php
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   └── sidebar.php
├── modules/
│   ├── categories/
│   ├── expiration/
│   ├── inventory/
│   ├── medicines/
│   ├── pos/
│   ├── prescriptions/
│   ├── reports/
│   ├── sales/
│   ├── settings/
│   └── users/
├── dashboard.php
├── index.php
├── login.php
└── logout.php
```
