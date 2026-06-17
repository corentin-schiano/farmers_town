<?php
session_start();
require_once("../../includes/pdo.php");

global $PDO;
$saisonInfo = $PDO->getSaison();

if ($saisonInfo == -1) {
    echo "<div class='error'>Erreur lors de la récupération de la saison</div>";
    exit;
}

$saisonId = $saisonInfo['saisonid'];
$tempsRestant = $saisonInfo['tempsRestant'];

$heures = floor($tempsRestant / 3600);
$minutes = floor(($tempsRestant % 3600) / 60);
$secondes = $tempsRestant % 60;

$saisons = [
    1 => ['nom' => 'Printemps', 'image' => 'printemps.png'],
    2 => ['nom' => 'Été', 'image' => 'ete.png'],
    3 => ['nom' => 'Automne', 'image' => 'automne.png'],
    4 => ['nom' => 'Hiver', 'image' => 'hiver.png']
];

$saisonActuelle = $saisons[$saisonId];
?>
<link href="../../assets/style/interfaces.css" rel="stylesheet">
<div class="saison-popup" onclick="event.stopPropagation()">
    <div class="saison-header">
        <h2>Saison Actuelle</h2>
        <button class="close-btn" onclick="closeSaisonPopup()">✕</button>
    </div>
    <div class="saison-content">
        <img src="../../assets/images/<?php echo $saisonActuelle['image']; ?>" alt="<?php echo $saisonActuelle['nom']; ?>" class="saison-icon-large">
        <h3><?php echo $saisonActuelle['nom']; ?></h3>
        <div class="temps-restant">
            <p>Temps restant avant la prochaine saison :</p>
            <div class="countdown">
                <span class="countdown-value" id="heures"><?php echo $heures ?></span>h
                <span class="countdown-value" id="minutes"><?php echo $minutes?></span>m
                <span class="countdown-value" id="secondes"><?php echo $secondes?></span>s
            </div>
        </div>
    </div>
</div>


