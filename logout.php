<?php
require_once "includes/auth.php";
require_once "config/dbconn.php";
require_once "classes/ActivityLog.php";

if (isset($_SESSION["USERNAME"])) {
    $database = new Database();
    $conn = $database->connect();

    $activity = new ActivityLog($conn);
    $activity->log($_SESSION["USERNAME"], "Logged out");
}

session_unset();
session_destroy();

header("Location: login.php");
exit;
?>