<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Patient.php";

    $pdo = (new Database())->connect();
    $patients = new Patient($pdo);

    $q = trim($_GET["q"] ?? "");
    $ids = $visits = [];
    if($q !== ""){
        $ids    = $patients->findByLastName($q);
        $visits = $patients->getVisits($ids);
    }

    $active_page = "history";
    $page_title  = "Student history";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Student history</h1>

<?php if($q === ""){ ?>

        <p class="sub">Type the student's last name to see their clinic visits.</p>
        <section class="panel">
            <form method="get" class="search-row">
                <div>
                    <label for="q">Student's last name</label>
                    <input type="search" id="q" name="q" required>
                </div>
                <button type="submit">View details</button>
            </form>
        </section>

<?php }else{ ?>

        <p class="sub">Showing results for last name: <?php echo h($q);?></p>
        <p class="sub"><a href="student_history.php">&larr; Back to Student history</a></p>

        <section class="panel">
            <?php if(count($ids) === 0){ ?>
                <div class="flash err">No student found with that last name. Check the spelling.</div>
            <?php }elseif(count($visits) === 0){ ?>
                <p class="note">This student has no clinic visits yet.</p>
            <?php }else{ ?>
                <div class="table-wrap">
                <table>
                    <tr><th>Student</th><th>Medical Condition</th><th>Date &amp; time</th><th>Medicine</th><th>Handled by</th></tr>
                    <?php foreach($visits as $v){ ?>
                        <tr>
                            <td><?php echo h($v["last_name"] . ", " . $v["first_name"]);?></td>
                            <td><?php echo h($v["sickness"]);?></td>
                            <td><?php echo h(fmt_dt($v["admitted_at"]));?></td>
                            <td><?php echo h($v["medicines"]);?></td>
                            <td><?php echo h($v["handled_by"] ?? "-");?></td>
                        </tr>
                    <?php } ?>
                </table>
                </div>
                <p class="hint">Newest visit first. Each row is one clinic visit.</p>
            <?php } ?>
        </section>

<?php } ?>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>