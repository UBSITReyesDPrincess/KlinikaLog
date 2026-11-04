<?php
$pageTitle = 'Submit health report';
$active = 'report';
require_once __DIR__ . '/layout_top.php';

$students = $pdo->query('SELECT PatientID, last_name, first_name, grade_level, section FROM patient ORDER BY last_name, first_name')->fetchAll(PDO::FETCH_ASSOC);

$message = $_SESSION['flash_message'] ?? '';
$messageType = $_SESSION['flash_type'] ?? 'ok';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);
?>
<h1>Submit health report</h1>
<p class="subtitle">Tell the clinic about a student who needs care.</p>

<?php if ($message !== ''): ?>
    <div class="message <?= e($messageType) ?>"><?= e($message) ?></div>
<?php endif; ?>

<div class="card">
    <form method="post" action="add_admission.php">
        <div class="form-grid">
            <div class="full">
                <label for="patient_id">Student</label>
                <select name="patient_id" id="patient_id" required>
                    <option value="">Select student</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= e($s['PatientID']) ?>">
                            <?= e($s['last_name'] . ', ' . $s['first_name'] . ' (Grade ' . $s['grade_level'] . ' - ' . $s['section'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="full">
                <label for="sickness">What happened</label>
                <input type="text" name="sickness" id="sickness" maxlength="100" required>
            </div>
            <div class="full">
                <label for="notes">Notes (optional)</label>
                <textarea name="notes" id="notes" maxlength="255"></textarea>
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Submit report</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>