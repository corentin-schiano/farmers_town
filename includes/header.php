<?php
ob_start();
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (isset($_SESSION['playerInfo']['volume'])) {
    $volume = $_SESSION['playerInfo']['volume'];
} else {
    $volume = 1;
}
?>

<!DOCTYPE html>
<html lang="fr">
<meta name="app-base" content="<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'); ?>">

<head>
    <meta charset="utf-8" />
    <title>Farmer's Town</title>
</head>

<body>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <audio id="music" loop muted data-volume="<?php echo $volume; ?>">
        <source src="../assets/music/the-beat-of-nature.mp3"/>
    </audio>
    <button id="btMute" onclick="musicPlay()">
        <span class="material-symbols-outlined">
            music_off
        </span>
    </button>
