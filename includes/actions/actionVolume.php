<?php
session_start();
include_once("../pdo.php");
global $PDO;

$value = 0.25;

if ($_GET['sens'] == "up") {
    if ($_SESSION['playerInfo']['volume'] + 0.25 > 1){
        $value = $value - ($_SESSION['playerInfo']['volume'] + 0.25 - 1);
    }
    $_SESSION['playerInfo']['volume'] += $value;
    $PDO->upVolume($_SESSION['playerInfo']['id'], $value);

} else if ($_GET['sens'] == "down") {
    if ($_SESSION['playerInfo']['volume'] - 0.25 < 0){
        $value = $value + ($_SESSION['playerInfo']['volume'] - 0.25);
    }
    $_SESSION['playerInfo']['volume'] -= $value;
    $PDO->downVolume($_SESSION['playerInfo']['id'], $value);
}

?>