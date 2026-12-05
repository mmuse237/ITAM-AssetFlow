
# AssetFlow — IT Asset Management System

## Project Overview

AssetFlow is a web-based Internal IT Asset Management System developed for ICS 370 at Metropolitan State University.

The application streamlines the management of organizational IT equipment by centralizing equipment requests, managerial approvals, equipment assignments, returns, retirement, inventory tracking, and user administration.

The system provides four role-based interfaces connected to a centralized relational database.

## Project Objectives

- Streamline the equipment request and approval process.
- Improve equipment inventory management.
- Track equipment throughout its lifecycle.
- Maintain assignment, return, and retirement history.
- Enforce secure, role-based access.
- Provide a responsive and user-friendly interface.

## System Roles and Features

### Employee

- Submit equipment requests.
- Specify equipment type, priority, and justification.
- Edit pending requests.
- Track request and fulfillment status.
- View assigned equipment.
- View equipment return history.

### Manager

- Review employee equipment requests.
- Approve or reject pending requests.
- View request details and justification.
- Monitor request statistics and history.
- Search and filter requests.

### IT Staff

- Review approved equipment requests.
- Assign available equipment to employees.
- Monitor equipment inventory.
- Process equipment returns.
- Retire available equipment.
- Maintain assignment and retirement history.

### Administrator

- Monitor system-wide statistics.
- Create and manage user accounts.
- Modify user roles and privileges.
- Activate and deactivate accounts.
- Reset user passwords.
- Register and update equipment records.
- Review request, assignment, and retirement history.

### Shared Features

- Secure login and logout.
- Personal account settings.
- Profile information updates.
- Password changes.
- Role-based navigation.
- Database-driven dashboard statistics.
- Search and filtering.
- Responsive desktop, tablet, and mobile layouts.

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Interface structure |
| CSS3 | Custom styling and responsive design |
| JavaScript | Client-side interaction and validation |
| Bootstrap 5 | Responsive interface components |
| Bootstrap Icons | Interface icons |
| PHP 8.2 | Server-side application logic |
| MySQL / MariaDB | Relational database management |
| MySQLi | Database connectivity |
| XAMPP | Local development environment |
| phpMyAdmin | Database administration |
| Visual Studio Code | Source code development |
| GitHub | Version control and collaboration |

## System Architecture

The application separates presentation, application logic,
authentication, and database connectivity into organized
components.

- Presentation: PHP pages, HTML, CSS, and Bootstrap.
- Application logic: PHP backend action files.
- Technical services: Authentication and database configuration.
- Data storage: MySQL/MariaDB relational database.

Shared interface components promote consistency and reuse.

## Project Structure

```text
ITAM/
├── actions/
├── assets/
├── config/
│   ├── auth.php
│   └── database.php
├── css/
│   └── style.css
├── includes/
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── js/
├── index.php
├── employee_dashboard.php
├── manager_dashboard.php
├── it_dashboard.php
├── admin_dashboard.php
├── admin_users.php
├── admin_assets.php
├── new_request.php
├── request_details.php
├── account_settings.php
├── itam_db.sql
└── README.md
```

## Database Design

The database contains four relational tables:

| Table | Description |
|---|---|
| users | User accounts, roles, and account status |
| assets | Equipment inventory and retirement information |
| asset_requests | Employee equipment requests |
| asset_assignments | Equipment assignment and return history |

The database uses primary keys, foreign keys, unique
constraints, auto-incrementing identifiers, and InnoDB
transaction support.

## Installation Instructions

### Requirements

- XAMPP with Apache and MySQL/MariaDB
- PHP 8.2 or a compatible version
- PHP MySQLi and mbstring extensions
- A modern web browser
- Internet access for CDN-hosted interface dependencies

### Step 1: Download the Project

Clone or download the GitHub repository.

Place the application files inside a folder named ITAM
within the XAMPP htdocs directory.

macOS:

    /Applications/XAMPP/xamppfiles/htdocs/ITAM/

Windows:

    C:\xampp\htdocs\ITAM\

### Step 2: Start XAMPP

Start the following services:

- Apache Web Server
- MySQL Database Server

### Step 3: Import the Database

1. Open http://localhost/phpmyadmin/
2. Create a database named itam_db.
3. Select the newly created database.
4. Click Import.
5. Select the included itam_db.sql file.
6. Complete the import.

The SQL file contains the database structure and
demonstration records.

Use a new database for installation. Do not import over
an existing working database without creating a backup.

### Step 4: Configure Database Connectivity

The default local development settings are located in
config/database.php.

| Setting | Default Value |
|---|---|
| Host | localhost |
| Username | root |
| Password | Empty |
| Database | itam_db |

Modify these settings if your local environment differs.

The default credentials are intended for local academic
development only.

### Step 5: Launch the Application

Open the following URL:

http://localhost/ITAM/

The AssetFlow login page should appear.

## Demonstration Accounts

| Role | Email |
|---|---|
| Employee | employee@itam.com |
| Manager | manager@itam.com |
| IT Staff | itstaff@itam.com |
| Administrator | admin@itam.com |

Demonstration passwords are provided separately to the
instructor for testing.

## Equipment Management Workflow

1. An Employee submits an equipment request.
2. A Manager reviews the request.
3. The Manager approves or rejects the request.
4. IT Staff assigns available equipment to an approved request.
5. The Employee can view the assigned equipment.
6. IT Staff processes the equipment return.
7. Equipment becomes available for future assignments.
8. Assignment history remains stored in the database.

Available equipment may also be retired by IT Staff when
it reaches the end of its useful lifecycle.

## Security Features

- Password hashing and verification.
- Role-based access control.
- Session-based authentication.
- Session regeneration.
- Thirty-minute inactivity timeout.
- CSRF protection.
- Prepared SQL statements.
- Server-side input validation.
- Account activation and deactivation.
- Password strength requirements.
- Transaction-based equipment assignment and return.
- Protection against duplicate request fulfillment.
- Controlled database error reporting.

## Testing and Validation

The development team performed local functional testing
covering:

- Authentication and logout.
- Employee request creation and editing.
- Manager approval and rejection.
- Equipment assignment and return.
- Equipment retirement.
- Administrator user management.
- Administrator equipment management.
- Account settings and password changes.
- Unauthorized access restrictions.
- Responsive interface behavior.
- Database record consistency.

## Current Scope and Limitations

AssetFlow is an academic prototype focused on physical
IT equipment management.

The application is designed for local execution through
XAMPP. Production deployment would require additional
security configuration, infrastructure, and testing.

Dedicated software license management and system access
request workflows are outside the current implementation.

## Course Information

- University: Metropolitan State University
- Course: ICS 370
- Project: Internal IT Asset Management System
- Application: AssetFlow
- Semester: Fall 2026
- Development methodology: Iterative development

## Acknowledgments

This application was developed as part of a collaborative
academic software engineering project applying object-oriented
analysis and design, UML modeling, iterative development,
and relational database design.
