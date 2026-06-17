<?php
session_start();
require_once("../../includes/utils.php");
require_once("../../includes/pdo.php");
global $PDO;
$idField = (int) $_GET['id'];
$typeField = (int) $_GET['type'];

if ($typeField == 1 && !isset($_SESSION['fieldInfo'][$idField])) {
    die("Erreur : champ introuvable");
}

if ($typeField == 2 && !isset($_SESSION['animalsInfo'][$idField])) {
    die("Erreur : enclos introuvable");
}


if (isset($_GET['id']) && isset($_GET['action']) && isset($_GET['type'])) {
    if ($typeField == 1) {
        $Info = $_SESSION['fieldInfo'][$idField];
    } else if ($typeField == 2) {
        $Info = $_SESSION['animalsInfo'][$idField];
    } else {
        die("Erreur : type érroné");
    }
    $action = $_GET['action'];
    switch ($action) {
        case 'employe':
            $price = 100 * ($Info['nivEmploye'] + 1);
            if ($PDO->upgradeEmploye($Info, $_SESSION['playerInfo']['solde']) == 1 && $_SESSION['playerInfo']['solde'] >= $price) {
                $Info['nivEmploye']++;
                $PDO->removeMoney($_SESSION['playerInfo']['id'], $price);
                $_SESSION['playerInfo']['solde'] -= $price;
                showNotifSolde(-$price);
            } else {
                $msg = "Solde insuffisant";
                showNotif($msg);
            }
            break;
        case 'arrosageAuto':
            $price = 100;
            if ($PDO->addArroseurAuto($Info, $_SESSION['playerInfo']['solde']) == 1 && $_SESSION['playerInfo']['solde'] >= $price) {
                $Info['arrosageAuto']++;
                $PDO->removeMoney($_SESSION['playerInfo']['id'], $price);
                $_SESSION['playerInfo']['solde'] -= $price;
                showNotifSolde(-$price);
                $Info['arrose'] = 1;
            } else {
                $msg = "Solde insuffisant";
                showNotif($msg);
            }
            break;
    }
    if ($typeField == 1) {
        $_SESSION['fieldInfo'][$idField] = $Info;
    } else {
        $_SESSION['animalsInfo'][$idField] = $Info;
    }
    $_SESSION['queteInfo'] = $PDO->updateQuest($_SESSION['playerInfo']['id'], "avoir", 0, "chickoins", $_SESSION['queteInfo']['levelUp']);
    if ($_SESSION['queteInfo']['levelUp'] == 1) {
        $_SESSION['queteInfo']['levelUp'] = 0;
        $_SESSION = $PDO->loadPlayerInfo($_SESSION['playerInfo']['id']);
        $refresh = 'true';
    }
}
