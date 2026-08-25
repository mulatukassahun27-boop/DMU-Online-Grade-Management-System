<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['registrar', 'admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/grade_calculator.php';

$user = getCurrentUser();
$pdo = getDBConnection();

$course_id = $_GET['course_id'] ?? 0;
$msg = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_course'])) {
    validateCSRFToken();
    $c_id = intval($_POST['course_id']);

    // 1. Lock and publish grades for this course
    $uStmt = $pdo->prepare("
        UPDATE grades g
        JOIN student_enrollments se ON g.enrollment_id = se.id
        SET g.status = 'published_registrar'
        WHERE se.course_id = :course_id
    ");
    $uStmt->execute(['course_id' => $c_id]);

    // 2. Recalculate Semester & Cumulative ANG for enrolled students
    $stEnrolled = $pdo->prepare("SELECT DISTINCT student_id FROM student_enrollments WHERE course_id = :course_id");
    $stEnrolled->execute(['course_id' => $c_id]);
    $student_ids = $stEnrolled->fetchAll(PDO::FETCH_COLUMN);

    foreach ($student_ids as $sid) {
        // Calculate semester totals
        $gStmt = $pdo->prepare("
            SELECT cr.credit_hours, g.number_grade, g.grade_point
            FROM student_enrollments se
            JOIN courses cr ON se.course_id = cr.id
            JOIN grades g ON g.enrollment_id = se.id
            WHERE se.student_id = :sid AND g.status = 'published_registrar'
        ");
        $gStmt->execute(['sid' => $sid]);
        $rows = $gStmt->fetchAll();

        $sem_credit = 0;
        $sem_gp = 0;
        foreach ($rows as $r) {
            $sem_credit += floatval($r['credit_hours']);
            $sem_gp += floatval($r['grade_point']);
        }
        $sem_ang = ($sem_credit > 0) ? ($sem_gp / $sem_credit) : 0.00;

        // Fetch previous summary if existing
        $sumStmt = $pdo->prepare("SELECT * FROM semester_summaries WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
        $sumStmt->execute(['sid' => $sid]);
        $prev_sum = $sumStmt->fetch();

        $prev_credit = $prev_sum ? floatval($prev_sum['prev_credit']) : 0.00;
        $prev_gp = $prev_sum ? floatval($prev_sum['prev_gp']) : 0.00;
        $prev_ang = ($prev_credit > 0) ? ($prev_gp / $prev_credit) : 0.00;

        $cum_credit = $prev_credit + $sem_credit;
        $cum_gp = $prev_gp + $sem_gp;
        $cum_ang = ($cum_credit > 0) ? ($cum_gp / $cum_credit) : $sem_ang;

        $remark = calculateAcademicRemark($cum_ang, $sem_ang, 3, 'II');

        // Update or Insert summary record
        if ($prev_sum) {
            $upSum = $pdo->prepare("
                UPDATE semester_summaries 
                SET sem_credit = :sc, sem_gp = :sgp, sem_ang = :sang,
                    cum_credit = :cc, cum_gp = :cgp, cum_ang = :cang,
                    remark = :remark, recorder_name = :rec, generated_by = :gen, report_date = CURRENT_DATE()
                WHERE id = :sum_id
            ");
            $upSum->execute([
                'sc' => $sem_credit, 'sgp' => $sem_gp, 'sang' => $sem_ang,
                'cc' => $cum_credit, 'cgp' => $cum_gp, 'cang' => $cum_ang,
                'remark' => $remark, 'rec' => $user['full_name'], 'gen' => $user['full_name'],
                'sum_id' => $prev_sum['id']
            ]);
        } else {
            $stInfo = $pdo->prepare("SELECT current_year, current_semester FROM students WHERE id = :sid LIMIT 1");
            $stInfo->execute(['sid' => $sid]);
            $studentData = $stInfo->fetch();
            $cyear = $studentData ? $studentData['current_year'] : 1;
            $csem = $studentData ? $studentData['current_semester'] : 'I';

            $ayStmt = $pdo->query("SELECT id FROM academic_years WHERE is_active = 1 LIMIT 1");
            $ayObj = $ayStmt->fetch();
            $ay_id = $ayObj ? $ayObj['id'] : 2;

            $inSum = $pdo->prepare("
                INSERT INTO semester_summaries 
                (student_id, academic_year_id, semester, year_level, prev_credit, prev_gp, prev_ang, sem_credit, sem_gp, sem_ang, cum_credit, cum_gp, cum_ang, remark, recorder_name, generated_by, report_date)
                VALUES
                (:sid, :ay_id, :sem, :yl, 0.00, 0.00, 0.00, :sc, :sgp, :sang, :cc, :cgp, :cang, :remark, :rec, :gen, CURRENT_DATE())
            ");
            $inSum->execute([
                'sid' => $sid, 'ay_id' => $ay_id, 'sem' => $csem, 'yl' => $cyear,
                'sc' => $sem_credit, 'sgp' => $sem_gp, 'sang' => $sem_ang,
                'cc' => $cum_credit, 'cgp' => $cum_gp, 'cang' => $cum_ang,
                'remark' => $remark, 'rec' => $user['full_name'], 'gen' => $user['full_name']
            ]);
        }
    }

    logSecurityAudit('REGISTRAR_GRADE_LOCK', "Registrar {$user['username']} locked and published grades for course ID {$c_id}");
    $msg = "Course grades officially locked, published, and student ANG/CGPA summaries calculated!";
    $msg_type = "success";
}

// Fetch all courses in publishing status
$coursesStmt = $pdo->query("
    SELECT cr.id as course_id, cr.course_title, cr.course_code, cr.credit_hours, u.full_name as instructor_name, g.status as grade_status, COUNT(g.id) as student_count
    FROM courses cr
    JOIN instructor_assignments ia ON ia.course_id = cr.id
    JOIN users u ON ia.instructor_id = u.id
    JOIN student_enrollments se ON se.course_id = cr.id
    JOIN grades g ON g.enrollment_id = se.id
    GROUP BY cr.id, g.status
");
$all_courses = $coursesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <div>
    <h2>Registrar Official Grade Locking & Publishing Workspace</h2>
    <p style="color: var(--text-muted);">Publish official grades to online student accounts & compute semester summary reports.</p>
  </div>
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Registrar Portal</a>
</div>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h3>University Course Grade Rosters Status</h3>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Instructor</th>
            <th>Credit Hrs</th>
            <th>Student Count</th>
            <th>Roster Status</th>
            <th>Registrar Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($all_courses as $c): ?>
            <tr>
              <td><code><?= htmlspecialchars($c['course_code']) ?></code></td>
              <td><strong><?= htmlspecialchars($c['course_title']) ?></strong></td>
              <td><?= htmlspecialchars($c['instructor_name']) ?></td>
              <td><?= number_format($c['credit_hours'], 1) ?></td>
              <td><?= $c['student_count'] ?> Students</td>
              <td>
                <?php if ($c['grade_status'] === 'published_registrar'): ?>
                  <span class="badge badge-success">Official & Published</span>
                <?php elseif ($c['grade_status'] === 'approved_hod'): ?>
                  <span class="badge badge-warning">Approved by HoD</span>
                <?php else: ?>
                  <span class="badge badge-info">Draft In-Progress</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($c['grade_status'] === 'published_registrar'): ?>
                  <button disabled class="btn-primary btn-sm" style="background:#cbd5e1; cursor:not-allowed;">Locked & Published</button>
                <?php else: ?>
                  <form method="POST" action="" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
                    <input type="hidden" name="course_id" value="<?= $c['course_id'] ?>">
                    <button type="submit" name="publish_course" class="btn-primary btn-sm btn-gold" onclick="return confirm('Officially lock and publish grades for this course?');">
                      🔐 Lock & Publish Grades
                    </button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
