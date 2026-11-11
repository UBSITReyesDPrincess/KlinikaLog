
<?php
require_once __DIR__ . "/../includes/auth.php";
require_role(["admin"]);

require_once __DIR__ . "/../config/dbconn.php";
require_once __DIR__ . "/../classes/Employee.php";
require_once __DIR__ . "/../classes/ActivityLog.php";

$database = new Database();
$pdo = $database->connect();

$employee = new Employee($pdo);
$activity = new ActivityLog($pdo);

$total_users = $employee->countStaff();
$logins_today = $activity->countLoginsToday();
$recent = $activity->getRecent(4);

$active_page = "dashboard";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinika Log - Admin Dashboard</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php require __DIR__ . "/../includes/admin_nav.php"; ?>

    <h1>Welcome, Admin</h1>
    <p class="subtitle">
        This is your home page. Pick what you want to do,
        or use the menu on the left.
    </p>

    <div class="stats">
        <a class="stat" href="manage_users.php">
            <div class="num"><?php echo $total_users; ?></div>
            <div class="label">Users. Click to manage.</div>
        </a>

        <a class="stat" href="logins_today.php">
            <div class="num"><?php echo $logins_today; ?></div>
            <div class="label">Logins today. Click to view.</div>
        </a>
    </div>

    <div class="card">
        <h3>Recent activity</h3>

        <div class="table-wrap">
            <table class="data">
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                </tr>

                <?php if (count($recent) === 0): ?>
                    <tr>
                        <td class="empty" colspan="3">
                            No activity yet.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars(
                                date("Y-m-d H:i", strtotime($row["created_at"]))
                            ); ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row["username"]); ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row["action"]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <a class="more" href="activity_logs.php">
            See all activity &rarr;
        </a>
    </div>

</main>
</div>
</body>
</html>
