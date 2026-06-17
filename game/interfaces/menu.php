<?php
    session_start();
    ini_set('display_errors', 1);
    error_reporting(E_ALL);

    $html = "";

$html .= "<section id='menu' class='contenu-interface'>";

$html .= "<div>";
    $html .= "<img src='../../assets/images/poulet.png' alt='poule'>";
    $html .= "<h1>Menu</h1>";
    $html .= "<button class='close-btn' onclick='closeInterface()'>✕</button>";
$html .= "</div>";

$html .= "<button class='button' onclick='openInterface(\"classement\", event)'>Classement</button>";

$html .= "<button class='button ";
if(!empty($_SESSION['notifs']['ami'])){ $html .= "notified";}
$html .= "' onclick='openInterface(\"amis\", event)'>Amis</button>";

$html .= "<button class='button' onclick='openInterface(\"compte\", event)'>Compte</button>";

$html .= "<button class='button' onclick='openInterface(\"options\", event)'>Options</button>";

$html .= "<a href='./deconnexion.php' class='button warning'>Se déconnecter</a>";
$html .= "</section>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;
?>