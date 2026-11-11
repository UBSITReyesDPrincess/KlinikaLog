<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Medicine.php";
    require_once __DIR__ . "/../classes/Analytics.php";

    $pdo = (new Database())->connect();
    $an  = new Analytics($pdo);

    // Last 12 months for the drop-down.
    $choices = [];
    $d = new DateTime("first day of this month");
    for($i = 0; $i < 12; $i++){
        $choices[$d->format("Y-m")] = $d->format("F Y");
        $d->modify("-1 month");
    }
    $month = $_GET["month"] ?? array_key_first($choices);
    if(!isset($choices[$month])){ $month = array_key_first($choices); }

    $first = $month . "-01";
    $last  = date("Y-m-t", strtotime($first));

    $sum      = $an->summary($first, $last);
    $top      = $an->topSicknesses($first, $last, 5);
    $used     = $an->medicinesUsed($first, $last);
    $fever    = $an->feverCases($first, $last);
    $outbreak = $an->outbreaksIn($first, $last);
    $low      = (new Medicine($pdo))->getLow();
    $t        = function($v){ return $v === null ? "-" : number_format((float) $v, 1); };

    $active_page = "analytics";
    $page_title  = "Monthly clinic report";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <div class="no-print">
            <h1>Monthly clinic report</h1>
            <p class="sub">Choose a month, then print the report or save it as a PDF.</p>
            <p class="sub"><a href="analytics.php">&larr; Back to Analytics</a></p>

            <form method="get" class="search-row">
                <div>
                    <label for="month">Month</label>
                    <select id="month" name="month" onchange="this.form.submit()">
                        <?php foreach($choices as $val => $label){ ?>
                            <option value="<?php echo h($val);?>"<?php echo $val === $month ? " selected" : "";?>><?php echo h($label);?></option>
                        <?php } ?>
                    </select>
                </div>
                <button type="button" onclick="window.print()">Print</button>
                <button type="button" class="btn-light" onclick="window.print()">Save as PDF</button>
            </form>
            <p class="hint">For Save as PDF, pick "Save as PDF" as the printer in the print window.</p>
        </div>

        <section class="panel report">
            <h2>KLINIKA LOG - Monthly Clinic Report, <?php echo h($choices[$month]);?></h2>
            <p>
                <strong>Total admissions:</strong> <?php echo (int) $sum["total"];?> &nbsp;&nbsp;
                <strong>Average temperature:</strong> <?php echo $t($sum["avg_t"]);?> &deg;C
                (highest <?php echo $t($sum["max_t"]);?>, lowest <?php echo $t($sum["min_t"]);?>)
            </p>

            <div class="two-col">
                <div>
                    <h3>Top sicknesses</h3>
                    <table>
                        <tr><th>Sickness</th><th>Cases</th></tr>
                        <?php if(count($top) === 0){ ?><tr><td colspan="2" class="empty">None</td></tr><?php } ?>
                        <?php foreach($top as $r){ ?><tr><td><?php echo h($r["sickness"]);?></td><td><?php echo (int) $r["n"];?></td></tr><?php } ?>
                    </table>
                </div>
                <div>
                    <h3>Medicines used</h3>
                    <table>
                        <tr><th>Medicine</th><th>Quantity</th></tr>
                        <?php if(count($used) === 0){ ?><tr><td colspan="2" class="empty">None</td></tr><?php } ?>
                        <?php foreach($used as $r){ ?><tr><td><?php echo h($r["medicine_name"]);?></td><td><?php echo (int) $r["qty"];?></td></tr><?php } ?>
                    </table>
                </div>
            </div>

            <h3>Alerts this month</h3>
            <ul>
                <?php foreach($low as $m){ ?>
                    <li><?php echo h($m["medicine_name"]);?> is low on stock (<?php echo (int) $m["stock_quantity"];?> left).</li>
                <?php } ?>
                <?php if((int) $fever["n"] > 0){ ?>
                    <li><?php echo (int) $fever["n"];?> fever <?php echo (int) $fever["n"] === 1 ? "case was" : "cases were";?> recorded (highest <?php echo $t($fever["max_t"]);?> &deg;C).</li>
                <?php } ?>
                <?php foreach($outbreak as $o){ ?>
                    <li><?php echo h($o["name"]);?> was recorded <?php echo (int) $o["count"];?> times in one week.</li>
                <?php } ?>
                <?php if(count($low) === 0 && (int) $fever["n"] === 0 && count($outbreak) === 0){ ?>
                    <li>No alerts.</li>
                <?php } ?>
            </ul>
            <p class="hint">Low stock shows the stock as it is today.</p>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>