<?php
session_start();
require_once("../../includes/pdo.php");
require_once("../../includes/utils.php");
global $PDO;

$html = "";
$clear = false;

$reporterId = (int)($_SESSION['playerInfo']['id'] ?? 0);
$reportedId = (int)($_POST['id'] ?? $_GET['id'] ?? $_POST['reportedId'] ?? $_GET['reportedId'] ?? 0);
$reason     = htmlspecialchars(trim((string)($_POST['reason'] ?? $_GET['reason'] ?? 'Signalement')));


if ($_GET['action'] == "addFriend") {
    $PDO->sendNotif($_SESSION['playerInfo']['id'], $_GET['id'], 2);
    $PDO->sendNotif($_GET['id'], $_SESSION['playerInfo']['id'], 3);
    $newNotifs = $PDO->checkNotifType($_SESSION['playerInfo']['id'], 3);
    $_SESSION['notifs']['attente'] = $newNotifs;
    $html .= displayDemandes($PDO);

} else if ($_GET['action'] == "supprFriend") {
    $PDO->removeFriend($_SESSION['playerInfo']['id'], $_GET['id']);
    $i = 0;
    $flag = true;
    while ($i < count($_SESSION['friendInfo']) && $flag) {
        if ($_SESSION['friendInfo'][$i]['id'] == $_GET['id']) {
            array_splice($_SESSION['friendInfo'], $i, 1);
            $flag = false;
        }
        $i++;
    }
    $html .= displayFriends($PDO->getFriendsConnection($_SESSION['playerInfo']['id']));

} else if ($_GET['action'] == "report") {
    try {
        // Simple sécurité pour les tests qui marche pas
        if ($reporterId <= 0) {
            throw new Exception("Vous devez être connecté pour signaler.");
        }
        if ($reportedId <= 0) {
            throw new Exception("Joueur signalé invalide.");
        }

        $ok = $PDO->createReport($reporterId, $reportedId, $reason);
        if ($ok) {
            $PDO->warnPlayer($reportedId);
            $html .= "Signalement envoyé";
        } else {
            $html .= "Impossible d'envoyer le signalement";
        }
    } catch (Throwable $e) {
        $html .= "Erreur : " . $e->getMessage();
    }

} else if ($_GET['action'] == "confirmFriend") {
    $PDO->addFriend($_SESSION['playerInfo']['id'], $_GET['id']);
    $newFriend = $PDO->getPlayerFriendInfo($_GET['id']);
    array_push($_SESSION['friendInfo'], $newFriend);
    $html .= displayFriends($PDO->getFriendsConnection($_SESSION['playerInfo']['id']));
    $iNotif = searchNotifIndice($_GET['id'], "ami");
    if ($iNotif != -1) {
        $PDO->readNotif($_SESSION['notifs']['ami'][$iNotif]['notifid']);
        array_splice($_SESSION['notifs']['ami'], $iNotif, 1);
        $PDO->readNotifByInfos($_GET['id'], $_SESSION['playerInfo']['id'], 3);
    }
    if (empty($_SESSION['notifs']['ami']) && empty($_SESSION['notifs']['demande'])){
        $clear = true;
    }

} else if ($_GET['action'] == "denyFriend") {
    $iNotif = searchNotifIndice($_GET['id'], "ami");
    if ($iNotif != -1) {
        $PDO->readNotif($_SESSION['notifs']['ami'][$iNotif]['notifid']);
        array_splice($_SESSION['notifs']['ami'], $iNotif, 1);
        $PDO->readNotifByInfos($_GET['id'], $_SESSION['playerInfo']['id'], 3);
    }
    if (empty($_SESSION['notifs']['ami']) && empty($_SESSION['notifs']['demande'])){
        $clear = true;
    }

} else if ($_GET['action'] == "undo") {
    $iNotif = searchNotifIndice($_GET['friend'], "attente");
    if ($iNotif != -1) {
        $PDO->readNotif($_GET["id"]);
        array_splice($_SESSION['notifs']['attente'], $iNotif, 1);
        $PDO->readNotifByInfos($_GET['friend'], $_SESSION['playerInfo']['id'], 2);
    }
    if (empty($_SESSION['notifs']['ami']) && empty($_SESSION['notifs']['demande'])){
        $clear = true;
    }
}
echo json_encode(['html' => $html, 'clear' => $clear]);
exit;
