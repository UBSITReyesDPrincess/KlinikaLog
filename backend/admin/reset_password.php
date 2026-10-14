<?php
require_once "../includes/auth.php";
require_role(["admin"]);

require_once "../config/dbconn.php";
require_once "../classes/Employee.php";
require_once "../classes/ActivityLog.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_users.php");
    exit;
}

$id = filter_var($_POST["employee_id"] ?? "", FILTER_VALIDATE_INT);

if ($id === false) {
    $_SESSION["MESSAGE"] = "Invalid employee.";
    header("Location: manage_users.php");
    exit;
}

$database = new Database();
$conn = $database->connect();

$employee = new Employee($conn);
$activity = new ActivityLog($conn);

$target = $employee->getById($id);

if (!$target || $target["role"] === "admin") {
    $_SESSION["MESSAGE"] = "Employee not found.";
} else {
    $temporary = bin2hex(random_bytes(4));

    $employee->resetPassword($id, $temporary);
    $activity->log($_SESSION["USERNAME"], "Reset password for " . $target["username"]);

    $_SESSION["MESSAGE"] = "Password for " . $target["username"] .
        " was reset. Temporary password: " . $temporary;
}

header("Location: manage_users.php");
exit;