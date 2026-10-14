<?php
require_once "../includes/auth.php";
require_role(["admin"]);

require_once "../config/dbconn.php";
require_once "../classes/ActivityLog.php";

$database = new Database();
$conn = $database->connect();

$activity = new ActivityLog($conn);
$logs = $activity->getAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Activity logs</title>
</head>
<body>
    <h2>KLINIKA LOG</h2>
    <p>
        <a href="index.php">Dashboard</a> |
        <a href="manage_users.php">Manage users</a> |
        <a href="activity_logs.php">Activity logs</a> |
        <a href="../../logout.php">Log out</a>
    </p>

    <h1>Activity logs</h1>
    <p>Who did what, newest first.</p>
    <p><a href="index.php">&larr; Back to dashboard</a></p>

    <table border="1" cellpadding="6">
        <tr>
            <th>Time</th>
            <th>User</th>
            <th>Action</th>
        </tr>
        <?php foreach ($logs as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row["created_at"]) ?></td>
                <td><?= htmlspecialchars($row["username"]) ?></td>
                <td><?= htmlspecialchars($row["action"]) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>