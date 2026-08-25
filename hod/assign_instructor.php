<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['hod']);
require_once __DIR__ . '/../config/database.php';

$user = getCurrentUser();
$pdo = getDBConnection();

$msg = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();
    $instructor_id = intval($_POST['instructor_id']);
    $course_id = intval($_POST['course_id']);
    $ay_id = intval($_POST['academic_year_id']);
    $semester = trim($_POST['semester']);

    if ($instructor_id && $course_id && $ay_id && $semester) {
        $stmt = $pdo->prepare("
            INSERT INTO instructor_assignments (instructor_id, course_id, academic_year_id, semester)
            VALUES (:inst_id, :course_id, :ay_id, :sem)
        ");
        $stmt->execute(['inst_id' => $instructor_id, 'course_id' => $course_id, 'ay_id' => $ay_id, 'sem' => $semester]);
        logSecurityAudit('ASSIGN_INSTRUCTOR', "HoD {$user['username']} assigned instructor ID {$instructor_id} to course ID {$course_id}");
        $msg = "Course assigned to instructor successfully!";
        $msg_type = "success";
    }
}

// Fetch instructors in department
$instStmt = $pdo->prepare("SELECT id, full_name FROM users WHERE role = 'instructor' AND department_id = :dept_id");
$instStmt->execute(['dept_id' => $user['department_id']]);
$instructors = $instStmt->fetchAll();

// Fetch department courses
$crsStmt = $pdo->prepare("SELECT id, course_title, course_code FROM courses WHERE department_id = :dept_id");
$crsStmt->execute(['dept_id' => $user['department_id']]);
$courses = $crsStmt->fetchAll();

// Fetch active academic year
$ayStmt = $pdo->query("SELECT id, year_label FROM academic_years");
$academic_years = $ayStmt->fetchAll();

// Fetch current assignments
$assStmt = $pdo->prepare("
    SELECT ia.*, u.full_name as instructor_name, cr.course_title, cr.course_code, ay.year_label
    FROM instructor_assignments ia
    JOIN users u ON ia.instructor_id = u.id
    JOIN courses cr ON ia.course_id = cr.id
    JOIN academic_years ay ON ia.academic_year_id = ay.id
    WHERE cr.department_id = :dept_id
");
$assStmt->execute(['dept_id' => $user['department_id']]);
$assignments = $assStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display:flex; justify-content:space-between; align-items:center;">
  <div>
    <h2>Assign Department Courses to Faculty</h2>
    <p style="color: var(--text-muted);">Allocate course responsibilities for instructors.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to HoD Dashboard</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>New Course Assignment Form</h3>
  </div>
  <div class="card-body">
    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
        <div class="form-group">
          <label>Select Instructor</label>
          <select name="instructor_id" class="form-control" required>
            <option value="">-- Choose Instructor --</option>
            <?php foreach ($instructors as $inst): ?>
              <option value="<?= $inst['id'] ?>"><?= htmlspecialchars($inst['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Select Course</label>
          <select name="course_id" class="form-control" required>
            <option value="">-- Choose Course --</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['course_code']) ?> - <?= htmlspecialchars($c['course_title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Academic Year</label>
          <select name="academic_year_id" class="form-control" required>
            <?php foreach ($academic_years as $ay): ?>
              <option value="<?= $ay['id'] ?>"><?= htmlspecialchars($ay['year_label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Semester</label>
          <select name="semester" class="form-control" required>
            <option value="I">Semester I</option>
            <option value="II" selected>Semester II</option>
            <option value="III">Semester III (Summer)</option>
          </select>
        </div>
      </div>

      <button type="submit" class="btn-primary" style="width: auto; padding: 10px 24px;">Save Course Assignment</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Active Course Assignments</h3>
  </div>
  <div class="card-body" style="padding: 0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Assigned Instructor</th>
            <th>Academic Year</th>
            <th>Semester</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($assignments as $a): ?>
            <tr>
              <td><code><?= htmlspecialchars($a['course_code']) ?></code></td>
              <td><strong><?= htmlspecialchars($a['course_title']) ?></strong></td>
              <td><?= htmlspecialchars($a['instructor_name']) ?></td>
              <td><?= htmlspecialchars($a['year_label']) ?></td>
              <td>Semester <?= htmlspecialchars($a['semester']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
