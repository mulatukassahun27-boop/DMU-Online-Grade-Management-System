<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$msg = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();
    $dept_id = intval($_POST['department_id'] ?? 0);
    $title = trim($_POST['course_title'] ?? '');
    $code = trim($_POST['course_code'] ?? '');
    $credit = floatval($_POST['credit_hours'] ?? 3.0);
    $year = intval($_POST['year_level'] ?? 1);
    $semester = trim($_POST['semester'] ?? 'I');

    if ($dept_id && $title && $code && $credit) {
        $stmt = $pdo->prepare("
            INSERT INTO courses (department_id, course_title, course_code, credit_hours, year_level, semester)
            VALUES (:did, :title, :code, :credit, :year, :sem)
        ");
        $stmt->execute(['did' => $dept_id, 'title' => $title, 'code' => $code, 'credit' => $credit, 'year' => $year, 'sem' => $semester]);
        logSecurityAudit('ADD_COURSE', "Admin {$user['username']} added course {$code} ({$title})");
        $msg = "New course added to catalog successfully!";
        $msg_type = "success";
    }
}

$departments = $pdo->query("SELECT * FROM departments ORDER BY department_name ASC")->fetchAll();

$courses = $pdo->query("
    SELECT cr.*, d.department_name, d.code as dept_code
    FROM courses cr
    JOIN departments d ON cr.department_id = d.id
    ORDER BY cr.id DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>DMU Course Catalog Management</h2>
    <p style="color: var(--text-muted);">Define curriculum courses, course codes, and credit hours.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Admin Panel</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>Add New Course to Catalog</h3>
  </div>
  <div class="card-body">
    <form method="POST" action="" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; align-items: end;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
      <div class="form-group" style="margin-bottom: 0;">
        <label>Department</label>
        <select name="department_id" class="form-control" required>
          <option value="">-- Choose Department --</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['department_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Course Code</label>
        <input type="text" name="course_code" class="form-control" placeholder="e.g. SEng3052" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Course Title</label>
        <input type="text" name="course_title" class="form-control" placeholder="e.g. Software Architecture" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Credit Hours / ECTS</label>
        <input type="number" step="0.5" min="1" max="10" name="credit_hours" class="form-control" value="3.0" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Year Level</label>
        <select name="year_level" class="form-control" required>
          <option value="1">Year 1</option>
          <option value="2">Year 2</option>
          <option value="3" selected>Year 3</option>
          <option value="4">Year 4</option>
          <option value="5">Year 5</option>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Semester</label>
        <select name="semester" class="form-control" required>
          <option value="I">Semester I</option>
          <option value="II" selected>Semester II</option>
          <option value="III">Summer</option>
        </select>
      </div>

      <div>
        <button type="submit" class="btn-primary" style="padding: 10px 20px;">Save Course</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Courses Catalog</h3>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Department</th>
            <th>Credit Hours</th>
            <th>Year & Semester</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($courses as $c): ?>
            <tr>
              <td><code><?= htmlspecialchars($c['course_code']) ?></code></td>
              <td><strong><?= htmlspecialchars($c['course_title']) ?></strong></td>
              <td><?= htmlspecialchars($c['department_name']) ?></td>
              <td><?= number_format($c['credit_hours'], 1) ?></td>
              <td>Year <?= htmlspecialchars($c['year_level']) ?>, Sem <?= htmlspecialchars($c['semester']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
