<?php
    session_start();
    include_once("../../includes/pdo.php");
    include_once("../../includes/utils.php");
    ini_set('display_errors', 1);
    error_reporting(E_ALL);

    global $PDO;
    $html = "";
    $changeTuto = false;

$html .= "<section id='ranking-section' class='contenu-interface'>";
$html .= "<div>";
    $html .= "<button class='close-btn' onclick='openInterface(\"menu\", event)'><</button>";
    $html .= "<p><img src='../../assets/images/Classement.png' alt='Classement' />Classement : ".$PDO->getRankingPlayer($_SESSION['playerInfo']['id'])."</p>";
    $html .= "<h1>Classement</h1>";
    $html .= "<button class='close-btn' onclick='closeInterface()'>✕</button>";
$html .= "</div>";
     
$html .= "<span class='confirm' id='confirm'></span>";

$html .= "<div id='pseudo-search'>";
    $html .= "<label for='searchbar'>Rechercher un pseudo : </label>";
    $html .= "<input type='search' name='searchbar' id='searchbar'>";
    $html .= "<button class='button' onclick='reloadRanking()'>Rechercher</button>";
    $html .= "<button class='button' onclick='reset()'>↺</button>";
$html .= "</div>";

$html .= "<div id='ranking' class='container'><p>Veuillez patienter ...</p></div>";
$html .= "<div id='popUp'></div>";
$html .= "</section>";
$html .= "<script>reloadRanking();</script>";

if($_SESSION['playerInfo']['tutoStep'] == 1){
    $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
    $_SESSION['playerInfo']['tutoStep'] += -1;
    $changeTuto = true;
}

echo json_encode(['html' => $html, 'changeTuto' => $changeTuto]);
exit;
?>