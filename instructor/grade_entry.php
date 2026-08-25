<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['instructor']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/grade_calculator.php';

$user = getCurrentUser();
$pdo = getDBConnection();

$course_id = intval($_GET['course_id'] ?? 0);
$semester = $_GET['sem'] ?? 'II';
$ay_id = intval($_GET['ay'] ?? 2);

// Fetch assigned courses for this instructor
$assCoursesStmt = $pdo->prepare("
    SELECT cr.*, ia.academic_year_id, ia.semester as assign_semester
    FROM instructor_assignments ia
    JOIN courses cr ON ia.course_id = cr.id
    WHERE ia.instructor_id = :inst_id
    ORDER BY cr.course_code ASC
");
$assCoursesStmt->execute(['inst_id' => $user['id']]);
$assigned_courses = $assCoursesStmt->fetchAll();

// Default to first assigned course if no course_id specified
if (!$course_id && !empty($assigned_courses)) {
    $course_id = $assigned_courses[0]['id'];
    $semester = $assigned_courses[0]['assign_semester'];
    $ay_id = $assigned_courses[0]['academic_year_id'];
}

// Fetch course details
$course = null;
if ($course_id > 0) {
    $cStmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id LIMIT 1");
    $cStmt->execute(['id' => $course_id]);
    $course = $cStmt->fetch();
}

$msg = "";
$msg_type = "";

// Handle grade save or submit action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $action = $_POST['action'] ?? 'save';
    $enrollment_ids = $_POST['enrollment_id'] ?? [];
    $quizzes = $_POST['quiz'] ?? [];
    $midterms = $_POST['midterm'] ?? [];
    $labs = $_POST['lab'] ?? [];
    $finals = $_POST['final'] ?? [];

    foreach ($enrollment_ids as $idx => $eid) {
        $q = min(20.0, max(0.0, floatval($quizzes[$idx] ?? 0)));
        $m = min(25.0, max(0.0, floatval($midterms[$idx] ?? 0)));
        $l = min(15.0, max(0.0, floatval($labs[$idx] ?? 0)));
        $f = min(40.0, max(0.0, floatval($finals[$idx] ?? 0)));

        $total = min(100.0, max(0.0, $q + $m + $l + $f));
        $grade_info = calculateGradeDetails($total);
        $letter = $grade_info['letter'];
        $num_grade = $grade_info['number'];
        $gp = $num_grade * floatval($course['credit_hours']);

        $status = ($action === 'submit_hod') ? 'submitted_hod' : 'draft';

        // Check if grade record exists
        $checkStmt = $pdo->prepare("SELECT id, total_mark FROM grades WHERE enrollment_id = :eid LIMIT 1");
        $checkStmt->execute(['eid' => $eid]);
        $existing = $checkStmt->fetch();

        if ($existing) {
            $prev_total = floatval($existing['total_mark']);
            $uStmt = $pdo->prepare("
                UPDATE grades 
                SET quiz_assignment_mark = :q, midterm_mark = :m, lab_project_mark = :l, final_exam_mark = :f,
                    total_mark = :total, number_grade = :num_grade, letter_grade = :letter, grade_point = :gp, status = :status
                WHERE enrollment_id = :eid
            ");
            $uStmt->execute([
                'q' => $q, 'm' => $m, 'l' => $l, 'f' => $f,
                'total' => $total, 'num_grade' => $num_grade, 'letter' => $letter, 'gp' => $gp,
                'status' => $status, 'eid' => $eid
            ]);

            // Audit grade change log if mark updated
            if (abs($prev_total - $total) > 0.01) {
                $glog = $pdo->prepare("
                    INSERT INTO grade_change_logs (grade_id, enrollment_id, previous_total, new_total, changed_by_user_id, changed_by_role, reason)
                    VALUES (:gid, :eid, :prev, :new, :uid, :role, :reason)
                ");
                $glog->execute([
                    'gid' => $existing['id'], 'eid' => $eid, 'prev' => $prev_total, 'new' => $total,
                    'uid' => $user['id'], 'role' => $user['role'], 'reason' => 'Instructor Assessment Mark Update'
                ]);
            }
        } else {
            $iStmt = $pdo->prepare("
                INSERT INTO grades (enrollment_id, quiz_assignment_mark, midterm_mark, lab_project_mark, final_exam_mark, total_mark, number_grade, letter_grade, grade_point, status)
                VALUES (:eid, :q, :m, :l, :f, :total, :num_grade, :letter, :gp, :status)
            ");
            $iStmt->execute([
                'eid' => $eid, 'q' => $q, 'm' => $m, 'l' => $l, 'f' => $f,
                'total' => $total, 'num_grade' => $num_grade, 'letter' => $letter, 'gp' => $gp, 'status' => $status
            ]);
        }
    }

    if ($action === 'submit_hod') {
        logSecurityAudit('GRADE_SUBMIT_HOD', "Instructor {$user['username']} submitted grades for course {$course['course_code']}");
        $msg = "Marks saved and submitted to Department Head (HoD) for approval!";
        $msg_type = "success";
    } else {
        logSecurityAudit('GRADE_SAVE_DRAFT', "Instructor {$user['username']} saved draft marks for course {$course['course_code']}");
        $msg = "Draft marks saved successfully.";
        $msg_type = "info";
    }
}

// Fetch enrolled students for this course
$stStmt = $pdo->prepare("
    SELECT se.id as enrollment_id, s.student_id_code, u.full_name, g.quiz_assignment_mark, g.midterm_mark, g.lab_project_mark, g.final_exam_mark, g.total_mark, g.letter_grade, g.number_grade, g.grade_point, g.status as grade_status
    FROM student_enrollments se
    JOIN students s ON se.student_id = s.id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN grades g ON g.enrollment_id = se.id
    WHERE se.course_id = :course_id AND se.academic_year_id = :ay_id AND se.semester = :semester
    ORDER BY s.student_id_code ASC
");
$stStmt->execute(['course_id' => $course_id, 'ay_id' => $ay_id, 'semester' => $semester]);
$students = $stStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>Grade Entry Sheet: <?= htmlspecialchars($course['course_title']) ?> (<?= htmlspecialchars($course['course_code']) ?>)</h2>
    <p style="color: var(--text-muted);">Credit Hours: <?= number_format($course['credit_hours'], 1) ?> | Year <?= htmlspecialchars($course['year_level']) ?>, Semester <?= htmlspecialchars($course['semester']) ?></p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Courses</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<form method="POST" action="">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
  <div class="card">
    <div class="card-header">
      <h3>Student Continuous Assessment Roster</h3>
      <span class="badge badge-info"><?= count($students) ?> Students Enrolled</span>
    </div>
    <div class="card-body" style="padding: 0;">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Student ID</th>
              <th>Full Name</th>
              <th style="width: 110px;">Quiz/Assgn (20%)</th>
              <th style="width: 110px;">Midterm (25%)</th>
              <th style="width: 110px;">Lab/Project (15%)</th>
              <th style="width: 110px;">Final Exam (40%)</th>
              <th>Total (100%)</th>
              <th>Letter</th>
              <th>Num Grade</th>
              <th>GP</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $idx => $s): ?>
              <tr class="grade-row" data-credit="<?= floatval($course['credit_hours']) ?>">
                <input type="hidden" name="enrollment_id[]" value="<?= $s['enrollment_id'] ?>">
                <td><code><?= htmlspecialchars($s['student_id_code']) ?></code></td>
                <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                <td>
                  <input type="number" step="0.5" min="0" max="20" name="quiz[]" class="form-control input-quiz" value="<?= floatval($s['quiz_assignment_mark'] ?? 0) ?>" style="padding:4px 6px;">
                </td>
                <td>
                  <input type="number" step="0.5" min="0" max="25" name="midterm[]" class="form-control input-mid" value="<?= floatval($s['midterm_mark'] ?? 0) ?>" style="padding:4px 6px;">
                </td>
                <td>
                  <input type="number" step="0.5" min="0" max="15" name="lab[]" class="form-control input-lab" value="<?= floatval($s['lab_project_mark'] ?? 0) ?>" style="padding:4px 6px;">
                </td>
                <td>
                  <input type="number" step="0.5" min="0" max="40" name="final[]" class="form-control input-final" value="<?= floatval($s['final_exam_mark'] ?? 0) ?>" style="padding:4px 6px;">
                </td>
                <td class="cell-total" style="font-weight:bold; color:var(--primary-dmu);"><?= number_format($s['total_mark'] ?? 0, 2) ?></td>
                <td class="cell-letter"><span class="badge badge-info"><?= htmlspecialchars($s['letter_grade'] ?? 'F') ?></span></td>
                <td class="cell-numgrade"><?= number_format($s['number_grade'] ?? 0, 2) ?></td>
                <td class="cell-gp" style="font-weight:bold;"><?= number_format($s['grade_point'] ?? 0, 2) ?></td>
                <td>
                  <?php if ($s['grade_status'] === 'submitted_hod'): ?>
                    <span class="badge badge-warning">Submitted HoD</span>
                  <?php elseif ($s['grade_status'] === 'published_registrar'): ?>
                    <span class="badge badge-success">Published</span>
                  <?php else: ?>
                    <span class="badge badge-info">Draft</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div style="display: flex; gap: 12px; justify-content: flex-end; margin-bottom: 40px;">
    <button type="submit" name="action" value="save" class="btn-primary" style="width: auto; padding: 10px 24px;">Save Draft Marks</button>
    <button type="submit" name="action" value="submit_hod" class="btn-primary btn-gold" style="width: auto; padding: 10px 24px;" onclick="return confirm('Submit continuous assessment roster to Department Head for approval?');">
      Submit Roster to HoD
    </button>
  </div>
</form>

<script src="../assets/js/grade_entry.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
