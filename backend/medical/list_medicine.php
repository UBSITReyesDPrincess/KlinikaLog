<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Medicine.php";

    $pdo = (new Database())->connect();
    $medicines = (new Medicine($pdo))->getAll();
    $low = 0;
    foreach($medicines as $m){ if((int) $m["stock_quantity"] < Medicine::LOW_STOCK){ $low++; } }

    $active_page = "medicines";
    $page_title  = "Medicines";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Medicines</h1>
        <p class="sub">Check the stock and add stock when new medicine arrives.</p>

        <section class="panel">
            <div class="toolbar">
                <?php if($low > 0){ ?>
                    <div class="notice warn"><span class="badge b-low">Low</span>
                        <?php echo $low;?> <?php echo $low === 1 ? "medicine is" : "medicines are";?> low on stock (less than <?php echo Medicine::LOW_STOCK;?> left)</div>
                <?php }else{ ?>
                    <div class="notice"></div>
                <?php } ?>
                <a class="btn" href="add_medicine.php">Add medicine</a>
            </div>

            <div class="table-wrap">
            <table>
                <tr><th>Medicine</th><th>Description</th><th>Stock left</th><th>Status</th><th>Action</th></tr>
                <?php if(count($medicines) === 0){ ?>
                    <tr><td colspan="5" class="empty">No medicine yet.</td></tr>
                <?php } ?>
                <?php foreach($medicines as $m){
                    $qty = (int) $m["stock_quantity"];
                    if($qty <= 0){ $level = '<span class="badge b-out">Out</span>'; }
                    elseif($qty < Medicine::LOW_STOCK){ $level = '<span class="badge b-low">Low</span>'; }
                    else{ $level = '<span class="badge b-ok">OK</span>'; }
                ?>
                    <tr>
                        <td><?php echo h($m["medicine_name"]);?></td>
                        <td><?php echo $m["description"] !== "" ? h($m["description"]) : "-";?></td>
                        <td><?php echo $qty;?></td>
                        <td><?php echo $level;?></td>
                        <td><a class="btn btn-small" href="medicine_stock.php?id=<?php echo (int) $m["Medicine_ID"];?>">Add stock</a></td>
                    </tr>
                <?php } ?>
            </table>
            </div>
            <p class="hint">Stock goes down by itself when a medicine is prescribed.</p>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>