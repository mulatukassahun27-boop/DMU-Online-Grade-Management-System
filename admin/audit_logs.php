<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin', 'registrar']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Fetch security audit logs
$logs = $pdo->query("
    SELECT * FROM security_audit_logs
    ORDER BY id DESC LIMIT 100
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>Security Audit & Grade Monitoring Logs</h2>
    <p style="color: var(--text-muted);">Real-time monitoring of authentication events, grade locks, and security alerts.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Admin Panel</a>
</div>

<div class="card">
  <div class="card-header">
    <h3>System Audit Logs</h3>
    <span class="badge badge-info"><?= count($logs) ?> Events Logged</span>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Timestamp</th>
            <th>User / Role</th>
            <th>IP Address</th>
            <th>Action</th>
            <th>Details</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($logs)): ?>
            <tr><td colspan="6" style="text-align:center; padding:20px; color:#94a3b8;">No security events recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td><small><?= $l['created_at'] ?></small></td>
                <td><strong><?= htmlspecialchars($l['username'] ?? 'GUEST') ?></strong> <br><small style="color:#64748b;"><?= strtoupper(htmlspecialchars($l['user_role'] ?? 'N/A')) ?></small></td>
                <td><code><?= htmlspecialchars($l['ip_address']) ?></code></td>
                <td><strong><?= htmlspecialchars($l['action']) ?></strong></td>
                <td><?= htmlspecialchars($l['details']) ?></td>
                <td>
                  <?php if ($l['status'] === 'SUCCESS'): ?>
                    <span class="badge badge-success">Success</span>
                  <?php elseif ($l['status'] === 'WARNING'): ?>
                    <span class="badge badge-warning">Warning</span>
                  <?php else: ?>
                    <span class="badge badge-danger">Security Alert</span>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
