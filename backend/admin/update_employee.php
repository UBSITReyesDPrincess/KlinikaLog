<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/Employee.php";
    require_once "../classes/ActivityLog.php";

    if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update"])){
        $id         = filter_var($_POST["employee_id"] ?? "", FILTER_VALIDATE_INT);
        $first_name = trim($_POST["first_name"] ?? "");
        $last_name  = trim($_POST["last_name"] ?? "");
        $role       = $_POST["role"] ?? "";

        if($id === false){
            $_SESSION["MESSAGE"] = "Invalid employee.";
        }elseif($first_name === "" || $last_name === "" || $role === ""){
            $_SESSION["MESSAGE"] = "All fields are required.";
        }elseif(!in_array($role, Employee::STAFF_ROLES, true)){
            $_SESSION["MESSAGE"] = "Invalid role.";
        }elseif(mb_strlen($first_name) > 50 || mb_strlen($last_name) > 50){
            $_SESSION["MESSAGE"] = "Names can be up to 50 characters.";
        }else{
            $database = new Database();
            $pdo = $database->connect();

            $employee = new Employee($pdo);
            $activity = new ActivityLog($pdo);

            $target = $employee->getById($id);

            if(!$target || $target["role"] === "admin"){
                $_SESSION["MESSAGE"] = "Employee not found.";
            }else{
                try{
                    $result = $employee->update($last_name, $first_name, $role, $id);

                    if($result){
                        $activity->log($_SESSION["USERNAME"], "Updated employee " . $target["username"]);
                        $_SESSION["MESSAGE"] = "Employee updated.";
                    }else{
                        $_SESSION["MESSAGE"] = "Unable to update the employee.";
                    }
                }catch(PDOException $e){
                    $_SESSION["MESSAGE"] = "Unable to update the employee.";
                }
            }
        }
    }

    header("Location: manage_users.php");
    exit();
