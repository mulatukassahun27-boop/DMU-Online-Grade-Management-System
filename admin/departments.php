<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$msg = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();
    $college_id = intval($_POST['college_id'] ?? 0);
    $name = trim($_POST['department_name'] ?? '');
    $code = trim($_POST['code'] ?? '');

    if ($college_id && $name && $code) {
        $stmt = $pdo->prepare("INSERT INTO departments (college_id, department_name, code) VALUES (:cid, :name, :code)");
        $stmt->execute(['cid' => $college_id, 'name' => $name, 'code' => $code]);
        logSecurityAudit('ADD_DEPARTMENT', "Admin {$user['username']} added department {$code} ({$name})");
        $msg = "New department added successfully!";
        $msg_type = "success";
    }
}

$colleges = $pdo->query("SELECT col.*, c.campus_name FROM colleges col JOIN campuses c ON col.campus_id = c.id ORDER BY col.id ASC")->fetchAll();

$departments = $pdo->query("
    SELECT d.*, col.college_name, c.campus_name
    FROM departments d
    JOIN colleges col ON d.college_id = col.id
    JOIN campuses c ON col.campus_id = c.id
    ORDER BY d.id ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>DMU Colleges & Departments</h2>
    <p style="color: var(--text-muted);">Manage academic departments and faculty divisions across all campuses.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Admin Panel</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>Add New Department</h3>
  </div>
  <div class="card-body">
    <form method="POST" action="" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; align-items: end;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
      <div class="form-group" style="margin-bottom: 0;">
        <label>Select College / Institute</label>
        <select name="college_id" class="form-control" required>
          <option value="">-- Choose College --</option>
          <?php foreach ($colleges as $col): ?>
            <option value="<?= $col['id'] ?>"><?= htmlspecialchars($col['college_name']) ?> (<?= htmlspecialchars($col['campus_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Department Name</label>
        <input type="text" name="department_name" class="form-control" placeholder="e.g. Nursing or Software Engineering" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Department Code</label>
        <input type="text" name="code" class="form-control" placeholder="e.g. NURS or SEng" required>
      </div>

      <div>
        <button type="submit" class="btn-primary" style="padding: 10px 20px;">Save Department</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Active Department Roster</h3>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Code</th>
            <th>Department Name</th>
            <th>College / Institute</th>
            <th>Campus</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($departments as $d): ?>
            <tr>
              <td><?= $d['id'] ?></td>
              <td><code><?= htmlspecialchars($d['code']) ?></code></td>
              <td><strong><?= htmlspecialchars($d['department_name']) ?></strong></td>
              <td><?= htmlspecialchars($d['college_name']) ?></td>
              <td><span class="badge badge-info"><?= htmlspecialchars($d['campus_name']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
