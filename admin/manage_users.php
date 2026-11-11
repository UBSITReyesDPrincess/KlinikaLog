<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/Employee.php";

    $database = new Database();
    $pdo = $database->connect();

    $employee = new Employee($pdo);

    // One-time message left by add_employee / update_employee / reset_password / delete.
    $message = $_SESSION["MESSAGE"] ?? "";
    unset($_SESSION["MESSAGE"]);

    $to_delete = null;
    $to_edit = null;

    // ?confirm_delete=ID shows the "Delete this user?" box.
    if(isset($_GET["confirm_delete"])){
        $confirm_id = filter_var($_GET["confirm_delete"], FILTER_VALIDATE_INT);

        if($confirm_id === false){
            $message = "Invalid employee.";
        }else{
            $found = $employee->getById($confirm_id);

            if(!$found || $found["role"] === "admin"){
                $message = "Employee not found.";
            }else{
                $to_delete = $found;
            }
        }
    }

    // ?edit=ID shows the edit form.
    if(isset($_GET["edit"])){
        $edit_id = filter_var($_GET["edit"], FILTER_VALIDATE_INT);

        if($edit_id === false){
            $message = "Invalid employee.";
        }else{
            $found = $employee->getById($edit_id);

            if(!$found || $found["role"] === "admin"){
                $message = "Employee not found.";
            }else{
                $to_edit = $found;
            }
        }
    }

    $staff = $employee->getAllStaff();

    $active_page = "users";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinika Log - Manage Users</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php require "../includes/admin_nav.php";?>

        <h1>Manage users</h1>
        <p class="subtitle">Add employees, reset forgotten passwords, and delete accounts that are no longer needed.</p>
        <a class="back" href="index.php">&larr; Back to dashboard</a>

        <?php
            if($message !== ""){
        ?>
            <p class="message"><?php echo htmlspecialchars($message);?></p>
        <?php
            }

            if($to_edit){
        ?>
            <div class="card">
                <h3>Edit user: <?php echo htmlspecialchars($to_edit["username"]);?></h3>

                <form method="POST" action="update_employee.php">
                    <input type="hidden" name="employee_id" value="<?php echo (int) $to_edit["EmployeeID"];?>">

                    <div class="form-grid">
                        <div>
                            <label for="edit_first_name">First name</label>
                            <input type="text" id="edit_first_name" name="first_name" maxlength="50" value="<?php echo htmlspecialchars($to_edit["first_name"]);?>" required>
                        </div>

                        <div>
                            <label for="edit_last_name">Last name</label>
                            <input type="text" id="edit_last_name" name="last_name" maxlength="50" value="<?php echo htmlspecialchars($to_edit["last_name"]);?>" required>
                        </div>

                        <div>
                            <label for="edit_role">Role</label>
                            <select id="edit_role" name="role" required>
                                <?php
                                    foreach(Employee::STAFF_ROLES as $role){
                                ?>
                                    <option value="<?php echo htmlspecialchars($role);?>" <?php if($to_edit["role"] === $role){ echo "selected"; } ?>><?php echo htmlspecialchars(role_label($role));?></option>
                                <?php
                                    }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-buttons">
                        <button class="btn btn-primary" name="update">Save changes</button>
                        <a class="btn" href="manage_users.php">Cancel</a>
                    </div>
                </form>
            </div>
        <?php
            }
        ?>

        <div class="card">
            <div class="table-wrap">
                <table class="data">
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                    <?php
                        if(count($staff) === 0){
                    ?>
                        <tr>
                            <td class="empty" colspan="4">No users yet.</td>
                        </tr>
                    <?php
                        }

                        foreach($staff as $row){
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["last_name"] . ", " . $row["first_name"]);?></td>
                            <td><?php echo htmlspecialchars($row["username"]);?></td>
                            <td><?php echo htmlspecialchars(role_label($row["role"]));?></td>
                            <td class="actions">
                                <a class="btn" href="manage_users.php?edit=<?php echo (int) $row["EmployeeID"];?>">Edit</a>

                                <form method="POST" action="reset_password.php">
                                    <input type="hidden" name="employee_id" value="<?php echo (int) $row["EmployeeID"];?>">
                                    <button class="btn" name="reset">Reset password</button>
                                </form>

                                <a class="btn btn-danger" href="manage_users.php?confirm_delete=<?php echo (int) $row["EmployeeID"];?>">Delete</a>
                            </td>
                        </tr>
                    <?php
                        }
                    ?>
                </table>
            </div>
        </div>

        <div class="card">
            <h3>Add user</h3>

            <form method="POST" action="add_employee.php">
                <div class="form-grid">
                    <div>
                        <label for="first_name">First name</label>
                        <input type="text" id="first_name" name="first_name" maxlength="50" required>
                    </div>

                    <div>
                        <label for="last_name">Last name</label>
                        <input type="text" id="last_name" name="last_name" maxlength="50" required>
                    </div>

                    <div>
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" maxlength="30" required>
                    </div>

                    <div>
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <?php
                                foreach(Employee::STAFF_ROLES as $role){
                            ?>
                                <option value="<?php echo htmlspecialchars($role);?>"><?php echo htmlspecialchars(role_label($role));?></option>
                            <?php
                                }
                            ?>
                        </select>
                    </div>
                </div>

                <button class="btn btn-primary" name="add">Add user</button>
            </form>
        </div>

    </main>
    </div>

    <?php
        if($to_delete){
    ?>
        <div class="modal-backdrop">
            <div class="modal">
                <h3>Delete this user?</h3>

                <p>
                    <?php echo htmlspecialchars($to_delete["last_name"] . ", " . $to_delete["first_name"]);?>
                    (<?php echo htmlspecialchars($to_delete["username"]);?>)
                    will be removed from the system and can no longer log in. This cannot be undone.
                </p>

                <form method="POST" action="delete.php">
                    <input type="hidden" name="employee_id" value="<?php echo (int) $to_delete["EmployeeID"];?>">

                    <div class="modal-buttons">
                        <a class="btn" href="manage_users.php">Cancel</a>
                        <button class="btn btn-danger-solid" name="delete">Yes, delete</button>
                    </div>
                </form>
            </div>
        </div>
    <?php
        }
    ?>
</body>
</html>