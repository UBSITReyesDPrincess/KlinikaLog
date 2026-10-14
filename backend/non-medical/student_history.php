<?php
    require_once '../config/dbconn.php';

    $last_name = trim($_GET['last_name'] ?? '');
    $history = [];
    $searched = isset($_GET['last_name']);

    if ($searched) {
        $stmt = $pdo->prepare("SELECT a.admission_id, a.admission_date, a.complaint, a.status,
                p.student_number, p.first_name, p.last_name,
                m.medicine_name, pr.dosage, pr.quantity,
                CONCAT(e.first_name, ' ', e.last_name) AS attended_by
            FROM admission a
            JOIN patient p ON p.patient_id = a.patient_id
            LEFT JOIN prescription pr ON pr.admission_id = a.admission_id
            LEFT JOIN medicine m ON m.medicine_id = pr.medicine_id
            LEFT JOIN employee e ON e.employee_id = a.employee_id
            WHERE p.last_name LIKE ?
            ORDER BY a.admission_date DESC, a.admission_id DESC");
        $stmt->execute(['%' . $last_name . '%']);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Student History | KlinikaLog</title>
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
		<strong>KlinikaLog | Admin</strong>
		<div>
			<a href="index.php">Dashboard</a>
			<a href="logins_today.php">Logins Today</a>
			<a href="open_cases.php">Open Cases</a>
			<a href="medicine_stock.php">Medicine Stock</a>
			<a href="employees.php">Manage Users</a>
			<a href="student_history.php">Student History</a>
			<a href="activity_logs.php">Activity Logs</a>
			<a href="logout.php">Logout</a>
		</div>
	</div>
	<div class="wrap">
		<div class="card">
			<h2>Student History</h2>
			<form method="get">
				<div class="row">
					<div>
						<label>Search by Last Name</label>
						<input type="text" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" placeholder="Enter last name" required>
					</div>
					<button type="submit">Search</button>
				</div>
			</form>
		</div>
		<?php if ($searched) { ?>
		<div class="card">
			<table>
				<tr>
					<th>Date</th>
					<th>Student</th>
					<th>Complaint</th>
					<th>Status</th>
					<th>Medicine</th>
					<th>Dosage</th>
					<th>Qty</th>
					<th>Attended By</th>
				</tr>
				<?php foreach ($history as $h) { ?>
					<tr>
						<td><?php echo htmlspecialchars(date('M d, Y', strtotime($h['admission_date']))); ?></td>
						<td><?php echo htmlspecialchars($h['last_name'] . ', ' . $h['first_name']); ?><br><small><?php echo htmlspecialchars($h['student_number']); ?></small></td>
						<td><?php echo htmlspecialchars($h['complaint']); ?></td>
						<td><span class="badge <?php echo $h['status'] === 'Open' ? 'open' : 'closed'; ?>"><?php echo htmlspecialchars($h['status']); ?></span></td>
						<td><?php echo htmlspecialchars($h['medicine_name'] ?? 'None'); ?></td>
						<td><?php echo htmlspecialchars($h['dosage'] ?? '-'); ?></td>
						<td><?php echo htmlspecialchars($h['quantity'] ?? '-'); ?></td>
						<td><?php echo htmlspecialchars($h['attended_by'] ?? '-'); ?></td>
					</tr>
				<?php } ?>
				<?php if (!$history) { ?>
					<tr><td colspan="8" class="empty">No records found.</td></tr>
				<?php } ?>
			</table>
		</div>
		<?php } ?>
	</div>
</body>
</html>