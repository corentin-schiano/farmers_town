<?php 
    session_start();
    require_once("../../includes/pdo.php");
    require_once("../../includes/utils.php");
    global $PDO;

    $html = "";
    $refresh = false;

    if ($_SESSION['playerInfo']['solde'] >= $_GET['price']){
        $_SESSION['playerInfo']['stockMax'] += 30; 
        $PDO->upgradeStock($_SESSION['playerInfo']['id']); //Ajouter fonction quete
        $PDO->addMoney($_SESSION['playerInfo']['id'], -$_GET['price']); //Ajouter fonction quete
        $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "posséder", 30, "espace de stockage maximum", $_SESSION['queteInfo']['levelUp']);
        
        $html .= showNotifSolde(-$_GET['price']);
        $_SESSION['queteInfo'] = $PDO -> updateQuest($_SESSION['playerInfo']['id'], "avoir", 0, "chickoins", $_SESSION['queteInfo']['levelUp']);
        $refresh = checkLevelUp();
    } else {
        $msg = "Solde insuffisant";
        $html .= showNotif($msg);
    }

    echo json_encode(['html' => $html, 'levelUp' => $refresh]);
    exit;
?>