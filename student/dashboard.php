<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['student']);
require_once __DIR__ . '/../config/database.php';

$user = getCurrentUser();
$pdo = getDBConnection();

// Fetch student profile details
$stmt = $pdo->prepare("
    SELECT s.*, c.campus_name, col.college_name, d.department_name, adm.classification_name, p.program_name
    FROM students s
    JOIN campuses c ON s.campus_id = c.id
    JOIN colleges col ON s.college_id = col.id
    JOIN departments d ON s.department_id = d.id
    JOIN admission_classifications adm ON s.admission_id = adm.id
    JOIN programs p ON s.program_id = p.id
    WHERE s.user_id = :user_id LIMIT 1
");
$stmt->execute(['user_id' => $user['id']]);
$student = $stmt->fetch();

// Fetch latest semester summary
$summaryStmt = $pdo->prepare("
    SELECT * FROM semester_summaries 
    WHERE student_id = :student_id 
    ORDER BY id DESC LIMIT 1
");
$summaryStmt->execute(['student_id' => $student['id']]);
$summary = $summaryStmt->fetch();

// Fetch current enrolled courses with complete assessment breakdown and stage status
$coursesStmt = $pdo->prepare("
    SELECT cr.*, u.full_name as instructor_name, g.quiz_assignment_mark, g.midterm_mark, g.lab_project_mark, g.final_exam_mark, g.total_mark, g.letter_grade, g.number_grade, g.grade_point, g.status as grade_status
    FROM student_enrollments se
    JOIN courses cr ON se.course_id = cr.id
    LEFT JOIN instructor_assignments ia ON ia.course_id = cr.id AND ia.semester = se.semester AND ia.academic_year_id = se.academic_year_id
    LEFT JOIN users u ON ia.instructor_id = u.id
    LEFT JOIN grades g ON g.enrollment_id = se.id
    WHERE se.student_id = :student_id
");
$coursesStmt->execute(['student_id' => $student['id']]);
$enrolled_courses = $coursesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom: 20px;">
  <h2>Welcome, <?= htmlspecialchars($user['full_name']) ?>!</h2>
  <p style="color: var(--text-muted);">Debre Markos University Student Portal & Continuous Assessment Transparency</p>
</div>

<!-- Profile Info Card -->
<div class="card">
  <div class="card-header">
    <h3>Student Profile Details</h3>
    <span class="badge badge-info"><?= htmlspecialchars($student['classification_name']) ?> Program</span>
  </div>
  <div class="card-body">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; font-size: 0.9rem;">
      <div><strong>Student ID:</strong> <code><?= htmlspecialchars($student['student_id_code']) ?></code></div>
      <div><strong>Campus:</strong> <?= htmlspecialchars($student['campus_name']) ?></div>
      <div><strong>College/Institute:</strong> <?= htmlspecialchars($student['college_name']) ?></div>
      <div><strong>Department / Major:</strong> <?= htmlspecialchars($student['department_name']) ?></div>
      <div><strong>Year / Semester:</strong> Year <?= htmlspecialchars($student['current_year']) ?>, Semester <?= htmlspecialchars($student['current_semester']) ?></div>
      <div><strong>Status:</strong> <span class="badge badge-success"><?= htmlspecialchars($student['status']) ?></span></div>
    </div>
  </div>
</div>

<!-- Stats Summary -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon">GPA</div>
    <div class="stat-info">
      <h4>Semester ANG (GPA)</h4>
      <div class="stat-value"><?= $summary ? number_format($summary['sem_ang'], 2) : 'N/A' ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">CGPA</div>
    <div class="stat-info">
      <h4>Cumulative ANG</h4>
      <div class="stat-value"><?= $summary ? number_format($summary['cum_ang'], 2) : 'N/A' ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">CR</div>
    <div class="stat-info">
      <h4>Total Earned Credits</h4>
      <div class="stat-value"><?= $summary ? number_format($summary['cum_credit'], 0) : '0' ?></div>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon">ST</div>
    <div class="stat-info">
      <h4>Academic Status</h4>
      <div class="stat-value" style="font-size: 1.1rem; color: #10b981;"><?= $summary ? htmlspecialchars($summary['remark']) : 'Active' ?></div>
    </div>
  </div>
</div>

<!-- Enrolled Courses & Real-Time HoD Approval Transparency -->
<div class="card">
  <div class="card-header">
    <h3>Current Semester Courses & Department Approval Status</h3>
    <a href="grade_report.php" class="btn-primary btn-sm btn-gold" style="text-decoration:none;">View & Print Official Grade Report</a>
  </div>
  <div class="card-body" style="padding: 0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Instructor</th>
            <th>Credit</th>
            <th>Assessment Breakdown (Quiz | Mid | Lab | Fin)</th>
            <th>Total Mark</th>
            <th>Letter</th>
            <th>HoD Approval Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($enrolled_courses as $c): ?>
            <tr>
              <td><code><?= htmlspecialchars($c['course_code']) ?></code></td>
              <td><strong><?= htmlspecialchars($c['course_title']) ?></strong></td>
              <td><?= htmlspecialchars($c['instructor_name'] ?? 'Assigned Instructor') ?></td>
              <td><?= number_format($c['credit_hours'], 1) ?></td>

              <!-- Continuous Assessment Breakdown View -->
              <td>
                <?php if (!empty($c['grade_status'])): ?>
                  <small style="font-weight:600; color:#334155;">
                    Qz: <?= floatval($c['quiz_assignment_mark']) ?> | Mid: <?= floatval($c['midterm_mark']) ?> | Lab: <?= floatval($c['lab_project_mark']) ?> | Fin: <?= floatval($c['final_exam_mark']) ?>
                  </small>
                <?php else: ?>
                  <span style="color:#94a3b8; font-style:italic;">Instructor Entry Pending</span>
                <?php endif; ?>
              </td>

              <!-- Total Mark -->
              <td>
                <?php if (!empty($c['grade_status'])): ?>
                  <strong><?= number_format($c['total_mark'], 1) ?></strong>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>

              <!-- Letter Grade -->
              <td>
                <?php if ($c['grade_status'] === 'published_registrar'): ?>
                  <span class="badge badge-info" style="font-size:0.85rem;"><?= htmlspecialchars($c['letter_grade']) ?></span>
                <?php elseif (!empty($c['letter_grade'])): ?>
                  <span style="color:#64748b; font-weight:600;"><?= htmlspecialchars($c['letter_grade']) ?></span>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>

              <!-- Clear HoD Approval Status Indicator for Students -->
              <td>
                <?php if ($c['grade_status'] === 'published_registrar'): ?>
                  <span class="badge badge-success" title="Approved by HoD & Officially Published by Registrar">
                    ✓ HoD Approved & Registrar Locked
                  </span>
                <?php elseif ($c['grade_status'] === 'approved_hod'): ?>
                  <span class="badge badge-success" style="background:#dcfce7; color:#15803d;" title="Department Head (HoD) audited & approved this grade roster">
                    ✓ Approved by Department Head (HoD)
                  </span>
                <?php elseif ($c['grade_status'] === 'submitted_hod'): ?>
                  <span class="badge badge-warning" style="background:#fef3c7; color:#b45309;" title="Submitted to Department Head, awaiting HoD audit & approval">
                    ⏳ Pending HoD Approval (In Audit)
                  </span>
                <?php elseif ($c['grade_status'] === 'draft'): ?>
                  <span class="badge badge-warning" style="background:#fef9c3; color:#a16207;" title="Instructor draft mark entry, not yet submitted to HoD">
                    ❌ Not Approved by HoD (Instructor Draft)
                  </span>
                <?php else: ?>
                  <span class="badge" style="background:#f1f5f9; color:#64748b;" title="Instructor mark entry pending">
                    ❌ Not Approved by HoD (Pending Entry)
                  </span>
                <?php endif; ?>
              </td>

            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="alert alert-info" style="font-size:0.9rem;">
  💡 <strong>Department Audit Transparency:</strong> 
  <code>✓ Approved by Department Head (HoD)</code> indicates that the Department Head has reviewed and validated the instructor's mark entries. Once approved by HoD, grades are sent to the Registrar for final locking and paper report publication!
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
