<?php
    session_start();
    include_once("../includes/pdo.php");
    global $PDO;

    $PDO->deleteAccount($_SESSION['playerInfo']['id']);
    session_destroy();
    header("Location:../index.php");
    exit(0);
?>