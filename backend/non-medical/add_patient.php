<?php
    require_once '../config/dbconn.php';

    $msg = '';
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $student_number = trim($_POST['student_number']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $course = trim($_POST['course']);
        $year_level = trim($_POST['year_level']);
        $contact_no = trim($_POST['contact_no']);
        $username = trim($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO patient (student_number, first_name, last_name, course, year_level, contact_no, username, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$student_number, $first_name, $last_name, $course, $year_level, $contact_no, $username, $password]);
            $msg = 'Patient added successfully.';
        } catch (PDOException $e) {
            $err = 'Could not add patient. The student number or username may already exist.';
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Add Patient | KlinikaLog</title>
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
			<h2>Add Patient</h2>
			<?php if ($msg) { ?><div class="msg"><?php echo htmlspecialchars($msg); ?></div><?php } ?>
			<?php if ($err) { ?><div class="msg err"><?php echo htmlspecialchars($err); ?></div><?php } ?>
			<form method="post">
				<div class="row">
					<div>
						<label>First Name</label>
						<input type="text" name="first_name" required>
					</div>
					<div>
						<label>Last Name</label>
						<input type="text" name="last_name" required>
					</div>
				</div>
				<div class="row">
					<div>
						<label>Student Number</label>
						<input type="text" name="student_number" required>
					</div>
					<div>
						<label>Contact Number</label>
						<input type="text" name="contact_no" required>
					</div>
				</div>
				<div class="row">
					<div>
						<label>Course</label>
						<input type="text" name="course" required>
					</div>
					<div>
						<label>Year Level</label>
						<select name="year_level" required>
							<option value="1">1st Year</option>
							<option value="2">2nd Year</option>
							<option value="3">3rd Year</option>
							<option value="4">4th Year</option>
							<option value="5">5th Year</option>
						</select>
					</div>
				</div>
				<div class="row">
					<div>
						<label>Username</label>
						<input type="text" name="username" required>
					</div>
					<div>
						<label>Password</label>
						<input type="password" name="password" required>
					</div>
				</div>
				<br>
				<button type="submit">Save Patient</button>
				<a class="btn btn-gray" href="search_patient.php">Cancel</a>
			</form>
		</div>
	</div>
</body>
</html>