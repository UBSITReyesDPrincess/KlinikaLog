<?php
require_once "../includes/auth.php";
require_role(["admin"]);

require_once "../config/dbconn.php";
require_once "../classes/Employee.php";
require_once "../classes/ActivityLog.php";
require_once "../classes/Admission.php";
require_once "../classes/Medicine.php";

$database = new Database();
$conn = $database->connect();

$employee = new Employee($conn);
$activity = new ActivityLog($conn);

$totalUsers = $employee->countAll();
$loginsToday = $activity->countLoginsToday();
$recent = $activity->getRecent(4);

$openCases = 0;
if (class_exists("Admission") && method_exists("Admission", "countOpen")) {
    $admission = new Admission($conn);
    $openCases = $admission->countOpen();
}

$lowStock = 0;
if (class_exists("Medicine") && method_exists("Medicine", "countLowStock")) {
    $medicine = new Medicine($conn);
    $lowStock = $medicine->countLowStock();
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Klinika Log - Admin</title>
</head>
<body>
    <h2>KLINIKA LOG</h2>
    <p>
        <a href="index.php">Dashboard</a> |
        <a href="manage_users.php">Manage users</a> |
        <a href="activity_logs.php">Activity logs</a>
    </p>
    <p>
        <?= htmlspecialchars($_SESSION["USERNAME"]) ?>
        (<?= htmlspecialchars(role_label($_SESSION["ROLE"])) ?>)
        | <a href="../../logout.php">Log out</a>
    </p>

    <h1>Welcome, Admin</h1>

    <p>
        <a href="manage_users.php"><strong><?= (int) $totalUsers ?></strong> Users</a> |
        <a href="logins_today.php"><strong><?= (int) $loginsToday ?></strong> Logins today</a> |
        <span><strong><?= (int) $openCases ?></strong> Open cases</span> |
        <a href="../medical/medicine_stock.php"><strong><?= (int) $lowStock ?></strong> Medicines low on stock</a>
    </p>

    <table border="1" cellpadding="6">
        <tr>
            <th>Time</th>
            <th>User</th>
            <th>Action</th>
        </tr>
        <?php foreach ($recent as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row["created_at"]) ?></td>
                <td><?= htmlspecialchars($row["username"]) ?></td>
                <td><?= htmlspecialchars($row["action"]) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p><a href="activity_logs.php">See all activity &rarr;</a></p>
</body>
</html>