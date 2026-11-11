<?php
    // Expects $page_title and $active_page to be set by the page.
    require_once __DIR__ . "/helpers.php";
    $nav = [
        "dashboard" => ["index.php",           "Dashboard"],
        "admission" => ["add_admission.php",   "New admission"],
        "review"    => ["review_cases.php",    "Review cases"],
        "status"    => ["case_status.php",     "Case status"],
        "history"   => ["student_history.php", "Student history"],
        "medicines" => ["list_medicine.php",   "Medicines"],
        "analytics" => ["analytics.php",       "Analytics"],
    ];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($page_title ?? "Clinic");?> - KLINIKA LOG</title>
    <link rel="stylesheet" href="assets/medical.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">KLINIKA LOG</div>
        <nav>
            <?php foreach($nav as $key => $item){ ?>
                <a href="<?php echo h($item[0]);?>"<?php echo ($active_page ?? "") === $key ? ' class="active"' : "";?>><?php echo h($item[1]);?></a>
            <?php } ?>
        </nav>
        <div class="user">
            <?php echo h($_SESSION["USERNAME"] ?? "");?> (<?php echo h(role_label($_SESSION["ROLE"] ?? ""));?>)<br>
            <a href="../../logout.php">Log out</a>
        </div>
    </aside>
    <main class="content">
        <?php echo flash_render();?>