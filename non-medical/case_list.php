<?php
$pageTitle = 'Case status';
$active = 'cases';
require_once __DIR__ . '/layout_top.php';

$allowed = ['open', 'under_review', 'referred', 'resolved'];
$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, $allowed, true)) {
    $filter = 'all';
}

$sql = "SELECT a.admitted_at, a.sickness, a.status, p.last_name, p.first_name
        FROM admission a
        JOIN patient p ON p.PatientID = a.PatientID
        WHERE a.EmployeeID = :emp";
$params = [':emp' => $employeeId];

if ($filter !== 'all') {
    $sql .= ' AND a.status = :status';
    $params[':status'] = $filter;
}

$sql .= ' ORDER BY a.admitted_at DESC, a.AdmissionID DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Case status</h1>
<p class="subtitle">The reports you submitted and what happened to them.</p>

<div class="card">
    <form method="get" action="case_list.php" class="inline-form">
        <div class="field">
            <label for="status">Filter by case status</label>
            <select name="status" id="status">
                <option value="all">All</option>
                <?php foreach ($allowed as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Apply</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Date &amp; time</th>
                    <th>Student</th>
                    <th>What I reported</th>
                    <th>Case status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) === 0): ?>
                    <tr><td colspan="4" class="empty">No reports yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e(date('Y-m-d H:i', strtotime($r['admitted_at']))) ?></td>
                        <td><?= e($r['last_name'] . ', ' . $r['first_name']) ?></td>
                        <td><?= e($r['sickness']) ?></td>
                        <td><?= statusBadge($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="note">Open: not reviewed yet. Under Review: the clinic is checking it. Referred: sent to another facility. Resolved: the case is closed.</p>
</div>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>