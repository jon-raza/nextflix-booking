<?php
session_start();

// Store some session data for feedback if needed
$user_name = $_SESSION['user_name'] ?? 'User';

// Destroy all session data
session_unset();
session_destroy();

// Clear session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Redirect to login page with logout message
header("Location: ../login.php?message=logout_success&user=" . urlencode($user_name));
exit;
?>