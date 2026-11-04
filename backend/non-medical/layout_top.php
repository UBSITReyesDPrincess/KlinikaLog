<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/dbconn.php';

require_role(['non-medical']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pdo = (new Database())->connect();

$employeeId = $_SESSION['EmployeeID'] ?? $_SESSION['employee_id'] ?? $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? '';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function statusLabel($status)
{
    $labels = [
        'open' => 'Open',
        'under_review' => 'Under Review',
        'referred' => 'Referred',
        'resolved' => 'Resolved',
    ];
    return $labels[$status] ?? $status;
}

function statusBadge($status)
{
    return '<span class="badge badge-' . e($status) . '">' . e(statusLabel($status)) . '</span>';
}

$pages = [
    'report' => ['index.php', 'Submit health report'],
    'search' => ['search_patient.php', 'Search student'],
    'cases' => ['case_list.php', 'Case status'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | KLINIKA LOG</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">KLINIKA LOG</div>
        <nav class="menu">
            <?php foreach ($pages as $key => $page): ?>
                <a href="<?= e($page[0]) ?>" class="<?= $key === $active ? 'active' : '' ?>"><?= e($page[1]) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div><?= e($username) ?> (Non-Medical Personnel)</div>
            <a href="../logout.php">Log out</a>
        </div>
    </aside>
    <main class="content">