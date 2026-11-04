<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/dbconn.php';

require_role(['non-medical']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pdo = (new Database())->connect();

function back($message, $type)
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$employeeId = $_SESSION['EmployeeID'] ?? $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;
$patientId = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
$sickness = trim($_POST['sickness'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if (!$employeeId) {
    back('Your session has no employee ID. Please log in again.', 'error');
}

if (!$patientId) {
    back('Please select a student.', 'error');
}

if ($sickness === '' || mb_strlen($sickness) > 100) {
    back('Tell us what happened (up to 100 characters).', 'error');
}

if (mb_strlen($notes) > 255) {
    back('Notes can only be up to 255 characters.', 'error');
}

try {
    $check = $pdo->prepare('SELECT 1 FROM patient WHERE PatientID = :id');
    $check->execute([':id' => $patientId]);

    if (!$check->fetchColumn()) {
        back('That student was not found.', 'error');
    }

    $stmt = $pdo->prepare(
        "INSERT INTO admission (PatientID, EmployeeID, admitted_at, sickness, notes, status, reviewed_by)
         VALUES (:patient, :employee, NOW(), :sickness, :notes, 'open', NULL)"
    );
    $stmt->execute([
        ':patient' => $patientId,
        ':employee' => $employeeId,
        ':sickness' => $sickness,
        ':notes' => $notes === '' ? null : $notes,
    ]);

    back('Report submitted. You can follow it under Case status.', 'ok');
} catch (PDOException $ex) {
    back('Something went wrong while saving. Please try again.', 'error');
}