<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Medicine.php";
    require_once __DIR__ . "/../classes/ActivityLog.php";

    $pdo = (new Database())->connect();
    $medicine = new Medicine($pdo);

    $name = $description = "";
    $stock = "0";
    $error = "";

    if($_SERVER["REQUEST_METHOD"] === "POST"){
        csrf_verify();
        $name        = trim($_POST["medicine_name"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $stock       = trim($_POST["stock_quantity"] ?? "0");
        $qty         = filter_var($stock, FILTER_VALIDATE_INT);

        if($name === "" || text_length($name) > 60){
            $error = "Medicine name is required (up to 60 characters).";
        }elseif(text_length($description) > 150){
            $error = "Description can be up to 150 characters.";
        }elseif($qty === false || $qty < 0 || $qty > Medicine::MAX_STOCK){
            $error = "Starting stock must be a whole number from 0 to " . Medicine::MAX_STOCK . ".";
        }elseif($medicine->nameExists($name)){
            $error = "That medicine already exists. Use Add stock instead.";
        }else{
            $medicine->create($name, $description, $qty);
            (new ActivityLog($pdo))->log($_SESSION["USERNAME"], "Added medicine " . $name . " (stock " . $qty . ")");
            flash("Medicine added.");
            redirect("list_medicine.php");
        }
    }

    $active_page = "medicines";
    $page_title  = "Add medicine";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Add medicine</h1>
        <p class="sub">Add a new medicine to the clinic stock.</p>
        <p class="sub"><a href="list_medicine.php">&larr; Back to Medicines</a></p>

        <section class="panel">
            <h2>New medicine</h2>
            <?php if($error !== ""){ ?><div class="flash err"><?php echo h($error);?></div><?php } ?>

            <form class="stack" method="post">
                <?php echo csrf_field();?>

                <label for="medicine_name">Medicine name</label>
                <input type="text" id="medicine_name" name="medicine_name" maxlength="60" value="<?php echo h($name);?>" placeholder="Example: Mefenamic acid 500mg" required>
                <p class="hint">Up to 60 characters. Each medicine name can be used only once.</p>

                <label for="description">Description (optional)</label>
                <input type="text" id="description" name="description" maxlength="150" value="<?php echo h($description);?>" placeholder="Example: Pain relief">
                <p class="hint">Up to 150 characters.</p>

                <label for="stock_quantity">Starting stock</label>
                <input type="number" id="stock_quantity" name="stock_quantity" min="0" max="<?php echo Medicine::MAX_STOCK;?>" value="<?php echo h($stock);?>" required>
                <p class="hint">How many items you received now. Use 0 if none yet.</p>

                <div class="actions">
                    <button type="submit">Save medicine</button>
                    <a class="btn btn-light" href="list_medicine.php">Cancel</a>
                </div>
            </form>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>