<?php
    require_once("../pdo.php");
    require_once("../utils.php");

    session_start();
    global $PDO;

    if(isset($_GET['eventId'])){
        $eventId = $_GET['eventId'];
        switch($eventId){
            case 0: //Pluie / Neige
                if(isset($_SESSION['fieldInfo'])){
                    $fieldId = 0;
                    foreach($_SESSION['fieldInfo'] as $field){
                        var_dump($fieldId);
                        var_dump($_SESSION['fieldInfo'][$fieldId]);
                        if($_SESSION['currentSaison'] != 4){
                            $_SESSION['fieldInfo'][$fieldId]['harvestMod'] = 1.25;
                        }else{
                            $_SESSION['fieldInfo'][$fieldId]['harvestMod'] = 0.85;
                        }
                        $fieldId ++;
                    }
                }
                break;
            case 1: //Corbeau
                if(isset($_SESSION['fieldInfo'])){
                    $nbField = count($_SESSION['fieldInfo']);
                    $fieldAffected = $nbField/4;
                    for($i = 0; $i < $fieldAffected; $i++){
                        $fieldDestroyId = round(rand(0,$nbField));

                        $PDO->HarvestField($_SESSION['fieldInfo'][$fieldDestroyId]['id']);

                        $_SESSION['fieldInfo'][$fieldDestroyId]['boost'] = 0;                               //Modifie les données en session
                        $_SESSION['fieldInfo'][$fieldDestroyId]['arrose'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['dateplante'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['cultureInfo']['id'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['cultureInfo']['nom'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['cultureInfo']['tempsCulture'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['cultureInfo']['min'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['cultureInfo']['max'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['cultureInfo']['saison'] = null;
                        $_SESSION['fieldInfo'][$fieldDestroyId]['cultureInfo']['prix'] = null;

                        if($_SESSION['fieldInfo'][$fieldDestroyId]['arrosageAuto'] == 1){
                            $_SESSION['fieldInfo'][$fieldDestroyId]['arrose'] = date('Y-m-d H:m:s');

                            $PDO->waterAField($_SESSION['fieldInfo'][$fieldDestroyId]);
                        }
                        $_SESSION['fieldInfo']= $PDO->getFieldsInfo($_SESSION['playerInfo']['id']);
                        showField($fieldDestroyId, 1);
                    }
                }
                break;
            case 2: //Secheresse
                if(isset($_SESSION['fieldInfo'])){
                    $fieldId = 0;
                    foreach($_SESSION['fieldInfo'] as $field){
                        if($_SESSION['currentSaison'] != 2){
                            $_SESSION['fieldInfo'][$fieldId]['harvestMod'] = 0.85;
                        }else{
                            $_SESSION['fieldInfo'][$fieldId]['harvestMod'] = 0.50;
                        }
                        $fieldId ++;
                    }
                }
                break;
        }
    }
?>