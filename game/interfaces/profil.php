<?php
session_start();
include_once("../../includes/pdo.php");
include_once("../../includes/utils.php");
ini_set('display_errors', 1);
error_reporting(E_ALL);

    global $PDO;
    $_SESSION['profilPlayer'] = $PDO->loadPlayerInfoLight($_GET['id']);

    $html = "";

$html .= "<section id='profil-section' class='contenu-interface'>";
$html .= "<div>";
    $html .= "<button class='close-btn' onclick='openInterface(\"menu\", event)'><</button>";
    $html .= "<h1>Profil</h1>";
    $html .= "<button class='close-btn' onclick='closeInterface()'>✕</button>";
$html .= "</div>";

$html .= "<span id='confirm'></span>";

$html .= "<div id='infos'>";
    $html .= "<p><img src='../../assets/images/Icone_profile.png' alt='icône de profil' />".$_SESSION['profilPlayer']['playerInfo']['pseudo']."</p>";
    $html .= "<p>Date de création de compte : ".$_SESSION['profilPlayer']['playerInfo']['creationDate']."</p>";
    $html .= "<p><img src='../../assets/images/money.png' alt='Chikoin' />".$_SESSION['profilPlayer']['playerInfo']['solde']."</p>";
    $html .= "<p>Temps de jeu : ".$_SESSION['profilPlayer']['playerInfo']['playingTime']."h</p>";
    $html .= "<p><img src='../../assets/images/niveau.png' alt='Niveau' />Niveau ".$_SESSION['profilPlayer']['playerInfo']['xp']."</p>";
    $html .= "<p>Nombre d'amis : ".$PDO->getNbFriends($_SESSION['profilPlayer']['playerInfo']['id'])."</p>";
    $html .= "<p><img src='../../assets/images/EcoScoreIcone.png' alt='Score écologique' />".$_SESSION['profilPlayer']['playerInfo']['indiceEco']."/10</p>";
    $html .= "<p><img src='../../assets/images/Classement.png' alt='Classement' />Classement : ".$PDO->getRankingPlayer($_SESSION['profilPlayer']['playerInfo']['id'])."</p>";
$html .= "</div>";

$html .= "<div>";
if ($PDO->isFriend($_SESSION['profilPlayer']['playerInfo']['id'], $_SESSION['playerInfo']['id'])) {
    $html .= "<button class='button' onclick='openInterfaceById(\"messages\", ".$_GET['id'].", event)'>Message</button>";
    $html .= "<button class='button' onclick='interactPlayer(".$_GET['id'].", \"supprFriend\", event)'>Retirer des amis</button>";
} else {
    $html .= "<button class='button' onclick='interactPlayer(".$_GET['id'].", \"addFriend\", event)'>Demande d'ami</button>";
}
    $html .= "<button class='button' onclick='visite(".$_GET['id'].")'>Visiter</button>";
    $html .= "<button class='button important' onclick='interactPlayer(".$_GET['id'].", \"report\", event)'>Signaler</button>";
$html .= "</div>";
$html .= "</section>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;
?>