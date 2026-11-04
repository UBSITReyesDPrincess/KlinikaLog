<?php
    // Shared sidebar for every admin page. It opens <div class="layout"> and <main class="content">,
    // so each page must close them with </main></div> at the end of its content.
    // Set $active_page ("dashboard", "users", "logins", "logs") before including this file.
    $active_page = $active_page ?? "";

    $menu = [
        "dashboard" => ["index.php", "Dashboard"],
        "users"     => ["manage_users.php", "Manage users"],
        "logins"    => ["logins_today.php", "Logins today"],
        "logs"      => ["activity_logs.php", "Activity logs"],
    ];
?>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">KLINIKA LOG</div>

        <nav class="menu">
            <?php
                foreach($menu as $key => $item){
            ?>
                <a href="<?php echo htmlspecialchars($item[0]);?>" <?php if($key === $active_page){ echo 'class="active"'; } ?>><?php echo htmlspecialchars($item[1]);?></a>
            <?php
                }
            ?>
        </nav>

        <div class="sidebar-footer">
            <div>
                <?php echo htmlspecialchars($_SESSION["USERNAME"] ?? "");?>
                (<?php echo htmlspecialchars(role_label($_SESSION["ROLE"] ?? ""));?>)
            </div>
            <a href="../../logout.php">Log out</a>
        </div>
    </aside>

    <main class="content">