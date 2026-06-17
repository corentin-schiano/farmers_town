<?php
    session_start(); 
    include_once("../utils.php");
    include_once("../pdo.php");
    global $PDO;

if ($_GET['search'] != '') {
    $ranking = $PDO->getRankingPseudo($_GET['search']);
} else {
    $ranking = $PDO->getRankingGeneralFromTo(0, 25);
}

$self_appear = false; //Est-ce que le joueur en session est apparu dans le classment affiché ?
$rank_self = (int)explode(" ", $PDO->getRankingPlayer($_SESSION['playerInfo']['id']))[0]; //Rang du joueur en session
$buttonFlag = false;

if (empty($ranking)){
    echo "<p>Oups, aucun joueur ne correspond à votre recherche</p>";
} else {
    foreach ($ranking as $player) { //Pour chaque joueur du classement qui est chargé
        displayPlayerRank($player, $self_appear);
    }
    if (!$self_appear && $_GET['search'] == '') { //Si le joueur en session n'est pas apparu dans le classement, l'affiche ici
        if ($rank_self > 30) { //Si le joueur est plus de 30ème, on met un séparateur
        ?>
            <div class='player separateurClassement'>
                <p><------></p> <!-- texte du séparateur -->
            </div>
        <?php
        }
        $newRank = $PDO->getRankingGeneralFromTo($rank_self - 5, 9);
        foreach ($newRank as $player) { //Pour chaque joueur du classement qui autour du joueur + le joueur en session
            displayPlayerRank($player, $self_appear);
        }
    }
}

function displayPlayerRank( &$player, &$self_appear)//Fonction qui affiche un joueur entré en paramètre avec plein d'autre truc car je sais pas quoi en faire
{
     ?>
        <div
            <?php
            echo "class='player clickable ";
            if ($player['playerrank'] == 1) { //Si est premier
                echo "first";
            } else if ($player['playerrank'] == 2) { //Si est deuxième
                echo "second";
            } else if ($player['playerrank'] == 3) { //Si est troisième
                echo "third";
            }
            if ($player['playerid'] == $_SESSION['playerInfo']['id']) { //Si le joueur est celui en session
                echo "' id='self'";
                $self_appear = true; //Le joueur en session est affiché dans le classement
            } else {
                echo "'";
            }

            ?> data-id='<?php echo $player['playerid']; ?>'>
            <p><?php echo $player['playerrank'] ?></p>
            <p><?php echo $player['playerpseudo']; ?></p>
            <p class="decorated"><img src="../../assets/images/money.png" alt="Chikoin" /><?php echo $player['playersolde'] ?></p>
            <p class="decorated"><img src="../../assets/images/niveau.png" alt="Niveau" />Niveau <?php echo $player['playerxp'] ?></p>
            <p class="decorated"><img src="../../assets/images/EcoScoreIcone.png" alt="Score écologique" /><?php echo $player['playerindiceeco'] ?>/10</p>
        </div>

    <?php
}
?>