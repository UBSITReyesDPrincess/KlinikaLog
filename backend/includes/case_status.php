<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Admission.php";

    $pdo = (new Database())->connect();
    $admission = new Admission($pdo);

    $counts = $admission->countByStatus();
    $active = $counts["open"] + $counts["under_review"];

    $filter = $_GET["status"] ?? "";
    if(!in_array($filter, Admission::STATUSES, true)){ $filter = ""; }
    $today = ($_GET["when"] ?? "") === "today";

    $cases = $admission->getAll($filter, $today);

    $active_page = "status";
    $page_title  = "Case status";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Case status</h1>
        <p class="sub">See how many cases are Open, Under Review, Referred, or Resolved.</p>

        <div class="stats">
            <div class="stat"><b><?php echo $active;?></b><span>Active</span></div>
            <div class="stat"><b><?php echo $counts["referred"];?></b><span>Referred</span></div>
            <div class="stat"><b><?php echo $counts["resolved"];?></b><span>Resolved</span></div>
        </div>

        <section class="panel">
            <form method="get" class="search-row">
                <?php if($today){ ?><input type="hidden" name="when" value="today"><?php } ?>
                <div>
                    <label for="status">Filter by case status</label>
                    <select id="status" name="status" onchange="this.form.submit()">
                        <option value="">All</option>
                        <?php foreach(Admission::STATUSES as $s){ ?>
                            <option value="<?php echo h($s);?>"<?php echo $filter === $s ? " selected" : "";?>><?php echo h(status_label($s));?></option>
                        <?php } ?>
                    </select>
                </div>
                <noscript><button type="submit">Filter</button></noscript>
                <?php if($today){ ?><p class="count">Today only. <a href="case_status.php">Show all days</a></p><?php } ?>
            </form>

            <div class="table-wrap" style="margin-top:16px">
            <table>
                <tr><th>Date &amp; time</th><th>Student</th><th>Sickness</th><th>Case status</th><th>Reviewed by</th></tr>
                <?php if(count($cases) === 0){ ?>
                    <tr><td colspan="5" class="empty">No cases to show.</td></tr>
                <?php } ?>
                <?php foreach($cases as $c){ ?>
                    <tr>
                        <td><?php echo h(fmt_dt($c["admitted_at"]));?></td>
                        <td><?php echo h($c["last_name"] . ", " . $c["first_name"]);?></td>
                        <td><?php echo h($c["sickness"]);?></td>
                        <td><?php echo status_badge($c["status"]);?></td>
                        <td><?php echo $c["reviewer"] ? h($c["reviewer"]) : "-";?></td>
                    </tr>
                <?php } ?>
            </table>
            </div>
            <p class="hint">This page is for checking only. To change a status, go to Review cases.</p>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>