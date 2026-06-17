<?php 
    session_start();
    require_once("../includes/pdo.php");
    require_once("../includes/header.php");


    global $PDO;
    $PDO->saveProfil($_SESSION['playerInfo']);
    session_destroy();
    header("Location:../index.php");
    exit(0);
?>
