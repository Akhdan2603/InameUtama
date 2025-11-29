<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Config Constants
// Detect Base URL dynamically but robustly
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
// Remove 'public' from script path if it exists to get root base if needed, but usually we want base url to point to where index.php is.
// If index.php is in public/, BASE_URL is .../public
$scriptDir = dirname($_SERVER['PHP_SELF']);
define('BASE_URL', $protocol . "://" . $host . $scriptDir);

define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// Helper Functions

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($page) {
    header("Location: " . BASE_URL . "/index.php?page=" . $page);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']);
}

function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Session Timeout (30 mins)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
}
$_SESSION['last_activity'] = time();
