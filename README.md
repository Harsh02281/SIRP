# Student Grievance Resolution Portal (SIRP)

A complete, database-driven university grievance management system built with Core PHP 8, PDO, MySQL/MariaDB, Bootstrap 5.3, and Bootstrap Icons.

## Technologies Used
- **Frontend:** HTML5, CSS3, JavaScript ES6, Bootstrap 5.3, Bootstrap Icons
- **Backend:** Core PHP 8.x, PHP PDO
- **Database:** MySQL 8 / MariaDB (`sirp_database`)
- **Local Server:** XAMPP (Apache + MySQL + phpMyAdmin)

## Installation Requirements
- Windows 10/11
- XAMPP (installed in `C:\xampp`, `D:\xampp`, or `E:\xampp`)
- Google Chrome (or any modern web browser)

## Folder Structure
```text
SIRP/
├── START.bat               # One-click launcher
├── README.md               # Documentation
├── .env.example            # Sample environment configuration
├── index.php               # Public homepage with live MySQL stats
├── about.php               # About Us page
├── contact.php             # Contact Us form (stored in MySQL)
├── view_attachment.php     # Secure attachment viewer
├── config/                 # App & PDO database configuration (.htaccess protected)
├── includes/               # Security helpers & shared layouts (.htaccess protected)
├── auth/                   # Student & Admin login, registration, logout
├── student/                # Student dashboard, submit, track, details, profile
├── admin/                  # Admin dashboard, manage grievances, categories, students, reports, inquiries
├── assets/                 # Custom CSS & JS
├── database/               # sirp_database.sql schema (.htaccess protected)
├── setup/                  # One-time first-admin creation utility
└── uploads/issues/         # Uploaded attachments (script execution blocked)
```

## How to Run the Project (One-Click Start)
1. Double-click **`START.bat`** inside the `SIRP` folder on your Desktop.
2. `START.bat` automatically detects XAMPP, starts Apache & MySQL, links the project to `htdocs\SIRP`, initializes `sirp_database` if needed, and opens `http://localhost/SIRP/` in Google Chrome.

## First-Time Administrator Setup
1. Open `http://localhost/SIRP/auth/admin_login.php` (or click **Admin** in the navbar).
2. Click **Create the first administrator account** (or visit `http://localhost/SIRP/setup/create_admin.php`).
3. Fill in your admin details and password. Once created, the setup utility locks automatically.

## Student Registration & Pre-Registered Accounts
1. Click **Register** on the homepage (`http://localhost/SIRP/auth/student_register.php`) to create a new student account.
2. Log in using your **Email or Roll Number** at `http://localhost/SIRP/auth/student_login.php` (supports **Remember Me** and **Forgot Password**).

### Pre-Registered Student Accounts (BCA, Semester 5)
| Name | Roll Number | Email | Password |
| :--- | :--- | :--- | :--- |
| Harsh | `24BCAN0001` | `harsh@sirp.com` | `Harsh@2026` |
| Rahul | `24BCAN0002` | `rahul@sirp.com` | `Rahul@2026` |
| Priya | `24BCAN0003` | `priya@sirp.com` | `Priya@2026` |
| Ayush | `24BCAN0004` | `ayush@sirp.com` | `Ayush@2026` |
| Shubham | `24BCAN0005` | `shubham@sirp.com` | `Shubham@2026` |
| Kartikay | `24BCAN0006` | `kartikay@sirp.com` | `Kartikay@2026` |

To re-run the idempotent seeder manually:
```cmd
D:\xampp\php\php.exe setup\seed_data.php
```

## Troubleshooting
- **XAMPP not found:** Ensure XAMPP is installed in `C:\xampp` or `D:\xampp`.
- **Port 80 in use:** Stop IIS, Skype, or other web servers using port 80, then run `START.bat` again.
- **Database reset:** Drop `sirp_database` in phpMyAdmin (`http://localhost/phpmyadmin`) and run `START.bat` to re-initialize.

## Contributors

| Contributor | GitHub | Contribution |
| :--- | :--- | :--- |
| Harsh | [Harsh02281](https://github.com/Harsh02281) | Project ownership, repository setup, and development |
| Ayush Chaturvedi | [AyushChaturvedi333](https://github.com/AyushChaturvedi333) | Project development and documentation |