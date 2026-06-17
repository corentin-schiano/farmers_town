<?php
    session_start();
    require_once("../../includes/pdo.php");
    global $PDO;

    $html = "";

    if (isset($_GET['pseudo'])){
        if ($PDO->isUniquePseudo($_GET['pseudo'])) {
            $PDO->changePseudo($_SESSION['playerInfo']['id'], $_GET['pseudo']);
            $html .= "Changement de pseudo effectué";
            $_SESSION['playerInfo']['pseudo'] = $_GET['pseudo'];
        }
    }

    else if (isset($_GET['email'])){
        if ($PDO->isUniqueEmail($_GET['email'])) {
            $PDO->changeEmail($_SESSION['playerInfo']['id'], $_GET['email']);
            $html .= "Changement d'email effectué";
            $_SESSION['playerInfo']['email'] = $_GET['email'];
        }
    }

    else if (isset($_GET['password'])){
        $res = $PDO->changePassword($_SESSION['playerInfo']['id'], $_GET['password'], $_GET['newpassword']);
        $html .= $res;
    }

    echo json_encode(['html' => $html]);
    exit;
?>