<?php
session_start();

$idField = (int) $_GET['id'] ?? null;
$typeField = (int) $_GET['type'] ?? null;

if (!isset($idField, $typeField)) {
    die("Paramètres invalides");
}

if ($typeField == 1) {
    if (!isset($_SESSION['fieldInfo'][$idField])) {
        die("Erreur : ce champ n'existe pas");
    }
    $fieldInfo = $_SESSION['fieldInfo'][$idField];
} else if($typeField == 2){
    if (!isset($_SESSION['animalsInfo'][$idField])) {
        die("Erreur : cet enclos n'existe pas");
    }
    $fieldInfo = $_SESSION['animalsInfo'][$idField];
    }else{
        die("Type érronné");
    }

$nivEmploye = "Aucun";

switch($fieldInfo['nivEmploye']){
    case 1: $nivEmploye = "Stagiaire"; break;
    case 2: $nivEmploye = "Alternant"; break;
    case 3: $nivEmploye = "Fonctionnaire"; break;
    case 4: $nivEmploye = "Ingénieur"; break;
    case 5: $nivEmploye = "Hulk"; break;
}

echo '<link href="../../assets/style/interfaces.css" rel="stylesheet">';
echo '<section id="upgradeField">';

if($fieldInfo['arrosageAuto'] == 1){
    if ($typeField == 1 ){
        echo '<p>Arroseur automatique activé</p>';
    } else if ($typeField == 2){
        echo '<p>Distibuteur automatique activé</p>';
    }
}else{ 
    $price = 100;
    if ($typeField == 1){
        echo "<button id='Boutton' title='prix : ".$price." chikcoins' onclick='upgradeArroseurAuto(event,".$idField.",".$typeField.")'>Acheter un arrosage automatique (".$price." <img src='../assets/images/money.png' alt='Pièces' class='xsmall'>)</button>";
    } else if ($typeField == 2) {
        echo "<button id='Boutton' title='prix : ".$price." chikcoins' onclick='upgradeArroseurAuto(event,".$idField.",".$typeField.")'>Acheter un distributeur automatique (".$price." <img src='../assets/images/money.png' alt='Pièces' class='xsmall'>)</button>";
    }
    
}

echo '<p id="employe">Employé : ' . $nivEmploye . '</p>';

if($fieldInfo['nivEmploye'] < 5){ 
    $price = 100*($fieldInfo['nivEmploye']+1);
    echo "<button id='Boutton' title='prix : ".$price." chikcoins' onclick='upgradeEmploye(event,".$idField.",".$typeField.")'>Améliorer l'employé (".$price." <img src='../assets/images/money.png' alt='Pièces' class='xsmall'>)</button>";
}

echo '</section>';
