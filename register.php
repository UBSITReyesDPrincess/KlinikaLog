```php
<?php
require_once "backend/config/dbconn.php";
require_once "backend/classes/Employee.php";

$message = "";
$messageType = "";

$firstName = "";
$lastName = "";
$username = "";
$role = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $role = $_POST["role"] ?? "";

    if (
        $firstName === "" ||
        $lastName === "" ||
        $username === "" ||
        $password === "" ||
        $confirmPassword === "" ||
        $role === ""
    ) {
        $message = "All fields are required.";

    } elseif (!in_array($role, ["medical", "non-medical"], true)) {
        $message = "Invalid role selected.";

    } elseif ($password !== $confirmPassword) {
        $message = "Passwords do not match.";

    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";

    } else {
        $database = new Database();
        $conn = $database->connect();

        $employee = new Employee($conn);

        if ($employee->getByUsername($username)) {

            $message = "Username already exists.";

        } else {

            $registered = $employee->create(
                $firstName,
                $lastName,
                $username,
                $password,
                $role
            );

            if ($registered) {

                header("Location: login.php?registered=1");
                exit;

            } else {

                $message = "Registration failed. Please try again.";
            }
        }
    }

    if ($message !== "") {
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>KLINIKA LOG - Registration</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 10px 22px;
            background: #eeeeee;

            font-family: Arial, Helvetica, sans-serif;
            color: #111111;
        }

        .page {
            min-height: calc(100vh - 20px);

            background: #c9e3eb;
            border: 1px solid #cccccc;

            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;

            padding: 40px 20px;
        }

        .heading {
            text-align: center;
            margin-bottom: 24px;
        }

        .heading h1 {
            font-size: 22px;
            margin: 0 0 12px;
        }

        .heading p {
            font-size: 12px;
            margin: 0;
        }

        .register-card {
            width: 420px;
            max-width: 100%;

            padding: 35px 30px;

            background: #ffffff;
            border: 1px solid #999999;
            border-radius: 35px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;

            font-size: 12px;
            font-weight: bold;

            margin: 0 0 5px 8px;
        }

        input,
        select {
            width: 100%;
            height: 40px;

            border: 1px solid #888888;
            background: #ffffff;

            padding: 8px 10px;
            font-size: 14px;
        }

        button {
            width: 100%;
            height: 40px;

            margin-top: 8px;

            background: #1d6b5d;
            border: 1px solid #15584d;
            border-radius: 5px;

            color: white;
            font-size: 14px;
            font-weight: bold;

            cursor: pointer;
        }

        button:hover {
            background: #17594e;
        }

        .message {
            margin-top: 18px;
            font-size: 12px;
            text-align: center;
        }

        .error {
            color: #c00000;
        }

        .links {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
        }

        .links a {
            color: #1d6b5d;
            text-decoration: none;
            font-weight: bold;
        }

        @media (max-width: 480px) {
            body {
                padding: 8px;
            }

            .page {
                padding: 30px 12px;
            }

            .register-card {
                padding: 25px 20px;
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

    <section class="register-card">

        <form method="POST">

            <div class="form-group">
                <label for="first_name">First Name</label>

                <input
                    type="text"
                    id="first_name"
                    name="first_name"
                    value="<?= htmlspecialchars($firstName) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>

                <input
                    type="text"
                    id="last_name"
                    name="last_name"
                    value="<?= htmlspecialchars($lastName) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($username) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">
                    Confirm Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    required
                >
            </div>

            <div class="form-group">
                <label for="role">Role</label>

                <select id="role" name="role" required>

                    <option value="">-- Select role --</option>

                    <option value="medical"
                        <?= $role === "medical" ? "selected" : "" ?>>
                        Nurse / Medical Personnel
                    </option>

                    <option value="non-medical"
                        <?= $role === "non-medical" ? "selected" : "" ?>>
                        Non-Medical Personnel
                    </option>

                </select>
            </div>

            <button type="submit">
                Register
            </button>

            <?php if ($message !== ""): ?>
                <p class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php endif; ?>

            <div class="links">
                Already have an account?
                <a href="login.php">Log in</a>
            </div>

        </form>

    </section>

</main>

</body>
</html>
```