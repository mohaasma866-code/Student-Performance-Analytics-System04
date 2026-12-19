CREATE DATABASE IF NOT EXISTS somali_national_university CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE somali_national_university;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(120) NOT NULL,
 username VARCHAR(60) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','registrar','finance','lecturer') NOT NULL DEFAULT 'admin',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS departments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(20) NOT NULL UNIQUE,
 name VARCHAR(120) NOT NULL UNIQUE,
 description TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_no VARCHAR(30) NOT NULL UNIQUE,
 full_name VARCHAR(120) NOT NULL,
 email VARCHAR(120) NULL UNIQUE,
 phone VARCHAR(40) NULL,
 gender ENUM('Female','Male','Other') NULL,
 department_id INT NULL,
 enrollment_date DATE NULL,
 status ENUM('Active','Suspended','Graduated') NOT NULL DEFAULT 'Active',
 password_hash VARCHAR(255) NULL,
 must_change_password TINYINT(1) NOT NULL DEFAULT 1,
 password_changed_at DATETIME NULL,
 last_login_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_student_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS lecturers (
 id INT AUTO_INCREMENT PRIMARY KEY,
 staff_no VARCHAR(30) NOT NULL UNIQUE,
 full_name VARCHAR(120) NOT NULL,
 email VARCHAR(120) NULL UNIQUE,
 phone VARCHAR(40) NULL,
 department_id INT NULL,
 hire_date DATE NULL,
 status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
 password_hash VARCHAR(255) NULL,
 must_change_password TINYINT(1) NOT NULL DEFAULT 1,
 password_changed_at DATETIME NULL,
 last_login_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_lecturer_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS courses (
 id INT AUTO_INCREMENT PRIMARY KEY,
 course_code VARCHAR(30) NOT NULL UNIQUE,
 course_name VARCHAR(120) NOT NULL,
 credit_hours TINYINT UNSIGNED NOT NULL DEFAULT 3,
 department_id INT NULL,
 description TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_course_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS student_performance (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 course_id INT NOT NULL,
 semester VARCHAR(30) NOT NULL DEFAULT '2026-S1',
 attendance_rate DECIMAL(5,2) NOT NULL DEFAULT 100.00,
 assignment_rate DECIMAL(5,2) NOT NULL DEFAULT 100.00,
 midterm_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
 final_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
 advisor_note VARCHAR(255) NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uniq_student_course_sem (student_id, course_id, semester),
 CONSTRAINT fk_perf_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
 CONSTRAINT fk_perf_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS student_activity_logs (
 id INT AUTO_INCREMENT PRIMARY KEY,
 student_id INT NOT NULL,
 action VARCHAR(60) NOT NULL,
 details VARCHAR(255) NULL,
 ip_address VARCHAR(45) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_sal_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS lecturer_activity_logs (
 id INT AUTO_INCREMENT PRIMARY KEY,
 lecturer_id INT NOT NULL,
 action VARCHAR(60) NOT NULL,
 details VARCHAR(255) NULL,
 ip_address VARCHAR(45) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_lal_lecturer FOREIGN KEY (lecturer_id) REFERENCES lecturers(id) ON DELETE CASCADE
);
