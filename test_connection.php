<?php
    require_once "backend/config/dbconn.php";
    $db = new Database();
    $conn = $db->connect();
    echo "Database connection successful.";
?>