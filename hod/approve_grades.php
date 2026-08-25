<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['hod']);
require_once __DIR__ . '/../config/database.php';

$user = getCurrentUser();
$pdo = getDBConnection();

$course_id = intval($_GET['course_id'] ?? 0);

// Fetch all courses belonging to HoD's department
$deptCoursesStmt = $pdo->prepare("SELECT * FROM courses WHERE department_id = :dept_id ORDER BY course_code ASC");
$deptCoursesStmt->execute(['dept_id' => $user['department_id']]);
$dept_courses = $deptCoursesStmt->fetchAll();

// Default to the first course if no specific course_id parameter was provided
if (!$course_id && !empty($dept_courses)) {
    $course_id = $dept_courses[0]['id'];
}

// Fetch selected course details
$course = null;
if ($course_id > 0) {
    $cStmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id LIMIT 1");
    $cStmt->execute(['id' => $course_id]);
    $course = $cStmt->fetch();
}

$msg = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();
    $action = $_POST['action'] ?? '';
    if ($action === 'approve_all' && $course) {
        $uStmt = $pdo->prepare("
            UPDATE grades g
            JOIN student_enrollments se ON g.enrollment_id = se.id
            SET g.status = 'approved_hod'
            WHERE se.course_id = :course_id
        ");
        $uStmt->execute(['course_id' => $course_id]);
        logSecurityAudit('HOD_GRADE_APPROVAL', "HoD {$user['username']} approved grade roster for course {$course['course_code']}");
        $msg = "Department Head (HoD) approved grade roster for {$course['course_code']}! Sent to Registrar for final publishing.";
        $msg_type = "success";
    }
}

// Fetch enrolled student grades for selected course
$students = [];
if ($course) {
    $stStmt = $pdo->prepare("
        SELECT se.id as enrollment_id, s.student_id_code, u.full_name, g.quiz_assignment_mark, g.midterm_mark, g.lab_project_mark, g.final_exam_mark, g.total_mark, g.letter_grade, g.number_grade, g.grade_point, g.status as grade_status
        FROM student_enrollments se
        JOIN students s ON se.student_id = s.id
        JOIN users u ON s.user_id = u.id
        LEFT JOIN grades g ON g.enrollment_id = se.id
        WHERE se.course_id = :course_id
        ORDER BY s.student_id_code ASC
    ");
    $stStmt->execute(['course_id' => $course_id]);
    $students = $stStmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
  <div>
    <h2>Department Head Grade Approval Workspace</h2>
    <p style="color: var(--text-muted);">Verify instructor continuous assessment entries before forwarding to University Registrar.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to HoD Dashboard</a>
</div>

<!-- Course Selector Dropdown Card -->
<div class="card" style="margin-bottom: 24px;">
  <div class="card-body" style="padding: 16px 20px;">
    <form method="GET" action="approve_grades.php" style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
      <label style="font-weight: 700; color: var(--primary-dmu); margin:0;">Select Department Course to Audit:</label>
      <select name="course_id" class="form-control" style="max-width: 420px; display: inline-block;" onchange="this.form.submit()">
        <?php foreach ($dept_courses as $dc): ?>
          <option value="<?= $dc['id'] ?>" <?= $dc['id'] == $course_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($dc['course_code']) ?> - <?= htmlspecialchars($dc['course_title']) ?> (Yr <?= htmlspecialchars($dc['year_level']) ?>, Sem <?= htmlspecialchars($dc['semester']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-primary" style="width: auto; padding: 8px 20px;">View Roster</button>
    </form>
  </div>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<?php if (!$course): ?>
  <div class="alert alert-danger">No course found for your department. Please contact System Administrator.</div>
<?php else: ?>
  <div class="card">
    <div class="card-header">
      <h3>Grade Roster Audit Table: <?= htmlspecialchars($course['course_title']) ?> (<?= htmlspecialchars($course['course_code']) ?>)</h3>
      <span class="badge badge-info"><?= count($students) ?> Enrolled Students</span>
    </div>
    <div class="card-body" style="padding: 0;">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Student ID</th>
              <th>Full Name</th>
              <th>Quiz (20%)</th>
              <th>Midterm (25%)</th>
              <th>Lab (15%)</th>
              <th>Final (40%)</th>
              <th>Total Mark</th>
              <th>Letter Grade</th>
              <th>GP</th>
              <th>Current Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($students)): ?>
              <tr><td colspan="10" style="text-align:center; padding:20px; color:#94a3b8;">No student enrollments found for this course.</td></tr>
            <?php else: ?>
              <?php foreach ($students as $s): ?>
                <tr>
                  <td><code><?= htmlspecialchars($s['student_id_code']) ?></code></td>
                  <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                  <td><?= floatval($s['quiz_assignment_mark']) ?></td>
                  <td><?= floatval($s['midterm_mark']) ?></td>
                  <td><?= floatval($s['lab_project_mark']) ?></td>
                  <td><?= floatval($s['final_exam_mark']) ?></td>
                  <td><strong><?= number_format($s['total_mark'], 2) ?></strong></td>
                  <td><span class="badge badge-info"><?= htmlspecialchars($s['letter_grade'] ?? 'F') ?></span></td>
                  <td><?= number_format($s['grade_point'], 2) ?></td>
                  <td>
                    <?php if ($s['grade_status'] === 'submitted_hod'): ?>
                      <span class="badge badge-warning">Awaiting Approval</span>
                    <?php elseif ($s['grade_status'] === 'approved_hod'): ?>
                      <span class="badge badge-info">Approved HoD</span>
                    <?php elseif ($s['grade_status'] === 'published_registrar'): ?>
                      <span class="badge badge-success">Published Registrar</span>
                    <?php else: ?>
                      <span class="badge badge-danger">Draft</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <?php if (!empty($students)): ?>
    <form method="POST" action="" style="display:flex; justify-content:flex-end; margin-bottom: 40px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
      <button type="submit" name="action" value="approve_all" class="btn-primary btn-gold" style="width: auto; padding: 12px 28px; font-size: 1.0rem;" onclick="return confirm('Approve this entire course grade roster and forward to Registrar?');">
        ✓ Approve & Forward Grade Roster to Registrar
      </button>
    </form>
  <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
