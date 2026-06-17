<?php
session_start();
require_once("../../includes/pdo.php");

global $PDO;

$search = $PDO->getRecmmandationByPseudo($_SESSION['playerInfo']['id'], $_GET['search']);
if (!empty($search)) {
    foreach ($search as $player) { ?>
            <div class="demande" data-id='<?php echo $player['playerid']; ?>'>
                <p><?php echo $player['playerpseudo']; ?></p>
                <div class="actions">
                    <p class="clickable confirm" onclick="addFriendReco(<?php echo $player['playerid']; ?>, 'addFriend', event)">+</p>
                </div>
            </div>
<?php   }
} else {
    echo "<div class='demande'>Aucune recommendation</div>";
} 

?>
