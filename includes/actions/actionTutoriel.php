<?php
    session_start();
    require_once("../../includes/pdo.php");
    global $PDO;


    if ($_GET['action'] == 'skip'){
        $PDO->skipTuto($_SESSION['playerInfo']['id']);
        $_SESSION['playerInfo']['tutoStep'] = 0;
    }
?>