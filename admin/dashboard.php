<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

$total_campuses = $pdo->query("SELECT COUNT(*) FROM campuses")->fetchColumn();
$total_colleges = $pdo->query("SELECT COUNT(*) FROM colleges")->fetchColumn();
$total_departments = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_courses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px;">
  <h2>System Super Admin Control Panel</h2>
  <p style="color: var(--text-muted);">Manage Debre Markos University infrastructure, campuses, departments, courses, and user credentials.</p>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">🏛️</div>
    <div class="stat-info">
      <h4>Campuses</h4>
      <div class="stat-value"><?= $total_campuses ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">🏢</div>
    <div class="stat-info">
      <h4>Colleges & Institutes</h4>
      <div class="stat-value"><?= $total_colleges ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">🎓</div>
    <div class="stat-info">
      <h4>Departments</h4>
      <div class="stat-value"><?= $total_departments ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">📖</div>
    <div class="stat-info">
      <h4>Courses Catalog</h4>
      <div class="stat-value"><?= $total_courses ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">👤</div>
    <div class="stat-info">
      <h4>System Accounts</h4>
      <div class="stat-value"><?= $total_users ?></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Quick Management Controls</h3>
  </div>
  <div class="card-body">
    <div style="display: flex; flex-wrap: wrap; gap: 14px;">
      <a href="import_students.php" class="btn-primary btn-gold" style="text-decoration:none; width:auto; padding: 12px 24px;">🚀 Bulk Import DMU Real Student Roster (Excel/CSV)</a>
      <a href="users.php" class="btn-primary btn-gold" style="text-decoration:none; width:auto; padding: 12px 24px;">👤 Manage System User Accounts</a>
      <a href="campuses.php" class="btn-primary btn-gold" style="text-decoration:none; width:auto; padding: 12px 24px;">🏛️ Manage Campuses</a>
      <a href="departments.php" class="btn-primary btn-gold" style="text-decoration:none; width:auto; padding: 12px 24px;">🎓 Manage Colleges & Departments</a>
      <a href="courses.php" class="btn-primary btn-gold" style="text-decoration:none; width:auto; padding: 12px 24px;">📖 Manage Course Catalog</a>
      <a href="backup_db.php" class="btn-primary btn-gold" style="text-decoration:none; width:auto; padding: 12px 24px;">💾 1-Click Database SQL Backup</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
