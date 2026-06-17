<?php
session_start();
include_once("../../includes/pdo.php");
include_once("../../includes/utils.php");

global $PDO;
$html ="";

$html .= "<link rel='stylesheet'
    href='https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0' />";

$html .= "<section id='compte-section' class='contenu-interface'>";

    $html .= "<div>";
        $html .= "<button class='close-btn' onclick='openInterface(\"menu\", event)'><</button>";
        $html .= "<h1>Compte</h1>";
        $html .= "<button class='close-btn' onclick='closeInterface()'>✕</button>";
    $html .= "</div>";

    $html .= "<span id='confirmChange' class='confirm'></span>";
    $html .= "<div>";
        $html .= "<p>";
            $html .= "<img src='../../assets/images/Icone_profile.png' alt='icône de profil' />";
            $html .= "<span id='pseudoPlayer'>".$_SESSION['playerInfo']['pseudo']."</span>";
        $html .= "</p>";
        $html .= "<button onclick='openPopUp(\"changePseudo\", event)' class='button'>Modifier le pseudo</button>";
    $html .= "</div>";

    $html .= "<div>";
        $html .= "<p>";
            $html .= "<span class='material-symbols-outlined'>alternate_email</span>";
            $html .= "<span id='emailPlayer'>".$_SESSION['playerInfo']['email']." </span>";
        $html .= "</p>";
        $html .= "<button onclick='openPopUp(\"changeEmail\", event)' class='button'>Modifier l'email</button>";
    $html .= "</div>";

    $html .= "<div>";
        $html .= "<button onclick='openPopUp(\"changePassword\", event)' class='button' id='pw'>Modifier le mot de passe</button>";
    $html .= "</div>";

    $html .= "<div>";
        $html .= "<p><img src='../../assets/images/money.png' alt='Chikoin' />".$_SESSION['playerInfo']['solde']."</p>";
        $html .= "<p><img src='../../assets/images/Classement.png' alt='Classement' />Classement : ".$PDO->getRankingPlayer($_SESSION['playerInfo']['id'])."</p>";
        $html .= "<p><img src='../../assets/images/EcoScoreIcone.png' alt='Score écologique' />".$_SESSION['playerInfo']['indiceEco']."/10</p>";
        $html .= "<p><img src='../../assets/images/niveau.png' alt='Niveau' />Niveau ".$_SESSION['playerInfo']['xp']."</p>";
        $html .= "<p>Temps de jeu : ".$_SESSION['playerInfo']['playingTime']."</p>";
        $html .= "<p>Nombre d'amis : ".$PDO->getNbFriends($_SESSION['playerInfo']['id'])."</p>";
    $html .= "</div>";

    $html .= "<div>";
        $html .= "<a href='./deconnexion.php' class='button warning'>Déconnexion</a>";
        $html .= "<button class='button important' onclick='openPopUp(\"deleteAccount\", event)'>Supprimer votre compte</button>";
    $html .= "</div>";

    $html .= "<div id='overlay'></div>";
    $html .= "<div id='PopUp'></div>";
$html .= "</section>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;
?>