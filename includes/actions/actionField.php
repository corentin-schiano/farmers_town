<?php
    session_start();
    require_once("../../includes/utils.php");
    require_once("../../includes/pdo.php");
    global $PDO;
    $fieldInfo = $_SESSION['fieldInfo'][$_GET['id']];
    $refresh = 'false';
    date_default_timezone_set('CET');

    $html = "";
    $changeTuto = false;

    if($PDO->getCultureByName($_GET['item']) != 0){ //l'item étais une graine

        if ($fieldInfo['cultureInfo']['nom'] == null){                                     //le champs était vide
            $cultureId = $PDO -> getCultureByName($_GET['item']);
            $culture = $PDO -> getCulture()[$cultureId -1];                                 //recupère les infos de la culture plantée
            if ($_SESSION['playerInfo']['solde'] >= $culture['cultureprix']){              //le solde est suffisant
                $_SESSION['queteInfo'] = $PDO->updateQuest($_SESSION['playerInfo']['id'],"planter",1,$_GET['item'], $_SESSION['queteInfo']['levelUp']);

                $PDO->plantSeed($fieldInfo['id'], $_GET['item']);

                $PDO->removeMoney($_SESSION['playerInfo']['id'], $culture['cultureprix']);
                $_SESSION['playerInfo']['solde'] += -$culture['cultureprix'];
                $html = $html.showNotifSolde(-$culture['cultureprix']);
                $now = date("Y-m-d H:i:s");
                $_SESSION['fieldInfo'][$_GET['id']]['dateplante'] = $now;        //Modifie les données en session
                $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['id'] = $culture['cultureid'];
                $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['nom'] = $culture['culturename'];
                $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['tempsCulture'] = $culture['culturecultivetime'];
                $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['min'] = $culture['culturemin'];
                $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['max'] = $culture['culturemax'];
                $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['saison'] = $culture['culturesaison'];
                $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['prix'] = $culture['cultureprix'];

                if($_SESSION['playerInfo']['tutoStep'] == 10){
                    $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
                    $_SESSION['playerInfo']['tutoStep'] += -1;
                    $changeTuto = true;
                }

            } else {
                $msg = "Solde insuffisant";
                $html = $html.showNotif($msg);
            }
        }

    } else if ($_GET['item'] == "pelle") {
        $PDO->HarvestField($fieldInfo['id']);  //retire la graine

        $_SESSION['fieldInfo'][$_GET['id']]['boost'] = 0;                                   //Modifie les données en session
        $_SESSION['fieldInfo'][$_GET['id']]['arrose'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['dateplante'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['id'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['nom'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['tempsCulture'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['min'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['max'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['saison'] = null;
        $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['prix'] = null;

        checkArrosoirAuto($_SESSION['fieldInfo'][$_GET['id']], $PDO); //Vérifie si il y à un arrosage automatique

    } else if ($_GET['item'] == "arrosoir") {
        if ($fieldInfo['arrose'] == null) {
            $PDO->waterAField($fieldInfo['id']);   //arrose un champs

            $_SESSION['fieldInfo'][$_GET['id']]['arrose'] = date("Y-m-d H:i:s");
        } else {
            $msg = "Champs déjà arrosé";
            $html = $html.showNotif($msg);
        }
    
    } else if ($_GET['item'] == "engrais chimique"){
        if ($fieldInfo['boost'] == 0) {
            if ($_SESSION['playerInfo']['solde'] - 3 >= 0) {
                $PDO->boostField($fieldInfo['id'], -1);   //boost un champs (malus chimique)

                $PDO->removeMoney($_SESSION['playerInfo']['id'], 3);
                $_SESSION['playerInfo']['solde'] += -3;
                $html = $html.showNotifSolde(-3);

                $baisse = 1;
                if ($_SESSION['playerInfo']['indiceEco'] - $baisse < 0){    //vérifie qu'on ne passe pas en dessous de 0 dans l'indice eco
                    $baisse = 0;
                    $_SESSION['playerInfo']['indiceEco'] = 0;
                }
                $PDO->modifyPlayerEco($_SESSION['playerInfo']['id'], -$baisse);
                $_SESSION['playerInfo']['indiceEco'] += -$baisse;
                $html = $html.showNotifEco(-$baisse);
                
                $_SESSION['fieldInfo'][$_GET['id']]['boost'] = -1;                                  //Modifie les données en session
            
            } else {
                $msg = "Solde insuffisant";
                $html = $html.showNotif($msg);
            }
        } else {
            $msg = "Boost déjà actif";
            $html = $html.showNotif($msg);
        }

    } else if ($_GET['item'] == "engrais naturel"){
        if ($fieldInfo['boost'] == 0) {
            if ($_SESSION['playerInfo']['solde'] - 3 >= 0) {
                $PDO->boostField($fieldInfo['id'], 1);   //boost un champs (bonus naturel)

                $PDO->removeMoney($_SESSION['playerInfo']['id'], 5);
                $_SESSION['playerInfo']['solde'] += -5;
                $html = $html.showNotifSolde(-5);

                $augment = 0.25;
                if ($_SESSION['playerInfo']['indiceEco'] + $augment > 10){  //vérifie qu'on ne passe pas au dessus de 10 dans l'indice eco
                    $augment = 0;
                    $_SESSION['playerInfo']['indiceEco'] = 10;
                }
                $PDO->modifyPlayerEco($_SESSION['playerInfo']['id'], $augment);
                $_SESSION['playerInfo']['indiceEco'] += $augment;
                $html = $html.showNotifEco($augment);
                
                $_SESSION['fieldInfo'][$_GET['id']]['boost'] = 1;                                   //Modifie les données en session
            
            } else {
                $msg = "Solde insuffisant";
                $html = $html.showNotif($msg);
            }
        } else {
            $msg = "Boost déjà actif";
            $html = $html.showNotif($msg);
        }
    }

    else if ($_GET['item'] == "faux") {
        if ($fieldInfo['cultureInfo']['nom'] != null){
            $duree = strtotime($fieldInfo['cultureInfo']['tempsCulture']) - strtotime("00:00:00");  //calcul la durée de pousse de la graine
            $plantele = time() - strtotime($fieldInfo['dateplante']);                               //calcul le temps écoulé depuis la pante de la graine
            $progression = ($plantele/$duree)*100;

            if ($progression >= 100) { //Ajouter fonction quete
                $currentStock = $PDO->getTotalStock($_SESSION['playerInfo']['id'], $_SESSION['playerInfo']['xp']);
                if ($currentStock < $_SESSION['playerInfo']['stockMax']) {

                    $recolte = rand($fieldInfo['cultureInfo']['min'], $fieldInfo['cultureInfo']['max']);
                    if ($fieldInfo['boost'] == 1){
                        $recolte = round($recolte)+2;
                    } else if ($fieldInfo['boost'] == -1){
                        $recolte = $recolte+5;
                    }

                    if ($fieldInfo['cultureInfo']['saison'] == $_SESSION['currentSaison']){
                        $recolte = round($recolte * 1.5);
                    }

                    if($fieldInfo['arrose'] == 1){
                        $recolte = round($recolte * 1.25);
                    }

                    $recolte = round($recolte*$fieldInfo['harvestMod']); //Multiplie par le modificateur des events
                    $fieldInfo['harvestMod'] = 1;

                    if ($currentStock + $recolte > $_SESSION['playerInfo']['stockMax']){            //vérifie si la limite n'est pas dépassée
                        $recolte = $recolte - ($currentStock + $recolte - $_SESSION['playerInfo']['stockMax']);
                    }
                    $PDO -> addStock($_SESSION['playerInfo']['id'], $fieldInfo['cultureInfo']['nom'], $recolte);
                    $_SESSION['stockInfo'][$fieldInfo['cultureInfo']['nom']]['quantite'] += $recolte;
                    $_SESSION['queteInfo'] = $PDO->updateQuest($_SESSION['playerInfo']['id'], "récolter", $recolte,$fieldInfo['cultureInfo']['nom'], $_SESSION['queteInfo']['levelUp']);
                    $PDO->HarvestField($fieldInfo['id']);
                    $html = $html.showRecolte($recolte, $fieldInfo['cultureInfo']['nom'], $fieldInfo['cultureInfo']['id']);

                    $_SESSION['fieldInfo'][$_GET['id']]['boost'] = 0;                               //Modifie les données en session
                    $_SESSION['fieldInfo'][$_GET['id']]['arrose'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['dateplante'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['id'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['nom'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['tempsCulture'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['min'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['max'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['saison'] = null;
                    $_SESSION['fieldInfo'][$_GET['id']]['cultureInfo']['prix'] = null;

                    checkArrosoirAuto($_SESSION['fieldInfo'][$_GET['id']], $PDO);

                    if($_SESSION['playerInfo']['tutoStep'] == 9){
                        $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
                        $_SESSION['playerInfo']['tutoStep'] += -1;
                        $changeTuto = true;
                    }
                
                } else {
                    $msg = "Stockage insuffisant";
                    $html = $html.showNotif($msg);
                }
            }
        }
    }
    
    $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "avoir", 0, "chickoins", $_SESSION['queteInfo']['levelUp']);
    $refresh = checkLevelUp();
    
    
    $html = $html.showField($_GET['id'], 1);

    echo json_encode(['html' => $html, 'changeTuto' => $changeTuto, 'levelUp' => $refresh]);
    exit;

    function checkArrosoirAuto($fieldInfo, $pdo){
        if($fieldInfo['arrosageAuto'] == 1){
            $_SESSION['fieldInfo'][$_GET['id']]['arrose'] = date('Y-m-d H:m:s');

            $pdo->waterAField($fieldInfo['id']);
        }
    }
?>