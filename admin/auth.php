<?php
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_GET['page']) && $_GET['page'] == 'logout') {
    session_destroy();
    setcookie('remember_me', '', time() - 3600, "/");
    header("Location: index.php?page=login");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Login Logic
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    if (!verify_csrf_token($_POST['csrf_token'])) {
        die("Invalid CSRF Token");
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['last_activity'] = time();

        if (isset($_POST['remember'])) {
            $token = bin2hex(random_bytes(16));
            // In a real app, store this token in DB. For simple "cookie 7 days" requirement without complex token DB:
            // We'll just set a session cookie with long expiry, or a signed cookie.
            // Simple approach: Encrypt user ID (Not safest but fits "simple/light").
            // Better: Just standard session is safest. The requirement says "Cookie 7 days".
            // So we set session cookie params.
            $params = session_get_cookie_params();
            setcookie(session_name(), $_COOKIE[session_name()], time() + (7 * 24 * 60 * 60), $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }

        header("Location: index.php?page=dashboard");
        exit;
    } else {
        $error = "Username atau Password salah!";
    }
}
