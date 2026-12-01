
# BSU ASSET MANAGER

*A Web-Based Asset Management and Borrowing System*

## 1. Project Overview

The BSU Asset Manager is a web-based application designed to manage institutional assets, equipment, and borrowing transactions. It provides administrators and staff members with a centralized platform for monitoring available resources, managing borrowing requests, tracking equipment usage, and recording asset returns.

The system aims to improve asset management efficiency, accountability, and monitoring through a structured digital workflow.

## 2. Technologies Used

- **Frontend:** HTML5, CSS3, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Database Connection:** MySQLi
- **Local Development Environment:** XAMPP
- **Database Management:** phpMyAdmin

## 3. System Features

### Administrator
- Dashboard and asset overview
- Add, edit, and delete assets
- Manage asset categories
- View staff borrowing requests
- Approve or reject borrowing requests
- Monitor active borrowings
- Process and confirm returned assets
- View transaction records
- Monitor overdue borrowings

### Staff
- Staff dashboard
- View available assets
- Submit borrowing requests
- Specify borrowing purpose and expected return date
- Monitor request status
- Claim approved assets
- Submit equipment return requests
- View borrowing history
- Receive notifications

### Asset Management
- Asset identification through unique equipment IDs
- Category classification
- Asset status monitoring
- Availability tracking
- Borrowing and return records

### Security and Reliability
- Session-based authentication
- Role-based access control
- CSRF token protection
- Server-side input validation
- Prepared SQL statements
- Database transaction locking for selected operations
- Secure session termination

## 4. User Roles

| Role | Description |
|---|---|
| Administrator | Manages assets, borrowing requests, approvals, and returns. |
| Staff | Requests, borrows, and returns institutional assets. |

## 5. Demo Accounts

The following demo accounts are included in the provided `database.sql` seed data.

| Role | Name | Email | Password |
|---|---|---|---|
| Administrator | Cj | `cj@bsu.edu.ph` | `admin123` |
| Staff | Yancie | `yancie@bsu.edu.ph` | `staff123` |
| Staff | Myles | `myles@bsu.edu.ph` | `staff123` |
| Staff | Karylle | `karylle@bsu.edu.ph` | `staff123` |

**Demo Login URL:**

`http://localhost/Asset%20Manager/login.php`

> **Note:** These credentials are intended for local testing and demonstration purposes only. Change the passwords before deploying the application or using it with real institutional data.

## 6. System Requirements

Before running the application, make sure you have:

- Windows, Linux, or macOS
- XAMPP
- Apache Web Server
- MySQL or MariaDB
- PHP with MySQLi extension
- Modern web browser
- phpMyAdmin

## 7. Installation and Setup

### Step 1: Install XAMPP

Download and install XAMPP.

Start the following services:

- Apache
- MySQL

### Step 2: Extract the Project

Extract the project ZIP file.

Copy the `Asset Manager` folder into your XAMPP `htdocs` directory.

Example:

`C:\xampp\htdocs\Asset Manager`

### Step 3: Create the Database

1. Open your browser.
2. Navigate to `http://localhost/phpmyadmin`
3. Open the Import tab.
4. Select the project's `database.sql` file.
5. Click Import.

**Important:** The provided SQL script contains `DROP DATABASE IF EXISTS asset_manager`. Importing it will delete and recreate an existing database named `asset_manager`. Back up your database before importing.

### Step 4: Configure the Database

Open `config.php` and verify the database credentials.

Default configuration:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'asset_manager');
```

Update the credentials if your MySQL configuration is different.

### Step 5: Run the Application

Open your browser and visit:

`http://localhost/Asset%20Manager/login.php`

The login page should appear.

## 8. Database Structure

The application uses the following database tables:

| Table | Purpose |
|---|---|
| users | Stores administrator and staff accounts. |
| categories | Stores asset categories. |
| assets | Stores institutional asset information. |
| requests | Stores borrowing requests and approval details. |
| borrowings | Tracks asset borrowing and return records. |
| transactions | Records asset-related activities. |
| notifications | Stores user notifications. |

**Database Name:** `asset_manager`

## 9. Asset Status

The system uses the following asset statuses:

- Available
- Reserved
- In-Use
- Under Maintenance

## 10. Borrowing Request Status

- Pending
- Approved
- Rejected
- Completed
- Cancelled

## 11. Borrowing Workflow

1. Staff logs into the system.
2. Staff browses available assets.
3. Staff submits a borrowing request.
4. Administrator reviews the request.
5. Administrator approves or rejects the request.
6. Staff claims the approved asset.
7. Staff uses the borrowed equipment.
8. Staff submits the asset for return.
9. Administrator confirms the returned asset.
10. The transaction is recorded in the system.

## 12. Project Folder Structure

```text
Asset Manager/
│
├── admin_dashboard.php
├── admin_assets.php
├── admin_requests.php
├── admin_borrowings.php
├── admin_complete_return.php
│
├── staff_dashboard.php
├── staff_request.php
├── staff_requests.php
├── staff_borrowings.php
├── staff_notifications.php
│
├── add_asset.php
├── edit_asset.php
├── delete_asset.php
├── process_request.php
├── cancel_request.php
├── claim_asset.php
├── transactions.php
├── delete_notification.php
│
├── login.php
├── logout.php
├── unauthorized.php
├── config.php
│
├── database.sql
└── FIXES_APPLIED.txt
```

## 13. Troubleshooting

**Database Connection Error**

- Make sure MySQL is running.
- Check the database name in `config.php`.
- Verify the MySQL username and password.
- Ensure the database has been imported successfully.

**Page Not Found (404)**

- Check whether the project folder is inside `htdocs`.
- Verify the URL and folder name.
- Make sure Apache is running.

**Login Problems**

- Verify that the user account exists in the `users` table.
- Ensure the password matches the stored password hash.

**MySQLi Extension Error**

- Enable the MySQLi extension in your PHP configuration.
- Restart Apache after changing PHP settings.

## 14. Security Notes

- Do not expose database credentials publicly.
- Use strong passwords for administrator accounts.
- Keep PHP and database software updated.
- Back up the database regularly.
- Use HTTPS when deploying the application online.
- Disable public error display in production.

## 15. Testing and Validation

The updated project package has undergone the following checks:

- PHP syntax validation: 22/22 files passed.
- ZIP archive integrity verification: Passed.
- Review of converted state-changing GET actions: Passed.

Database integration, browser functionality, and complete end-to-end workflow testing still need to be performed in a running XAMPP/MySQL environment.

## 16. License and Usage

This project is intended for academic and institutional asset management purposes.

Developed as a web-based asset management solution for managing institutional resources, equipment borrowing, and return transactions.

---

**BSU ASSET MANAGER**

*Efficient Asset Management. Accountable Resource Utilization.*
