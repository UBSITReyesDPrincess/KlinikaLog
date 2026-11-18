<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Medicine.php";
    require_once __DIR__ . "/../classes/ActivityLog.php";

    $pdo      = (new Database())->connect();
    $medicine = new Medicine($pdo);

    // The "Add stock" modal is opened with ?stock=<id> and posts back to this page.
    $stock_id    = (int) ($_POST["id"] ?? $_GET["stock"] ?? 0);
    $stock_item  = $stock_id > 0 ? $medicine->getById($stock_id) : false;
    $stock_error = "";
    $stock_value = "";

    if($_SERVER["REQUEST_METHOD"] === "POST"){
        csrf_verify();

        if(!$stock_item){
            flash("That medicine was not found.", "err");
            redirect("list_medicine.php");
        }

        $stock_value = trim($_POST["quantity"] ?? "");
        $qty         = filter_var($stock_value, FILTER_VALIDATE_INT);

        if($qty === false || $qty < 1){
            $stock_error = "Enter a number greater than 0.";
        }elseif(!$medicine->addStock($stock_id, $qty)){
            $stock_error = "That would go over the maximum of " . Medicine::MAX_STOCK . " in stock.";
        }else{
            $now = (int) $medicine->getById($stock_id)["stock_quantity"];
            (new ActivityLog($pdo))->log(
                $_SESSION["USERNAME"],
                "Restocked " . $stock_item["medicine_name"] . " (+" . $qty . ")"
            );
            flash("Stock updated. " . $stock_item["medicine_name"] . " now has " . $now . ".");
            redirect("list_medicine.php");
        }
    }

    $items = $medicine->getAll();
    $low   = $medicine->countLowStock();

    $active_page = "medicines";
    $page_title  = "Medicines";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Medicines</h1>
        <p class="sub">Check the stock and add stock when new medicine arrives.</p>

        <div class="med-bar">
            <?php if($low > 0){ ?>
                <span class="badge b-low">Low</span>
                <strong class="warn-text">
                    <?php echo $low;?> medicine<?php echo $low === 1 ? "" : "s";?>
                    <?php echo $low === 1 ? "is" : "are";?> low on stock
                    (less than <?php echo Medicine::LOW_STOCK;?> left)
                </strong>
            <?php }else{ ?>
                <span class="badge b-ok">OK</span>
                <strong class="note">All medicines have enough stock.</strong>
            <?php } ?>

            <a class="btn push-right" href="add_medicine.php">Add medicine</a>
        </div>

        <section class="panel">
            <table>
                <tr>
                    <th>Medicine</th>
                    <th>Description</th>
                    <th>Stock left</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php if(count($items) === 0){ ?>
                    <tr><td colspan="5" class="empty">No medicines yet.</td></tr>
                <?php } ?>

                <?php foreach($items as $m){ ?>
                    <?php $qty = (int) $m["stock_quantity"]; ?>
                    <tr>
                        <td><?php echo h($m["medicine_name"]);?></td>
                        <td><?php echo h($m["description"]);?></td>
                        <td><?php echo $qty;?></td>
                        <td>
                            <?php if($qty === 0){ ?>
                                <span class="badge b-out">Out</span>
                            <?php }elseif($qty < Medicine::LOW_STOCK){ ?>
                                <span class="badge b-low">Low</span>
                            <?php } ?>
                        </td>
                        <td>
                            <a class="btn btn-small btn-light"
                               href="list_medicine.php?stock=<?php echo (int) $m["Medicine_ID"];?>">
                                Add stock
                            </a>
                        </td>
                    </tr>
                <?php } ?>
            </table>

            <p class="note">Stock goes down by itself when a medicine is prescribed.</p>
        </section>

<?php if($stock_item){ ?>
        <div class="modal-backdrop">
            <div class="modal">
                <h3>Add stock</h3>

                <p class="modal-name"><?php echo h($stock_item["medicine_name"]);?></p>
                <p class="note">Current stock: <?php echo (int) $stock_item["stock_quantity"];?></p>

                <form method="post" action="list_medicine.php">
                    <?php echo csrf_field();?>
                    <input type="hidden" name="id" value="<?php echo (int) $stock_id;?>">

                    <label for="quantity">Quantity to add</label>

                    <div class="qty-row">
                        <input type="number" id="quantity" name="quantity"
                               min="1" max="<?php echo Medicine::MAX_STOCK;?>"
                               value="<?php echo h($stock_value);?>" required autofocus>
                        <span class="qty-preview" id="newstock">&nbsp;</span>
                    </div>

                    <p class="modal-msg"><?php echo h($stock_error);?></p>

                    <div class="modal-buttons">
                        <a class="btn btn-light" href="list_medicine.php">Cancel</a>
                        <button type="submit">Add stock</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            (function(){
                var cur   = <?php echo (int) $stock_item["stock_quantity"];?>;
                var input = document.getElementById("quantity");
                var out   = document.getElementById("newstock");

                function show(){
                    var n = parseInt(input.value, 10);
                    out.textContent = n > 0 ? "New stock will be " + (cur + n) : " ";
                }

                input.addEventListener("input", show);
                show();
            })();
        </script>
<?php } ?>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>