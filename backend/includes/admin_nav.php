<?php
    // Shared header + menu for every admin page, so the menu lives in one place.
    // Set $active_page ("dashboard", "users", "logins", "logs") before including this file.
    $active_page = $active_page ?? "";

    $menu = [
        "dashboard" => ["index.php", "Dashboard"],
        "users"     => ["manage_users.php", "Manage users"],
        "logins"    => ["logins_today.php", "Logins today"],
        "logs"      => ["activity_logs.php", "Activity logs"],
    ];

    $links = [];

    foreach($menu as $key => $item){
        if($key === $active_page){
            $links[] = "<strong>" . htmlspecialchars($item[1]) . "</strong>";
        }else{
            $links[] = "<a href=\"" . htmlspecialchars($item[0]) . "\">" . htmlspecialchars($item[1]) . "</a>";
        }
    }
?>
    <h2>KLINIKA LOG</h2>

    <p><?php echo implode(" | ", $links);?></p>

    <p>
        <?php echo htmlspecialchars($_SESSION["USERNAME"] ?? "");?>
        (<?php echo htmlspecialchars(role_label($_SESSION["ROLE"] ?? ""));?>)
        | <a href="../../logout.php">Log out</a>
    </p>

    <hr>
