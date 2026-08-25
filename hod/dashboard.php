<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['hod']);
require_once __DIR__ . '/../config/database.php';

$user = getCurrentUser();
$pdo = getDBConnection();

// Fetch department courses needing HoD approval
$stmt = $pdo->prepare("
    SELECT cr.id as course_id, cr.course_title, cr.course_code, cr.credit_hours, u.full_name as instructor_name, COUNT(g.id) as grade_count, g.status as roster_status, ia.academic_year_id
    FROM courses cr
    JOIN instructor_assignments ia ON ia.course_id = cr.id
    JOIN users u ON ia.instructor_id = u.id
    JOIN student_enrollments se ON se.course_id = cr.id
    JOIN grades g ON g.enrollment_id = se.id
    WHERE cr.department_id = :dept_id
    GROUP BY cr.id, g.status
");
$stmt->execute(['dept_id' => $user['department_id']]);
$rosters = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px;">
  <h2>Head of Department (HoD) Dashboard</h2>
  <p style="color: var(--text-muted);">Manage department course assignments & review instructor mark submissions.</p>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">📚</div>
    <div class="stat-info">
      <h4>Department Courses</h4>
      <div class="stat-value"><?= count($rosters) ?></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">👥</div>
    <div class="stat-info">
      <h4>Faculty Members</h4>
      <div class="stat-value">4</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon">⏳</div>
    <div class="stat-info">
      <h4>Pending Approvals</h4>
      <div class="stat-value" style="color: var(--warning);">
        <?php
          $pending = array_filter($rosters, fn($r) => $r['roster_status'] === 'submitted_hod');
          echo count($pending);
        ?>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Submitted Department Course Grade Rosters</h3>
    <a href="assign_instructor.php" class="btn-primary btn-sm btn-gold" style="text-decoration:none;">Assign Courses to Faculty</a>
  </div>
  <div class="card-body" style="padding: 0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Instructor</th>
            <th>Credit Hrs</th>
            <th>Submitted Grades</th>
            <th>Roster Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rosters)): ?>
            <tr><td colspan="7" style="text-align:center; padding:20px; color:#94a3b8;">No course rosters currently pending.</td></tr>
          <?php else: ?>
            <?php foreach ($rosters as $r): ?>
              <tr>
                <td><code><?= htmlspecialchars($r['course_code']) ?></code></td>
                <td><strong><?= htmlspecialchars($r['course_title']) ?></strong></td>
                <td><?= htmlspecialchars($r['instructor_name']) ?></td>
                <td><?= number_format($r['credit_hours'], 1) ?></td>
                <td><?= $r['grade_count'] ?> Students</td>
                <td>
                  <?php if ($r['roster_status'] === 'submitted_hod'): ?>
                    <span class="badge badge-warning">Awaiting HoD Review</span>
                  <?php elseif ($r['roster_status'] === 'approved_hod'): ?>
                    <span class="badge badge-info">Approved by HoD</span>
                  <?php elseif ($r['roster_status'] === 'published_registrar'): ?>
                    <span class="badge badge-success">Published by Registrar</span>
                  <?php else: ?>
                    <span class="badge badge-info">Draft</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="approve_grades.php?course_id=<?= $r['course_id'] ?>" class="btn-primary btn-sm" style="text-decoration:none;">Review & Approve</a>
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
