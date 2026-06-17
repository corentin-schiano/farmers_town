<?php
session_start();
require_once("../../includes/pdo.php");
global $PDO;

header("Content-type: application/json; charset=utf-8");

$liste_hist = $PDO -> get_liste_historique_prix();
$liste_vente = $PDO -> get_liste_prix();


echo "[";

$check_fin = end($_SESSION["stockInfo"]);

foreach ($_SESSION["stockInfo"] as $culture) {
    $id = $culture["cultureid"];
    $liste_hist[$id][] = $liste_vente[$id];
    echo "{\"label\": \"".ucfirst($culture["culturename"])."\",\"data\": ".json_encode($liste_hist[$id])."}";
    if ($culture != $check_fin) echo ",";
}

echo "]";
