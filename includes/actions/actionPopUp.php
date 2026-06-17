<?php
    session_start();
    include_once("../utils.php");
    include_once("../pdo.php");
    global $PDO;


if ($_GET['typePopUp'] == "joueur") { ?>
    <div>
        <?php if ($_GET['id'] != $_SESSION['playerInfo']['id']) { ?>
            <button class="button" onclick="openInterfaceById('profil', <?php echo $_GET['id'] ?>, event)">Profil</button>
            <?php
            if ($PDO->isFriend($_GET['id'], $_SESSION['playerInfo']['id'])) { ?>
                <button class='button' onclick="openInterfaceById('messages', <?php echo $_GET['id'] ?>, event)">Message</button>
                <button class='button' onclick="interactPlayer(<?php echo $_GET['id'] ?>, 'supprFriend', event)">Retirer des amis</button>
            <?php } else { ?>
                <button class='button' onclick="interactPlayer(<?php echo $_GET['id'] ?>, 'addFriend', event)">Demande d'ami</button>
            <?php } ?>
            <button class="button" onclick="visite(<?php echo $_GET['id'] ?>)">Visiter</button>
            <button class="button important" onclick="interactPlayer(<?php echo $_GET['id'] ?>, 'report', event)">Signaler</button>
        <?php } else { ?>
            <button class="button" onclick="openInterface('compte', event)">Profil</button>
        <?php } ?>
    </div>

<?php } else if ($_GET['typePopUp'] == "deleteAccount") { ?>
    <div class="form">
        <p>Etes vous sûr de vouloir supprimer votre compte ?</p>

        <a class="button important" href="../game/deleteAccount.php">Oui</a>
        <button class="button" onclick="closePopUp(event)" name="delete" value="no">Non</button>
    </div>

<?php } else if ($_GET['typePopUp'] == "changePseudo") { ?>
    <div class="form">
        <p>Entrez le nouveau pseudo</p>
        <input type="text" id="new-pseudo">
        <p id="errorPseudo" class="important"></p>

        <button onclick="changePseudo(event)" class="button">Confirmer</button>
    </div>

<?php } else if ($_GET['typePopUp'] == "changeEmail") { ?>
    <div class="form">
        <p>Entrez le nouveau mail</p>
        <input id="new-email" type="text">
        <p id="errorEmail" class="imporant"></p>

        <button onclick="changeEmail(event)" class="button">Confirmer</button>
    </div>

<?php } else if ($_GET['typePopUp'] == "changePassword") { ?>
    <div class="form">
        <p>Entrez votre mot de passe actuel</p>
        <input type="password" id="actual-password">
        <p id="errorMdp" class="important"></p>

        <p>Entrez votre nouveau mot de passe (min : 6)</p>
        <input type="password" id="new-password">
        <p id="errorNmdp" class="important"></p>

        <p>Confirmez votre mot de passe</p>
        <input type="password" id="confirm-password">
        <p id="errorConfMdp" class="important"></p>

        <button class="button" onclick="changePassword(event)">Confirmer</button>
    </div>

<?php } ?>