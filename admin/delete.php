<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/Employee.php";
    require_once "../classes/ActivityLog.php";

    if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete"])){
        $id = filter_var($_POST["employee_id"] ?? "", FILTER_VALIDATE_INT);

        if($id === false){
            $_SESSION["MESSAGE"] = "Invalid employee.";
        }else{
            $database = new Database();
            $pdo = $database->connect();

            $employee = new Employee($pdo);
            $activity = new ActivityLog($pdo);

            $target = $employee->getById($id);

            if(!$target){
                $_SESSION["MESSAGE"] = "Employee not found.";
            }elseif($target["role"] === "admin"){
                $activity->log($_SESSION["USERNAME"], "Refused delete of admin account " . $target["username"]);
                $_SESSION["MESSAGE"] = "Admin accounts cannot be deleted.";
            }elseif($employee->hasAdmissions($id)){
                // admission.EmployeeID and admission.reviewed_by both point to employee
                $activity->log($_SESSION["USERNAME"], "Refused delete of " . $target["username"] . " (has admissions)");
                $_SESSION["MESSAGE"] = "Cannot delete: this employee has recorded or reviewed admissions.";
            }else{
                try{
                    if($employee->delete($id)){
                        $activity->log($_SESSION["USERNAME"], "Deleted employee " . $target["username"]);
                        $_SESSION["MESSAGE"] = "Employee deleted.";
                    }else{
                        $_SESSION["MESSAGE"] = "Nothing was deleted.";
                    }
                }catch(PDOException $e){
                    $_SESSION["MESSAGE"] = "Unable to delete the employee.";
                }
            }
        }
    }

    header("Location: manage_users.php");
    exit();
