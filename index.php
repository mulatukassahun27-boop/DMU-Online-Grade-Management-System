<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_check.php';

// If already logged in, redirect to user role dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'];
    if ($role === 'student') header("Location: student/dashboard.php");
    elseif ($role === 'instructor') header("Location: instructor/dashboard.php");
    elseif ($role === 'hod') header("Location: hod/dashboard.php");
    elseif ($role === 'registrar') header("Location: registrar/dashboard.php");
    elseif ($role === 'admin') header("Location: admin/dashboard.php");
    exit();
}

$error_msg = "";
$csrf_token = getCSRFToken();

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'invalid') $error_msg = "Invalid Student ID / Username or Password!";
    elseif ($_GET['error'] === 'please_login') $error_msg = "Please log in to access the portal.";
    elseif ($_GET['error'] === 'unauthorized') $error_msg = "Security Alert: Unauthorized access attempt blocked!";
    elseif ($_GET['error'] === 'access_denied') $error_msg = "Privacy Alert: Access denied to requested record.";
}

// Handle Direct Official Login Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_action'])) {
    validateCSRFToken();

    $username = strtoupper(trim($_POST['username'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    $pdo = getDBConnection();
    if (!$pdo) {
        $error_msg = "Database connection failed. Please ensure XAMPP MySQL is started and setup.php has been executed.";
    } else {
        // Query official DMU database users and students roster
        $stmt = $pdo->prepare("
            SELECT u.*, s.id as student_table_id 
            FROM users u 
            LEFT JOIN students s ON s.user_id = u.id 
            WHERE UPPER(u.username) = :uname1 OR UPPER(s.student_id_code) = :uname2 
            LIMIT 1
        ");
        $stmt->execute(['uname1' => $username, 'uname2' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['campus_id'] = $user['campus_id'];
            $_SESSION['department_id'] = $user['department_id'];
            if ($user['role'] === 'student') {
                $_SESSION['student_id'] = $user['student_table_id'];
            }

            logSecurityAudit('LOGIN_SUCCESS', "User {$user['username']} logged in successfully as {$user['role']}");

            // Redirect based on role
            if ($user['role'] === 'student') header("Location: student/dashboard.php");
            elseif ($user['role'] === 'instructor') header("Location: instructor/dashboard.php");
            elseif ($user['role'] === 'hod') header("Location: hod/dashboard.php");
            elseif ($user['role'] === 'registrar') header("Location: registrar/dashboard.php");
            elseif ($user['role'] === 'admin') header("Location: admin/dashboard.php");
            exit();
        } else {
            logSecurityAudit('LOGIN_FAILED', "Failed login attempt for Student ID / Username '{$username}'", 'WARNING');
            $error_msg = "Invalid Student ID / Username or Password! The entered credentials do not match official DMU Registrar records.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Debre Markos University - Official Portal & Online Grade System</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Header Navbar -->
<header class="dmu-header">
  <a href="index.php" class="dmu-brand">
    <img src="assets/images/dmu_official_logo.png" alt="DMU Official Seal" class="dmu-logo-img" onerror="this.src='assets/images/dmu_official_logo.svg'">
    <div class="dmu-brand-text">
      <h1>ደብረ ማርቆስ ዩኒቨርሲቲ</h1>
      <p>DEBRE MARKOS UNIVERSITY</p>
    </div>
  </a>

  <!-- Top Navigation Links -->
  <nav class="dmu-nav-links">
    <a href="index.php" class="dmu-nav-item active">Home</a>
    <a href="#about" class="dmu-nav-item">About Us</a>
    <a href="#campuses" class="dmu-nav-item">Campuses</a>
    <a href="#contact" class="dmu-nav-item">Contact Us</a>
    <button onclick="openLoginModal()" class="dmu-nav-item user-badge" style="background:var(--accent-gold); color:var(--primary-dmu); border:none; cursor:pointer; font-size:0.9rem;">
      🔑 Login
    </button>
  </nav>
</header>

<!-- Hero Section with DMU Aerial Park Fountain Background -->
<section class="dmu-hero">
  <div class="hero-content">
    <img src="assets/images/dmu_official_logo.png" alt="DMU Official Seal" class="hero-emblem" onerror="this.src='assets/images/dmu_official_logo.svg'">
    <h2 class="hero-title-amharic">ደብረ ማርቆስ ዩኒቨርሲቲ</h2>
    <h1 class="hero-title-english">Debre Markos University Grade Portal</h1>
    <p class="hero-subtitle">
      Empowering academic excellence across all DMU campuses — Main Campus, Tena (Health Science) Campus, Burie Campus, and Bichena Campus. Providing tamper-proof, transparent online grade report access for Regular, Extension, and Summer students.
    </p>

    <div class="hero-cta-group">
      <button onclick="openLoginModal('student_abebe')" class="btn-hero-primary">🎓 Student Login</button>
      <button onclick="openLoginModal('inst_kebede')" class="btn-hero-secondary">🔑 Staff Login</button>
    </div>
  </div>
</section>

<!-- Main Container -->
<div class="container">

  <?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger" style="margin-top: 20px; font-size:1.05rem; text-align:center;">
      🔒 <strong>Security Notice:</strong> <?= htmlspecialchars($error_msg) ?>
    </div>
  <?php endif; ?>

  <!-- University Statistics Banner -->
  <div class="stats-grid" style="margin-top: -30px; position: relative; z-index: 10;">
    <div class="stat-card" style="background:#ffffff; border-top: 4px solid var(--primary-dmu);">
      <div class="stat-icon" style="background:#eff6ff;">🏛️</div>
      <div class="stat-info">
        <h4>University Campuses</h4>
        <div class="stat-value">4 Campuses</div>
      </div>
    </div>

    <div class="stat-card" style="background:#ffffff; border-top: 4px solid var(--dmu-green);">
      <div class="stat-icon" style="background:#f0fdf4;">🎓</div>
      <div class="stat-info">
        <h4>Colleges & Institutes</h4>
        <div class="stat-value">5 Institutes</div>
      </div>
    </div>

    <div class="stat-card" style="background:#ffffff; border-top: 4px solid var(--accent-gold-dark);">
      <div class="stat-icon" style="background:#fefce8;">📚</div>
      <div class="stat-info">
        <h4>Admission Types</h4>
        <div class="stat-value">Regular / Ext / Summer</div>
      </div>
    </div>

    <div class="stat-card" style="background:#ffffff; border-top: 4px solid #9333ea;">
      <div class="stat-icon" style="background:#faf5ff;">🔒</div>
      <div class="stat-info">
        <h4>Grade Integrity</h4>
        <div class="stat-value">100% Sealed</div>
      </div>
    </div>
  </div>

  <!-- ABOUT US SECTION WITH DMU MAIN ADMIN BUILDING PHOTO -->
  <section id="about" style="scroll-margin-top: 80px;">
    <div class="section-header">
      <h2>About Debre Markos University</h2>
      <p>Dedicated to Knowledge, Innovation, and Community Development in Ethiopia.</p>
    </div>

    <div class="card" style="padding: 0; overflow: hidden;">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
        
        <!-- DMU Main Admin Building Photo -->
        <div style="background: url('assets/images/dmu_main_building.jpg') center/cover no-repeat; min-height: 360px;"></div>

        <!-- About Text Content -->
        <div style="padding: 32px; line-height: 1.8; font-size: 0.98rem; color: #334155;">
          <h3 style="color: var(--primary-dmu); font-size: 1.4rem; margin-bottom: 12px;">Debre Markos University Administration</h3>
          <p style="margin-bottom: 14px;">
            Debre Markos University (DMU) is a premier public higher education institution located in Debre Markos, Amhara Region, Ethiopia.
          </p>
          <p style="margin-bottom: 14px;">
            Across four specialized campuses — <strong>Main Campus, Tena (Health Sciences) Campus, Burie Campus, and Bichena Campus</strong> — DMU delivers quality education, technology research, and medical training.
          </p>
          
          <div style="background: var(--primary-dmu); color: #ffffff; padding: 20px; border-radius: var(--radius-sm); border-left: 5px solid var(--accent-gold); margin-top: 16px;">
            <h4 style="color: var(--accent-gold); font-size: 1.1rem; margin-bottom: 6px;">Vision 2030</h4>
            <p style="font-size: 0.9rem;">
              Be one of the top ten leading universities in East Africa by 2030 through academic excellence, digital governance, and problem-solving research.
            </p>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- Multi-Campus Section -->
  <section id="campuses" style="scroll-margin-top: 80px;">
    <div class="section-header">
      <h2>Debre Markos University Campuses</h2>
      <p>Serving Ethiopia through specialized, high-quality education and research.</p>
    </div>

    <div class="campus-grid">
      <!-- Main Campus -->
      <div class="campus-card">
        <div class="campus-card-header main-cmp">
          <span>Debre Markos, Amhara</span>
          <h3>Main Campus</h3>
        </div>
        <div class="campus-card-body">
          <p>Home to the Institute of Technology (IoT), Computer Science, Software Engineering, and College of Natural Sciences.</p>
          <span class="campus-tag">Tech & Engineering Hub</span>
        </div>
      </div>

      <!-- Tena Campus -->
      <div class="campus-card">
        <div class="campus-card-header tena-cmp">
          <span>Debre Markos, Amhara</span>
          <h3>Tena Campus</h3>
        </div>
        <div class="campus-card-body">
          <p>College of Medicine and Health Sciences, School of Nursing, Medicine, Pharmacy, and Health Care Practice.</p>
          <span class="campus-tag">Medical & Health Sciences</span>
        </div>
      </div>

      <!-- Burie Campus -->
      <div class="campus-card">
        <div class="campus-card-header burie-cmp">
          <span>Burie, Amhara</span>
          <h3>Burie Campus</h3>
        </div>
        <div class="campus-card-body">
          <p>College of Agriculture and Natural Resources, Agri-Business, Plant Science, and Agricultural Technology.</p>
          <span class="campus-tag">Agriculture & Environment</span>
        </div>
      </div>

      <!-- Bichena Campus -->
      <div class="campus-card">
        <div class="campus-card-header bichena-cmp">
          <span>Bichena, Amhara</span>
          <h3>Bichena Campus</h3>
        </div>
        <div class="campus-card-body">
          <p>College of Social Science and Humanities, Business & Economics, and Continuing Extension Education.</p>
          <span class="campus-tag">Humanities & Business</span>
        </div>
      </div>
    </div>
  </section>

  <!-- CONTACT US SECTION -->
  <section id="contact" style="scroll-margin-top: 80px;">
    <div class="section-header">
      <h2>Contact Us</h2>
      <p>Get in touch with Debre Markos University Registrar & System Support.</p>
    </div>

    <div class="card" style="padding: 24px;">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
        <!-- Contact Info -->
        <div>
          <h3 style="color: var(--primary-dmu); font-size: 1.2rem; margin-bottom: 16px;">Debre Markos University Contact Information</h3>
          <div style="display: flex; flex-direction: column; gap: 12px; font-size: 0.95rem;">
            <div>📍 <strong>Address:</strong> Main Campus, Debre Markos, Amhara Region, Ethiopia</div>
            <div>📮 <strong>Postal Address:</strong> P.O. Box 269, Debre Markos</div>
            <div>📞 <strong>Telephone:</strong> +251 58 771 1646 / +251 58 771 2345</div>
            <div>✉️ <strong>Registrar Email:</strong> <a href="mailto:registrar@dmu.edu.et" style="color:var(--primary-dmu); font-weight:bold;">registrar@dmu.edu.et</a></div>
            <div>🌐 <strong>Official Website:</strong> <a href="http://www.dmu.edu.et" target="_blank" style="color:var(--primary-dmu); font-weight:bold;">www.dmu.edu.et</a></div>
          </div>
        </div>

        <!-- Quick Inquiry Form -->
        <div style="background: #f8fafc; padding: 20px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
          <h4 style="color: var(--primary-dmu); margin-bottom: 12px;">Send an Inquiry to Registrar</h4>
          <form onsubmit="alert('Thank you! Your message has been received by DMU Registrar Office.'); return false;">
            <div class="form-group">
              <label>Your Full Name</label>
              <input type="text" class="form-control" placeholder="e.g. Abebe Mesfin" required>
            </div>
            <div class="form-group">
              <label>Your Student ID / Email</label>
              <input type="text" class="form-control" placeholder="e.g. DMU153689 or name@mail.com" required>
            </div>
            <div class="form-group">
              <label>Message / Inquiry</label>
              <textarea class="form-control" rows="3" placeholder="Enter your question regarding grade report..." required></textarea>
            </div>
            <button type="submit" class="btn-primary btn-gold">Send Message</button>
          </form>
        </div>
      </div>
    </div>
  </section>

</div>

<!-- Official Modal Login Dialog -->
<div class="modal-overlay" id="loginModal">
  <div class="login-card">
    <div class="login-header">
      <button type="button" class="modal-close" onclick="closeLoginModal()">&times;</button>
      <img src="assets/images/dmu_official_logo.png" alt="DMU Seal" style="width: 50px; height: 50px; margin: 0 auto; display:block;" onerror="this.src='assets/images/dmu_official_logo.svg'">
      <h2>DEBRE MARKOS UNIVERSITY</h2>
      <p>Official Online Grade Portal Login</p>
    </div>

    <form method="POST" action="index.php" class="login-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
      <input type="hidden" name="login_action" value="1">

      <div class="form-group">
        <label for="username">Student ID / Username *</label>
        <input type="text" id="username" name="username" class="form-control" placeholder="e.g. DMU153689 or student_abebe" required>
      </div>

      <div class="form-group">
        <label for="password">Password *</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn-primary">Login to DMU Portal</button>

      <div style="margin-top: 18px; padding-top: 15px; border-top: 1px solid #e2e8f0; font-size: 0.8rem; color: #64748b;">
        <p style="font-weight: 700; margin-bottom: 8px; color:var(--primary-dmu);">Quick Demo Login (Password: <code>123456</code>):</p>
        <div style="display: flex; flex-wrap: wrap; gap: 6px;">
          <button type="button" class="btn-primary btn-sm btn-gold" onclick="setLogin('DMU153689')">Student (DMU153689)</button>
          <button type="button" class="btn-primary btn-sm btn-gold" onclick="setLogin('inst_kebede')">Instructor</button>
          <button type="button" class="btn-primary btn-sm btn-gold" onclick="setLogin('hod_seng')">HoD</button>
          <button type="button" class="btn-primary btn-sm btn-gold" onclick="setLogin('registrar_main')">Registrar</button>
          <button type="button" class="btn-primary btn-sm btn-gold" onclick="setLogin('admin')">Admin</button>
        </div>
        <p style="margin-top: 12px; text-align: center;">
          <a href="database/setup.php" style="color: #0a2540; font-weight: bold; text-decoration: underline;">Click here to initialize/reset Database</a>
        </p>
      </div>
    </form>
  </div>
</div>

<!-- Footer -->
<footer class="footer">
  <div style="max-width: 1200px; margin: 0 auto; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
    <div style="text-align: left;">
      <h3 style="color:#ffffff; font-size: 1.0rem;">ደብረ ማርቆስ ዩኒቨርሲቲ | DEBRE MARKOS UNIVERSITY</h3>
      <p style="font-size:0.8rem; margin-top:4px;">Main Campus, Debre Markos, Amhara Region, Ethiopia | P.O. Box 269</p>
    </div>
    <div>
      <p>&copy; <?= date('Y') ?> DMU Online Grade Management System. All Rights Reserved.</p>
    </div>
  </div>
</footer>

<script>
function openLoginModal(username = '') {
  document.getElementById('loginModal').classList.add('active');
  if (username) {
    document.getElementById('username').value = username;
    document.getElementById('password').value = '123456';
  }
}

function closeLoginModal() {
  document.getElementById('loginModal').classList.remove('active');
}

function setLogin(user) {
  document.getElementById('username').value = user;
  document.getElementById('password').value = '123456';
}

// Auto open modal if error parameter exists
<?php if (!empty($error_msg)): ?>
  openLoginModal();
<?php endif; ?>
</script>

</body>
</html>
