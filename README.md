# Student Performance Analytics Management System (SNU-MS)

PHP 8 + MySQL/MariaDB starter project. Includes login, dashboard, student, department, lecturer and course CRUD, CSRF protection, password hashing, prepared statements, and a responsive UI.

## Setup (XAMPP)
1. Extract the ZIP and copy the `Somali_National_University_System` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open `http://localhost/phpmyadmin` and import `database.sql`.
4. Visit `http://localhost/Somali_National_University_System/setup_admin.php` once to create the first admin account.
5. Then open `http://localhost/Somali_National_University_System/`.
6. Demo account: username `admin`, password `Admin@12345`.
7. Update DB settings in `config.php` if needed.

This starter is for local learning/demo. Before real university deployment: implement a password-change feature, change the initial password, use HTTPS, configure a least-privilege DB user, backups, audit logs, privacy/legal review, and thoroughly test permissions/data handling.
