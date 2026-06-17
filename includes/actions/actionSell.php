<?php
session_start();
require_once("../../includes/pdo.php");
require_once("../../includes/utils.php");

global $PDO;
$html = "";
$changeTuto = false;

$nom_culture = $_GET['id'];
$id = $PDO -> getCultureByName($nom_culture);
$qte_a_vendre = $_GET['qte'];
$prix_vente = $PDO -> get_liste_prix()[$id];


if (!is_numeric($qte_a_vendre)) {
    $qte_a_vendre = -1;
} else {
    if ($qte_a_vendre != intval($qte_a_vendre)) {
        $qte_a_vendre = -1;
    } else {
        $qte_a_vendre = intval($qte_a_vendre);
    }
}

if ($qte_a_vendre == 0) {
    $html .= showNotif("Impossible de ne rien vendre ...");
} else if ($qte_a_vendre < 0) {
    $html .= showNotif("Valeur invalide");
} else if (($PDO -> getPlayerCultureStock($_SESSION['playerInfo']['id'], $nom_culture))['quantite'] < $qte_a_vendre) {
    $html .= showNotif("Vous n'avez pas assez de ".$nom_culture);
} else {
    if ($_SESSION['playerInfo']['indiceEco'] <= 3) {
        $prix_vente = $prix_vente*0.75;
    } 
    else if ($_SESSION['playerInfo']['indiceEco'] >= 7) {
        $prix_vente = $prix_vente*1.25;
    }
    
    $gain = $prix_vente*$qte_a_vendre;

    $PDO -> addStock($_SESSION['playerInfo']['id'], $nom_culture, $qte_a_vendre*-1);
    $_SESSION['stockInfo'][$nom_culture]['quantite'] += $qte_a_vendre*-1;
    $PDO -> push_ventes($id, $qte_a_vendre); //Ajouter fonction quete
    $html .= showRecolte($qte_a_vendre*-1, $nom_culture, $id);
    $PDO -> addMoney($_SESSION['playerInfo']['id'], $gain);//Ajouter fonction quete
    $_SESSION['playerInfo']['solde'] += $gain;
    $html .= showNotifSolde($gain);

    if($_SESSION['playerInfo']['tutoStep'] == 3){
        $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
        $_SESSION['playerInfo']['tutoStep'] += -1;
        $changeTuto = true;
    }
}

$_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "avoir", 0, "chickoins", $_SESSION['queteInfo']['levelUp']);
$refresh = checkLevelUp();

echo json_encode(['html' => $html, 'changeTuto' => $changeTuto, 'levelUp' => $refresh]);
exit;
