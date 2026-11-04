<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/Employee.php";
    require_once "../classes/ActivityLog.php";

    if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add"])){
        $first_name = trim($_POST["first_name"] ?? "");
        $last_name  = trim($_POST["last_name"] ?? "");
        $username   = trim($_POST["username"] ?? "");
        $role       = $_POST["role"] ?? "";

        $config = require "../config/config.php";
        $admin_user = $config["admin_user"] ?? "";

        if($first_name === "" || $last_name === "" || $username === "" || $role === ""){
            $_SESSION["MESSAGE"] = "All fields are required.";
        }elseif(!in_array($role, Employee::STAFF_ROLES, true)){
            $_SESSION["MESSAGE"] = "Invalid role.";
        }elseif(mb_strlen($first_name) > 50 || mb_strlen($last_name) > 50 || mb_strlen($username) > 30){
            $_SESSION["MESSAGE"] = "Names can be up to 50 characters and the username up to 30.";
        }elseif(!preg_match('/^[A-Za-z0-9_.]+$/D', $username)){
            $_SESSION["MESSAGE"] = "Username can only use letters, numbers, dots and underscores.";
        }else{
            $database = new Database();
            $pdo = $database->connect();

            $employee = new Employee($pdo);
            $activity = new ActivityLog($pdo);

            // The hardcoded admin has no employee row, so block its username here too.
            if(strcasecmp($username, $admin_user) === 0 || $employee->usernameExists($username)){
                $_SESSION["MESSAGE"] = "That username is taken.";
            }else{
                $temporary = bin2hex(random_bytes(4));

                try{
                    $result = $employee->create($last_name, $first_name, $username, $temporary, $role);

                    if($result){
                        $activity->log($_SESSION["USERNAME"], "Added employee " . $username);
                        $_SESSION["MESSAGE"] = "User added. Temporary password for " . $username . ": " . $temporary;
                    }else{
                        $_SESSION["MESSAGE"] = "Unable to add the user.";
                    }
                }catch(PDOException $e){
                    // 23000 = duplicate key (only if employee.username has a UNIQUE index)
                    if($e->getCode() === "23000"){
                        $_SESSION["MESSAGE"] = "That username is taken.";
                    }else{
                        $_SESSION["MESSAGE"] = "Unable to add the user.";
                    }
                }
            }
        }
    }

    header("Location: manage_users.php");
    exit();
