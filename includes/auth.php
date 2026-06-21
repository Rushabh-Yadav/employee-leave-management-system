<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Dynamic redirect utility for subdirectories
function getRedirectPath($target = 'login.php') {
    $current_dir = basename(dirname($_SERVER['SCRIPT_NAME']));
    if (in_array($current_dir, ['admin', 'employee', 'ajax'])) {
        return '../' . $target;
    }
    return $target;
}

// Session Timeout Protection (30 minutes = 1800 seconds)
$timeout = 1800;
if (isset($_SESSION['LAST_ACTIVITY'])) {
    if (time() - $_SESSION['LAST_ACTIVITY'] > $timeout) {
        session_unset();
        session_destroy();
        header("Location: " . getRedirectPath('login.php') . "?timeout=1");
        exit();
    }
}
$_SESSION['LAST_ACTIVITY'] = time();

// Auth Guard for Admin
function checkAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: " . getRedirectPath('login.php'));
        exit();
    }
}

// Auth Guard for Employee
function checkEmployee() {
    if (!isset($_SESSION['employee_id'])) {
        header("Location: " . getRedirectPath('login.php'));
        exit();
    }
}

// CSRF Generation and Verification
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_token() {
    return $_SESSION['csrf_token'];
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($token) || $token !== $_SESSION['csrf_token']) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "CSRF token validation failed."]);
        exit();
    }
}

// Input Sanitization
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>
