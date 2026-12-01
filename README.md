# EduTrack — Student Management System

A school management admin panel built with Core PHP and MySQL. It includes admin, teacher, and parent portals, student records, classes, attendance, grades, and fee management.

## Features

- Admin, teacher, and parent login
- Student, teacher, parent, and class management
- Teacher assignments to classes and student enrollment
- Attendance, grades, and fee management
- Responsive dashboard, sidebar, and navigation

## Requirements

- XAMPP or another PHP/MySQL environment
- PHP 7.4+ and MySQL/MariaDB
- Internet access for Bootstrap, Bootstrap Icons, and Chart.js

## Local setup

1. Place the project in `C:\xampp\htdocs\student-management`.
2. Start Apache and MySQL in XAMPP.
3. Create a database named `student_management`.
4. Check the database host, username, password, and database name in `config.php`.
5. The core tables—such as `admins`, `students`, `teachers`, `parents`, `classes`, and `teachers_classes`—must already exist. This project does not include the schema for all core tables.
6. If the attendance, grades, and fees tables do not exist yet, import `database/school_modules.sql` using phpMyAdmin.
7. Open:

   `http://localhost/student-management/login.php`

## Accounts

- Sign in as admin using an existing account in the `admins` table. No default email or password is provided.
- Admins can set or reset teacher and parent portal credentials from the Add/Edit Teacher and Add/Edit Parent pages.
- Passwords are stored as hashes in the database.

## Important

`config.php` contains local database settings. Update them for your environment before deploying to shared hosting or production. Uploaded images are stored in the `uploads/` folder.
