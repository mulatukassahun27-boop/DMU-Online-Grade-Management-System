<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin', 'registrar']);
require_once __DIR__ . '/../config/database.php';

if (isset($_GET['download']) && $_GET['download'] === 'sql') {
    $pdo = getDBConnection();
    if (!$pdo) die("Database connection failed.");

    $tables = ['campuses', 'colleges', 'departments', 'admission_classifications', 'programs', 'academic_years', 'users', 'students', 'courses', 'instructor_assignments', 'student_enrollments', 'grades', 'semester_summaries', 'security_audit_logs', 'grade_change_logs'];

    $sqlDump = "-- DMU Online Grade Management System (DMU-OGMS) Backup\n";
    $sqlDump .= "-- Exported Date: " . date('Y-m-d H:i:s') . "\n\n";
    $sqlDump .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

    foreach ($tables as $t) {
        $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            $sqlDump .= "-- Table: `$t` --\n";
            foreach ($rows as $r) {
                $cols = array_map(fn($c) => "`" . $c . "`", array_keys($r));
                $vals = array_map(function($v) use ($pdo) {
                    if ($v === null) return "NULL";
                    return $pdo->quote($v);
                }, array_values($r));
                
                $sqlDump .= "INSERT INTO `$t` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            $sqlDump .= "\n";
        }
    }

    $sqlDump .= "SET FOREIGN_KEY_CHECKS = 1;\n";

    $filename = "dmu_grade_db_backup_" . date('Y_m_d_H_i') . ".sql";
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sqlDump));
    echo $sqlDump;
    exit();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>DMU Database Backup & Export Center</h2>
    <p style="color: var(--text-muted);">Generate full SQL backups for disaster recovery and system maintenance.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Admin Panel</a>
</div>

<div class="card">
  <div class="card-header">
    <h3>Download Database Backup (.sql)</h3>
  </div>
  <div class="card-body" style="text-align:center; padding: 40px 20px;">
    <div style="font-size: 3rem; margin-bottom: 16px;">💾</div>
    <h3>Export Full Database Dump</h3>
    <p style="color:var(--text-muted); max-width: 600px; margin: 8px auto 24px auto;">
      Exports all DMU campus data, student enrollments, course catalogs, grade summaries, and security audit logs into a clean standard SQL dump file.
    </p>

    <a href="backup_db.php?download=sql" class="btn-primary btn-gold" style="width: auto; display: inline-block; padding: 14px 36px; font-size: 1.1rem; text-decoration: none;">
      📥 Download Complete SQL Backup
    </a>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
