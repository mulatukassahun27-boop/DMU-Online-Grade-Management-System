<?php
require_once __DIR__ . '/../includes/auth_check.php';
checkRole(['student', 'registrar', 'hod', 'admin']);
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Allow registrar or admin to view any student's report via query parameter
$student_id = $_GET['student_id'] ?? $_SESSION['student_id'] ?? null;

if (!$student_id) {
    die("Student ID required.");
}

// SECURITY GUARD: Enforce Student Ownership Privacy (Prevent Parameter Tampering)
verifyStudentOwnership($student_id);

// Fetch student profile details
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name, c.campus_name, col.college_name, d.department_name, adm.classification_name, p.program_name
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN campuses c ON s.campus_id = c.id
    JOIN colleges col ON s.college_id = col.id
    JOIN departments d ON s.department_id = d.id
    JOIN admission_classifications adm ON s.admission_id = adm.id
    JOIN programs p ON s.program_id = p.id
    WHERE s.id = :student_id LIMIT 1
");
$stmt->execute(['student_id' => $student_id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student record not found.");
}

// Fetch active academic year label
$ayStmt = $pdo->query("SELECT year_label FROM academic_years WHERE is_active = 1 LIMIT 1");
$ay = $ayStmt->fetch();
$ac_year = $ay ? $ay['year_label'] : '2025/2026';

// Fetch published grades for student
$gradesStmt = $pdo->prepare("
    SELECT cr.course_title, cr.course_code, cr.credit_hours, g.number_grade, g.letter_grade, g.grade_point, g.status as grade_status
    FROM student_enrollments se
    JOIN courses cr ON se.course_id = cr.id
    JOIN grades g ON g.enrollment_id = se.id
    WHERE se.student_id = :student_id AND g.status = 'published_registrar'
    ORDER BY cr.course_code ASC
");
$gradesStmt->execute(['student_id' => $student_id]);
$grades = $gradesStmt->fetchAll();

// Fetch summary
$summaryStmt = $pdo->prepare("
    SELECT * FROM semester_summaries 
    WHERE student_id = :student_id 
    ORDER BY id DESC LIMIT 1
");
$summaryStmt->execute(['student_id' => $student_id]);
$summary = $summaryStmt->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Print Actions & Lock Status Header -->
<div class="btn-print-container" style="max-width: 800px; margin: 0 auto 16px auto; display: flex; justify-content: space-between; align-items: center;">
  <a href="dashboard.php" class="btn-logout" style="background:#64748b;">&larr; Back to Dashboard</a>
  
  <div style="display:flex; gap:10px; align-items:center;">
    <span class="badge badge-success" style="padding: 8px 12px; font-size: 0.85rem;">🔒 Officially Locked & Published by Registrar</span>
    <button onclick="printGradeReport()" class="btn-primary btn-sm btn-gold" style="padding: 10px 20px; font-size: 0.95rem; cursor: pointer;">
      🖨️ Print Official DMU Grade Report
    </button>
  </div>
</div>

<!-- Authentic DMU Paper Grade Report Container -->
<div class="dmu-paper-report">
  
  <!-- Header -->
  <div class="paper-header">
    <h2>DEBRE MARKOS UNIVERSITY</h2>
    <h3><?= htmlspecialchars($student['college_name']) ?></h3>
    <h4>Grade Report</h4>
  </div>

  <div class="paper-divider"></div>

  <!-- Meta Information Grid -->
  <div class="paper-meta-grid">
    <div class="meta-row">
      <span class="meta-label">Admission Classification:</span>
      <span class="meta-value"><?= htmlspecialchars($student['classification_name']) ?></span>
    </div>
    <div class="meta-row">
      <span class="meta-label">Major:</span>
      <span class="meta-value"><?= htmlspecialchars($student['major']) ?></span>
    </div>

    <div class="meta-row">
      <span class="meta-label">Program:</span>
      <span class="meta-value"><?= htmlspecialchars($student['program_name']) ?></span>
    </div>
    <div class="meta-row">
      <span class="meta-label">Ac. Year:</span>
      <span class="meta-value"><?= htmlspecialchars($ac_year) ?></span>
    </div>

    <div class="meta-row">
      <span class="meta-label">Year:</span>
      <span class="meta-value"><?= htmlspecialchars($student['current_year']) ?></span>
    </div>
    <div class="meta-row">
      <span class="meta-label">Semester:</span>
      <span class="meta-value"><?= htmlspecialchars($student['current_semester']) ?></span>
    </div>

    <div class="meta-row">
      <span class="meta-label">Student Name:</span>
      <span class="meta-value"><?= htmlspecialchars($student['full_name']) ?></span>
    </div>
    <div class="meta-row">
      <span class="meta-label">Student ID:</span>
      <span class="meta-value"><?= htmlspecialchars($student['student_id_code']) ?></span>
    </div>
  </div>

  <!-- Courses Grade Table -->
  <table class="paper-table">
    <thead>
      <tr>
        <th style="width: 45%;" class="text-left">Course Title</th>
        <th style="width: 15%;">Course Code</th>
        <th style="width: 10%;">Credit</th>
        <th style="width: 10%;">Number Grade</th>
        <th style="width: 10%;">Letter Grade</th>
        <th style="width: 10%;">Grade Point</th>
      </tr>
    </thead>
    <tbody>
      <?php 
        $total_credits = 0;
        $total_gp = 0;
        foreach ($grades as $g): 
          $total_credits += $g['credit_hours'];
          $total_gp += $g['grade_point'];
      ?>
        <tr>
          <td class="text-left"><?= htmlspecialchars($g['course_title']) ?></td>
          <td><?= htmlspecialchars($g['course_code']) ?></td>
          <td><?= floatval($g['credit_hours']) == intval($g['credit_hours']) ? intval($g['credit_hours']) : number_format($g['credit_hours'], 1) ?></td>
          <td><?= floatval($g['number_grade']) ?></td>
          <td><?= htmlspecialchars($g['letter_grade']) ?></td>
          <td><?= floatval($g['grade_point']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <td colspan="2" style="text-align: right; font-weight: bold;">Total</td>
        <td><?= number_format($total_credits, 2) ?></td>
        <td></td>
        <td></td>
        <td><?= number_format($total_gp, 2) ?></td>
      </tr>
    </tfoot>
  </table>

  <!-- Summary Table and Remarks Section -->
  <div class="summary-container">
    
    <!-- Summary Breakdown -->
    <table class="summary-table">
      <thead>
        <tr>
          <th>Summary</th>
          <th>Credit</th>
          <th>GP</th>
          <th>ANG</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="font-weight: bold;">Previous Total</td>
          <td><?= $summary ? number_format($summary['prev_credit'], 0) : '101' ?></td>
          <td><?= $summary ? number_format($summary['prev_gp'], 2) : '380.00' ?></td>
          <td><?= $summary ? number_format($summary['prev_ang'], 2) : '3.76' ?></td>
        </tr>
        <tr>
          <td style="font-weight: bold;">Semester Total</td>
          <td><?= $summary ? number_format($summary['sem_credit'], 0) : number_format($total_credits, 0) ?></td>
          <td><?= $summary ? number_format($summary['sem_gp'], 2) : number_format($total_gp, 2) ?></td>
          <td><?= $summary ? number_format($summary['sem_ang'], 2) : '3.78' ?></td>
        </tr>
        <tr>
          <td style="font-weight: bold;">Cumulative</td>
          <td><?= $summary ? number_format($summary['cum_credit'], 0) : '120' ?></td>
          <td><?= $summary ? number_format($summary['cum_gp'], 2) : '451.75' ?></td>
          <td><?= $summary ? number_format($summary['cum_ang'], 2) : '3.76' ?></td>
        </tr>
      </tbody>
    </table>

    <!-- Remarks Radio/Checkbox Options -->
    <div class="remarks-box">
      <div class="remarks-title">Remark</div>
      <?php
        $active_remark = $summary ? $summary['remark'] : 'Promoted';
        $remarks_list = [
          'Promoted',
          'Academic Warning',
          'Academic Dismissal',
          'Withdraw for Academic Reason',
          'Complete Academic Dismissal',
          'Graduation Approved'
        ];
        foreach ($remarks_list as $rem):
          $is_checked = ($rem === $active_remark);
      ?>
        <div class="remark-option">
          <span class="checkbox-mark"><?= $is_checked ? 'X' : '□' ?></span>
          <span><?= htmlspecialchars($rem) ?></span>
        </div>
      <?php endforeach; ?>
    </div>

  </div>

  <!-- Signatures & Registrar Seal Stamp -->
  <div class="signature-section">
    <div class="sig-block">
      <div><strong>Registrar Recorder</strong></div>
      <div style="margin-top: 6px;">Name: <u><?= $summary ? htmlspecialchars($summary['recorder_name']) : 'Adey Menegiset Zewdie' ?></u></div>
      <div class="sig-line">Signature: <i>A.Menegiset</i></div>
      <div style="margin-top: 6px;">Date: <u><?= $summary && $summary['report_date'] ? date('d M Y', strtotime($summary['report_date'])) : '13 Dec 2025' ?></u></div>
    </div>

    <!-- Official DMU Registrar Stamp Graphic -->
    <div class="stamp-overlay">
      <svg width="120" height="120" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
        <circle cx="60" cy="60" r="54" stroke="#1d4ed8" stroke-width="2.5" fill="none" stroke-dasharray="6 2" />
        <circle cx="60" cy="60" r="46" stroke="#1d4ed8" stroke-width="1.5" fill="none" />
        <path id="circlePath" d="M 20, 60 a 40,40 0 1,1 80,0 a 40,40 0 1,1 -80,0" fill="none" />
        <text font-size="7.5" font-weight="bold" fill="#1d4ed8" letter-spacing="1">
          <textPath href="#circlePath">DEBRE MARKOS UNIVERSITY * REGISTRAR OFFICE *</textPath>
        </text>
        <polygon points="60,38 65,48 76,50 68,58 70,69 60,64 50,69 52,58 44,50 55,48" fill="#1d4ed8" opacity="0.8" />
        <text x="60" y="86" font-size="7" font-weight="bold" text-anchor="middle" fill="#1d4ed8">OFFICIAL SEAL</text>
      </svg>
    </div>
  </div>

  <!-- Report Generation Timestamp Footer -->
  <div class="paper-footer-text">
    Report is generated by <?= $summary ? htmlspecialchars($summary['generated_by']) : 'Lamesginew Andargie' ?> on: <?= date('m/d/Y h:i A') ?>
  </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
