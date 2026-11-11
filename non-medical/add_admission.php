<?php
    require_once __DIR__ . "/../includes/auth.php";
    require_role(["medical"]);
    require_once __DIR__ . "/../includes/helpers.php";
    require_once __DIR__ . "/../config/dbconn.php";
    require_once __DIR__ . "/../classes/Admission.php";
    require_once __DIR__ . "/../classes/Patient.php";
    require_once __DIR__ . "/../classes/ActivityLog.php";

    $pdo = (new Database())->connect();
    $patients = new Patient($pdo);
    $students = $patients->getAll();

    $student = $sickness = $temp = $weight = $height = "";
    $error = "";

    if($_SERVER["REQUEST_METHOD"] === "POST"){
        csrf_verify();
        $student  = trim($_POST["student"] ?? "");
        $sickness = trim($_POST["sickness"] ?? "");
        $temp     = trim($_POST["temperature"] ?? "");
        $weight   = trim($_POST["weight"] ?? "");
        $height   = trim($_POST["height"] ?? "");

        // Blank is allowed (saved as empty); anything typed must be a sensible number.
        $num = function(string $v, float $min, float $max){
            if($v === ""){ return null; }
            $f = filter_var($v, FILTER_VALIDATE_FLOAT);
            return ($f === false || $f < $min || $f > $max) ? false : $f;
        };
        $t = $num($temp, 30, 45);
        $w = $num($weight, 1, 300);
        $hh = $num($height, 30, 250);

        if((int) $student <= 0 || !$patients->exists((int) $student)){
            $error = "Please select a student.";
        }elseif($sickness === "" || text_length($sickness) > 100){
            $error = "Medical condition is required (up to 100 characters).";
        }elseif($t === false){
            $error = "Temperature must be between 30 and 45 °C.";
        }elseif($w === false){
            $error = "Weight must be between 1 and 300 kg.";
        }elseif($hh === false){
            $error = "Height must be between 30 and 250 cm.";
        }else{
            $newId = (new Admission($pdo))->create((int) $student, (int) $_SESSION["EMPLOYEE_ID"], $sickness, $t, $w, $hh);
            (new ActivityLog($pdo))->log($_SESSION["USERNAME"], "Saved admission #" . $newId);
            flash("Admission saved.");
            redirect("add_admission.php");
        }
    }

    $active_page = "admission";
    $page_title  = "New admission";
    require __DIR__ . "/../includes/medical_header.php";
?>

        <h1>New admission</h1>
        <p class="sub">Record a student's visit to the clinic.</p>

        <section class="panel">
            <h2>Student visit</h2>
            <?php if($error !== ""){ ?><div class="flash err"><?php echo h($error);?></div><?php } ?>

            <form class="stack" method="post">
                <?php echo csrf_field();?>

                <label for="student">Student</label>
                <select id="student" name="student" required>
                    <option value="">Select student</option>
                    <?php foreach($students as $s){ ?>
                        <option value="<?php echo (int) $s["PatientID"];?>"<?php echo (string) $s["PatientID"] === $student ? " selected" : "";?>>
                            <?php echo h($s["last_name"] . ", " . $s["first_name"]);?> (Grade <?php echo h($s["grade_level"]);?> - <?php echo h($s["section"]);?>)
                        </option>
                    <?php } ?>
                </select>

                <label for="sickness">Medical Condition</label>
                <input type="text" id="sickness" name="sickness" maxlength="100" value="<?php echo h($sickness);?>" required>

                <div class="three">
                    <div><label for="temperature">Temperature (°C)</label>
                        <input type="number" id="temperature" name="temperature" step="0.1" min="30" max="45" value="<?php echo h($temp);?>"></div>
                    <div><label for="weight">Weight (kg)</label>
                        <input type="number" id="weight" name="weight" step="0.01" min="1" max="300" value="<?php echo h($weight);?>"></div>
                    <div><label for="height">Height (cm)</label>
                        <input type="number" id="height" name="height" step="0.01" min="30" max="250" value="<?php echo h($height);?>"></div>
                </div>

                <div class="actions"><button type="submit">Save admission</button></div>
            </form>
        </section>

<?php require __DIR__ . "/../includes/medical_footer.php"; ?>