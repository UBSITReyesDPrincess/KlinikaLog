<?php
    require_once '../config/dbconn.php';

    $filter = $_GET['status'] ?? '';
    $sql = "SELECT a.admission_id, a.admission_date, a.complaint, a.status, p.student_number, p.first_name, p.last_name
        FROM admission a
        JOIN patient p ON p.patient_id = a.patient_id";
    $params = [];
    if (in_array($filter, ['Open', 'Closed'], true)) {
        $sql .= " WHERE a.status = ?";
        $params[] = $filter;
    }
    $sql .= " ORDER BY a.admission_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Case List | KlinikaLog</title>
	<style>
		*{box-sizing:border-box;margin:0;padding:0;font-family:'Segoe UI',Arial,sans-serif}
		body{background:#eef4f3;color:#1f2937}
		.nav{background:#0f766e;color:#fff;display:flex;justify-content:space-between;align-items:center;padding:14px 28px}
		.nav a{color:#fff;text-decoration:none;margin-left:18px;font-size:14px}
		.nav a:hover{text-decoration:underline}
		.wrap{max-width:1000px;margin:30px auto;padding:0 20px}
		.card{background:#fff;border-radius:10px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:20px}
		h2{color:#0f766e;margin-bottom:16px}
		label{display:block;font-size:13px;margin:12px 0 4px}
		input,select,textarea{width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px}
		button,.btn{background:#0f766e;color:#fff;border:0;padding:10px 18px;border-radius:6px;cursor:pointer;text-decoration:none;font-size:14px;display:inline-block}
		button:hover,.btn:hover{background:#115e59}
		.btn-gray{background:#64748b}
		.btn-sm{padding:6px 12px;font-size:13px}
		table{width:100%;border-collapse:collapse}
		th{background:#0f766e;color:#fff;text-align:left;padding:10px;font-size:13px}
		td{padding:10px;border-bottom:1px solid #e5e7eb;font-size:14px}
		.msg{padding:10px 14px;border-radius:6px;margin-bottom:14px;background:#d1fae5;color:#065f46}
		.err{background:#fee2e2;color:#991b1b}
		.badge{padding:3px 10px;border-radius:12px;font-size:12px;display:inline-block}
		.open{background:#fef3c7;color:#92400e}
		.closed{background:#d1fae5;color:#065f46}
		.late{background:#fee2e2;color:#991b1b}
		.row{display:flex;gap:12px;align-items:flex-end}
		.row div{flex:1}
		.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px}
		.stat{background:#fff;border-radius:10px;padding:22px;box-shadow:0 2px 8px rgba(0,0,0,.08);border-left:5px solid #0f766e}
		.stat b{display:block;font-size:30px;color:#0f766e}
		.stat span{font-size:13px;color:#64748b}
		.actions{display:flex;gap:10px;flex-wrap:wrap}
		.empty{text-align:center;color:#64748b;padding:20px}
	</style>
</head>
<body>
	<div class="nav">
		<strong>KlinikaLog | Non-Medical</strong>
		<div>
			<a href="index.php">Dashboard</a>
			<a href="add_patient.php">Add Patient</a>
			<a href="search_patient.php">Search Patient</a>
			<a href="case_list.php">Case List</a>
			<a href="../admin/logout.php">Logout</a>
		</div>
	</div>
	<div class="wrap">
		<div class="card">
			<h2>Case List</h2>
			<?php if (isset($_GET['added'])) { ?><div class="msg">Admission added.</div><?php } ?>
			<?php if (isset($_GET['updated'])) { ?><div class="msg">Case status updated.</div><?php } ?>
			<div class="actions">
				<a class="btn <?php if ($filter !== '') echo 'btn-gray'; ?>" href="case_list.php">All</a>
				<a class="btn <?php if ($filter !== 'Open') echo 'btn-gray'; ?>" href="case_list.php?status=Open">Open</a>
				<a class="btn <?php if ($filter !== 'Closed') echo 'btn-gray'; ?>" href="case_list.php?status=Closed">Closed</a>
				<a class="btn" href="add_admission.php">+ New Admission</a>
			</div>
		</div>
		<div class="card">
			<table>
				<tr>
					<th>Date</th>
					<th>Student</th>
					<th>Complaint</th>
					<th>Status</th>
					<th>Action</th>
				</tr>
				<?php foreach ($cases as $c) { ?>
					<tr>
						<td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($c['admission_date']))); ?></td>
						<td><?php echo htmlspecialchars($c['last_name'] . ', ' . $c['first_name']); ?><br><small><?php echo htmlspecialchars($c['student_number']); ?></small></td>
						<td><?php echo htmlspecialchars($c['complaint']); ?></td>
						<td><span class="badge <?php echo $c['status'] === 'Open' ? 'open' : 'closed'; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
						<td>
							<form method="post" action="status_update.php">
								<input type="hidden" name="admission_id" value="<?php echo $c['admission_id']; ?>">
								<input type="hidden" name="status" value="<?php echo $c['status'] === 'Open' ? 'Closed' : 'Open'; ?>">
								<button class="btn-sm" type="submit"><?php echo $c['status'] === 'Open' ? 'Close Case' : 'Reopen'; ?></button>
							</form>
						</td>
					</tr>
				<?php } ?>
				<?php if (!$cases) { ?>
					<tr><td colspan="5" class="empty">No cases found.</td></tr>
				<?php } ?>
			</table>
		</div>
	</div>
</body>
</html>