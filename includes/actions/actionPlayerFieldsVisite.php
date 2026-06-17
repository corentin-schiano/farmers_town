<?php
    session_start();
    require_once("../../includes/utils.php");
    require_once("../../includes/pdo.php");
    global $PDO;

    if ($_GET['action'] == "backward"){
        if ($_SESSION['pageField']>0){
            $_SESSION['pageField'] --;
        }
    }

    else if ($_GET['action'] == "forward"){
        if (count($_SESSION["visiteInfo"]['fieldInfo']) >= 16){
            $_SESSION['pageField'] ++;
            if($_SESSION['pageField'] > 2){
                $_SESSION['pageField'] = 2;
            }
        } else if (count($_SESSION["visiteInfo"]['fieldInfo']) >= 8){
            $_SESSION['pageField'] = 1;
        }
    }
    
    $html = showEveryFieldPlayerVisited();
    echo json_encode(['html' => $html]);
    exit;
?>