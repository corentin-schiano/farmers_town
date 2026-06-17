<?php
session_start();
require_once("../../includes/pdo.php");
global $PDO;

if($_GET['action'] == "connexion"){
    $PDO->connect($_GET['userId']);
}else if ($_GET['action'] == "disconnection"){
    $PDO->disconnect($_GET['userId']); //Déconnecte dans la base de donnée

    ignore_user_abort(true); //force l'exécution en entier du programme
    set_time_limit(0);
 
    if(isset($_SESSION['playerInfo'])){ 
        $PDO->saveProfil($_SESSION['playerInfo']);
        session_destroy();
    }
    session_write_close();
}