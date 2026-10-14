<?php
require_once "backend/includes/auth.php";
require_once "backend/config/dbconn.php";
require_once "backend/classes/Employee.php";
require_once "backend/classes/ActivityLog.php";

$config = require "backend/config/config.php";

$message = "";

$redirects = [
    "admin" => "backend/admin/index.php",
    "medical" => "backend/medical/list_medicine.php",
    "non-medical" => "backend/non-medical/index.php"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    if ($username === "" || $password === "" || $role === "") {
        $message = "All fields are required.";
    } elseif (!isset($redirects[$role])) {
        $message = "Wrong username or password.";
    } else {
        $database = new Database();
        $conn = $database->connect();

        $activity = new ActivityLog($conn);
        $loggedIn = false;

        if ($role === "admin") {
            $adminUser = $config["admin_user"] ?? "";
            $adminHash = $config["admin_hash"] ?? "";

            if (
                $adminHash !== "" &&
                $username === $adminUser &&
                password_verify($password, $adminHash)
            ) {
                $_SESSION["EMPLOYEE_ID"] = null;
                $_SESSION["USERNAME"] = $adminUser;
                $_SESSION["FNAME"] = "Admin";
                $_SESSION["LNAME"] = "";
                $loggedIn = true;
            }
        } else {
            $employee = new Employee($conn);
            $user = $employee->getByUsername($username);

            if (
                $user &&
                $user["role"] === $role &&
                password_verify($password, $user["password"])
            ) {
                $_SESSION["EMPLOYEE_ID"] = $user["EmployeeID"];
                $_SESSION["USERNAME"] = $user["username"];
                $_SESSION["FNAME"] = $user["first_name"];
                $_SESSION["LNAME"] = $user["last_name"];
                $loggedIn = true;
            }
        }

        if ($loggedIn) {
            session_regenerate_id(true);
            $_SESSION["ROLE"] = $role;

            $activity->log($_SESSION["USERNAME"], "Logged in");

            header("Location: " . $redirects[$role]);
            exit;
        }

        $message = "Wrong username or password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Klinika Log</title>
</head>
<body>
    <h1>KLINIKA LOG</h1>
    <p>Student clinic health records</p>

    <p style="color:red;"><?= htmlspecialchars($message) ?></p>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" required>
        <br><br>

        <label>Password</label>
        <input type="password" name="password" required>
        <br><br>

        <label>Role</label>
        <select name="role" required>
            <option value="">-- Select role --</option>
            <option value="admin">Admin</option>
            <option value="medical">Nurse / Medical Personnel</option>
            <option value="non-medical">Non-Medical Personnel</option>
        </select>
        <br><br>

        <button type="submit">Log in</button>
    </form>
</body>
</html>