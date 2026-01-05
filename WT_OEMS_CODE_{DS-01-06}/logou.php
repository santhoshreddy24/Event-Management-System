<?php
// FILE: oems/logou.php
session_start();

// Destroy all session variables
$_SESSION = array();

// Clear session-based cookies
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
if (isset($_COOKIE['remember_me_token'])) {
    setcookie('remember_me_token', '', time() - 3600, "/");
}

session_destroy();

// Redirect to the dashboard page after logout as requested
header('Location: dashboard11.php'); 
exit();
?>