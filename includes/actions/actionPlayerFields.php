<?php
    session_start();
    require_once("../../includes/utils.php");
    require_once("../../includes/pdo.php");
    global $PDO;

    if (!isset($_SESSION['pageField'])){
        $_SESSION['pageField'] = 0;
    }

    $html = "";
    $changeTuto = "";
    $refresh = false;

    if ($_GET['action'] == "backward"){
        if ($_SESSION['pageField']>0){
            $_SESSION['pageField'] --;
        }
    }

    else if ($_GET['action'] == "forward"){
        if (count($_SESSION['fieldInfo']) >= 16){
            $_SESSION['pageField'] ++;
            if($_SESSION['pageField'] > 2){
                $_SESSION['pageField'] = 2;
            }
        } else if (count($_SESSION['fieldInfo']) >= 8){
            $_SESSION['pageField'] = 1;
        }
    }

    else if ($_GET['action'] == "add"){
        $price = getFieldPrice(count($_SESSION['fieldInfo']), 1);
        if ($_SESSION['playerInfo']['solde'] >= $price) {
            $newId = $PDO -> createField($_SESSION['playerInfo']['id'], 1);

            $newField['id'] = $newId;
            $newField['boost'] = 0;                                   //Modifie les données en session
            $newField['arrose'] = null;
            $newField['dateplante'] = null;
            $newField['arrosageAuto'] = 0;
            $newField['nivEmploye'] = 0;
            $newField['harvestMod'] = 1;
            $newField['cultureInfo']['id'] = null;
            $newField['cultureInfo']['nom'] = null;
            $newField['cultureInfo']['tempsCulture'] = null;
            $newField['cultureInfo']['min'] = null;
            $newField['cultureInfo']['max'] = null;
            $newField['cultureInfo']['saison'] = null;
            $newField['cultureInfo']['prix'] = null;
            $newField['cultureInfo']['harvestMod'] = 1;

            array_push($_SESSION['fieldInfo'], $newField);

            $PDO->removeMoney($_SESSION['playerInfo']['id'], $price);
            $_SESSION['playerInfo']['solde'] += -$price;
            $html .= showNotifSolde(-$price);

            $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "posséder", 1, "champs", $_SESSION['queteInfo']['levelUp']);
            $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "avoir", 0, "chickoins", $_SESSION['queteInfo']['levelUp']);
            $refresh = checkLevelUp();

        } else {
            $html .= showNotif("Solde insuffisant");
        }
    }
    
    $html .= showEveryField();
    echo json_encode(['html' => $html, 'changeTuto' => $changeTuto, 'levelUp' => $refresh]);
    exit;
?>