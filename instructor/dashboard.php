<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['instructor']);
require_once __DIR__ . '/../config/database.php';

$user = getCurrentUser();
$pdo = getDBConnection();

// Fetch assigned courses for this instructor
$stmt = $pdo->prepare("
    SELECT ia.*, cr.course_title, cr.course_code, cr.credit_hours, cr.year_level, ay.year_label,
    (SELECT COUNT(*) FROM student_enrollments se WHERE se.course_id = cr.id AND se.academic_year_id = ia.academic_year_id AND se.semester = ia.semester) as student_count
    FROM instructor_assignments ia
    JOIN courses cr ON ia.course_id = cr.id
    JOIN academic_years ay ON ia.academic_year_id = ay.id
    WHERE ia.instructor_id = :instructor_id
");
$stmt->execute(['instructor_id' => $user['id']]);
$assigned_courses = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px;">
  <h2>Instructor Portal</h2>
  <p style="color: var(--text-muted);">Manage continuous assessment marks & submit course rosters for approval.</p>
</div>

<div class="card">
  <div class="card-header">
    <h3>My Assigned Teaching Courses (Academic Year 2025/2026)</h3>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Credit Hrs</th>
            <th>Year & Sem</th>
            <th>Enrolled Students</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($assigned_courses)): ?>
            <tr><td colspan="6" style="text-align:center; padding:20px; color:#94a3b8;">No courses currently assigned.</td></tr>
          <?php else: ?>
            <?php foreach ($assigned_courses as $course): ?>
              <tr>
                <td><code><?= htmlspecialchars($course['course_code']) ?></code></td>
                <td><strong><?= htmlspecialchars($course['course_title']) ?></strong></td>
                <td><?= number_format($course['credit_hours'], 1) ?></td>
                <td>Year <?= htmlspecialchars($course['year_level']) ?>, Sem <?= htmlspecialchars($course['semester']) ?></td>
                <td><span class="badge badge-info"><?= $course['student_count'] ?> Students</span></td>
                <td>
                  <a href="grade_entry.php?course_id=<?= $course['course_id'] ?>&sem=<?= urlencode($course['semester']) ?>&ay=<?= $course['academic_year_id'] ?>" class="btn-primary btn-sm" style="text-decoration:none;">Enter / Edit Marks</a>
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
