<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/auth_check.php';
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Debre Markos University - Online Grade Management System</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/print_grade.css">
</head>
<body>

<header class="dmu-header">
  <a href="../index.php" class="dmu-brand">
    <img src="../assets/images/dmu_official_logo.png" alt="DMU Official Seal" class="dmu-logo-img" onerror="this.src='../assets/images/dmu_official_logo.svg'">
    <div class="dmu-brand-text">
      <h1>ደብረ ማርቆስ ዩኒቨርሲቲ</h1>
      <p>DEBRE MARKOS UNIVERSITY</p>
    </div>
  </a>

  <nav class="dmu-nav-links">
    <a href="../index.php" class="dmu-nav-item">Home</a>

    <?php if ($user): ?>
      <?php if ($user['role'] === 'student'): ?>
        <a href="../student/dashboard.php" class="dmu-nav-item">Dashboard</a>
        <a href="../student/grade_report.php" class="dmu-nav-item">Official Grade Report</a>
        <a href="../student/course_history.php" class="dmu-nav-item">Course History</a>
      <?php elseif ($user['role'] === 'instructor'): ?>
        <a href="../instructor/dashboard.php" class="dmu-nav-item">Assigned Courses</a>
      <?php elseif ($user['role'] === 'hod'): ?>
        <a href="../hod/dashboard.php" class="dmu-nav-item">Department Dashboard</a>
        <a href="../hod/assign_instructor.php" class="dmu-nav-item">Assign Instructors</a>
        <a href="../hod/approve_grades.php" class="dmu-nav-item">Approve Grades</a>
      <?php elseif ($user['role'] === 'registrar'): ?>
        <a href="../registrar/dashboard.php" class="dmu-nav-item">Registrar Portal</a>
        <a href="../registrar/manage_students.php" class="dmu-nav-item">Student Roster</a>
        <a href="../registrar/grade_approval.php" class="dmu-nav-item">Lock & Publish Grades</a>
        <a href="../admin/audit_logs.php" class="dmu-nav-item">Audit Logs</a>
      <?php elseif ($user['role'] === 'admin'): ?>
        <a href="../admin/dashboard.php" class="dmu-nav-item">Control Panel</a>
        <a href="../admin/campuses.php" class="dmu-nav-item">Campuses</a>
        <a href="../admin/departments.php" class="dmu-nav-item">Departments</a>
        <a href="../admin/courses.php" class="dmu-nav-item">Courses</a>
        <a href="../admin/users.php" class="dmu-nav-item">Users</a>
        <a href="../admin/audit_logs.php" class="dmu-nav-item">Security Logs</a>
      <?php endif; ?>

      <span class="user-badge"><?= htmlspecialchars($user['role']) ?>: <?= htmlspecialchars($user['full_name']) ?></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    <?php else: ?>
      <a href="../index.php" class="dmu-nav-item user-badge" style="background:var(--accent-gold); color:var(--primary-dmu); text-decoration:none;">🔑 Login</a>
    <?php endif; ?>
  </nav>
</header>

<main class="container">
