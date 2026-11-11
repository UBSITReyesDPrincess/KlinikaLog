<?php
require_once "backend/includes/auth.php";
require_once "backend/config/dbconn.php";
require_once "backend/classes/Employee.php";
require_once "backend/classes/ActivityLog.php";

$config = require "backend/config/config.php";

$message = "";
$success = isset($_GET["registered"]) ? "Account created. You can log in now." : "";

$redirects = [
    "admin" => "backend/admin/index.php",
    "medical" => "backend/medical/index.php",
    "non-medical" => "backend/non-medical/index.php"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";

    if ($username === "" || $password === "") {
        $message = "All fields are required.";
    } else {
        $database = new Database();
        $conn = $database->connect();

        $activity = new ActivityLog($conn);
        $loggedIn = false;
        $loginRole = "";

        // The admin account is hardcoded (config.php), not in the employee table.
        // It is recognised by its username and password, so it needs no role.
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
            $loginRole = "admin";
            $loggedIn = true;
        } elseif ($role === "") {
            $message = "Please select your role.";
        } elseif ($role === "admin" || !isset($redirects[$role])) {
            // "admin" is not a role employees can pick.
            $message = "Wrong username or password.";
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
                $loginRole = $role;
                $loggedIn = true;
            }
        }

        if ($loggedIn) {
            session_regenerate_id(true);
            $_SESSION["ROLE"] = $loginRole;

            $activity->log($_SESSION["USERNAME"], "Logged in");

            header("Location: " . $redirects[$loginRole]);
            exit;
        }

        if ($message === "") {
            $message = "Wrong username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>KLINIKA LOG - Login</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 10px 22px;
            background: #eeee;
            font-family: Arial, Helvetica, sans-serif;
            color: #111111;
        }

        .page {
            min-height: calc(100vh - 20px);
            background: #c9e3eb;
            border: 1px solid #cccccc;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);

            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;

            padding: 44px 20px;
        }

        .heading {
            text-align: center;
            margin-bottom: 24px;
        }

        .heading h1 {
            font-size: 22px;
            margin: 0 0 12px;
            font-weight: bold;
        }

        .heading p {
            margin: 0;
            font-size: 12px;
        }

        .login-card {
            width: 420px;
            max-width: 100%;
            padding: 35px 30px 40px;

            border: 1px solid #999999;
            border-radius: 45px;

            background: #ffffff;
        }

        .form-group {
            margin-bottom: 28px;
        }

        label {
            display: block;
            font-size: 11px;
            font-weight: bold;
            margin: 0 0 3px 8px;
        }

        input,
        select {
            width: 100%;
            height: 40px;

            border: 1px solid #888888;
            border-radius: 0;

            background: #ffffff;
            padding: 8px 10px;
            font-size: 14px;
        }

        button {
            width: 100%;
            height: 34px;
            margin-top: 8px;

            background: #1d6b5d;
            border: 1px solid #15584d;
            border-radius: 5px;

            color: #ffffff;
            font-size: 12px;
            font-weight: bold;

            cursor: pointer;
        }

        button:hover {
            background: #17594e;
        }

        .message {
            min-height: 12px;
            margin: 26px 8px 0;

            color: #c00000;
            font-size: 10px;
        }

        .success {
            min-height: 12px;
            margin: 26px 8px 0;

            color: #1d6b5d;
            font-size: 11px;
            font-weight: bold;
        }

        .links {
            margin-top: 18px;
            text-align: center;
            font-size: 12px;
        }

        .links a {
            color: #1d6b5d;
            font-weight: bold;
            text-decoration: none;
        }

        .message.success {
            color: #1d6b5d;
        }

        .register-btn {
            display: block;
            width: 100%;
            height: 34px;
            margin-top: 10px;
            line-height: 32px;

            background: #ffffff;
            border: 1px solid #1d6b5d;
            border-radius: 5px;

            color: #1d6b5d;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
        }

        .register-btn:hover {
            background: #eef6f4;
        }

        @media (max-width: 480px) {
            body {
                padding: 8px;
            }

            .page {
                padding: 35px 12px;
            }

            .login-card {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
</head>

<body>

    <main class="page">

        <header class="heading">
            <h1>KLINIKA LOG</h1>
            <p>Student clinic health records</p>
        </header>

        <section class="login-card">

            <form method="POST">

                <div class="form-group">
                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="role">Role</label>

                    <select id="role" name="role">
                        <option value="">-- Select role --</option>

                        <option value="medical">
                            Nurse / Medical Personnel
                        </option>

                        <option value="non-medical">
                            Non-Medical Personnel
                        </option>
                    </select>
                </div>

                <button type="submit">Log in</button>

                <?php if ($success !== "" && $message === ""): ?>
                    <p class="success"><?= htmlspecialchars($success) ?></p>
                <?php endif; ?>

                <p class="message">
                    <?= htmlspecialchars($message) ?>
                </p>

                <div class="links">
                    No account yet?
                    <a href="register.php">Register</a>
                </div>

            </form>

        </section>

    </main>

</body>
</html>