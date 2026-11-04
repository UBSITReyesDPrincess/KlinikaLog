<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/Employee.php";
    require_once "../classes/ActivityLog.php";

    $database = new Database();
    $pdo = $database->connect();

    $employee = new Employee($pdo);
    $activity = new ActivityLog($pdo);

    $total_users  = $employee->countStaff();
    $logins_today = $activity->countLoginsToday();
    $recent       = $activity->getRecent(4);

    $active_page = "dashboard";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinika Log - Admin Dashboard</title>
</head>
<body>
    <?php require "../includes/admin_nav.php";?>

    <h1>Welcome, Admin</h1>
    <p>This is your home page. Pick what you want to do, or use the menu above.</p>

    <table border="1px" cellpadding="8">
        <tr>
            <td>
                <h2><?php echo $total_users;?></h2>
                <a href="manage_users.php">Users. Click to manage.</a>
            </td>
            <td>
                <h2><?php echo $logins_today;?></h2>
                <a href="logins_today.php">Logins today. Click to view.</a>
            </td>
        </tr>
    </table>

    <h3>Recent activity</h3>

    <table border="1px" cellpadding="8">
        <tr>
            <th>Time</th>
            <th>User</th>
            <th>Action</th>
        </tr>
        <?php
            if(count($recent) === 0){
        ?>
            <tr>
                <td colspan="3">No activity yet.</td>
            </tr>
        <?php
            }

            foreach($recent as $row){
        ?>
            <tr>
                <td><?php echo htmlspecialchars(date("Y-m-d H:i", strtotime($row["created_at"])));?></td>
                <td><?php echo htmlspecialchars($row["username"]);?></td>
                <td><?php echo htmlspecialchars($row["action"]);?></td>
            </tr>
        <?php
            }
        ?>
    </table>

    <p><a href="activity_logs.php">See all activity &rarr;</a></p>
</body>
</html>
