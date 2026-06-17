<?php
session_start();

$html = "";

$html .= "<section id='option-section' class='contenu-interface'>";
$html .= "<div>";
    $html .= "<button class='close-btn' onclick='openInterface(\"menu\", event)'><</button>";
    $html .= "<h1>Options</h1>";
    $html .= "<button class='close-btn' onclick='closeInterface()'>✕</button>";
$html .= "</div>";

$html .= "<div class='container'>";
    $html .= "<h2>Sons<h2>";
    $html .= "<div id='sound'>";
        $html .= "<img src='../../assets/images/sound.png' alt='sound'>";
        $html .= "<button onclick='volumeDown()' class='button'>-</button>";
        $html .= "<p id='volume'>".($_SESSION['playerInfo']['volume']*100)." %</p>";
        $html .= "<button onclick='volumeUp()' class='button'>+</button>";
    $html .= "</div>";
$html .= "</div>";

$html .= "<div class='container'>";
    $html .= "<h2>Crédits</h2>";
    $html .= "<p>Réalisé par : <span>CLEMENT Adrian, CARBON Titouan, MISON Louis, SCHIANO DI SCHAIBICA Corentin</span></p>";
    $html .= "<p>Dans le cadre d'une Situation d'Apprentissage et d'évaluation (SAé) à l'IUT Claude Bernard de Lyon 1</p>";
$html .= "</div>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;

?>