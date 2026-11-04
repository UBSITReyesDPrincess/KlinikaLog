<?php
$pageTitle = 'Search student';
$active = 'search';
require_once __DIR__ . '/layout_top.php';

$term = trim($_GET['q'] ?? '');
$rows = [];
$searched = $term !== '';

if ($searched) {
    $like = '%' . $term . '%';
    $sql = "SELECT p.PatientID, p.last_name, p.first_name, p.grade_level, p.section,
                   (SELECT a.status FROM admission a
                    WHERE a.PatientID = p.PatientID
                    ORDER BY a.admitted_at DESC, a.AdmissionID DESC
                    LIMIT 1) AS latest_status
            FROM patient p
            WHERE p.last_name LIKE :t1
               OR p.first_name LIKE :t2
               OR CONCAT(p.last_name, ', ', p.first_name) LIKE :t3
               OR CONCAT(p.grade_level, ' ', p.section) LIKE :t4
               OR CONCAT('Grade ', p.grade_level, ' - ', p.section) LIKE :t5
            ORDER BY p.last_name, p.first_name
            LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':t1' => $like, ':t2' => $like, ':t3' => $like, ':t4' => $like, ':t5' => $like]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<h1>Search student</h1>
<p class="subtitle">Find a student and check the status of their case.</p>

<div class="card">
    <form method="get" action="search_patient.php" class="inline-form">
        <div class="field">
            <label for="q">Name or grade/section</label>
            <input type="text" name="q" id="q" value="<?= e($term) ?>" maxlength="60" required>
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Grade/section</th>
                    <th>Case status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$searched): ?>
                    <tr><td colspan="3" class="empty">Type a name or grade/section to search.</td></tr>
                <?php elseif (count($rows) === 0): ?>
                    <tr><td colspan="3" class="empty">No student found. Check the spelling.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['last_name'] . ', ' . $r['first_name']) ?></td>
                        <td><?= e('Grade ' . $r['grade_level'] . ' - ' . $r['section']) ?></td>
                        <td><?= $r['latest_status'] ? statusBadge($r['latest_status']) : 'No case' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="note">For privacy, only the case status is shown. The sickness and medicine are not shown to this account.</p>
</div>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>