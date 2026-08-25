<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['registrar', 'admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Filters
$campus_id = $_GET['campus_id'] ?? '';
$admission_id = $_GET['admission_id'] ?? '';
$search = trim($_GET['search'] ?? '');

$query = "
    SELECT s.*, u.full_name, u.email, c.campus_name, col.college_name, d.department_name, adm.classification_name, p.program_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN campuses c ON s.campus_id = c.id
    JOIN colleges col ON s.college_id = col.id
    JOIN departments d ON s.department_id = d.id
    JOIN admission_classifications adm ON s.admission_id = adm.id
    JOIN programs p ON s.program_id = p.id
    WHERE 1=1
";

$params = [];

if ($campus_id) {
    $query .= " AND s.campus_id = :campus_id";
    $params['campus_id'] = $campus_id;
}
if ($admission_id) {
    $query .= " AND s.admission_id = :admission_id";
    $params['admission_id'] = $admission_id;
}
if ($search) {
    $query .= " AND (s.student_id_code LIKE :search OR u.full_name LIKE :search)";
    $params['search'] = "%$search%";
}

$query .= " ORDER BY s.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Fetch filter options
$campuses = $pdo->query("SELECT * FROM campuses")->fetchAll();
$admissions = $pdo->query("SELECT * FROM admission_classifications")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>Student Academic Roster Management</h2>
    <p style="color: var(--text-muted);">Manage student enrollments across campuses, admission programs, and faculties.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Registrar Portal</a>
</div>

<!-- Filters Card -->
<div class="card">
  <div class="card-header">
    <h3>Filter Students by Campus & Program</h3>
  </div>
  <div class="card-body">
    <form method="GET" action="" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; align-items: end;">
      <div class="form-group" style="margin-bottom: 0;">
        <label>Filter by Campus</label>
        <select name="campus_id" class="form-control">
          <option value="">-- All DMU Campuses --</option>
          <?php foreach ($campuses as $cmp): ?>
            <option value="<?= $cmp['id'] ?>" <?= $campus_id == $cmp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cmp['campus_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Admission Classification</label>
        <select name="admission_id" class="form-control">
          <option value="">-- All Admission Types --</option>
          <?php foreach ($admissions as $adm): ?>
            <option value="<?= $adm['id'] ?>" <?= $admission_id == $adm['id'] ? 'selected' : '' ?>><?= htmlspecialchars($adm['classification_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Search Student ID / Name</label>
        <input type="text" name="search" class="form-control" placeholder="e.g. DMU153689 or Abebe" value="<?= htmlspecialchars($search) ?>">
      </div>

      <div>
        <button type="submit" class="btn-primary" style="padding: 10px 16px;">Apply Filters</button>
      </div>
    </form>
  </div>
</div>

<!-- Student List -->
<div class="card">
  <div class="card-header">
    <h3>Enrolled Students List</h3>
    <span class="badge badge-info"><?= count($students) ?> Students Found</span>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Student ID</th>
            <th>Full Name</th>
            <th>Campus</th>
            <th>College / Department</th>
            <th>Program / Admission</th>
            <th>Year & Sem</th>
            <th>Academic Status</th>
            <th>Official Report</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="8" style="text-align:center; padding:20px; color:#94a3b8;">No matching student records found.</td></tr>
          <?php else: ?>
            <?php foreach ($students as $st): ?>
              <tr>
                <td><code><?= htmlspecialchars($st['student_id_code']) ?></code></td>
                <td><strong><?= htmlspecialchars($st['full_name']) ?></strong></td>
                <td><span class="badge badge-info"><?= htmlspecialchars($st['campus_name']) ?></span></td>
                <td><?= htmlspecialchars($st['college_name']) ?> / <br><small style="color:#64748b;"><?= htmlspecialchars($st['department_name']) ?></small></td>
                <td><?= htmlspecialchars($st['program_name']) ?> (<?= htmlspecialchars($st['classification_name']) ?>)</td>
                <td>Year <?= htmlspecialchars($st['current_year']) ?>, Sem <?= htmlspecialchars($st['current_semester']) ?></td>
                <td><span class="badge badge-success"><?= htmlspecialchars($st['status']) ?></span></td>
                <td>
                  <a href="../student/grade_report.php?student_id=<?= $st['id'] ?>" class="btn-primary btn-sm btn-gold" style="text-decoration:none;">Generate DMU Grade Report</a>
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
