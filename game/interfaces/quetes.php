<?php
session_start();
include_once("../../includes/pdo.php");
include_once("../../includes/utils.php");
global $PDO;
if(!isset($_SESSION['playerInfo'])){
    $_SESSION = $PDO->loadPlayerInfo(26);// a suppr
}
$questInfo = $_SESSION['queteInfo']['quest'];

$html = "";
$changeTuto = false;

$html .= "<link href='../../assets/style/interfaces.css' rel='stylesheet'>";

$html .= "<section id='sectionQuete' class='contenu-interface'>";
$html .= "<div id='head'>";
    $html .= "<p>Quêtes</p>";
$html .= "</div>";
$html .= "<div id='paliers'>";
    $html .= createPalier($questInfo);
$html .= "</div>";
$html .= "</section>";

if($_SESSION['playerInfo']['tutoStep'] == 2){
    $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
    $_SESSION['playerInfo']['tutoStep'] += -1;
    $changeTuto = true;
}

echo json_encode(['html' => $html, 'changeTuto' => $changeTuto]);
exit;

    function createPalier($questInfo){//S'affiche à l'envers dans 
        $palierLevel = $questInfo[0]['palier'];
        $return = "";
        $return .= "<div class='en-tete_palier'><p id='tete'> Palier".$palierLevel."</p>";
        foreach($questInfo as $quest){
            if($palierLevel != $quest['palier']){
                $return .= "</div>";
                $return .= "<div class='en-tete_palier'><p id='tete'> Palier".$quest['palier']."</p>";
            }
            $palierLevel = $quest['palier'];
                $return .= "<div class='palier".$quest['completer']."'><p id='left'>".$quest['nom']." : ".$quest['action']." "
                    .$quest['nbrRessource']." ".$quest['ressource']."</p> <p id='right'> ".$quest['suiviRessource']."/".
                    $quest['nbrRessource']."</p></div>";
        }
        return $return;
    }
    
?>