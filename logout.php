<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/dbconn.php";
require_once __DIR__ . "/classes/ActivityLog.php";

// Log the event, but never let a logging problem stop the user from logging out.
if (isset($_SESSION["USERNAME"])) {
    try {
        $database = new Database();
        $conn = $database->connect();

        $activity = new ActivityLog($conn);
        $activity->log($_SESSION["USERNAME"], "Logged out");
    } catch (Throwable $e) {
        // ignore
    }
}

// Clear session data and the session cookie, then destroy the session.
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}

session_destroy();

header("Location: login.php");
exit;