<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/ActivityLog.php";

    $database = new Database();
    $pdo = $database->connect();

    $activity = new ActivityLog($pdo);
    $logs = $activity->getAll();

    $active_page = "logs";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinika Log - Activity Logs</title>
</head>
<body>
    <?php require "../includes/admin_nav.php";?>

    <h1>Activity logs</h1>
    <p>Who did what, newest first.</p>
    <p><a href="index.php">&larr; Back to dashboard</a></p>

    <table border="1px" cellpadding="8">
        <tr>
            <th>Time</th>
            <th>User</th>
            <th>Action</th>
        </tr>
        <?php
            if(count($logs) === 0){
        ?>
            <tr>
                <td colspan="3">No activity yet.</td>
            </tr>
        <?php
            }

            foreach($logs as $row){
        ?>
            <tr>
                <td><?php echo htmlspecialchars($row["created_at"]);?></td>
                <td><?php echo htmlspecialchars($row["username"]);?></td>
                <td><?php echo htmlspecialchars($row["action"]);?></td>
            </tr>
        <?php
            }
        ?>
    </table>
</body>
</html>
