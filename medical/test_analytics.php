<?php
ini_set("display_errors", "1");
ini_set("display_startup_errors", "1");
error_reporting(E_ALL);

echo "1 start<br>";
require_once __DIR__ . "/../config/dbconn.php";
require_once __DIR__ . "/../classes/Medicine.php";
require_once __DIR__ . "/../classes/Analytics.php";
echo "2 classes loaded<br>";

try{
    $pdo = (new Database())->connect();
    echo "3 database connected<br>";
    $an = new Analytics($pdo);

    foreach(["alerts", "perMonth", "runway"] as $m){
        $an->$m();
        echo "OK: $m<br>";
    }
    $an->summary(date("Y-m-01"), date("Y-m-d"));
    echo "OK: summary<br>";
    $an->topSicknesses(date("Y-m-01"), date("Y-m-d"), 5);
    echo "OK: topSicknesses<br>";
    echo "ALL GOOD";
}catch(Throwable $e){
    echo "<b>ERROR:</b> " . htmlspecialchars($e->getMessage()) . " (line " . $e->getLine() . " of " . basename($e->getFile()) . ")";
}

echo "<hr>Size: " . filesize(__DIR__ . "/../classes/Analytics.php") . " bytes<br>";
echo "<pre>" . htmlspecialchars(substr(file_get_contents(__DIR__ . "/../classes/Analytics.php"), 0, 400)) . "</pre>";