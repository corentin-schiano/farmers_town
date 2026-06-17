<?php
session_start();
require_once("../../includes/pdo.php");
require_once("../../includes/utils.php");

global $PDO;
$_SESSION = $PDO->loadPlayerInfo($_SESSION['playerInfo']['id']);
$html = "";

if ($_GET['place'] == 'animals'){
    $html = showAnimals($PDO);

} else if ($_GET['place'] == 'fields') {
    $html = showCultures($PDO);
}

echo json_encode(['html' => $html]);
exit;