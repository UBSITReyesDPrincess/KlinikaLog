<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/Employee.php";
    require_once "../classes/ActivityLog.php";

    if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reset"])){
        $id = filter_var($_POST["employee_id"] ?? "", FILTER_VALIDATE_INT);

        if($id === false){
            $_SESSION["MESSAGE"] = "Invalid employee.";
        }else{
            $database = new Database();
            $pdo = $database->connect();

            $employee = new Employee($pdo);
            $activity = new ActivityLog($pdo);

            $target = $employee->getById($id);

            if(!$target || $target["role"] === "admin"){
                $_SESSION["MESSAGE"] = "Employee not found.";
            }else{
                $temporary = bin2hex(random_bytes(4));

                try{
                    $result = $employee->resetPassword($id, $temporary);

                    if($result){
                        $activity->log($_SESSION["USERNAME"], "Reset password for " . $target["username"]);
                        $_SESSION["MESSAGE"] = "Password for " . $target["username"] . " was reset. Temporary password: " . $temporary;
                    }else{
                        $_SESSION["MESSAGE"] = "Unable to reset the password.";
                    }
                }catch(PDOException $e){
                    $_SESSION["MESSAGE"] = "Unable to reset the password.";
                }
            }
        }
    }

    header("Location: manage_users.php");
    exit();
