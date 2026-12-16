# Complaint & Grievance Management System (XAMPP Core PHP + MySQL)

## Local XAMPP Setup Instructions

1. Copy the `complaint-management-system` folder into your XAMPP web root:
   - Windows: `C:\xampp\htdocs\complaint-management-system`
   - macOS: `/Applications/XAMPP/htdocs/complaint-management-system`
   - Linux: `/opt/lampp/htdocs/complaint-management-system`
2. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
4. Click **Import**, select `database/database.sql`, and execute it. This creates the `complaint_management_system` database with all 10 tables and sample data.
5. Verify database credentials in `config/database.php` (defaults: host `127.0.0.1`, user `root`, password `""`).
6. Open `http://localhost/complaint-management-system/` in your browser.

## Demo Login Credentials
All demo accounts use the password: `password`

- **Admin**: `admin@portal.edu`
- **Staff**: `ananya.staff@portal.edu`
- **User / Citizen**: `aarav.student@portal.edu`
