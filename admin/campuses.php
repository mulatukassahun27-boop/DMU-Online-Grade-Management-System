<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$msg = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();
    $name = trim($_POST['campus_name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $location = trim($_POST['location'] ?? '');

    if ($name && $code && $location) {
        $stmt = $pdo->prepare("INSERT INTO campuses (campus_name, code, location) VALUES (:name, :code, :loc)");
        $stmt->execute(['name' => $name, 'code' => $code, 'loc' => $location]);
        logSecurityAudit('ADD_CAMPUS', "Admin {$user['username']} added campus {$code} ({$name})");
        $msg = "New campus added successfully!";
        $msg_type = "success";
    }
}

$campuses = $pdo->query("SELECT * FROM campuses ORDER BY id ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>DMU Campus Management</h2>
    <p style="color: var(--text-muted);">Configure university campuses (Main, Tena, Burie, Bichena, etc.).</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Admin Panel</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>Add New University Campus</h3>
  </div>
  <div class="card-body">
    <form method="POST" action="" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; align-items: end;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
      <div class="form-group" style="margin-bottom: 0;">
        <label>Campus Name</label>
        <input type="text" name="campus_name" class="form-control" placeholder="e.g. Burie Campus" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Campus Code</label>
        <input type="text" name="code" class="form-control" placeholder="e.g. BURIE" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Location / City</label>
        <input type="text" name="location" class="form-control" placeholder="e.g. Burie, Amhara" required>
      </div>

      <div>
        <button type="submit" class="btn-primary" style="padding: 10px 20px;">Save Campus</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Active Campuses</h3>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Campus Code</th>
            <th>Campus Name</th>
            <th>Location</th>
            <th>Created At</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($campuses as $c): ?>
            <tr>
              <td><?= $c['id'] ?></td>
              <td><code><?= htmlspecialchars($c['code']) ?></code></td>
              <td><strong><?= htmlspecialchars($c['campus_name']) ?></strong></td>
              <td><?= htmlspecialchars($c['location']) ?></td>
              <td><?= $c['created_at'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
