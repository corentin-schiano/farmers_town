<?php
function showEveryField()
{
    $rankfield = $_SESSION['pageField'] * 8;
    $rankend = $rankfield + 8;
    $return = "";

    $return .= "<span id='rankfieldspan'>Champs : " . ($rankfield + 1) . "-" . $rankend . "</span>";
    $return .= "<span class='material-symbols-outlined arrow fieldSpace' id='backward'>arrow_back_ios_new</span>";

    while (isset($_SESSION['fieldInfo'][$rankfield]) && $rankfield < $rankend) {

        $terrainId = (int)$_SESSION['fieldInfo'][$rankfield]['id'];

        $return .= "<div class='fieldSlot' data-id='" . $rankfield . "' data-terrain-id='" . $terrainId . "'>";
        $return .= showField($rankfield, 1);
        $return .= "</div>";

        $rankfield++;
    }

    if ($rankfield < $rankend) {
        $return .= "<div>";
        $return .= "<img src='../assets/images/ajoutChamp.png' alt='acheter un champs' title='Acheter un champs\nPrix : " . getFieldPrice($rankfield, 1) . " chickoins' 
            class='fieldSpace clickable' id='add'>";
        $return .= "</div>";
    }

    $return .= "<span class='material-symbols-outlined arrow fieldSpace' id='forward'>arrow_forward_ios</span>";
    return $return;
}

function showEveryAniaml()
{
    $rankAnimal = 0;
    $return = "";

    foreach ($_SESSION['animalsInfo'] as $animalSpot) {
        $return .= "<div class='fieldSlot' data-id='" . $rankAnimal . "' data-terrain-id='" . $animalSpot['id'] . "'>";
        $return .= showField($rankAnimal, 2);
        $return .= "</div>";
        $rankAnimal++;
    }
    $rankEnd = count($_SESSION['animalsInfo']);
    if ($rankEnd < 8) {
        $return .= "<div>";
        $return .= "<img src='../assets/images/ajoutEnclo.png' alt='acheter un enclo' title='Acheter un enclo\nPrix : " . getFieldPrice($rankEnd, 2) . " chickoins' 
            class='clickable' id='addenclo'>";
        $return .= "</div>";
    }
    return $return;
}

function showField($rankfield, $type)
{
    $return = "";
    if ($type == 1) {
        $field = $_SESSION['fieldInfo'][$rankfield];
    } else if ($type == 2) {
        $field = $_SESSION['animalsInfo'][$rankfield];
    }
    $boost = "\nBoost : aucun";
    if ($field['boost'] == 1) {
        $boost = "\nBoost : engrais naturel";
    } else if ($field['boost'] == -1) {
        $boost = "\nBoost : engrais chimique";
    }

    $etat = "\nVide";
    if ($field['cultureInfo']['nom'] != null) {
        $duree = strtotime($field['cultureInfo']['tempsCulture']) - strtotime("00:00:00");
        $plantele = strtotime(date("Y-m-d H:i:s")) - strtotime($field['dateplante']);
        $progression = ($plantele / $duree) * 100;

        if ($progression >= 100) {
            $etat = "\nTerminé : " . $field['cultureInfo']['nom'];
        } else {
            $etat = "\nEn cours : " . $field['cultureInfo']['nom'];
        }
    }

    $arroseurAuto = "aucun";
    if ($field['arrosageAuto'] == 1) {
        $arroseurAuto = "activé";
    }

    if ($type == 1) {    //c'est un champ
        if (empty($field['arrose'])) { //champ arrosé ou non
            $return .= "<img src='../assets/images/champ_sec.png' alt='champ sec' class='field' title='Champ sec" . $etat . $boost . "\nArroseur Automatique : " . $arroseurAuto . ".'>";
        } else {
            $return .= "<img src='../assets/images/champ_humide.png' alt='champ humide' class='field' title='Champ arrosé" . $etat . $boost . "\nArroseur automatique : " . $arroseurAuto . ".'>";
        }

        $upgradeInterfaceClass = 'upgradePopup';
        if ($field['cultureInfo']['nom'] != null) {
            $upgradeInterfaceClass = 'upgradePopupWithSeed';
            if ($progression < 25) {
                $return .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_0.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            } else if ($progression >= 25 && $progression < 50) {
                $return .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_25.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            } else if ($progression >= 50 && $progression < 75) {
                $return .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_50.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            } else if ($progression >= 75 && $progression < 100) {
                $return .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_75.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed''>";
            } else if ($progression >= 100) {
                $return .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_100.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            }
        }
        $return .= "<div id='upgradeFieldPopUp" . $rankfield . "' class='" . $upgradeInterfaceClass . "'></div>";
        $return .= "<div id='notifUpgradeField" . $rankfield . "'></div>";
    } else if ($type == 2) { //c'est un enclo
        if (empty($field['arrose'])) { //champ arrosé ou non
            $return .= "<img src='../assets/images/enclo_vide.png' alt='Enclo' class='enclo' title='Enclos" . $etat . $boost . "\nDistributeur Automatique : " . $arroseurAuto . ".' >";
        } else {
            $return .= "<img src='../assets/images/enclos_foin.png' alt='Enclo avec du foin' class='enclo' title='Enclos  avec du foin" . $etat . $boost . "\nDistributeur automatique : " . $arroseurAuto . ".' >";
        }
        $upgradeInterfaceClass = 'upgradePopup';
        if ($field['cultureInfo']['nom'] != null) {
            $return .= "<img id='a1' class='animal' src='../assets/images/animaux/" . $field['cultureInfo']['nom'] . ".png' alt='" . $field['cultureInfo']['nom'] . "'>";
            if ($progression >= 50) {
                $return .= "<img id='a2' class='animal' src='../assets/images/animaux/" . $field['cultureInfo']['nom'] . ".png' alt='" . $field['cultureInfo']['nom'] . "'>";
            }
            if ($progression >= 100) {
                $return .= "<img id='a3' class='animal' src='../assets/images/animaux/" . $field['cultureInfo']['nom'] . ".png' alt='" . $field['cultureInfo']['nom'] . "'>";
            }
        }
        $return .= "<div id='upgradeFieldPopUp" . $rankfield . "' class='" . $upgradeInterfaceClass . "'></div>";
        $return .= "<div id='notifUpgradeField" . $rankfield . "'></div>";
    }

    return $return;
}

function showNotifSolde($qte)
{
    $notif = "<section class='notif notifSolde ";
    if ($qte >= 0) {
        $notif = $notif . "confirm'>+";
    } else {
        $notif = $notif . "warning'>";
    }
    $notif = $notif . $qte . " <img src='../assets/images/money.png' alt='chickoins' class='little' >" . "</section>";
    return $notif;
}

function showNotifEco($qte)
{
    $notif = "<section class='notif notifEco ";
    if ($qte >= 0) {
        $notif = $notif . "confirm'>+";
    } else {
        $notif = $notif . "warning'>";
    }
    $notif = $notif . $qte . " <img src='../assets/images/EcoScoreIcone.png' alt='Eco Score' class='little' >" . "</section>";
    return $notif;
}

function showRecolte($qte, $culturename, $idculture)
{
    $notif = "<section class='notif notifStock ";
    if ($qte >= 0) {
        $notif = $notif . "confirm'>+";
    } else {
        $notif = $notif . "warning'>";
    }

    if ($idculture < 100) {
        $notif = $notif . $qte . " <img src='../assets/images/cultures/culture_" . $culturename . ".png' alt='" . $culturename . "' class='little' >" . "</section>";
    } else {
        $notif = $notif . $qte . " <img src='../assets/images/animaux/" . $culturename . ".png' alt='" . $culturename . "' class='little' >" . "</section>";
    }
    return $notif;
}

function showProduct($quantite)
{
    $notif = "<section class='notif notifStock'>";
    foreach ($quantite as $product) {
        $notif = $notif . "<span class='";
        if ($product[1] >= 0) {
            $notif = $notif . "confirm'>+";
        } else {
            $notif = $notif . "warning'>-";
        }
        $notif = $notif . $product[1] . " <img src='../assets/images/animaux/" . $product[0] . ".png' alt='" . $product[0] . "' class='little' >" . "</span>";
    }
    return $notif . "</section>";
}

function showNotif($message)
{
    $notif = "<section class='notif'>" . $message . "</section>";
    return $notif;
}

function getFieldPrice($rankfield, $modifier)
{
    $exposant = pow(($rankfield - 1) / 22, 1.25);
    $price = 25 * pow(5000 / 25, $exposant);
    return round($price * $modifier);
}

function msgError($msg)
{
    return "<span class='error'>$msg</span>";
}

function msgConfirm($msg)
{
    return "<span class='confirm'>$msg</span>";
}

function isFriend($friendId)
{
    if (!empty($_SESSION['friendInfo']) && $_SESSION['friendInfo'] != 1) {
        foreach ($_SESSION['friendInfo'] as $friend) {
            if ($friend['id'] == $friendId) {
                return true;
            }
        }
    }
    return false;
}

function displayFriends($connexions)
{
    $html = "<h2>Vos amis</h2>";
    if (!empty($_SESSION['friendInfo']) && !empty($connexions)) {

        $connected = [];
        $disconneted = [];
        foreach ($_SESSION['friendInfo'] as $friend) {
            $ami = "";
            $ami .= "<div class='friend clickable' data-id='" . $friend['id'] . "'>";
            switch ($connexions[$friend['id']]['isconnected']) {
                case 1:
                    $ami .= "<p class='online connect'></p>";
                    break;
                case 0:
                    $ami .= "<p class='online disconnect'></p>";
                    break;
                default:
                    break;
            }
            $ami .= "<p>" . $friend['pseudo'] . "</p>";
            $ami .= "<p class='decorated'><img src='../../assets/images/money.png' alt='Chikoin' />" . $friend['solde'] . "</p>";
            $ami .= "<p class='decorated'><img src='../../assets/images/niveau.png' alt='Niveau' />Niveau " . $friend['xp'] . "</p>";
            $ami .= "<p class='decorated'><img src='../../assets/images/EcoScoreIcone.png' alt='Score écologique' />" . $friend['indiceEco'] . "/10</p>";
            $ami .= "<p class='clickable' onclick='openInterfaceById(\"messages\"," . $friend['id'] . ", event)'>";
            if (searchNotif($friend['id'], "message")) {
                $ami .= "<img src='../assets/images/message_notif.png' alt='notified' >";
            } else {
                $ami .= "<img src='../assets/images/message.png' alt='message' >";
            }
            $ami .= "</p>";
            $ami .= "</div>";
            switch ($connexions[$friend['id']]['isconnected']) {
                case 1:
                    array_push($connected, $ami);
                    break;
                case 0:
                    array_push($disconneted, $ami);
                    break;
                default:
                    break;
            }
        }
        if (!empty($connected)) {
            $html .= "<div class='container' id='1'>";
            $html .= "<p>En ligne</p>";
            foreach ($connected as $friendCo){
                $html .= $friendCo;
            }
            $html .= "</div>";

        } if (!empty($disconneted)) {
            $html .= "<div class='container' id='0'>";
            $html .= "<p>Hors ligne</p>";
            foreach ($disconneted as $friendDisco){
                $html .= $friendDisco;
            }
            $html .= "</div>";
        }

    } else {
        $html .= "<div id='noFriend'>";
        $html .= "<p>Oups, il semblerais que vous n'ayez pas d'amis pour le moment ^^'</p>";
        $html .= "</div>";
    }
    return $html;
}

function displayDemandes($PDO)
{
    $html = "";
    if (!empty($_SESSION['notifs']['ami']) || !empty($_SESSION['notifs']['attente'])) {
        $html .= "<h2>Demandes d'ami</h2>";
        if (!empty($_SESSION['notifs']['ami'])) {
            foreach ($_SESSION['notifs']['ami'] as $demande) {
                $html .= "<div class='demande' id='d" . $demande['notiforigin'] . "'>";
                $html .= "<p>" . $PDO->getPlayerName($demande['notiforigin'])['playerpseudo'] . " voudrait être votre ami</p>";
                $html .=  "<div class='actions'>";
                $html .= "<p class='clickable accept button' onclick='acceptFriend(" . $demande['notiforigin'] . ")'>Accepter</p>";
                $html .= "<p class='clickable deny button' onclick='denyFriend(" . $demande['notiforigin'] . ")'>Refuser</p>";
                $html .= '</div>';
                $html .= "</div>";
            }
        }
        if (!empty($_SESSION['notifs']['attente'])) {
            foreach ($_SESSION['notifs']['attente'] as $demande) {
                $html .= "<div class='demande' id='d" . $demande['notifid'] . "'>";
                $html .= "<p>" . $PDO->getPlayerName($demande['notiforigin'])['playerpseudo'] . " n'as pas encore répondu</p>";
                $html .= "<div class='actions'>";
                $html .= "<p class='clickable deny button' onclick='undoDemande(" . $demande['notifid'] . "," . $demande['notiforigin'] . ")'>Annuler</p>";
                $html .= '</div>';
                $html .= "</div>";
            }
        }
    }
    return $html;
}

function searchNotif($playerid, $source)
{
    $i = 0;
    while ($i < count($_SESSION['notifs'][$source])) {
        if ($_SESSION['notifs'][$source][$i]['notiforigin'] == $playerid) {
            return true;
        }
        $i++;
    }
    return false;
}

function searchNotifIndice($playerid, $source)
{
    $i = 0;
    while ($i < count($_SESSION['notifs'][$source])) {
        if ($_SESSION['notifs'][$source][$i]['notiforigin'] == $playerid) {
            return $i;
        }
        $i++;
    }
    return -1;
}

function showCultures($PDO)
{
    $cultures = $PDO->getCulture();
    $nbSeed = count($cultures);
    $rankSeed = 0;
    $return = "";

    $return .= "<p>--- Graines ---</p>";
    while ($rankSeed < $nbSeed && $cultures[$rankSeed]['cultureid'] <= $_SESSION['playerInfo']['xp']) {
        $produit = $cultures[$rankSeed];
        $return .= "<img src='../assets/images/cultures/culture_" . $produit['culturename'] . ".png' alt='" .
            $produit['culturename'] . "' class='item clickable' id='" . $produit['culturename'] . "' title='" . ucfirst($produit['culturename']) .
            "\nPrix : " . $produit['cultureprix'] . " chickoins\nRécolte : " . $produit['culturemin'] . " à " . $produit['culturemax'] .
            "\nDurée : " . $produit['culturecultivetime'] . "\nSaison : ";
        switch ($produit['culturesaison']) {
            case 1:
                $return .= "Printemps";
                break;
            case 2:
                $return .= "Eté";
                break;
            case 3:
                $return .= "Automne";
                break;
            case 4:
                $return .= "Hiver";
                break;
            default:
                $return .= "Undefine";
                break;
        }
        $return .= "'>";
        $rankSeed++;
    }
    return $return;
}

function showAnimals($PDO)
{
    $cultures = $PDO->getAnimals();
    $nbSeed = count($cultures);
    $rankSeed = 0;
    $return = "";

    $return .= "<p>--- Animaux ---</p>";
    while ($rankSeed < $nbSeed && $cultures[$rankSeed]['cultureid'] <= $_SESSION['playerInfo']['xp'] + 1000) {
        $produit = $cultures[$rankSeed];
        $return .= "<img src='../assets/images/animaux/" . $produit['culturename'] . ".png' alt='" .
            $produit['culturename'] . "' class='item clickable' id='" . $produit['culturename'] . "' title='" . ucfirst($produit['culturename']) .
            "\nPrix : " . $produit['cultureprix'] . " chickoins\nRécolte : " . $produit['culturemin'] . " à " . $produit['culturemax'] .
            "\nDurée : " . $produit['culturecultivetime'] . "\nSaison : ";
        switch ($produit['culturesaison']) {
            case 1:
                $return .= "Printemps";
                break;
            case 2:
                $return .= "Eté";
                break;
            case 3:
                $return .= "Automne";
                break;
            case 4:
                $return .= "Hiver";
                break;
            default:
                $return .= "Undefine";
                break;
        }
        $return .= "'>";
        $rankSeed++;
    }
    return $return;
}
?>


<?php //fonctions pour la visite
function showEveryFieldPlayerVisited()
{
    $rankfield = $_SESSION['pageField'] * 8;
    $rankend = $rankfield + 8;
    $html = "";

    $html .= "<span id='rankfieldspan'>Champs : " . ($rankfield + 1) . "-" . $rankend . "</span>";
    $html .= "<span class='material-symbols-outlined arrow fieldSpace' id='backward'>arrow_back_ios_new</span>";

    while (isset($_SESSION["visiteInfo"]['fieldInfo'][$rankfield]) && $rankfield < $rankend) {

        $terrainId = (int)$_SESSION["visiteInfo"]['fieldInfo'][$rankfield]['id'];

        $html .= "<div class='fieldSlot' data-id='" . $rankfield . "' data-terrain-id='" . $terrainId . "'>";
        $html .= showFieldPlayerVisited($rankfield, 1);
        $html .= "</div>";

        $rankfield++;
    }

    $html .= "<span class='material-symbols-outlined arrow fieldSpace' id='forward'>arrow_forward_ios</span>";
    return $html;
}

function showEveryAniamlPlayerVisited()
{
    $html = "";
    $rankAnimal = 0;
    foreach ($_SESSION["visiteInfo"]['animalsInfo'] as $animalSpot) {
        $html .= "<div class='fieldSlot' data-id='" . $rankAnimal . "' data-terrain-id='" . $animalSpot['id'] . "'>";
        $html .= showFieldPlayerVisited($rankAnimal, 2);
        $html .= "</div>";
        $rankAnimal++;
    }
    return $html;
}

function showFieldPlayerVisited($rankfield, $type)
{
    $html = "";
    if ($type == 1) {
        $field = $_SESSION["visiteInfo"]['fieldInfo'][$rankfield];
    } else if ($type == 2) {
        $field = $_SESSION["visiteInfo"]['animalsInfo'][$rankfield];
    }
    $boost = "\nBoost : aucun";
    if ($field['boost'] == 1) {
        $boost = "\nBoost : engrais naturel";
    } else if ($field['boost'] == -1) {
        $boost = "\nBoost : engrais chimique";
    }

    $etat = "\nVide";
    if ($field['cultureInfo']['nom'] != null) {
        $duree = strtotime($field['cultureInfo']['tempsCulture']) - strtotime("00:00:00");
        $plantele = strtotime(date("Y-m-d H:i:s")) - strtotime($field['dateplante']);
        $progression = ($plantele / $duree) * 100;

        if ($progression >= 100) {
            $etat = "\nTerminé : " . $field['cultureInfo']['nom'];
        } else {
            $etat = "\nEn cours : " . $field['cultureInfo']['nom'];
        }
    }

    $arroseurAuto = "aucun";
    if ($field['arrosageAuto'] == 1) {
        $arroseurAuto = "activé";
    }

    if ($type == 1) {    //c'est un champ
        if (empty($field['arrose'])) { //champ arrosé ou non
            $html .= "<img src='../assets/images/champ_sec.png' alt='champ sec' class='field' title='Champ sec" . $etat . $boost . "\nArroseur Automatique : " . $arroseurAuto . ".'>";
        } else {
            $html .= "<img src='../assets/images/champ_humide.png' alt='champ humide' class='field' title='Champ arrosé" . $etat . $boost . "\nArroseur automatique : " . $arroseurAuto . ".'>";
        }

        $upgradeInterfaceClass = 'upgradePopup';
        if ($field['cultureInfo']['nom'] != null) {
            $upgradeInterfaceClass = 'upgradePopupWithSeed';
            if ($progression < 25) {
                $html .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_0.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            } else if ($progression >= 25 && $progression < 50) {
                $html .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_25.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            } else if ($progression >= 50 && $progression < 75) {
                $html .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_50.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            } else if ($progression >= 75 && $progression < 100) {
                $html .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_75.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed''>";
            } else if ($progression >= 100) {
                $html .= "<img src='../assets/images/cultures/" . $field['cultureInfo']['nom'] . "_100.png' alt='" . $field['cultureInfo']['nom'] .
                    "' class='seed'>";
            }
        }
        $html .= "<div id='upgradeFieldPopUp" . $rankfield . "' class='" . $upgradeInterfaceClass . "'></div>";
        $html .= "<div id='notifUpgradeField" . $rankfield . "'></div>";
    } else if ($type == 2) { //c'est un enclo
        if (empty($field['arrose'])) { //champ arrosé ou non
            $html .= "<img src='../assets/images/enclo_vide.png' alt='Enclo' class='enclo' title='Enclo" . $etat . $boost . "\nDistributeur Automatique : " . $arroseurAuto . ".' >";
        } else {
            $html .= "<img src='../assets/images/enclos_foin.png' alt='Enclo avec du foin' class='enclo' title='Enclo avec du foin" . $etat . $boost . "\nDistributeur automatique : " . $arroseurAuto . ".' >";
        }
        if ($field['cultureInfo']['nom'] != null) {
            $html .= "<img id='a1' class='animal' src='../assets/images/animaux/" . $field['cultureInfo']['nom'] . ".png' alt='" . $field['cultureInfo']['nom'] . "'>";
            if ($progression >= 50) {
                $html .= "<img id='a2' class='animal' src='../assets/images/animaux/" . $field['cultureInfo']['nom'] . ".png' alt='" . $field['cultureInfo']['nom'] . "'>";
            }
            if ($progression >= 100) {
                $html .= "<img id='a3' class='animal' src='../assets/images/animaux/" . $field['cultureInfo']['nom'] . ".png' alt='" . $field['cultureInfo']['nom'] . "'>";
            }
        }
    }
    return $html;
}

function checkLevelUp()
{
    if ($_SESSION['queteInfo']['levelUp'] == 1) {
        $_SESSION['queteInfo']['levelUp'] = 0;
        return true;
    }
    return false;
}
?>