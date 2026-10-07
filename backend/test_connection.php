<?php
    require_once "config/dbconn.php";
    $db = new Database();
    $conn = $db->connect();
    echo "Database connection successful.";
?>