<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['student']);
require_once __DIR__ . '/../config/database.php';

$user = getCurrentUser();
$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = :user_id LIMIT 1");
$stmt->execute(['user_id' => $user['id']]);
$student = $stmt->fetch();

// Fetch history
$historyStmt = $pdo->prepare("
    SELECT se.year_level, se.semester, ay.year_label, cr.course_title, cr.course_code, cr.credit_hours, g.quiz_assignment_mark, g.midterm_mark, g.lab_project_mark, g.final_exam_mark, g.total_mark, g.letter_grade, g.grade_point, g.status
    FROM student_enrollments se
    JOIN courses cr ON se.course_id = cr.id
    JOIN academic_years ay ON se.academic_year_id = ay.id
    LEFT JOIN grades g ON g.enrollment_id = se.id
    WHERE se.student_id = :student_id
    ORDER BY se.year_level ASC, se.semester ASC, cr.course_code ASC
");
$historyStmt->execute(['student_id' => $student['id']]);
$all_courses = $historyStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h2>Complete Academic Course History & Department Approval Audit</h2>
<p style="color: var(--text-muted); margin-bottom: 20px;">Detailed transcript history across all completed and current semesters.</p>

<div class="card">
  <div class="card-header">
    <h3>Enrolled Courses Transcript & HoD Approval Status</h3>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Year & Sem</th>
            <th>Academic Year</th>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Credit Hrs</th>
            <th>Marks (Quiz | Mid | Lab | Fin)</th>
            <th>Total Mark</th>
            <th>Letter Grade</th>
            <th>HoD Approval Indicator</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($all_courses as $row): ?>
            <tr>
              <td>Yr <?= htmlspecialchars($row['year_level']) ?>, Sem <?= htmlspecialchars($row['semester']) ?></td>
              <td><?= htmlspecialchars($row['year_label']) ?></td>
              <td><code><?= htmlspecialchars($row['course_code']) ?></code></td>
              <td><strong><?= htmlspecialchars($row['course_title']) ?></strong></td>
              <td><?= number_format($row['credit_hours'], 1) ?></td>

              <!-- Assessment Marks -->
              <td>
                <?php if (!empty($row['status'])): ?>
                  <small style="font-weight:600; color:#334155;">
                    Qz: <?= floatval($row['quiz_assignment_mark']) ?> | Mid: <?= floatval($row['midterm_mark']) ?> | Lab: <?= floatval($row['lab_project_mark']) ?> | Fin: <?= floatval($row['final_exam_mark']) ?>
                  </small>
                <?php else: ?>
                  <span style="color:#94a3b8; font-style:italic;">Pending Entry</span>
                <?php endif; ?>
              </td>

              <td><?= (!empty($row['status'])) ? number_format($row['total_mark'], 1) : '-' ?></td>

              <td>
                <?php if ($row['status'] === 'published_registrar'): ?>
                  <span class="badge badge-info"><?= htmlspecialchars($row['letter_grade']) ?></span>
                <?php elseif (!empty($row['letter_grade'])): ?>
                  <span style="color:#64748b; font-weight:600;"><?= htmlspecialchars($row['letter_grade']) ?></span>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>

              <!-- Explicit HoD Approval Status Indicator -->
              <td>
                <?php if ($row['status'] === 'published_registrar'): ?>
                  <span class="badge badge-success">✓ HoD Approved & Locked</span>
                <?php elseif ($row['status'] === 'approved_hod'): ?>
                  <span class="badge badge-success" style="background:#dcfce7; color:#15803d;">✓ Approved by HoD</span>
                <?php elseif ($row['status'] === 'submitted_hod'): ?>
                  <span class="badge badge-warning" style="background:#fef3c7; color:#b45309;">⏳ Pending HoD Approval</span>
                <?php elseif ($row['status'] === 'draft'): ?>
                  <span class="badge badge-warning" style="background:#fef9c3; color:#a16207;">❌ Not Approved by HoD (Draft)</span>
                <?php else: ?>
                  <span class="badge" style="background:#f1f5f9; color:#64748b;">❌ Not Approved by HoD (Pending)</span>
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
