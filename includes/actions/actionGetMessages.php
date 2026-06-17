<?php 
    session_start();
    header("Content-type: application/json; charset=utf-8");
    require_once("../../includes/pdo.php");
    require_once("../../includes/utils.php");
    global $PDO;

    $html = "";

    $iNotif = searchNotifIndice($_GET['id'], "message");
    if ($iNotif != -1){
        $PDO->readNotif($_SESSION['notifs']['message'][$iNotif]['notifid']);
        array_splice($_SESSION['notifs']['message'], $iNotif, 1);
    }

    $message = $PDO->getMessage($_SESSION['playerInfo']['id'], $_GET['id']);
    if(empty($message)){
        $html .=  "<p id='noMessage'>Vous n'avez pas d'historique de conversation avec cette personne</p>";
    }
    foreach($message as $mess){
        $html .= message1($mess['messageAuthor'],$mess['messageContent']);
    }
    echo json_encode(['html' => $html]);
    exit;

    function message1($authorId, $content){ //fonction pour afficher un message
        if($authorId == $_SESSION['playerInfo']['id']){//Check qui est l'autheur du message
            $class = "messageFromUser";
        }else{
            $class = "messageToUser";
        }
        return "<div class='$class'>$content</div>"; //Met l'id selon l'envoyeur et affiche le contenu, css à faire
    }
?>