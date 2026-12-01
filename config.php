<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'asset_manager');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("System error: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
date_default_timezone_set('Asia/Manila');

/* SESSION */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* SAFE OUTPUT */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/* CSRF PROTECTION */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/* AUTH FUNCTIONS */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && strtolower(trim($_SESSION['role'])) === 'admin';
}

function isStaff() {
    return isset($_SESSION['role']) && strtolower(trim($_SESSION['role'])) === 'staff';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: unauthorized.php");
        exit();
    }
}

function requireStaff() {
    requireLogin();
    if (!isStaff()) {
        header("Location: unauthorized.php");
        exit();
    }
}

/* Helper functions */
function formatDate($date) {
    if (!$date) return 'N/A';
    return date('M d, Y', strtotime($date));
}

function formatDateTime($datetime) {
    if (!$datetime) return 'N/A';
    return date('M d, Y h:i A', strtotime($datetime));
}

function isOverdue($expected_date) {
    return strtotime($expected_date) < strtotime(date('Y-m-d'));
}

function getDaysRemaining($expected_date) {
    $today = new DateTime();
    $expected = new DateTime($expected_date);
    $diff = $today->diff($expected);
    if ($today > $expected) {
        return $diff->days . ' days overdue';
    }
    return $diff->days . ' days remaining';
}


function verifyUserPassword($email, $password) {
    global $conn;
    $stmt = $conn->prepare("SELECT password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return password_verify($password, $row['password']);
    }
    return false;
}
?>