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

if (!$target) {
    $_SESSION["MESSAGE"] = "Employee not found.";
} elseif ($target["role"] === "admin") {
    $_SESSION["MESSAGE"] = "Admin accounts cannot be deleted.";
} elseif ($employee->hasAdmissions($id)) {
    $_SESSION["MESSAGE"] = "Cannot delete: this employee has recorded admissions.";
} elseif ($employee->delete($id)) {
    $activity->log($_SESSION["USERNAME"], "Deleted employee " . $target["username"]);
    $_SESSION["MESSAGE"] = "Employee deleted.";
} else {
    $_SESSION["MESSAGE"] = "Nothing was deleted.";
}

header("Location: manage_users.php");
exit;