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

CREATE TABLE IF NOT EXISTS semesters (
 id INT AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(30) NOT NULL UNIQUE,
 label VARCHAR(60) NOT NULL,
 sort_order INT NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO departments (code, name, description) VALUES
 ('CS-01', 'Computer Science', 'Software engineering, AI, networks, and data systems'),
 ('ENG-02', 'Engineering', 'Civil, electrical, and mechanical engineering'),
 ('MED-03', 'Medicine', 'General medicine and clinical sciences'),
 ('BUS-04', 'Business Administration', 'Management, entrepreneurship, and strategy'),
 ('LAW-05', 'Law & Sharia', 'Legal studies, constitutional law, and Sharia'),
 ('EDU-06', 'Education', 'Pedagogy, curriculum, and educational leadership'),
 ('AGR-07', 'Agriculture & Veterinary', 'Agronomy, livestock, and veterinary sciences'),
 ('ECO-08', 'Economics & Political Science', 'Macroeconomics, public policy, and governance'),
 ('PUB-09', 'Public Health', 'Epidemiology, community health, and nutrition'),
 ('ACC-10', 'Accounting & Finance', 'Auditing, corporate finance, and banking');

INSERT IGNORE INTO semesters (code, label, sort_order) VALUES
 ('Semester 1', 'Semester 1 (Year 1 • S1)', 1),
 ('Semester 2', 'Semester 2 (Year 1 • S2)', 2),
 ('Semester 3', 'Semester 3 (Year 2 • S1)', 3),
 ('Semester 4', 'Semester 4 (Year 2 • S2)', 4),
 ('Semester 5', 'Semester 5 (Year 3 • S1)', 5),
 ('Semester 6', 'Semester 6 (Year 3 • S2)', 6),
 ('Semester 7', 'Semester 7 (Year 4 • S1)', 7),
 ('Semester 8', 'Semester 8 (Year 4 • S2)', 8),
 ('2026-S1', 'Semester 9 (2026 • S1)', 9),
 ('2026-S2', 'Semester 10 (2026 • S2)', 10);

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
