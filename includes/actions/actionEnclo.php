<?php
    session_start();
    header("Content-type: application/json; charset=utf-8");
    require_once("../../includes/utils.php");
    require_once("../../includes/pdo.php");
    global $PDO;
    $encloInfo = $_SESSION['animalsInfo'][$_GET['id']];
    date_default_timezone_set('CET');
    
    $html = "";
    $changeTuto = "";

    if($PDO->getAnimalByName($_GET['item']) != 0){ //l'item étais un animal

        if ($encloInfo['cultureInfo']['nom'] == null){                                     //l'enclo était vide

            $animalId = $PDO -> getAnimalByName($_GET['item']);
            $animal = $PDO -> getAnimals()[(int)(($animalId -1000)/2)];                   //recupère les infos de l'animal placé
            if ($_SESSION['playerInfo']['solde'] >= $animal['cultureprix']){              //le solde est suffisant  
                $PDO->placeAnimal($encloInfo['id'], $_GET['item']);

                $PDO->removeMoney($_SESSION['playerInfo']['id'], $animal['cultureprix']);
                $_SESSION['playerInfo']['solde'] += -$animal['cultureprix'];
                $html = $html.showNotifSolde(-$animal['cultureprix']);
                $now = date("Y-m-d H:i:s");
                $_SESSION['animalsInfo'][$_GET['id']]['dateplante'] = $now;        //Modifie les données en session
                $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['id'] = $animal['cultureid'];
                $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['nom'] = $animal['culturename'];
                $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['tempsCulture'] = $animal['culturecultivetime'];
                $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['min'] = $animal['culturemin'];
                $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['max'] = $animal['culturemax'];
                $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['saison'] = $animal['culturesaison'];
                $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['prix'] = $animal['cultureprix'];

                if($_SESSION['playerInfo']['tutoStep'] == 7){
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
        $PDO->HarvestField($encloInfo['id']);  //retire l'animal

        $_SESSION['animalsInfo'][$_GET['id']]['boost'] = 0;                                   //Modifie les données en session
        $_SESSION['animalsInfo'][$_GET['id']]['arrose'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['dateplante'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['id'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['nom'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['tempsCulture'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['min'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['max'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['saison'] = null;
        $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['prix'] = null;

        checkArrosoirAuto($_SESSION['animalsInfo'][$_GET['id']], $PDO); //Vérifie si il y à un arrosage automatique

    } else if ($_GET['item'] == "foin") {
        if ($encloInfo['arrose'] == null) {
            $PDO->waterAField($encloInfo['id']);   //arrose un champs

            $_SESSION['animalsInfo'][$_GET['id']]['arrose'] = date("Y-m-d H:i:s");
        } else {
            $msg = "Champs déjà arrosé";
            $html = $html.showNotif($msg);
        }
    
    } else if ($_GET['item'] == "steroide"){
        if ($encloInfo['boost'] == 0) {
            if ($_SESSION['playerInfo']['solde'] - 3 >= 0) {
                $PDO->boostField($encloInfo['id'], -1);   //boost un champs (malus chimique)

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
                
                $_SESSION['animalsInfo'][$_GET['id']]['boost'] = -1;                                  //Modifie les données en session
            
            } else {
                $msg = "Solde insuffisant";
                $html = $html.showNotif($msg);
            }
        } else {
            $msg = "Boost déjà actif";
            $html = $html.showNotif($msg);
        }

    } else if ($_GET['item'] == "pomme"){
        if ($encloInfo['boost'] == 0) {
            if ($_SESSION['playerInfo']['solde'] - 3 >= 0) {
                $PDO->boostField($encloInfo['id'], 1);   //boost un champs (bonus naturel)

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
                
                $_SESSION['animalsInfo'][$_GET['id']]['boost'] = 1;                                   //Modifie les données en session
            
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
        if ($encloInfo['cultureInfo']['nom'] != null){
            
            $duree = strtotime($encloInfo['cultureInfo']['tempsCulture']) - strtotime("00:00:00");  //calcul la durée de pousse de la graine
            $plantele = time() - strtotime($encloInfo['dateplante']);                               //calcul le temps écoulé depuis la pante de la graine
            $progression = ($plantele/$duree)*100;

            if ($progression >= 100) {
                $currentStock = $PDO->getTotalStock($_SESSION['playerInfo']['id'], $_SESSION['playerInfo']['xp']);
                if ($currentStock < $_SESSION['playerInfo']['stockMax']) {

                    
                    $recolte = rand($encloInfo['cultureInfo']['min'], $encloInfo['cultureInfo']['max']);
                    if ($encloInfo['boost'] == 1){
                        $recolte = round($recolte)+2;
                    } else if ($encloInfo['boost'] == -1){
                        $recolte = $recolte+5;
                    }
                    if($encloInfo['arrose'] == 1){
                        $recolte = round($recolte * 1.25);
                    }
                    if ($currentStock + $recolte > $_SESSION['playerInfo']['stockMax']){            //vérifie si la limite n'est pas dépassée
                        $recolte = $recolte - ($currentStock + $recolte - $_SESSION['playerInfo']['stockMax']);
                    }

                    $products = $PDO->getProduct($encloInfo['cultureInfo']['id']);
                    $quantite = [];
                    foreach($products as $product){                             //initialise la liste des quantitées
                        array_push($quantite, [$product['culturename'], 0]);
                    }
                    for ($i=0 ; $i<$recolte ; $i++){                            //réparti la récolte par produits
                        $j = rand(0, count($products)-1);
                        $quantite[$j][1]++;
                    }
                    
                    foreach($quantite as $product){
                        $PDO -> addStock($_SESSION['playerInfo']['id'], $product[0], $product[1]);
                        $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "récolter", $product[1], $product[0], $_SESSION['queteInfo']['levelUp']);
                        $_SESSION['stockInfo'][$product[0]]['quantite'] += $product[1];

                    }
                    $html = $html.showProduct($quantite);
                    $PDO->HarvestField($encloInfo['id']);
                    
                    $_SESSION['animalsInfo'][$_GET['id']]['boost'] = 0;                                   //Modifie les données en session
                    $_SESSION['animalsInfo'][$_GET['id']]['arrose'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['dateplante'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['id'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['nom'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['tempsCulture'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['min'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['max'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['saison'] = null;
                    $_SESSION['animalsInfo'][$_GET['id']]['cultureInfo']['prix'] = null;

                    checkArrosoirAuto($_SESSION['animalsInfo'][$_GET['id']], $PDO);

                    if($_SESSION['playerInfo']['tutoStep'] == 6){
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

    $html = $html.showField($_GET['id'], 2);

    echo json_encode(['html' => $html, 'changeTuto' => $changeTuto, 'levelUp' => $refresh]);
    exit;

    function checkArrosoirAuto($encloInfo, $pdo){
        if($encloInfo['arrosageAuto'] == 1){
            $_SESSION['animalsInfo'][$_GET['id']]['arrose'] = date('Y-m-d H:m:s');

            $pdo->waterAField($encloInfo['id']);
        }
    }
?>