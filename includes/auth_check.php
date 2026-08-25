<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Generate CSRF Token for Form Security
function getCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate Anti-CSRF Token on POST Requests
function validateCSRFToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            logSecurityAudit('CSRF_VIOLATION', 'Invalid or missing CSRF token on POST request', 'VIOLATION');
            die("<h2 style='color:red; text-align:center; margin-top:50px;'>Security Violation: 403 Invalid Form Security Token</h2>");
        }
    }
}

// Check Login Session
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php?error=please_login");
        exit();
    }
}

// Enforce Role-Based Access Control (RBAC)
function checkRole($allowed_roles = []) {
    checkLogin();
    if (!in_array($_SESSION['user_role'], $allowed_roles)) {
        logSecurityAudit('UNAUTHORIZED_ACCESS', 'Attempted unauthorized access to role protected page. Role: ' . ($_SESSION['user_role'] ?? 'none'), 'VIOLATION');
        header("Location: ../index.php?error=unauthorized");
        exit();
    }
}

// Enforce Student Privacy Guard (Prevents URL parameter tampering & viewing other students' grades)
function verifyStudentOwnership($requested_student_id) {
    checkLogin();
    $user_role = $_SESSION['user_role'] ?? '';

    // Administrative roles can view any student report
    if (in_array($user_role, ['admin', 'registrar', 'hod'])) {
        return true;
    }

    // Students can ONLY view their own student ID
    if ($user_role === 'student') {
        $logged_in_student_id = $_SESSION['student_id'] ?? null;
        if (intval($requested_student_id) !== intval($logged_in_student_id)) {
            logSecurityAudit('PARAMETER_TAMPERING', "Student ID {$_SESSION['username']} attempted to view unauthorized student ID {$requested_student_id}", 'VIOLATION');
            header("Location: dashboard.php?error=access_denied");
            exit();
        }
    }
}

// Security Audit Logging Helper
function logSecurityAudit($action, $details = '', $status = 'SUCCESS') {
    $pdo = getDBConnection();
    if (!$pdo) return;

    $user_id = $_SESSION['user_id'] ?? null;
    $username = $_SESSION['username'] ?? 'GUEST';
    $role = $_SESSION['user_role'] ?? 'GUEST';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    try {
        $stmt = $pdo->prepare("
            INSERT INTO security_audit_logs (user_id, username, user_role, ip_address, action, details, status)
            VALUES (:uid, :uname, :role, :ip, :act, :det, :st)
        ");
        $stmt->execute([
            'uid' => $user_id,
            'uname' => $username,
            'role' => $role,
            'ip' => $ip,
            'act' => $action,
            'det' => $details,
            'st' => $status
        ]);
    } catch (Exception $e) {
        // Silently ignore log write failures
    }
}

function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['user_role'],
        'campus_id' => $_SESSION['campus_id'] ?? null,
        'department_id' => $_SESSION['department_id'] ?? null
    ];
}
?>
