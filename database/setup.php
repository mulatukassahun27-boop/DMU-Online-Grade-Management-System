<?php
require_once __DIR__ . '/../config/database.php';

echo "<h2>DMU Online Grade Management System - Database Initializer</h2>";

$pdoRaw = getRawPDOConnection();
if (!$pdoRaw) {
    die("<p style='color:red;'>Could not connect to MySQL server. Please ensure XAMPP Apache & MySQL are running.</p>");
}

try {
    // 1. Execute SQL schema
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    $pdoRaw->exec($sql);
    echo "<p style='color:green;'>✓ Database 'dmu_grade_db' and tables created successfully.</p>";

    // Now connect to the database
    $pdo = getDBConnection();

    // Clear old sample data to ensure fresh clean state if re-run
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE grade_change_logs;");
    $pdo->exec("TRUNCATE TABLE security_audit_logs;");
    $pdo->exec("TRUNCATE TABLE grades;");
    $pdo->exec("TRUNCATE TABLE semester_summaries;");
    $pdo->exec("TRUNCATE TABLE student_enrollments;");
    $pdo->exec("TRUNCATE TABLE instructor_assignments;");
    $pdo->exec("TRUNCATE TABLE courses;");
    $pdo->exec("TRUNCATE TABLE students;");
    $pdo->exec("TRUNCATE TABLE users;");
    $pdo->exec("TRUNCATE TABLE academic_years;");
    $pdo->exec("TRUNCATE TABLE programs;");
    $pdo->exec("TRUNCATE TABLE admission_classifications;");
    $pdo->exec("TRUNCATE TABLE departments;");
    $pdo->exec("TRUNCATE TABLE colleges;");
    $pdo->exec("TRUNCATE TABLE campuses;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 2. Seed Campuses
    $pdo->exec("INSERT INTO campuses (id, campus_name, code, location) VALUES
        (1, 'Main Campus (Debre Markos)', 'MAIN', 'Debre Markos, Amhara'),
        (2, 'Tena Campus (Health Science)', 'TENA', 'Debre Markos, Amhara'),
        (3, 'Burie Campus (Agriculture & Tech)', 'BURIE', 'Burie, Amhara'),
        (4, 'Bichena Campus', 'BICHENA', 'Bichena, Amhara');
    ");

    // 3. Seed Colleges
    $pdo->exec("INSERT INTO colleges (id, campus_id, college_name, code) VALUES
        (1, 1, 'Institute of Technology', 'IoT'),
        (2, 2, 'College of Medicine & Health Sciences', 'CMHS'),
        (3, 3, 'College of Agriculture & Natural Resources', 'CANR'),
        (4, 1, 'College of Natural & Computational Sciences', 'CNCS'),
        (5, 1, 'College of Business & Economics', 'CBE');
    ");

    // 4. Seed Departments
    $pdo->exec("INSERT INTO departments (id, college_id, department_name, code) VALUES
        (1, 1, 'Software Engineering', 'SEng'),
        (2, 1, 'Computer Science', 'CS'),
        (3, 1, 'Electrical & Computer Engineering', 'ECE'),
        (4, 2, 'Nursing', 'NURS'),
        (5, 2, 'Medicine', 'MED'),
        (6, 3, 'Plant Sciences', 'PLSC'),
        (7, 5, 'Accounting & Finance', 'AcFn');
    ");

    // 5. Seed Admission Classifications
    $pdo->exec("INSERT INTO admission_classifications (id, classification_name) VALUES
        (1, 'Regular'),
        (2, 'Extension (Night)'),
        (3, 'Extension (Weekend)'),
        (4, 'Summer'),
        (5, 'Distance');
    ");

    // 6. Seed Programs
    $pdo->exec("INSERT INTO programs (id, program_name) VALUES
        (1, 'Degree'),
        (2, 'Masters'),
        (3, 'PhD'),
        (4, 'Diploma');
    ");

    // 7. Seed Academic Years
    $pdo->exec("INSERT INTO academic_years (id, year_label, is_active) VALUES
        (1, '2024/2025', 0),
        (2, '2025/2026', 1),
        (3, '2026/2027', 0);
    ");

    // Standard default password hash for '123456'
    $passHash = password_hash('123456', PASSWORD_BCRYPT);

    // 8. Seed Users
    $pdo->exec("INSERT INTO users (id, username, password, full_name, email, phone, role, campus_id, department_id) VALUES
        (1, 'admin', '$passHash', 'System Super Admin', 'admin@dmu.edu.et', '0911000001', 'admin', 1, 1),
        (2, 'registrar_main', '$passHash', 'Adey Menegiset Zewdie', 'registrar@dmu.edu.et', '0911000002', 'registrar', 1, 1),
        (3, 'registrar_tena', '$passHash', 'Dr. Getachew Tadesse', 'tena.registrar@dmu.edu.et', '0911000003', 'registrar', 2, 4),
        (4, 'hod_seng', '$passHash', 'Lamesginew Andargie', 'hod.seng@dmu.edu.et', '0911000004', 'hod', 1, 1),
        (5, 'inst_kebede', '$passHash', 'Ins. Kebede Alemu', 'kebede@dmu.edu.et', '0911000005', 'instructor', 1, 1),
        (6, 'inst_tewodros', '$passHash', 'Ins. Tewodros Kassahun', 'tewodros@dmu.edu.et', '0911000006', 'instructor', 1, 1),
        (7, 'student_abebe', '$passHash', 'ABEBE MESFIN BELAY', 'abebe.mesfin@student.dmu.edu.et', '0911123456', 'student', 1, 1),
        (8, 'student_tigist', '$passHash', 'TIGIST HAILU MAMO', 'tigist.hailu@student.dmu.edu.et', '0911987654', 'student', 2, 4);
    ");

    // 9. Seed Students
    $pdo->exec("INSERT INTO students (id, user_id, student_id_code, campus_id, college_id, department_id, admission_id, program_id, major, current_year, current_semester, status) VALUES
        (1, 7, 'DMU153689', 1, 1, 1, 1, 1, 'Software Engineering', 3, 'II', 'Active'),
        (2, 8, 'DMU164920', 2, 2, 4, 1, 1, 'Nursing', 2, 'I', 'Active');
    ");

    // 10. Seed Courses
    $pdo->exec("INSERT INTO courses (id, department_id, course_title, course_code, credit_hours, year_level, semester) VALUES
        (1, 1, 'Software Architecture and Design', 'SEng3052', 3.00, 3, 'II'),
        (2, 1, 'Advanced Programming', 'SEng3062', 4.00, 3, 'II'),
        (3, 1, 'Fundamentals of Cloud Computing', 'SEng3072', 3.00, 3, 'II'),
        (4, 1, 'Fundamentals of Distributed System', 'SEng3074', 3.00, 3, 'II'),
        (5, 1, 'Fundamental of Artificial Intelligence', 'SEng3092', 3.00, 3, 'II'),
        (6, 1, 'Software Project Management', 'SEng3112', 3.00, 3, 'II'),
        (7, 4, 'Fundamentals of Nursing Practice', 'NURS2011', 4.00, 2, 'I');
    ");

    // 11. Seed Instructor Assignments
    $pdo->exec("INSERT INTO instructor_assignments (instructor_id, course_id, academic_year_id, semester) VALUES
        (5, 1, 2, 'II'),
        (5, 2, 2, 'II'),
        (5, 3, 2, 'II'),
        (6, 4, 2, 'II'),
        (6, 5, 2, 'II'),
        (6, 6, 2, 'II');
    ");

    // 12. Seed Student Enrollments for Student Abebe Mesfin (DMU153689)
    $pdo->exec("INSERT INTO student_enrollments (id, student_id, course_id, academic_year_id, semester, year_level) VALUES
        (1, 1, 1, 2, 'II', 3),
        (2, 1, 2, 2, 'II', 3),
        (3, 1, 3, 2, 'II', 3),
        (4, 1, 4, 2, 'II', 3),
        (5, 1, 5, 2, 'II', 3),
        (6, 1, 6, 2, 'II', 3);
    ");

    // 13. Seed Grades (Published state)
    $pdo->exec("INSERT INTO grades (enrollment_id, quiz_assignment_mark, midterm_mark, lab_project_mark, final_exam_mark, total_mark, number_grade, letter_grade, grade_point, status) VALUES
        (1, 20.00, 20.00, 10.00, 38.00, 88.00, 4.00, 'A', 12.00, 'published_registrar'),
        (2, 18.00, 18.00, 8.00, 34.00, 78.00, 3.50, 'B+', 14.00, 'published_registrar'),
        (3, 20.00, 25.00, 10.00, 40.00, 95.00, 4.00, 'A+', 12.00, 'published_registrar'),
        (4, 17.00, 18.00, 9.00, 33.00, 77.00, 3.50, 'B+', 10.50, 'published_registrar'),
        (5, 19.00, 20.00, 9.00, 35.00, 83.00, 3.75, 'A-', 11.25, 'published_registrar'),
        (6, 20.00, 24.00, 10.00, 39.00, 93.00, 4.00, 'A+', 12.00, 'published_registrar');
    ");

    // 14. Seed Semester Summary
    $pdo->exec("INSERT INTO semester_summaries 
        (student_id, academic_year_id, semester, year_level, prev_credit, prev_gp, prev_ang, sem_credit, sem_gp, sem_ang, cum_credit, cum_gp, cum_ang, remark, recorder_name, generated_by, report_date) 
        VALUES
        (1, 2, 'II', 3, 101.00, 380.00, 3.76, 19.00, 71.75, 3.78, 120.00, 451.75, 3.76, 'Promoted', 'Adey Menegiset Zewdie', 'Lamesginew Andargie', '2025-12-13');
    ");

    // 15. Seed Security Audit Logs
    $pdo->exec("INSERT INTO security_audit_logs (user_id, username, user_role, ip_address, action, details, status) VALUES
        (1, 'admin', 'admin', '127.0.0.1', 'SYSTEM_INIT', 'DMU Online Grade System security module active', 'SUCCESS'),
        (2, 'registrar_main', 'registrar', '127.0.0.1', 'GRADE_LOCK', 'Locked course SEng3052 grades for publication', 'SUCCESS'),
        (7, 'student_abebe', 'student', '127.0.0.1', 'GRADE_VIEW', 'Viewed official grade report for DMU153689', 'SUCCESS');
    ");

    echo "<p style='color:green;'>✓ Seed data pre-populated successfully!</p>";
    echo "<hr>";
    echo "<h3>Demo Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Student (Abebe Mesfin):</strong> Username: <code>student_abebe</code> | Password: <code>123456</code> (Student ID: <code>DMU153689</code>)</li>";
    echo "<li><strong>Instructor (Ins. Kebede):</strong> Username: <code>inst_kebede</code> | Password: <code>123456</code></li>";
    echo "<li><strong>Department Head (HoD):</strong> Username: <code>hod_seng</code> | Password: <code>123456</code></li>";
    echo "<li><strong>Registrar Staff:</strong> Username: <code>registrar_main</code> | Password: <code>123456</code></li>";
    echo "<li><strong>Super Admin:</strong> Username: <code>admin</code> | Password: <code>123456</code></li>";
    echo "</ul>";
    echo "<p><a href='../index.php' style='padding:10px 20px; background:#003366; color:#fff; text-decoration:none; border-radius:5px;'>Go to DMU Homepage & Login Portal</a></p>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>Error executing database setup: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
