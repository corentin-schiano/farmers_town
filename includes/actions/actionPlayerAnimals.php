<?php
    session_start();
    require_once("../../includes/utils.php");
    require_once("../../includes/pdo.php");
    global $PDO;

    $html = "";
    $changeTuto = false;
    $refresh = false;

    if ($_GET['action'] == "add"){
        $price = getFieldPrice(count($_SESSION['animalsInfo']), 2);
        if ($_SESSION['playerInfo']['solde'] >= $price) {
            $newId = $PDO -> createField($_SESSION['playerInfo']['id'], 2);

            $newField['id'] = $newId;
            $newField['boost'] = 0;                                   //Modifie les données en session
            $newField['arrose'] = null;
            $newField['dateplante'] = null;
            $newField['arrosageAuto'] = null;
            $newField['nivEmploye'] = null;
            $newField['cultureInfo']['id'] = null;
            $newField['cultureInfo']['nom'] = null;
            $newField['cultureInfo']['tempsCulture'] = null;
            $newField['cultureInfo']['min'] = null;
            $newField['cultureInfo']['max'] = null;
            $newField['cultureInfo']['saison'] = null;
            $newField['cultureInfo']['prix'] = null;

            array_push($_SESSION['animalsInfo'], $newField);

            $PDO->removeMoney($_SESSION['playerInfo']['id'], $price);
            $_SESSION['playerInfo']['solde'] += -$price;
            $html .= showNotifSolde(-$price);

            $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "avoir", 0, "chickoins", $_SESSION['queteInfo']['levelUp']);
            $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "posséder", 1, "enclos", $_SESSION['queteInfo']['levelUp']);
            $refresh = checkLevelUp();

        } else {
            $html .= showNotif("Solde insuffisant");
        }
    }

    if($_SESSION['playerInfo']['tutoStep'] == 8){
        $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
        $_SESSION['playerInfo']['tutoStep'] += -1;
        $changeTuto = true;
    }

    $html .= showEveryAniaml();
    echo json_encode(['html' => $html, 'changeTuto' => $changeTuto, 'levelUp' => $refresh]);
    exit;
?>