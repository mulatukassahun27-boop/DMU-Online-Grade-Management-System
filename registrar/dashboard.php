<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['registrar', 'admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Fetch summary metrics
$students_count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$campuses_count = $pdo->query("SELECT COUNT(*) FROM campuses")->fetchColumn();
$published_grades = $pdo->query("SELECT COUNT(*) FROM grades WHERE status = 'published_registrar'")->fetchColumn();
$pending_grades = $pdo->query("SELECT COUNT(*) FROM grades WHERE status = 'approved_hod'")->fetchColumn();

// Fetch grade approval queue
$queueStmt = $pdo->query("
    SELECT cr.id as course_id, cr.course_code, cr.course_title, col.college_name, c.campus_name, u.full_name as instructor_name, COUNT(g.id) as student_count
    FROM grades g
    JOIN student_enrollments se ON g.enrollment_id = se.id
    JOIN courses cr ON se.course_id = cr.id
    JOIN departments d ON cr.department_id = d.id
    JOIN colleges col ON d.college_id = col.id
    JOIN campuses c ON col.campus_id = c.id
    JOIN instructor_assignments ia ON ia.course_id = cr.id
    JOIN users u ON ia.instructor_id = u.id
    WHERE g.status = 'approved_hod'
    GROUP BY cr.id
");
$queue = $queueStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px;">
  <h2>Debre Markos University Registrar Portal</h2>
  <p style="color: var(--text-muted);">Manage student records, lock semester grades, and publish official Grade Reports across all campuses.</p>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">🎓</div>
    <div class="stat-info">
      <h4>Total Enrolled Students</h4>
      <div class="stat-value"><?= $students_count ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">🏛️</div>
    <div class="stat-info">
      <h4>Active Campuses</h4>
      <div class="stat-value"><?= $campuses_count ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">✅</div>
    <div class="stat-info">
      <h4>Published Course Grades</h4>
      <div class="stat-value" style="color: var(--success);"><?= $published_grades ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">🔐</div>
    <div class="stat-info">
      <h4>Pending Registrar Locks</h4>
      <div class="stat-value" style="color: var(--warning);"><?= $pending_grades ?></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Courses Awaiting Registrar Locking & Final Publishing</h3>
    <a href="grade_approval.php" class="btn-primary btn-sm btn-gold" style="text-decoration:none;">Open Grade Publishing Workspace</a>
  </div>
  <div class="card-body" style="padding: 0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Campus</th>
            <th>College</th>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Instructor</th>
            <th>Approved Students</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($queue)): ?>
            <tr><td colspan="7" style="text-align:center; padding:20px; color:#10b981; font-weight:600;">✓ All approved course grades have been locked & published by Registrar.</td></tr>
          <?php else: ?>
            <?php foreach ($queue as $q): ?>
              <tr>
                <td><span class="badge badge-info"><?= htmlspecialchars($q['campus_name']) ?></span></td>
                <td><?= htmlspecialchars($q['college_name']) ?></td>
                <td><code><?= htmlspecialchars($q['course_code']) ?></code></td>
                <td><strong><?= htmlspecialchars($q['course_title']) ?></strong></td>
                <td><?= htmlspecialchars($q['instructor_name']) ?></td>
                <td><?= $q['student_count'] ?> Students</td>
                <td>
                  <a href="grade_approval.php?course_id=<?= $q['course_id'] ?>" class="btn-primary btn-sm btn-gold" style="text-decoration:none;">Lock & Publish</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
