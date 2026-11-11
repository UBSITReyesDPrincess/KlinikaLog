<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Medicine.php";
    require_once __DIR__ . "/../classes/ActivityLog.php";

    $pdo = (new Database())->connect();
    $medicine = new Medicine($pdo);

    $id   = (int) ($_GET["id"] ?? $_POST["id"] ?? 0);
    $item = $id > 0 ? $medicine->getById($id) : false;
    if(!$item){
        flash("That medicine was not found.", "err");
        redirect("list_medicine.php");
    }

    $error = "";
    $value = "";

    if($_SERVER["REQUEST_METHOD"] === "POST"){
        csrf_verify();
        $value = trim($_POST["quantity"] ?? "");
        $qty   = filter_var($value, FILTER_VALIDATE_INT);

        if($qty === false || $qty < 1){
            $error = "Enter a number greater than 0.";
        }elseif(!$medicine->addStock($id, $qty)){
            $error = "That would go over the maximum of " . Medicine::MAX_STOCK . " in stock.";
        }else{
            $now = (int) $medicine->getById($id)["stock_quantity"];
            (new ActivityLog($pdo))->log($_SESSION["USERNAME"], "Restocked " . $item["medicine_name"] . " (+" . $qty . ")");
            flash("Stock updated. " . $item["medicine_name"] . " now has " . $now . ".");
            redirect("list_medicine.php");
        }
    }

    $active_page = "medicines";
    $page_title  = "Add stock";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Add stock</h1>
        <p class="sub"><a href="list_medicine.php">&larr; Back to Medicines</a></p>

        <section class="panel">
            <h2><?php echo h($item["medicine_name"]);?></h2>
            <p class="note">Current stock: <strong><?php echo (int) $item["stock_quantity"];?></strong></p>
            <?php if($error !== ""){ ?><div class="flash err"><?php echo h($error);?></div><?php } ?>

            <form class="stack" method="post">
                <?php echo csrf_field();?>
                <input type="hidden" name="id" value="<?php echo $id;?>">

                <label for="quantity">Quantity to add</label>
                <input type="number" id="quantity" name="quantity" min="1" max="<?php echo Medicine::MAX_STOCK;?>" value="<?php echo h($value);?>" required>
                <p class="hint" id="newstock">&nbsp;</p>

                <div class="actions">
                    <a class="btn btn-light" href="list_medicine.php">Cancel</a>
                    <button type="submit">Add stock</button>
                </div>
            </form>
        </section>

        <script>
            (function(){
                var cur = <?php echo (int) $item["stock_quantity"];?>;
                var input = document.getElementById("quantity");
                var out = document.getElementById("newstock");
                function show(){
                    var n = parseInt(input.value, 10);
                    out.textContent = n > 0 ? "New stock will be " + (cur + n) : "\u00a0";
                }
                input.addEventListener("input", show);
                show();
            })();
        </script>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>