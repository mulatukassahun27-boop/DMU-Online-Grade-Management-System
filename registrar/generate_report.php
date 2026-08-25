<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['registrar', 'admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

$students = $pdo->query("
    SELECT s.id, s.student_id_code, u.full_name, c.campus_name, d.department_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN campuses c ON s.campus_id = c.id
    JOIN departments d ON s.department_id = d.id
    ORDER BY s.student_id_code ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>Official Grade Report Generator</h2>
    <p style="color: var(--text-muted);">Generate and print official paper-format grade reports for DMU students.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Registrar Portal</a>
</div>

<div class="card">
  <div class="card-header">
    <h3>Select Student to Issue Official Grade Report</h3>
  </div>
  <div class="card-body">
    <form method="GET" action="../student/grade_report.php" target="_blank" style="display:flex; gap:16px; align-items:end;">
      <div class="form-group" style="flex:1; margin-bottom:0;">
        <label>Select Student</label>
        <select name="student_id" class="form-control" required>
          <option value="">-- Choose Student --</option>
          <?php foreach ($students as $st): ?>
            <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['student_id_code']) ?> - <?= htmlspecialchars($st['full_name']) ?> (<?= htmlspecialchars($st['campus_name']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn-primary btn-gold" style="width:auto; padding: 10px 24px;">
        🖨️ View & Print Official Grade Report
      </button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
