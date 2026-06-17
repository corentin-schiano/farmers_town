<?php
    session_start();
    require("../../includes/pdo.php");

    global $PDO;

    $from = $_SESSION['playerInfo']['id'];
    $to   = $_POST['id'];
    $content = htmlspecialchars($_POST['content']);
    $PDO->sendMessage($from, $to, $content);