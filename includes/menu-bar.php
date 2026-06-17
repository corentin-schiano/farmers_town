<?php
$username          = $_SESSION['playerInfo']['pseudo']          ?? 'TheFarmer404';
$days_remaining    = $days_remaining    ?? 12;
$coins             = $_SESSION['playerInfo']['solde']           ?? 1000000;
$capacity_current  = $_SESSION['playerInfo']['indiceEco']  ?? 6;
$capacity_max      = $capacity_max      ?? 10;
?>

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24..48,400..700,0..1,0..200" rel="stylesheet">
<link rel="stylesheet" href="../assets/style/style_menu-bar.css">

<header>
    <nav class="bar" aria-label="Menu principal">

        <button class="pill is-icon as-button" aria-label="Ouvrir le menu" onclick="openInterface('menu', event)">
            <img src="../assets/images/menu.png" alt="menu" id="menuIcon"
                <?php if(!empty($_SESSION['notifs']['ami'])){ echo "class='hidden'";} ?>
            >
            <img src="../assets/images/menu_notified.png" alt="menu" id="menuNotifIcon"
                <?php if(empty($_SESSION['notifs']['ami'])){ echo "class='hidden'";} ?>
            >
        </button>

        <button class="pill is-icon as-button" onclick="openInterface('messages', event)">
            <img src="../assets/images/message.png" alt="message" id="messageSimple"
                <?php if (!empty($_SESSION['notifs']['message'])){ echo " class='hidden'";} ?>
            >
            <img src="../assets/images/message_notif.png" alt="notified" id="messageNotif"
                <?php if (empty($_SESSION['notifs']['message'])){ echo " class='hidden'";} ?>
            >
        </button>

        <div class="pill grow clickable" role="group" aria-label="Profil" onclick="openInterface('compte', event)">
            <img src="../assets/images/Icone_profile.png" alt="Profil">
            <span id="pseudo-player" class="label"><?=$username?></span>
        </div>

        <div class="pill" role="group" aria-label="Solde de pièces" title="Argent : chickoins">
            <img src="../assets/images/money.png" alt="Pièces" width="28" height="28" style="display:block">
            <span class="label" id="solde-player"><?=substr(strrev(chunk_split(strrev($coins), 3, " ")), 1)?></span>
        </div>

        <div class="pill" role="group" aria-label="Capacité agricole" title="Indice écologie">
            <img src="../assets/images/EcoScoreIcone.png" alt="Eco Score">
            <span class="label" id="ecoScore-player"><?=$capacity_current ?>/<?= (int)$capacity_max ?></span>
        </div>

    </nav>
</header>
