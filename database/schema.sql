-- DMU Online Grade Management System (DMU-OGMS) Schema

CREATE DATABASE IF NOT EXISTS `dmu_grade_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dmu_grade_db`;

-- 1. Campuses Table
CREATE TABLE IF NOT EXISTS `campuses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `campus_name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `location` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Colleges / Institutes Table
CREATE TABLE IF NOT EXISTS `colleges` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `campus_id` INT NOT NULL,
  `college_name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`campus_id`) REFERENCES `campuses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Departments Table
CREATE TABLE IF NOT EXISTS `departments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `college_id` INT NOT NULL,
  `department_name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`college_id`) REFERENCES `colleges`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Admission Classifications Table (Regular, Extension, Summer, Distance)
CREATE TABLE IF NOT EXISTS `admission_classifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `classification_name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Academic Programs Table (Degree, Masters, Diploma)
CREATE TABLE IF NOT EXISTS `programs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `program_name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Academic Years Table
CREATE TABLE IF NOT EXISTS `academic_years` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `year_label` VARCHAR(20) NOT NULL UNIQUE, -- e.g., 2025/2026
  `is_active` TINYINT(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. System Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `role` ENUM('admin', 'registrar', 'hod', 'instructor', 'student') NOT NULL,
  `campus_id` INT DEFAULT NULL,
  `department_id` INT DEFAULT NULL,
  `status` ENUM('active', 'inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`campus_id`) REFERENCES `campuses`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Students Table
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `student_id_code` VARCHAR(50) NOT NULL UNIQUE, -- e.g., DMU153689
  `campus_id` INT NOT NULL,
  `college_id` INT NOT NULL,
  `department_id` INT NOT NULL,
  `admission_id` INT NOT NULL,
  `program_id` INT NOT NULL,
  `major` VARCHAR(100) NOT NULL,
  `current_year` INT NOT NULL DEFAULT 1, -- e.g., 1, 2, 3, 4, 5
  `current_semester` VARCHAR(10) NOT NULL DEFAULT 'I', -- I, II, III
  `status` ENUM('Active', 'Withdrawn', 'Graduated', 'Dismissed') DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`campus_id`) REFERENCES `campuses`(`id`),
  FOREIGN KEY (`college_id`) REFERENCES `colleges`(`id`),
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`),
  FOREIGN KEY (`admission_id`) REFERENCES `admission_classifications`(`id`),
  FOREIGN KEY (`program_id`) REFERENCES `programs`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Courses Catalog Table
CREATE TABLE IF NOT EXISTS `courses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `department_id` INT NOT NULL,
  `course_title` VARCHAR(150) NOT NULL,
  `course_code` VARCHAR(50) NOT NULL UNIQUE, -- e.g., SEng3052
  `credit_hours` DECIMAL(4,2) NOT NULL, -- Credit / ECTS
  `year_level` INT NOT NULL,
  `semester` VARCHAR(10) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Instructor Course Assignments Table
CREATE TABLE IF NOT EXISTS `instructor_assignments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `instructor_id` INT NOT NULL,
  `course_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL,
  `semester` VARCHAR(10) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`instructor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Student Enrollments Table
CREATE TABLE IF NOT EXISTS `student_enrollments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `course_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL,
  `semester` VARCHAR(10) NOT NULL,
  `year_level` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Grades Table (Includes State Machine: draft, submitted_hod, approved_hod, published_registrar)
CREATE TABLE IF NOT EXISTS `grades` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `enrollment_id` INT NOT NULL UNIQUE,
  `quiz_assignment_mark` DECIMAL(5,2) DEFAULT 0.00,
  `midterm_mark` DECIMAL(5,2) DEFAULT 0.00,
  `lab_project_mark` DECIMAL(5,2) DEFAULT 0.00,
  `final_exam_mark` DECIMAL(5,2) DEFAULT 0.00,
  `total_mark` DECIMAL(5,2) DEFAULT 0.00,
  `number_grade` DECIMAL(3,2) DEFAULT 0.00,
  `letter_grade` VARCHAR(5) DEFAULT 'F',
  `grade_point` DECIMAL(5,2) DEFAULT 0.00,
  `status` ENUM('draft', 'submitted_hod', 'approved_hod', 'published_registrar') DEFAULT 'draft',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`enrollment_id`) REFERENCES `student_enrollments`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Semester Summaries Table
CREATE TABLE IF NOT EXISTS `semester_summaries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `academic_year_id` INT NOT NULL,
  `semester` VARCHAR(10) NOT NULL,
  `year_level` INT NOT NULL,
  `prev_credit` DECIMAL(6,2) DEFAULT 0.00,
  `prev_gp` DECIMAL(8,2) DEFAULT 0.00,
  `prev_ang` DECIMAL(4,2) DEFAULT 0.00,
  `sem_credit` DECIMAL(6,2) DEFAULT 0.00,
  `sem_gp` DECIMAL(8,2) DEFAULT 0.00,
  `sem_ang` DECIMAL(4,2) DEFAULT 0.00,
  `cum_credit` DECIMAL(6,2) DEFAULT 0.00,
  `cum_gp` DECIMAL(8,2) DEFAULT 0.00,
  `cum_ang` DECIMAL(4,2) DEFAULT 0.00,
  `remark` ENUM('Promoted', 'Academic Warning', 'Academic Dismissal', 'Withdraw for Academic Reason', 'Complete Academic Dismissal', 'Graduation Approved') DEFAULT 'Promoted',
  `recorder_name` VARCHAR(150) DEFAULT 'Adey Menegiset Zewdie',
  `generated_by` VARCHAR(150) DEFAULT 'Lamesginew Andargie',
  `report_date` DATE DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. Security Audit Logs Table
CREATE TABLE IF NOT EXISTS `security_audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `username` VARCHAR(100) DEFAULT NULL,
  `user_role` VARCHAR(50) DEFAULT NULL,
  `ip_address` VARCHAR(50) NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `status` ENUM('SUCCESS', 'WARNING', 'VIOLATION') DEFAULT 'SUCCESS',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. Grade Change Logs (Audit Trail for Mark Updates)
CREATE TABLE IF NOT EXISTS `grade_change_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `grade_id` INT NOT NULL,
  `enrollment_id` INT NOT NULL,
  `previous_total` DECIMAL(5,2) DEFAULT 0.00,
  `new_total` DECIMAL(5,2) DEFAULT 0.00,
  `changed_by_user_id` INT NOT NULL,
  `changed_by_role` VARCHAR(50) NOT NULL,
  `reason` VARCHAR(255) DEFAULT 'Mark Entry Update',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
