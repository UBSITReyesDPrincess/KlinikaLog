<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Admission.php";

    $pdo = (new Database())->connect();
    $admission = new Admission($pdo);

    $options = [
        "open"         => ["Open",         ["open"],                  "open"],
        "under_review" => ["Under Review", ["under_review"],          "under review"],
        "active"       => ["All active",   ["open", "under_review"],  "active"],
    ];
    $show = $_GET["show"] ?? "open";
    if(!isset($options[$show])){ $show = "open"; }

    $cases = $admission->getByStatus($options[$show][1]);
    $n = count($cases);

    $active_page = "review";
    $page_title  = "Review cases";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Review cases</h1>
        <p class="sub">Open a case to see the details, decide, and give medicine.</p>

        <section class="panel">
            <form method="get" class="search-row">
                <div>
                    <label for="show">Show</label>
                    <select id="show" name="show" onchange="this.form.submit()">
                        <?php foreach($options as $key => $o){ ?>
                            <option value="<?php echo h($key);?>"<?php echo $show === $key ? " selected" : "";?>><?php echo h($o[0]);?></option>
                        <?php } ?>
                    </select>
                </div>
                <noscript><button type="submit">Show</button></noscript>
                <p class="count"><?php echo $n . " " . $options[$show][2] . ($n === 1 ? " case" : " cases");?></p>
            </form>

            <div class="table-wrap" style="margin-top:16px">
            <table>
                <tr><th>Date &amp; time</th><th>Student</th><th>Medical Condition</th><th>Recorded by</th><th>Action</th></tr>
                <?php if($n === 0){ ?>
                    <tr><td colspan="5" class="empty">No cases to show.</td></tr>
                <?php } ?>
                <?php foreach($cases as $c){ ?>
                    <tr>
                        <td><?php echo h(fmt_dt($c["admitted_at"]));?></td>
                        <td><?php echo h($c["last_name"] . ", " . $c["first_name"]);?></td>
                        <td><?php echo h($c["sickness"]);?></td>
                        <td><?php echo h(recorded_label($c));?></td>
                        <td><a class="btn btn-small" href="review_case.php?id=<?php echo (int) $c["AdmissionID"];?>">Review</a></td>
                    </tr>
                <?php } ?>
            </table>
            </div>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>