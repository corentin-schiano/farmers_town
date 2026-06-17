<?php
    session_start();
    include_once("../../includes/pdo.php");
    ini_set('display_errors', 1);
    error_reporting(E_ALL);

    $friends = $_SESSION['friendInfo'];
    $actual = null;
    if (isset($_GET['id'])){
        foreach($friends as $f){
            if ($f['id']==$_GET['id']){
                $actual = $f;
            }
        }
    }
    global $PDO;

    $connexions = $PDO->getFriendsConnection($_SESSION['playerInfo']['id']);

    $html = "";

$html .= "<section id='message-section' class='contenu-interface'>";
    $html .= "<div id='div-message'>";
    if ($actual) {
        $html .= "<div id='en-tête-message'>";
        $html .= $actual['pseudo']; // <!-- ne pas oubier le bouton signaler -->
        $html .= "</div>";
        //<!-- utilisation de la fonction pour afficher les message, faire un foreach avec le résultat de $pdo->getMesage() -->
        $html .= "<div id='message'></div>";

    } else {
        $html .= "<div id='en-tête-message'></div>";
            $html .= "<div id='message'>";
                $html .= "<p id='noConv'>Ouvrez une discussion</p>";
            $html .= "</div>";
    }

            $html .= "<div id='sendPart'>";
            $html .= "<textarea id='tfSendMessage'></textarea>";
            $html .= "<p class='sendMessageButton clickable' data-id='";
            if ($actual == null) { $html .= "-1"; } else { $html .= $actual['id']; };
            $html .= "'><img src='../../assets/images/money.png' alt='Chikoin' /></p>";
            $html .= "</div>";
        $html .= "</div>";
    $html .= "<div id='liste-amis'>";
        $html .= "<button class='close-btn' onclick='closeInterface()'>✕</button>";
        if($friends != null){
            foreach($friends as $f){
                $html .= displayFriend($f,$actual, $connexions);
            }
        }
    $html .= "</div>";
$html .= "</section>";

$html .= "<script>";
    $html .= "const friends = document.querySelectorAll('.amis');"; //Récupère toute les div 'amis'
    $html .= "const btSend = document.querySelector('.sendMessageButton');"; //Récupère le boutton d'envoie
    $html .= "const tfContentToSend = document.querySelector('#tfSendMessage');"; //Récupère le textarea
    $html .= "const divMessage = document.querySelector('#message');"; //Récupère la div qui contient les messages

    $html .= "divMessage.scrollTop = divMessage.scrollHeight;

   friends.forEach(element => {
        element.addEventListener('click', () => {
            const id = element.dataset.id;
            changeFriendToMessage(id);
        });
    });

    btSend.addEventListener('click', () => {
        const content = tfContentToSend.value.trim();
        const id = btSend.dataset.id;
        if(!(content == '')){
            sendMessage(id, content);
        }
    });

</script>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;


function displayFriend($friend, $friendInfo, $connexions){
    $return = "";
    if ($friendInfo == null){
        $idFriendSelect = -1;
    } else {
        $idFriendSelect = $friendInfo['id'];
    }

    if($friend['id'] == $idFriendSelect){
        $return .= "<div class='amis clickable' id='selected' data-id='".$friend['id']."'> ";
        if ($connexions[$friend['id']]['isconnected'] == 1){
            $return .= "<p class='online connect'></p>";
        } else {
            $return .= "<p class='online disconnect'></p>";
        }
        $return .= $friend['pseudo']."</div>";
    } else {
        $return .= "<div class='amis clickable";
        if(searchNotif($friend['id'])) { $return .= "notifier"; }
        $return .= "'data-id='".$friend['id']."'>";
        if ($connexions[$friend['id']]['isconnected'] == 1){
            $return .= "<p class='online connect'></p>";
        } else {
            $return .= "<p class='online disconnect'></p>";
        }
        $return .= $friend['pseudo']."</div>";
    }
    return $return;
}

    function searchNotif($playerid){
        $i = 0;
        while($i < count($_SESSION['notifs']['message'])) {
            if ($_SESSION['notifs']['message'][$i]['notiforigin'] == $playerid){
                return true;
            }
            $i++;
        }
        return false;
    }