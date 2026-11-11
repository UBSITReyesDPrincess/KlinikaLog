<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Admission.php";
    require_once __DIR__ . "/../classes/Medicine.php";
    require_once __DIR__ . "/../classes/Prescription.php";
    require_once __DIR__ . "/../classes/ActivityLog.php";

    $pdo = (new Database())->connect();
    $admission = new Admission($pdo);

    $id   = (int) ($_GET["id"] ?? $_POST["id"] ?? 0);
    $case = $id > 0 ? $admission->getById($id) : false;
    if(!$case){
        flash("That case was not found.", "err");
        redirect("review_cases.php");
    }

    if($_SERVER["REQUEST_METHOD"] === "POST"){
        csrf_verify();
        $back     = "review_case.php?id=" . $id;
        $status   = $_POST["status"] ?? "";
        $medicine = (int) ($_POST["medicine"] ?? 0);
        $quantity = filter_var($_POST["quantity"] ?? "", FILTER_VALIDATE_INT);
        $dosage   = trim($_POST["dosage"] ?? "");
        $error    = "";

        if(!in_array($status, Admission::STATUSES, true)){
            $error = "Please pick a valid case status.";
        }elseif($medicine > 0){
            if($quantity === false || $quantity < 1 || $quantity > Medicine::MAX_STOCK){
                $error = "Quantity must be a whole number of at least 1.";
            }elseif($dosage === "" || text_length($dosage) > 255){
                $error = "Please enter the dosage instruction (up to 255 characters).";
            }
        }

        if($error === ""){
            try{
                $activity = new ActivityLog($pdo);
                $given = "";
                if($medicine > 0){
                    $name = (new Prescription($pdo))->create($id, $medicine, $quantity, $dosage);
                    $activity->log($_SESSION["USERNAME"], "Prescribed " . $name . " x" . $quantity . " for admission #" . $id);
                    $given = " Gave " . $quantity . " x " . $name . ".";
                }
                $admission->saveDecision($id, $status, (int) $_SESSION["EMPLOYEE_ID"]);
                $activity->log($_SESSION["USERNAME"], "Saved clinical decision for admission #" . $id);
                flash("Decision saved." . $given);
                redirect($back);
            }catch(RuntimeException $e){
                $error = $e->getMessage();
            }
        }
        flash($error, "err");
        redirect($back);
    }

    $medicines     = (new Medicine($pdo))->getInStock();
    $earlier       = $admission->getOtherVisits((int) $case["PatientID"], $id);
    $prescriptions = (new Prescription($pdo))->getByAdmission($id);

    $active_page = "review";
    $page_title  = "Case #" . $id;
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Case: <?php echo h($case["last_name"] . ", " . $case["first_name"]);?> - <?php echo h($case["sickness"]);?></h1>
        <p class="sub">
            Grade <?php echo h($case["grade_level"]);?> - <?php echo h($case["section"]);?> |
            Temp <?php echo $case["temperature"] !== null ? h($case["temperature"]) . " &deg;C" : "-";?> |
            Weight <?php echo $case["weight"] !== null ? h($case["weight"]) . " kg" : "-";?> |
            Height <?php echo $case["height"] !== null ? h($case["height"]) . " cm" : "-";?>
        </p>
        <p class="sub"><a href="review_cases.php">&larr; Back to Review cases</a></p>

        <section class="panel">
            <h2>Student health history</h2>
            <div class="table-wrap">
            <table>
                <tr><th>Date</th><th>Sickness</th><th>Case status</th></tr>
                <?php if(count($earlier) === 0){ ?>
                    <tr><td colspan="3" class="empty">No earlier visits.</td></tr>
                <?php } ?>
                <?php foreach($earlier as $v){ ?>
                    <tr>
                        <td><?php echo h(fmt_date($v["admitted_at"]));?></td>
                        <td><?php echo h($v["sickness"]);?></td>
                        <td><?php echo status_badge($v["status"]);?></td>
                    </tr>
                <?php } ?>
            </table>
            </div>
        </section>

        <section class="panel">
            <h2>Clinical decision</h2>
            <form class="stack" method="post">
                <?php echo csrf_field();?>
                <input type="hidden" name="id" value="<?php echo $id;?>">

                <label for="status">Case status</label>
                <select id="status" name="status" required>
                    <?php foreach(Admission::STATUSES as $s){ ?>
                        <option value="<?php echo h($s);?>"<?php echo $case["status"] === $s ? " selected" : "";?>><?php echo h(status_label($s));?></option>
                    <?php } ?>
                </select>

                <h3>Prescription</h3>
                <label for="medicine">Medicine</label>
                <select id="medicine" name="medicine">
                    <option value="0">None</option>
                    <?php foreach($medicines as $m){ ?>
                        <option value="<?php echo (int) $m["Medicine_ID"];?>"><?php echo h($m["medicine_name"]);?> (<?php echo (int) $m["stock_quantity"];?> in stock)</option>
                    <?php } ?>
                </select>

                <div class="two">
                    <div><label for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" min="1" max="<?php echo Medicine::MAX_STOCK;?>" value="1"></div>
                    <div><label for="dosage">Dosage instruction</label>
                        <input type="text" id="dosage" name="dosage" maxlength="255" placeholder="e.g. 1 tablet every 6 hours after meals"></div>
                </div>
                <p class="hint">Leave Medicine on None if you are only changing the status.</p>

                <?php if(count($prescriptions) > 0){ ?>
                    <p class="hint"><strong>Already given for this case:</strong>
                        <?php echo h(implode("; ", array_map(function($p){
                            return $p["medicine_name"] . " x" . (int) $p["quantity_given"] . " (" . $p["dosageinstruction"] . ")";
                        }, $prescriptions)));?></p>
                <?php } ?>

                <div class="actions"><button type="submit">Save decision</button></div>
            </form>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>