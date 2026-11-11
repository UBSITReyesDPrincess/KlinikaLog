<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Medicine.php";
    require_once __DIR__ . "/../classes/Analytics.php";

    $pdo = (new Database())->connect();
    $an  = new Analytics($pdo);

    $from = $_GET["from"] ?? date("Y-m-01");
    $to   = $_GET["to"]   ?? date("Y-m-d");
    $dateError = "";
    if(!valid_date($from) || !valid_date($to) || $from > $to){
        $dateError = "Check the dates. The From date must be on or before the To date.";
        $from = date("Y-m-01");
        $to   = date("Y-m-d");
    }

    $alerts   = $an->alerts();
    $sum      = $an->summary($from, $to);
    $months   = $an->perMonth(5);
    $top      = $an->topSicknesses($from, $to, 5);
    $runway   = $an->runway();
    $maxMonth = max(1, max(array_column($months, "count")));
    $maxTop   = $top ? max(1, (int) $top[0]["n"]) : 1;
    $temp     = function($v){ return $v === null ? "-" : number_format((float) $v, 1) . " °C"; };

    $active_page = "analytics";
    $page_title  = "Analytics";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Analytics</h1>
        <p class="sub">Alerts, summary numbers, and reports to help run the clinic.</p>

        <section class="panel">
            <?php if($dateError !== ""){ ?><div class="flash err"><?php echo h($dateError);?></div><?php } ?>
            <form method="get" class="search-row">
                <div><label for="from">From</label><input type="date" id="from" name="from" value="<?php echo h($from);?>"></div>
                <div><label for="to">To</label><input type="date" id="to" name="to" value="<?php echo h($to);?>"></div>
                <button type="submit">Apply</button>
                <a class="btn btn-light" href="monthly_report.php">Create monthly report</a>
            </form>
        </section>

        <section class="panel">
            <h2>Alerts</h2>
            <?php if(count($alerts) === 0){ ?><p class="note">No alerts right now.</p><?php } ?>
            <?php foreach($alerts as $a){ ?>
                <div class="alert alert-<?php echo h($a["kind"]);?>"><strong><?php echo h($a["label"]);?>:</strong> <?php echo h($a["text"]);?></div>
            <?php } ?>
        </section>

        <div class="stats four">
            <div class="stat"><b><?php echo h($temp($sum["avg_t"]));?></b><span>Average temperature (AVG)</span></div>
            <div class="stat"><b><?php echo h($temp($sum["max_t"]));?></b><span>Highest temperature (MAX)</span></div>
            <div class="stat"><b><?php echo h($temp($sum["min_t"]));?></b><span>Lowest temperature (MIN)</span></div>
            <div class="stat"><b><?php echo (int) $sum["total"];?></b><span>Admissions in this period (COUNT)</span></div>
        </div>

        <div class="two-col">
            <section class="panel">
                <h2>Admissions per month</h2>
                <div class="bars">
                    <?php foreach($months as $m){ ?>
                        <div class="bar-col">
                            <span class="bar-val"><?php echo (int) $m["count"];?></span>
                            <div class="bar" style="height:<?php echo (int) round($m["count"] / $maxMonth * 140);?>px"></div>
                            <span class="bar-label"><?php echo h($m["label"]);?></span>
                        </div>
                    <?php } ?>
                </div>
            </section>

            <section class="panel">
                <h2>Top 5 sicknesses</h2>
                <?php if(count($top) === 0){ ?><p class="note">No admissions in this period.</p><?php } ?>
                <?php foreach($top as $t){ ?>
                    <div class="hbar">
                        <span class="hbar-name"><?php echo h($t["sickness"]);?></span>
                        <span class="hbar-track"><span style="width:<?php echo (int) round($t["n"] / $maxTop * 100);?>%"></span></span>
                        <span class="hbar-n"><?php echo (int) $t["n"];?></span>
                    </div>
                <?php } ?>
            </section>
        </div>

        <section class="panel">
            <h2>Medicines: how long will the stock last?</h2>
            <div class="table-wrap">
            <table>
                <tr><th>Medicine</th><th>Stock left</th><th>Used per day (AVG)</th><th>Days left</th><th>Status</th></tr>
                <?php if(count($runway) === 0){ ?><tr><td colspan="5" class="empty">No medicine yet.</td></tr><?php } ?>
                <?php foreach($runway as $r){ ?>
                    <tr>
                        <td><?php echo h($r["medicine_name"]);?></td>
                        <td><?php echo (int) $r["stock_quantity"];?></td>
                        <td><?php echo number_format((float) $r["per_day"], 1);?></td>
                        <td><?php echo $r["days_left"] === null ? "-" : $r["days_left"] . " days";?></td>
                        <td><?php echo $r["low"] ? '<span class="badge b-low">Low</span>' : '<span class="badge b-ok">OK</span>';?></td>
                    </tr>
                <?php } ?>
            </table>
            </div>
            <p class="hint">Used per day is the average over the last 30 days. Low means under <?php echo Medicine::LOW_STOCK;?> left or 7 days or less of stock.</p>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>