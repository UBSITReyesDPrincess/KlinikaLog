<?php
require_once "../includes/auth.php";
require_role(["admin"]);

require_once "../config/dbconn.php";
require_once "../classes/ActivityLog.php";

$database = new Database();
$conn = $database->connect();

$activity = new ActivityLog($conn);
$logins = $activity->getLoginsToday();

$totalLogins = count($logins);
$totalUsers = count(array_unique(array_column($logins, "username")));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Logins today</title>
</head>
<body>
    <h2>KLINIKA LOG</h2>
    <p>
        <a href="index.php">Dashboard</a> |
        <a href="manage_users.php">Manage users</a> |
        <a href="activity_logs.php">Activity logs</a> |
        <a href="../../logout.php">Log out</a>
    </p>

    <h1>Logins today</h1>
    <p>Everyone who logged in today, <?= htmlspecialchars(date("Y-m-d")) ?>. Newest first.</p>
    <p><a href="index.php">&larr; Back to dashboard</a></p>

    <h3><?= $totalLogins ?> logins by <?= $totalUsers ?> users</h3>

    <table border="1" cellpadding="6">
        <tr>
            <th>Time</th>
            <th>Name</th>
            <th>Username</th>
            <th>Role</th>
        </tr>
        <?php foreach ($logins as $row): ?>
            <tr>
                <td><?= htmlspecialchars(date("H:i", strtotime($row["created_at"]))) ?></td>
                <td><?= htmlspecialchars($row["full_name"]) ?></td>
                <td><?= htmlspecialchars($row["username"]) ?></td>
                <td><?= htmlspecialchars(role_label($row["role"])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p>One person can log in more than once, so the number of logins can be higher than the number of users.</p>
</body>
</html>