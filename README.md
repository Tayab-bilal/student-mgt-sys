# EduTrack — Student Management System

Core PHP aur MySQL par bana school management admin panel. Is project mein admin, teacher aur parent portals, student records, classes, attendance, grades aur fee management shamil hain.

## Features

- Admin, teacher aur parent login
- Student, teacher, parent aur class management
- Class ke saath teacher assignment aur student enrollment
- Attendance, grades aur fees
- Responsive dashboard, sidebar aur navigation

## Requirements

- XAMPP ya doosra PHP/MySQL environment
- PHP 7.4+ aur MySQL/MariaDB
- Bootstrap, Bootstrap Icons aur Chart.js ke liye internet connection

## Local setup

1. Project ko `C:\xampp\htdocs\student-management` mein rakhein.
2. XAMPP se Apache aur MySQL start karein.
3. `student_management` naam ka database banayein.
4. `config.php` mein database host, username, password aur database name check karein.
5. **Core database tables**—jaise `admins`, `students`, `teachers`, `parents`, `classes` aur `teachers_classes`—database mein maujood hone chahiye. Project mein in tamam core tables ka schema shamil nahi hai.
6. Agar attendance, grades aur fees ke module tables abhi maujood nahi, to `database/school_modules.sql` phpMyAdmin se import karein.
7. Browser mein kholein:

   `http://localhost/student-management/login.php`

## Accounts

- Admin login ke liye database ke `admins` table mein pehle se maujood account use karein. Default email ya password diya nahi gaya.
- Admin, Add/Edit Teacher aur Add/Edit Parent pages se teacher aur parent portal credentials set ya reset kar sakta hai.
- Password database mein hashed form mein store hota hai.

## Important

`config.php` mein local database settings hain. Production ya shared hosting par deploy karne se pehle apne environment ke mutabiq settings update karein. Uploaded images `uploads/` folder mein save hoti hain.
