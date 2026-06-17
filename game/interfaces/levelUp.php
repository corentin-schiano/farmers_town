<?php
session_start();
include_once("../../includes/pdo.php");
include_once("../../includes/utils.php");
ini_set('display_errors', 1);
error_reporting(E_ALL);
global $PDO;

$html = "";

$html .= "<section id='level-section' class='contenu-interface'>";
$html .= "<h1>Level UP</h1>";
$html .= "<div id='newitems' class='container'>";
    $html .= "<h2>Vous avez débloqué :</h2>";
    $newItems = $PDO->getNewItems($_SESSION['playerInfo']['xp']);
    foreach ($newItems as $item){
        $html .= "<p><img class='new' src='../../assets/images/";
        if ($item['cultureid'] < 1000){
            $html .= "cultures/culture_".$item['culturename'].".png'";
            $html .= " alt='".$item['culturename']."'> : ".$item['culturename']." (Champs)</p>";
        
        } else {
            $html .= "animaux/".$item['culturename'].".png'";
            $html .= " alt='".$item['culturename']."'> : ".$item['culturename']." (Enclos)</p>";
        }
    }
    if ($_SESSION['playerInfo']['xp'] == 3){
        $html .= "<p><img class='new' src='../../assets/images/Engrais_naturel.png' alt='engrais naturel'> : Engrais naturel (Champs)<p>";
        $html .= "<p><img class='new' src='../../assets/images/Engrais_chimique.png' alt='engrais chimique'> : Engrais chimique (Champs)<p>";
        $html .= "<p><img class='new' src='../../assets/images/pomme.png' alt='pomme'> : Pomme (Enclos)<p>";
        $html .= "<p><img class='new' src='../../assets/images/steroide.png' alt='steroïdes'> : Stéroïdes (Enclos)<p>";
    }

$html .= "</div>";
$html .= "<button id='quit' class='button' onclick='closeInterface()'>Super ! Merci :)</button>";
$html .= "</section>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;