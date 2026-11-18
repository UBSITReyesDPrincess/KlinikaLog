<?php
// The form is handled before layout_top.php so the redirect can still send headers.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/dbconn.php';
require_once __DIR__ . '/../classes/Patient.php';
require_once __DIR__ . '/../classes/ActivityLog.php';

require_role(['non-medical']);

$pdo = (new Database())->connect();
$patients = new Patient($pdo);

$lastName = $firstName = $grade = $section = $contact = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lastName  = trim($_POST['last_name'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $grade     = trim($_POST['grade_level'] ?? '');
    $section   = trim($_POST['section'] ?? '');
    $contact   = trim($_POST['parent_contact'] ?? '');

    $grades = array_map('strval', range(1, 12));

    if ($lastName === '' || mb_strlen($lastName) > 50) {
        $error = 'Last name is required (up to 50 characters).';
    } elseif ($firstName === '' || mb_strlen($firstName) > 50) {
        $error = 'First name is required (up to 50 characters).';
    } elseif (!in_array($grade, $grades, true)) {
        $error = 'Choose a grade level from 1 to 12.';
    } elseif ($section === '' || mb_strlen($section) > 20) {
        $error = 'Section is required (up to 20 characters).';
    } elseif ($contact === '' || mb_strlen($contact) > 15) {
        $error = 'Parent contact number is required (up to 15 characters).';
    } elseif ($patients->nameExists($lastName, $firstName)) {
        $error = 'That student is already on the list.';
    } else {
        $patients->create($lastName, $firstName, $grade, $section, $contact);

        (new ActivityLog($pdo))->log(
            $_SESSION['USERNAME'] ?? '',
            'Added student ' . $lastName . ', ' . $firstName
        );

        $_SESSION['flash_message'] = 'Student added. You can now submit a health report for them.';
        $_SESSION['flash_type'] = 'ok';

        header('Location: add_patient.php');
        exit;
    }
}

$pageTitle = 'Add student';
$active = 'add';
require_once __DIR__ . '/layout_top.php';

$message = $_SESSION['flash_message'] ?? '';
$messageType = $_SESSION['flash_type'] ?? 'ok';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$students = $patients->getAll();
?>
<h1>Add student</h1>
<p class="subtitle">Register a student first so they can be chosen in a health report.</p>

<?php if ($message !== ''): ?>
    <div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="message"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <form method="post" action="add_patient.php">
        <div class="form-grid">
            <div>
                <label for="last_name">Last name</label>
                <input type="text" name="last_name" id="last_name" maxlength="50" value="<?= e($lastName) ?>" required>
            </div>
            <div>
                <label for="first_name">First name</label>
                <input type="text" name="first_name" id="first_name" maxlength="50" value="<?= e($firstName) ?>" required>
            </div>
            <div>
                <label for="grade_level">Grade level</label>
                <select name="grade_level" id="grade_level" required>
                    <option value="">Select grade</option>
                    <?php for ($g = 1; $g <= 12; $g++): ?>
                        <option value="<?= $g ?>"<?= $grade === (string) $g ? ' selected' : '' ?>>Grade <?= $g ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label for="section">Section</label>
                <input type="text" name="section" id="section" maxlength="20" value="<?= e($section) ?>" required>
            </div>
            <div class="full">
                <label for="parent_contact">Parent contact number</label>
                <input type="text" name="parent_contact" id="parent_contact" maxlength="15" value="<?= e($contact) ?>" required>
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Save student</button>
            <a class="btn" href="index.php">Cancel</a>
        </div>
    </form>
</div>

<div class="card">
    <h3>Students on the list</h3>

    <div class="table-wrap">
        <table class="data">
            <tr>
                <th>Student</th>
                <th>Grade</th>
                <th>Section</th>
            </tr>

            <?php if (!$students): ?>
                <tr><td colspan="3" class="empty">No students yet.</td></tr>
            <?php endif; ?>

            <?php foreach ($students as $s): ?>
                <tr>
                    <td><?= e($s['last_name'] . ', ' . $s['first_name']) ?></td>
                    <td>Grade <?= e($s['grade_level']) ?></td>
                    <td><?= e($s['section']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>