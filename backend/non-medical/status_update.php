<?php
    require_once '../config/dbconn.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $admission_id = (int)($_POST['admission_id'] ?? 0);
        $status = $_POST['status'] ?? '';

        if ($admission_id > 0 && in_array($status, ['Open', 'Closed'], true)) {
            $stmt = $pdo->prepare("UPDATE admission SET status = ? WHERE admission_id = ?");
            $stmt->execute([$status, $admission_id]);
            header('Location: case_list.php?updated=1');
            exit;
        }
    }

    header('Location: case_list.php');
    exit;
?>