<?php
// Handles the "Submit health report" form from non-medical/index.php.
// No output before the redirect, so layout_top.php is never loaded here.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/dbconn.php';
require_once __DIR__ . '/../classes/Patient.php';
require_once __DIR__ . '/../classes/Admission.php';
require_once __DIR__ . '/../classes/ActivityLog.php';

require_role(['non-medical']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$pdo = (new Database())->connect();
$patients = new Patient($pdo);

$patientId = (int) ($_POST['patient_id'] ?? 0);
$sickness  = trim($_POST['sickness'] ?? '');
$notes     = trim($_POST['notes'] ?? '');

$error = '';

if ($patientId <= 0 || !$patients->exists($patientId)) {
    $error = 'Please select a student.';
} elseif ($sickness === '' || mb_strlen($sickness) > 100) {
    $error = 'Tell us what happened (up to 100 characters).';
} elseif (mb_strlen($notes) > 255) {
    $error = 'Notes can be up to 255 characters.';
}

if ($error !== '') {
    $_SESSION['flash_message'] = $error;
    $_SESSION['flash_type'] = 'err';
    header('Location: index.php');
    exit;
}

$employeeId = (int) ($_SESSION['EMPLOYEE_ID'] ?? 0);

$newId = (new Admission($pdo))->create($patientId, $employeeId, $sickness, null, null, null, $notes);

(new ActivityLog($pdo))->log($_SESSION['USERNAME'] ?? '', 'Submitted health report #' . $newId);

$_SESSION['flash_message'] = 'Report submitted. The clinic will review it.';
$_SESSION['flash_type'] = 'ok';

header('Location: index.php');
exit;