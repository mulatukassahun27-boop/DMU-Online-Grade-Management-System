<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin', 'registrar']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$msg = "";
$msg_type = "";

// Download CSV Sample Template
if (isset($_GET['download']) && $_GET['download'] === 'template') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="dmu_student_roster_template.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['student_id_code', 'full_name', 'email', 'phone', 'campus_id', 'college_id', 'department_id', 'admission_id', 'program_id', 'major', 'current_year', 'current_semester']);
    fputcsv($output, ['DMU153689', 'ABEBE MESFIN BELAY', 'abebe@student.dmu.edu.et', '0911123456', '1', '1', '1', '1', '1', 'Software Engineering', '3', 'II']);
    fputcsv($output, ['DMU164920', 'TIGIST HAILU MAMO', 'tigist@student.dmu.edu.et', '0911987654', '2', '2', '4', '1', '1', 'Nursing', '2', 'I']);
    fclose($output);
    exit();
}

// Handle Bulk CSV Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    validateCSRFToken();

    $file = $_FILES['csv_file']['tmp_name'];

    if (empty($file) || !is_uploaded_file($file)) {
        $error_msg = "Please select a valid CSV file.";
    } else {
        $handle = fopen($file, "r");
        $header = fgetcsv($handle); // Skip header row

        $imported_count = 0;
        $pass_hash = password_hash('123456', PASSWORD_BCRYPT);

        $pdo->beginTransaction();
        try {
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (count($data) >= 12) {
                    $code = strtoupper(trim($data[0]));
                    $name = strtoupper(trim($data[1]));
                    $email = trim($data[2]);
                    $phone = trim($data[3]);
                    $campus_id = intval($data[4]) ?: 1;
                    $college_id = intval($data[5]) ?: 1;
                    $dept_id = intval($data[6]) ?: 1;
                    $admission_id = intval($data[7]) ?: 1;
                    $program_id = intval($data[8]) ?: 1;
                    $major = trim($data[9]) ?: 'General Studies';
                    $year = intval($data[10]) ?: 1;
                    $sem = trim($data[11]) ?: 'I';

                    // Check if student exists
                    $cStmt = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
                    $cStmt->execute(['u' => $code]);
                    if (!$cStmt->fetch()) {
                        // Create User
                        $uStmt = $pdo->prepare("
                            INSERT INTO users (username, password, full_name, email, phone, role, campus_id, department_id)
                            VALUES (:u, :p, :fn, :e, :ph, 'student', :cid, :did)
                        ");
                        $uStmt->execute(['u' => $code, 'p' => $pass_hash, 'fn' => $name, 'e' => $email, 'ph' => $phone, 'cid' => $campus_id, 'did' => $dept_id]);
                        $user_id = $pdo->lastInsertId();

                        // Create Student Roster
                        $sStmt = $pdo->prepare("
                            INSERT INTO students (user_id, student_id_code, campus_id, college_id, department_id, admission_id, program_id, major, current_year, current_semester, status)
                            VALUES (:uid, :code, :cid, :colid, :did, :aid, :pid, :major, :cyear, :csem, 'Active')
                        ");
                        $sStmt->execute(['uid' => $user_id, 'code' => $code, 'cid' => $campus_id, 'colid' => $college_id, 'did' => $dept_id, 'aid' => $admission_id, 'pid' => $program_id, 'major' => $major, 'cyear' => $year, 'csem' => $sem]);

                        $imported_count++;
                    }
                }
            }
            fclose($handle);
            $pdo->commit();

            logSecurityAudit('BULK_STUDENT_IMPORT', "Bulk imported {$imported_count} real DMU student records via CSV");

            $msg = "Successfully imported <strong>{$imported_count}</strong> real DMU student records into the database!";
            $msg_type = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = "Error importing student roster CSV: " . htmlspecialchars($e->getMessage());
            $msg_type = "danger";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>DMU Real Student Roster Bulk CSV Importer</h2>
    <p style="color: var(--text-muted);">Import real Debre Markos University student rosters directly from Excel / CSV files.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Admin Panel</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>Upload DMU Official Student Roster (Excel / CSV)</h3>
    <a href="import_students.php?download=template" class="btn-primary btn-sm btn-gold" style="text-decoration:none;">📥 Download CSV Sample Template</a>
  </div>
  <div class="card-body">
    <form method="POST" action="" enctype="multipart/form-data" style="max-width: 600px;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">

      <div class="form-group">
        <label>Select CSV File (.csv)</label>
        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
      </div>

      <div style="background: #f8fafc; padding: 14px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); font-size: 0.85rem; margin-bottom: 18px; color: #475569;">
        <strong>CSV Columns Format:</strong><br>
        <code>student_id_code, full_name, email, phone, campus_id, college_id, department_id, admission_id, program_id, major, current_year, current_semester</code>
      </div>

      <button type="submit" class="btn-primary" style="padding: 12px 24px; font-size: 1.0rem;">
        🚀 Import DMU Real Student Roster
      </button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
