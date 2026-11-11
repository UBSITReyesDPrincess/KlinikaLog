<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Admission.php";
    require_once __DIR__ . "/../classes/Medicine.php";

    $pdo = (new Database())->connect();
    $admission = new Admission($pdo);

    $counts = $admission->countByStatus();
    $today  = $admission->countToday();
    $low    = (new Medicine($pdo))->countLowStock();
    $cases  = $admission->getByStatus(["open"], 5);

    $active_page = "dashboard";
    $page_title  = "Dashboard";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>Welcome, <?php echo h(role_label($_SESSION["ROLE"] ?? ""));?></h1>
        <p class="sub">This is your home page. Review cases, record a visit, or check the medicine stock.</p>

        <section class="panel">
            <h2>Cases to review</h2>
            <div class="table-wrap">
            <table>
                <tr><th>Date &amp; time</th><th>Student</th><th>Sickness</th><th>Days open</th></tr>
                <?php if(count($cases) === 0){ ?>
                    <tr><td colspan="4" class="empty">No cases are waiting.</td></tr>
                <?php } ?>
                <?php foreach($cases as $c){ ?>
                    <tr>
                        <td><?php echo h(fmt_dt($c["admitted_at"]));?></td>
                        <td><a href="review_case.php?id=<?php echo (int) $c["AdmissionID"];?>"><?php echo h($c["last_name"] . ", " . $c["first_name"]);?></a></td>
                        <td><?php echo h($c["sickness"]);?></td>
                        <td><?php echo h(days_label($c["days_open"]));?></td>
                    </tr>
                <?php } ?>
            </table>
            </div>
            <p class="more"><a href="review_cases.php">See all cases to review &rarr;</a></p>
        </section>

        <div class="stats">
            <a class="stat<?php echo $low > 0 ? " warn" : "";?>" href="list_medicine.php">
                <b><?php echo $low;?></b><span>Medicines low on stock. Click to view.</span>
            </a>
            <a class="stat" href="case_status.php?when=today">
                <b><?php echo $today;?></b><span>Admissions today. Click to view.</span>
            </a>
            <a class="stat" href="review_cases.php">
                <b><?php echo $counts["open"];?></b><span>Open cases. Click to review.</span>
            </a>
        </div>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>