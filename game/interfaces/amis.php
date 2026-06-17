<?php
session_start();
include_once("../../includes/pdo.php");
include_once("../../includes/utils.php");
ini_set('display_errors', 1);
error_reporting(E_ALL);
global $PDO;

$connexions = $PDO->getFriendsConnection($_SESSION['playerInfo']['id']);
$html = "";

$html .= "<section id='ami-section' class='contenu-interface friendMode'>";
$html .= "<div>";
$html .= "<button class='close-btn' onclick='openInterface(\"menu\", event)'><</button>";
$html .= "<h1>Liste d'amis</h1>";
$html .= "<button class='close-btn' onclick='closeInterface()'>✕</button>";
$html .= "<button class='button change' onclick='changeMode(event)'>Ajouter un ami</button>";
$html .= "</div>";

$html .= "<span class='confirm' id='confirm'></span>";

$html .= "<div class='container' id='demandes'>";
$html .= displayDemandes($PDO);
$html .= "</div>";

$html .= "<div id='friends' class='container'>";
$html .= displayFriends($connexions);
$html .= "</div>";

$html .= "<div id='popUp'></div>";

$html .= "<div id='searching'>";
$html .= "<h2>Rechercher un nouvel ami</h2>";
$html .= "<div>";
$html .= "<label for='searchbar'>Pseudo : ";
$html .= "<input type='text' name='searchbar' id='searchbar'>";
$html .= "</label>";
$html .= "<p class='button clickable' id='searchBt' onclick='searchPlayers()'>Rechercher</p>";
$html .= "</div>";
$html .= "<div id='playersList'>";
$recommandations = $PDO->getRecommandatedPlayers($_SESSION['playerInfo']['id'], $_SESSION['playerInfo']['xp']);
if (!empty($recommandations)) {
    foreach ($recommandations as $player) {
        $html .= "<div class='demande' data-id='" . $player['playerid'] . "'>";
        $html .= "<p>" . $player['playerpseudo'] . "</p>";
        $html .= "<div class='actions'>";
        $html .= "<p class='clickable confirm' onclick='addFriendReco(" . $player['playerid'] . ", \"addFriend\", event)'>+</p>";
        $html .= "</div>";
        $html .= "</div>";
    }
} else {
    $html .= "<div class='demande empty'>Aucune recommendation</div>";
}
$html .= "</div>";
$html .= "</div>";
$html .= "</div>";
$html .= "</section>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;
