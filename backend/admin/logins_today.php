<?php
    require_once "../includes/auth.php";
    require_role(["admin"]);

    require_once "../config/dbconn.php";
    require_once "../classes/ActivityLog.php";

    $config = require "../config/config.php";
    $admin_user = $config["admin_user"] ?? "";
    $admin_name = $config["admin_name"] ?? "Administrator";

    $database = new Database();
    $pdo = $database->connect();

    $activity = new ActivityLog($pdo);

    $logins = $activity->getLoginsToday();
    $today  = $activity->getToday();

    // The admin has no employee row, and a deleted employee's rows have no match either.
    foreach($logins as $key => $row){
        if($row["role"] === null){
            if($row["username"] === $admin_user){
                $logins[$key]["role"] = "admin";
                $logins[$key]["full_name"] = $admin_name;
            }else{
                $logins[$key]["role"] = "";
                $logins[$key]["full_name"] = "(deleted user)";
            }
        }
    }

    $total_logins = count($logins);
    $total_users  = count(array_unique(array_column($logins, "username")));

    $active_page = "logins";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinika Log - Logins Today</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php require "../includes/admin_nav.php";?>

        <h1>Logins today</h1>
        <p class="subtitle">Everyone who logged in today, <?php echo htmlspecialchars($today);?>. Newest first.</p>
        <a class="back" href="index.php">&larr; Back to dashboard</a>

        <div class="card">
            <h3><?php echo $total_logins;?> logins by <?php echo $total_users;?> users</h3>

            <div class="table-wrap">
                <table class="data">
                    <tr>
                        <th>Time</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Role</th>
                    </tr>
                    <?php
                        if($total_logins === 0){
                    ?>
                        <tr>
                            <td class="empty" colspan="4">No logins yet today.</td>
                        </tr>
                    <?php
                        }

                        foreach($logins as $row){
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars(date("H:i", strtotime($row["created_at"])));?></td>
                            <td><?php echo htmlspecialchars($row["full_name"]);?></td>
                            <td><?php echo htmlspecialchars($row["username"]);?></td>
                            <td><?php echo htmlspecialchars(role_label($row["role"]));?></td>
                        </tr>
                    <?php
                        }
                    ?>
                </table>
            </div>

            <p class="note">One person can log in more than once, so the number of logins can be higher than the number of users.</p>
        </div>

    </main>
    </div>
</body>
</html>