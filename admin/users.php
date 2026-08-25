<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();
$msg = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? 'student');
    $campus_id = intval($_POST['campus_id'] ?? 1);
    $dept_id = intval($_POST['department_id'] ?? 1);
    $password = trim($_POST['password'] ?? '123456');

    if ($username && $full_name && $role) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, full_name, email, role, campus_id, department_id)
            VALUES (:u, :p, :fn, :e, :r, :cid, :did)
        ");
        $stmt->execute(['u' => $username, 'p' => $hash, 'fn' => $full_name, 'e' => $email, 'r' => $role, 'cid' => $campus_id, 'did' => $dept_id]);
        
        $new_user_id = $pdo->lastInsertId();

        // If student role, create student record with complete profile
        if ($role === 'student') {
            $student_code = trim($_POST['student_id_code'] ?? 'DMU' . rand(100000, 999999));
            $college_id = intval($_POST['college_id'] ?? 1);
            $admission_id = intval($_POST['admission_id'] ?? 1);
            $program_id = intval($_POST['program_id'] ?? 1);
            $major = trim($_POST['major'] ?? 'Software Engineering');
            $year = intval($_POST['current_year'] ?? 1);
            $sem = trim($_POST['current_semester'] ?? 'I');

            $sStmt = $pdo->prepare("
                INSERT INTO students (user_id, student_id_code, campus_id, college_id, department_id, admission_id, program_id, major, current_year, current_semester)
                VALUES (:uid, :code, :cid, :colid, :did, :aid, :pid, :major, :cy, :cs)
            ");
            $sStmt->execute([
                'uid' => $new_user_id, 'code' => $student_code, 'cid' => $campus_id,
                'colid' => $college_id, 'did' => $dept_id, 'aid' => $admission_id,
                'pid' => $program_id, 'major' => $major, 'cy' => $year, 'cs' => $sem
            ]);
        }

        logSecurityAudit('CREATE_USER', "Admin {$user['username']} created new account for {$username} with role {$role}");
        $msg = "New user account created successfully!";
        $msg_type = "success";
    }
}

$campuses = $pdo->query("SELECT * FROM campuses")->fetchAll();
$colleges = $pdo->query("SELECT * FROM colleges")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments")->fetchAll();
$admissions = $pdo->query("SELECT * FROM admission_classifications")->fetchAll();
$programs = $pdo->query("SELECT * FROM programs")->fetchAll();

$users = $pdo->query("
    SELECT u.*, c.campus_name, d.department_name
    FROM users u
    LEFT JOIN campuses c ON u.campus_id = c.id
    LEFT JOIN departments d ON u.department_id = d.id
    ORDER BY u.id DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>DMU User Accounts & Authorization</h2>
    <p style="color: var(--text-muted);">Manage Super Admin, Registrar, HoD, Instructor, and Student credentials.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Admin Panel</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>Create New User Account</h3>
  </div>
  <div class="card-body">
    <form method="POST" action="" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; align-items: end;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
      <div class="form-group" style="margin-bottom: 0;">
        <label>Full Name</label>
        <input type="text" name="full_name" class="form-control" placeholder="e.g. Abebe Mesfin" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Username</label>
        <input type="text" name="username" class="form-control" placeholder="e.g. student_abebe" required>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="user@dmu.edu.et">
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Account Role</label>
        <select name="role" class="form-control" required>
          <option value="student">Student</option>
          <option value="instructor">Instructor</option>
          <option value="hod">Head of Department (HoD)</option>
          <option value="registrar">Registrar Staff</option>
          <option value="admin">System Admin</option>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Student ID Code (If Student)</label>
        <input type="text" name="student_id_code" class="form-control" placeholder="e.g. DMU153689">
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Campus</label>
        <select name="campus_id" class="form-control">
          <?php foreach ($campuses as $cmp): ?>
            <option value="<?= $cmp['id'] ?>"><?= htmlspecialchars($cmp['campus_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>College / Institute</label>
        <select name="college_id" class="form-control">
          <?php foreach ($colleges as $col): ?>
            <option value="<?= $col['id'] ?>"><?= htmlspecialchars($col['college_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Department</label>
        <select name="department_id" class="form-control">
          <?php foreach ($departments as $d): ?>
            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['department_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Admission Classification</label>
        <select name="admission_id" class="form-control">
          <?php foreach ($admissions as $adm): ?>
            <option value="<?= $adm['id'] ?>"><?= htmlspecialchars($adm['classification_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Program</label>
        <select name="program_id" class="form-control">
          <?php foreach ($programs as $prg): ?>
            <option value="<?= $prg['id'] ?>"><?= htmlspecialchars($prg['program_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom: 0;">
        <label>Password</label>
        <input type="text" name="password" class="form-control" value="123456" required>
      </div>

      <div>
        <button type="submit" class="btn-primary" style="padding: 10px 20px;">Create User</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3>Registered System Users</h3>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Full Name</th>
            <th>Role</th>
            <th>Campus</th>
            <th>Department</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= $u['id'] ?></td>
              <td><code><?= htmlspecialchars($u['username']) ?></code></td>
              <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
              <td><span class="badge badge-info"><?= strtoupper(htmlspecialchars($u['role'])) ?></span></td>
              <td><?= htmlspecialchars($u['campus_name'] ?? 'Main') ?></td>
              <td><?= htmlspecialchars($u['department_name'] ?? 'N/A') ?></td>
              <td><span class="badge badge-success"><?= htmlspecialchars($u['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
