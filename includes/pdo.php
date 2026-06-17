<?php
class Mypdo
{
    private $bddLink;

    /**
     * Retourne l'objet PDO pour des requêtes personnalisées
     * @return PDO
     */
    public function getBddLink()
    {
        return $this->bddLink;
    }

    function __construct()
    {
        try { //'mysql:host=165.227.148.77;port=3306;dbname=farmerstown', 'farmer', 'FarmersTown'
            //$this->bddLink = new PDO('mysql:host=localhost;dbname=sae_s3-4', 'root', '');
            //lien vers la bdd iut('mysql:host=iutdoua-web.univ-lyon1.fr;dbname=p2400183', 'p2400183', '756130')
            $this->bddLink = new PDO('mysql:host=db;port=3306;dbname=farmerstown', 'farmer', 'FarmersTown');
            $this->bddLink->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->ensureAdminSchema(); // Ajoute les tables/colonnes nécessaires au panel admin (si manquantes)
        } catch (PDOException $e) {
            die('Erreur PDO : ' . $e->getMessage());
        } catch (Exception $e) {
            die('Erreur général : ' . $e->getMessage());
        }
        date_default_timezone_set('CET');
    }

    /**
     * @param string $email, l'email du joueur
     * @param string $pseudo, le pseudo du joueur
     * @param string $password, le mot de passe du joueur non haché
     *
     * @return int 0 si une erreur est survenu lors de la création du joueur dans la base de donnée
     * @return mixed $loadPlayerInfo(playerId) les informations du joueur (pour connexion direct après l'inscription)
     *
     * Crée un joueur dans la base de donnée, hache le mot de passe dans la bdd
     */
    function createPlayer($email, $pseudo, $password)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT); //Hash le mot de passe
        if (!$res = $this->bddLink->prepare("INSERT INTO player(playerpseudo, playeremail, playermdp, playersolde, playerindiceeco, playerstockmax, playerxp, playercreationdate, playersignalement, playerplayingtime, playerlastonline, playeradmin, playertutostep, isconnected)
        VALUES(?,?,?,10,'8.00',20,1, ?, 0,TIMESTAMP(0), ?, 0, 10, 0)")) { // NOW() donne l'heure actuel, MAIS UTC ET COMME Y A DES GENS QUI DISE 'OUI MAIS CA MARCHE SUR MON PC' bah j'ai mis en CET comme ça ça marche partout
            return -1;
        }

        $res->execute([$pseudo, $email, $hash, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);

        $playerid = $this->bddLink->lastInsertId();
        if ($playerid == -1 || $this->createField($playerid, 1) == -1 || $this->createField($playerid, 2) == -1 || $this->createStock($playerid) == -1 || $this->createPlayerQuest($playerid, 0) == -1) {
            return -1;
        }

        return $this->loadPlayerInfo($playerid); //renvoie une array de toutes les infos du joueurs qui vient d'être créer
    }

    /**
     * @param int $playerid
     *
     * crée un champ à un joueur
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int l'id du champ si l'action à bien été effectuer
     */
    function createField($playerId, $type)
    {
        if (!$res = $this->bddLink->prepare("INSERT INTO terrain(terrainboost, terraintype) VALUES(0, ?)")) {
            return 0;
        }
        $res->execute([$type]);
        if ($res < 1) {
            return -1;
        }
        $id = $this->bddLink->lastInsertId(); //id du champ qui vient d'être crée
        if (!$res = $this->bddLink->prepare("INSERT INTO estpossede(estpossedeidchamp, estpossedeidplayer) VALUES ($id , $playerId)")) {
            return 0;
        }
        $res->execute();
        if ($res < 1) {
            return -1;
        }
        if (!$res = $this->bddLink->prepare("SELECT MAX(estpossedeidchamp) FROM estpossede WHERE estpossedeidplayer = ?")) {
            return 0;
        }
        $res->execute([$playerId]);
        return $res->fetch(PDO::FETCH_COLUMN);
    }

    /**
     * @param int $playerid
     *
     * crée un stock à un joueur pour chaque culture
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectuer
     */
    function createStock($playerId)
    {
        $cultures = $this->getCulture();
        foreach ($cultures as $culture) {
            $cultureId = $culture['cultureid'];
            if (!$res = $this->bddLink->prepare("INSERT INTO stock(playerid, cultureid, quantite) VALUES ($playerId, $cultureId, 0)")) {
                return 0;
            }
            $res->execute();
            if ($res < 1) {
                return -1;
            }
        }

        $products = $this->getProducts();
        foreach ($products as $product) {
            $cultureId = $product['cultureid'];
            if (!$res = $this->bddLink->prepare("INSERT INTO stock(playerid, cultureid, quantite) VALUES ($playerId, $cultureId, 0)")) {
                return 0;
            }
            $res->execute();
            if ($res < 1) {
                return -1;
            }
        }

        return 1;
    }

    /**
     * @param string $email, l'email du joueur
     * @param string $password, le mot de passe du joueur non haché
     *
     * @return int -1 si une erreur est survenu lors de la requête sql
     * @return int 0 si mot de passe faux
     * @return mixed $une array des informations du joueur si le mot de passe correspond à l'email
     */
    function checkPLayerInfo($email, $password)
    {
        if (!$res = $this->bddLink->prepare("SELECT playermdp, playerid FROM player WHERE playeremail = ?")) {
            return -1;
        }
        $res->execute([$email]);
        $ligne = $res->fetch(PDO::FETCH_ASSOC);

        if ($ligne) {
            if (password_verify($password, $ligne['playermdp'])) { //Si le mdp correspond renvoie les infos du joueur
                // Vérifie si le joueur est banni
                $ban = $this->isPlayerBanned($ligne['playerid']);
                if ($ban) {
                    return ['ban' => $ban];
                }

                $this->loadOfflineProduction($ligne['playerid']);
                $this->reloadLastOnline($ligne['playerid']);
                return $this->loadPlayerInfo($ligne['playerid']);
            } else return 0;
        } else {
            return 0;
        }
    }

    /**
     * pour chaque terrain qui est un champ et qui appartient au joueur
     * 'terrainInfo' => array('id','boost', 'arrose', 'cultureInfo' => array('id', 'nom', 'tempsCulture', 'min', 'max', 'culturesaison'))
     *
     * @param int $playerId id du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return mixed $fieldInfo une array de toute les infos des champs appartenant au joueur
     */
    function getFieldsInfo($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT t.*, c.*, ec.dateplante FROM terrain t 
        JOIN estpossede ep ON ep.estpossedeidplayer = ? 
        LEFT JOIN estcultive ec ON ec.estcultiveterrainid = t.terrainid 
        LEFT JOIN culture c ON c.cultureid = ec.estcultivecultureid
        WHERE ep.estpossedeidchamp = t.terrainid AND t.terraintype = 1")) {
            return 0;
        }
        $res->execute([$playerId]);
        $fieldInfo = [];
        $i = 0;
        foreach ($res as $ligne) {
            $fieldInfo[$i] = [
                'id' => $ligne['terrainid'],
                'boost' => $ligne['terrainboost'],
                'arrose' => $ligne['terrainarrose'],
                'dateplante' => $ligne['dateplante'],
                'arrosageAuto' => $ligne['terrainarrosageauto'],
                'nivEmploye' => $ligne['terrainemployeniv'],
                'harvestMod' => $ligne['terrainharvestmod'],
                'cultureInfo' => ['id' => $ligne['cultureid'], 'nom' => $ligne['culturename'], 'tempsCulture' => $ligne['culturecultivetime'], 'min' => $ligne['culturemin'], 'max' => $ligne['culturemax'], 'saison' => $ligne['culturesaison'], 'prix' => $ligne['cultureprix']]
            ];
            $i++;
        }
        return $fieldInfo;
    }

    /**
     * pour chaque terrain qui est un enclo et qui appartient au joueur
     * 'terrainInfo' => array('id','boost', 'arrose', 'cultureInfo' => array('id', 'nom', 'tempsCulture', 'min', 'max', 'culturesaison'))
     *
     * @param int $playerId id du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return mixed $animalInfo une array de toute les infos des champs appartenant au joueur
     */
    function getAnimalsInfo($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT t.*, c.*, ec.dateplante FROM terrain t 
        JOIN estpossede ep ON ep.estpossedeidplayer = ? 
        LEFT JOIN estcultive ec ON ec.estcultiveterrainid = t.terrainid 
        LEFT JOIN culture c ON c.cultureid = ec.estcultivecultureid
        WHERE ep.estpossedeidchamp = t.terrainid AND t.terraintype = 2")) {
            return 0;
        }
        $res->execute([$playerId]);
        $animalInfo = [];
        $i = 0;
        foreach ($res as $ligne) {
            $animalInfo[$i] = [
                'id' => $ligne['terrainid'],
                'boost' => $ligne['terrainboost'],
                'arrose' => $ligne['terrainarrose'],
                'dateplante' => $ligne['dateplante'],
                'arrosageAuto' => $ligne['terrainarrosageauto'],
                'nivEmploye' => $ligne['terrainemployeniv'],
                'cultureInfo' => ['id' => $ligne['cultureid'], 'nom' => $ligne['culturename'], 'tempsCulture' => $ligne['culturecultivetime'], 'min' => $ligne['culturemin'], 'max' => $ligne['culturemax'], 'saison' => $ligne['culturesaison'], 'prix' => $ligne['cultureprix']]
            ];
            $i++;
        }
        return $animalInfo;
    }

    /**
     * @param int $playerId id du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectuer
     *
     * Supprime les données su joueur et ses terrains de la base de donnée
     */
    function deleteAccount($playerId)
    {
        $fieldInfo = $this->getFieldsInfo($playerId); //Récupère les information des champs liés au joueur

        $res = $this->bddLink->prepare("DELETE FROM terrain WHERE terrainid = ?");
        foreach ($fieldInfo as $field) {
            $res->execute([$field["id"]]); //Supprime les champ un à un dans la bdd
        }

        if (!$res = $this->bddLink->prepare("DELETE FROM quete WHERE queteplayerid = ?")) {
            return 0;
        }
        $res->execute([$playerId]);

        if (!$res = $this->bddLink->prepare("DELETE FROM notifications WHERE playerid = ? OR notiforigin = ?")) {
            return 0;
        }
        $res->execute([$playerId, $playerId]);

        if (!$res = $this->bddLink->prepare("DELETE FROM player WHERE playerid = ?")) {
            return 0;
        }
        $res->execute([$playerId]);
        if ($res < 1) {
            return -1;
        }
        return 1;
    }

    /**
     * @param int $playerId id du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return string
     *
     * Supprime les données su joueur et ses terrains de la base de donnée
     */
    function getPlayerName($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT playerpseudo FROM player WHERE playerid = ?")) {
            return 0;
        }
        $res->execute([$playerId]);
        return $res->fetch();
    }

    /**
     * Structure des données sorties :
     * array(
     * 'playerInfo' => array('id', 'pseudo' , 'email', 'solde', 'indiceEco', 'stockMax', 'xp', 'creationDate', 'signalement', 'playingTime', 'admin')
     * 'fieldInfo' => getFieldsInfo($ligne['playerid'])
     * 'friendInfo' => getfriendInfo($ligne['playerid'])
     * 'stockInfo' => getStockInfo($ligne['playerid']));
     *
     * @param int $idPlayer, id du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return mixed $playerInfo, une array contenant toutes les informations du joueur sauf le mot de passe
     */
    function loadPlayerInfo($idPlayer)
    { //renvoie 0 si erreur lors de la requête sql, sinon renvoie toute les infos joueur sauf le mot de passe SELECT A MODIF (est-ce pertinent de prendre les info des amis ici ?)
        if (!$res = $this->bddLink->prepare("SELECT 
        p.playerid, p.playerpseudo, p.playeremail, p.playersolde, p.playerindiceeco, p.playerstockmax, p.playerxp, p.playercreationdate, p.playersignalement, p.playerplayingtime, p.playerlastonline, p.playeradmin, p.playertutostep, p.isconnected, p.volumeplayer,
        a.estamiid, a.playerid1 AS ami_playerid1, a.playerid2 AS ami_playerid2
        FROM player p
        LEFT JOIN estami a ON (a.playerid1 = p.playerid OR a.playerid2 = p.playerid)
        WHERE p.playerid = ?")) {
            return 0;
        }
        $res->execute([$idPlayer]);
        $ligne = $res->fetch(PDO::FETCH_ASSOC);
        return array(
            'playerInfo' => array(
                'id' => $ligne['playerid'],
                'pseudo' => $ligne['playerpseudo'],
                'email' => $ligne['playeremail'],
                'solde' => $ligne['playersolde'],
                'indiceEco' => $ligne['playerindiceeco'],
                'stockMax' => $ligne['playerstockmax'],
                'xp' => $ligne['playerxp'],
                'creationDate' => $ligne['playercreationdate'],
                'signalement' => $ligne['playersignalement'],
                'playingTime' => $ligne['playerplayingtime'],
                'lastOnline' => $ligne['playerlastonline'],
                'admin' => $ligne['playeradmin'],
                'tutoStep' => $ligne['playertutostep'],
                'isconnected' => $ligne['isconnected'],
                'volume' => $ligne['volumeplayer']
            ),
            'fieldInfo' => $this->getFieldsInfo($ligne['playerid']),
            'animalsInfo' => $this->getAnimalsInfo($ligne['playerid']),
            'friendInfo' => $this->getPlayerFriends($ligne['playerid']),
            'stockInfo' => $this->getStockInfo($ligne['playerid'], $ligne['playerxp']),
            'queteInfo' => $this->getPlayerQuests($ligne['playerid']),
            'currentSaison' => $this->getSaison()['saisonid'],
            'notifs' => $this->checkNotif($ligne['playerid'])
        );
    }

    /**
     * Structure des données sorties :
     * array(
     * 'playerInfo' => array('id', 'pseudo' , 'email', 'solde', 'indiceEco', 'stockMax','xp', 'creationDate', 'signalement', 'playingTime', 'admin', 'isconneted')
     *
     * @param int $idPlayer, id du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return mixed $playerInfo, une array contenant toutes les informations du joueur sauf le mot de passe
     */
    function loadPlayerInfoLight($idPlayer)
    { //renvoie 0 si erreur lors de la requête sql, sinon renvoie toute les infos joueur sauf le mot de passe SELECT A MODIF (est-ce pertinent de prendre les info des amis ici ?)
        if (!$res = $this->bddLink->prepare("SELECT 
        p.playerid, p.playerpseudo, p.playeremail, p.playersolde, p.playerindiceeco, p.playerstockmax, p.playerxp, p.playercreationdate, p.playersignalement, p.playerplayingtime, p.playerlastonline, p.playeradmin, p.isconnected
        FROM player p
        WHERE p.playerid = ?")) {
            return 0;
        }
        $res->execute([$idPlayer]);
        $ligne = $res->fetch(PDO::FETCH_ASSOC);
        return array('playerInfo' => array(
            'id' => $ligne['playerid'],
            'pseudo' => $ligne['playerpseudo'],
            'email' => $ligne['playeremail'],
            'solde' => $ligne['playersolde'],
            'indiceEco' => $ligne['playerindiceeco'],
            'stockMax' => $ligne['playerstockmax'],
            'xp' => $ligne['playerxp'],
            'creationDate' => $ligne['playercreationdate'],
            'signalement' => $ligne['playersignalement'],
            'playingTime' => $ligne['playerplayingtime'],
            'lastOnline' => $ligne['playerlastonline'],
            'admin' => $ligne['playeradmin'],
            'isconnected' => $ligne['isconnected']
        ));
    }

    /**
     * @param int $playerId id du joueur
     * @param string $password mot de passe actuel
     * @param string $newPassWord noueveau mot de passe
     *
     * @return int -1 si la requête n'a pas abouti (problème d'id du joueur)
     * @return int 0 si $password ne correspond pas au mot de passe actuel
     * @return int 2 si le nouveau mot de passe correspond à l'ancien
     * @return int 1 si le changement c'est bien opérer
     *
     * Permet de changer le mot de passe du joueur en paramètre si le mot de passse en paramètre correspond à l'actuel
     * et que le nouveau mot de passe n'est pas le même que l'ancien
     */
    function changePassword($playerId, $password, $newPassWord)
    {
        if (!$res = $this->bddLink->prepare("SELECT playermdp FROM player WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$playerId]);
        $ligne = $res->fetch(PDO::FETCH_ASSOC);
        if (!password_verify($password, $ligne['playermdp'])) { //Vérifie si le mdp mis correspond à l'ancien
            return 0;
        }
        if (password_verify($newPassWord, $ligne['playermdp'])) { //Vérifie si le nouveau mdp est le même que l'ancien
            return 2;
        }
        if (!$res = $this->bddLink->prepare("UPDATE player SET playermdp = ? WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([password_hash($newPassWord, PASSWORD_DEFAULT), $playerId]);
        return 1;
    }

    /**
     * @param int $playerId id du joueur
     * @param string $newPseudo nouveau pseudo du joueur
     *
     * @return int 1 si erreur lors de la requête sql
     * @return int 0 si l'action à bien été effectué
     *
     * Change le pseudo du joueur en paramètre
     */
    function changePseudo($playerId, $newPseudo)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playerpseudo = ? WHERE playerid = ?")) {
            return 0;
        }
        $res->execute([$newPseudo, $playerId]);
        return 1;
    }

    /**
     *
     * @param int $playerId
     * @param string $newEmail
     *
     * @return int 1 si l'action à bien été effectué
     * @return int -1 si l'erreur vient de la requête sql
     *
     */
    function changeEmail($playerId, $newEmail)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playeremail = ? WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$newEmail, $playerId]);
        return 1;
    }

    /**
     * @param int $playerId
     *
     * @return int 1 si l'action à bien été effectué
     * @return int -1 si l'erreur vient de la requête sql
     * Actualise le status du joueur comme connecté
     */
    function connect($playerId)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET isconnected = 1 WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$playerId]);
        return 1;
    }

    /**
     * @param int $playerId
     *
     * @return int 1 si l'action à bien été effectué
     * @return int -1 si l'erreur vient de la requête sql
     * Actualise le status du joueur comme déconnecté
     */
    function disconnect($playerId)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET isconnected = 0 WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$playerId]);
        return 1;
    }

    /**
     * @param mixed $playerInfo
     * @return string
     */
    private function calcPlayTime($playerInfo)
    {
        $pt = array_map('intval', explode(':', $playerInfo['playingTime'])); //Divise l'array HH:MM:SS
        $playingTime = $pt[0] * 3600 + $pt[1] * 60 + $pt[2]; //Converti en seconde le temp

        $diff = time() - strtotime($playerInfo['lastOnline']); //Calcule la différence

        $total = $playingTime + $diff; //Rajoute le total (en seconde)

        $newPlayingTime = sprintf( //Remet en format HH:MM:SS
            '%02d:%02d:%02d',
            floor($total / 3600),
            floor(($total % 3600) / 60),
            $total % 60
        );
        return $newPlayingTime;
    }

    /**
     * @param array $playerInfo une array des info du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectué
     *
     * Sauvegarde les informations directement liées au joueur
     */
    function saveProfil($playerInfo)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player
        SET playerindiceeco = ?, playerstockmax = ?, playerxp = ?, playersignalement = ?, playerplayingtime = ?, playerlastonline = ? WHERE playerid = ?")) {
            return 0;
        }

        $newPlayingTime = $this->calcPlayTime($playerInfo);

        $res->execute([$playerInfo['indiceEco'], $playerInfo['stockMax'], $playerInfo['xp'], $playerInfo['signalement'], $newPlayingTime, date('Y-m-d H:i:s'), $playerInfo['id']]);
        return 1;
    }

    private function reloadLastOnline($playerId)
    {
        if (!$res = $this->bddLink->prepare('SELECT playerlastonline FROM player WHERE playerid = ?')) {
            return -1;
        }
        $res->execute([$playerId]);
        $lastonline = $res->fetch(PDO::FETCH_ASSOC);

        if (!$res = $this->bddLink->prepare('UPDATE player SET playerlastonline = ? WHERE playerid = ?')) {
            return -1;
        }
        $res->execute([date('Y-m-d H:i:s'), $playerId]);
        return $lastonline;
    }

    // Calcule la diff entre aujourd'hui et la dernière co, puis sur chaque terrain, regarder si culture, si culture, calculer cbn on pu pousser entre-temps, ajouter au stock la prod
    // Prod selon niv de l'employé (si stagiaire alors minimal etc...) et débiter le salaire des employé (pas en dessous de 0 mais à voir comment gérer)
    public function loadOfflineProduction($playerId)
    { /////// METTTRE DANNS UNE FONCTION LE TRUC QUI RÉCUPèRE LA DIFF2RENCE ENTRE DEUX DATE ET LA TRANSFORME EN TIME ///////
        $info = $this->loadPlayerInfo($playerId);
        $tempshorsLigne = time() - strtotime($info['playerInfo']['lastOnline']);
        $currentStock = $this->getTotalStock($info['playerInfo']['id'], $info['playerInfo']['xp']); //Récupère la quantité total de plante en stock

        /*$pt = array_map('intval', explode(':', $tempshorsLigne)); //Divise l'array HH:MM:SS
        var_dump($pt);
        $tempshorsLigne = $pt[0] * 3600 + $pt[1] * 60 + $pt[2]; //Converti en seconde le temp*/

        $timeBank = 0;

        $fieldRecolte = [];

        foreach ($info['fieldInfo'] as $field) {
            $recolte = 0;
            $cultureId = $field['cultureInfo']['id'];
            if ($field['nivEmploye'] > 0 && !($field['cultureInfo']['id'] == null)) { //Si il y à amélioration (employé)

                switch ($field['nivEmploye']) { //récolte selon le niveau de l'employé
                    case 5:
                        $recolte += 1;
                    case 4:
                        $recolte += 1;
                    case 3:
                        $recolte += 1;
                    case 2:
                        $recolte += 1;
                    case 1:
                        $recolte += 1;
                        break;
                }
                if ($field['nivEmploye'] >= 3) {  //Si employé d'un certain niv alors met engrais naturel, n'affecte pas le score écologique
                    $recolte = $recolte + 2;
                }

                if ($field['cultureInfo']['saison'] == $info['currentSaison']) { //Si bonne saison
                    $recolte = round($recolte * 1.5);
                }

                if (isset($fieldRecolte[$cultureId]['recolte'])) {
                    $fieldRecolte[$cultureId]['recolte'] += $recolte;
                } else {
                    $tempCultureTime = $field['cultureInfo']['tempsCulture'];   //Récupère le temps de pousse de la culture
                    $pt = array_map('intval', explode(':', $tempCultureTime));
                    $cultureTimeSecond = $pt[0] * 3600 + $pt[1] * 60 + $pt[2];  //Passe le temps de pousse en seconde

                    $fieldRecolte[$cultureId] = ['recolte' => $recolte, 'time' => $cultureTimeSecond, 'nextTime' => $cultureTimeSecond, 'nom' => $field['cultureInfo']['nom'], 'arroseurAuto' => $field['arrosageAuto'], 'arrose' => 1]; //Crée un array pour chaque type de culture la quantité récupéré en combinant tout les champs
                }
            }
        }

        while (True) {
            $nextIndex = array_key_first($fieldRecolte); //Premier index de $fieldRecolte
            if ($nextIndex === null) break; // Si aucun champs auto

            foreach ($fieldRecolte as $i => $recolte) {
                if ($recolte['nextTime'] < $fieldRecolte[$nextIndex]['nextTime']) {
                    $nextIndex = $i;
                }
            }

            $next = &$fieldRecolte[$nextIndex];

            if ($next['time'] <= 0) break; //Sécurité anti-boucle infini
            if ($timeBank + $next['time'] > $tempshorsLigne) break; //Sécurité anti-boucle infini

            $qte = $next['recolte']; //Récupère la quantité récolté

            if ($next['arrose'] == 1) {
                $qte = round($qte * 1.25);  //Si champs arrosé
            }

            $capRestante = $info['playerInfo']['stockMax'] - $currentStock; //Prend le capacité restante
            if ($capRestante <= 0) break; // stock plein

            if ($qte > $capRestante) $qte = $capRestante; //Si pas asser d'espace, remplir à 100%

            $this->addStock($playerId, $next['nom'], $qte); //Ajout la  quantité au stock
            $currentStock += $qte;

            $next['nextTime'] += $next['time']; //Augmente le temps de la prochaine récolte
            $timeBank += $next['time']; //Monte le temps dans timeBank

            if ($next['arroseurAuto'] != 1) { //Si pas d'arrosage automatique
                $next['arrose'] = 0; //Retire l'arrosage de la culture (oui mais je sais pas comment faire mieux)
            }
        }
    }

    /**
     * @param array $fieldinfo une array des information d'un champ
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectué
     *
     * Sauvegarde l'état actuelle du champs en paramètre
     */
    function saveField($fieldInfo)
    {
        if (!$res = $this->bddLink->prepare("UPDATE terrain(terrainboost, terrainarrose) SET terrainboost = ?, terrainarrose = ? WHERE terrainid = ?")) {
            return 0;
        }
        $res->execute([$fieldInfo['boost'], $fieldInfo['arrose'], $fieldInfo['id']]);
        return 1;
    }

    /**
     * + de vérif à faire (Le champ était-il déjà arrosé, asser d'argent ?)
     * @param int $fieldId id du champ
     *
     * Met la date d'arrosage du champ à l'instant t
     */
    function waterAField($fieldId)
    {
        if (!$res = $this->bddLink->prepare("UPDATE terrain SET terrainarrose = ? WHERE terrainid = ?")) {
            return 0;
        }
        $res->execute([date('Y-m-d H:i:s'), $fieldId]);
        return 1;
    }

    /**
     * @param int $idPlayer id du joueur
     * @param int $qte quantité d'argent à ajouter
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectué
     *
     * Permet d'ajouter de l'argent au solde du joueur
     */
    function addMoney($idPlayer, $qte)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playersolde = playersolde + ? WHERE playerid = ?")) {
            return 0;
        }
        $res->execute([$qte, $idPlayer]);
        return 1;
    }

    /**
     * @param int $idPlayer id du joueur
     * @param int $qte quantité d'argent à retirer
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectué
     *
     * Permet de retirer l'argent du solde du joueur
     */
    function removeMoney($idPlayer, $qte)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playersolde = playersolde - ? WHERE playerid = ?")) {
            return 0;
        }
        $res->execute([$qte, $idPlayer]);
        return 1;
    }

    /**
     * @param int $playerId id du joueur
     * @param array $cultureId id de la culture vendu
     * @param int $qte quantité vendu
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectué
     *
     * Retire la quantité vendu du stock du joueur et lui rajoute l'argent gagné, envoie les info de vente au
     * programme qui gère l'économie
     */
    function sell($playerId, $cultureId, $qte)
    {
        if (!$res = $this->bddLink->prepare("")) {
            return 0;
        }
        return 1;
    }

    /**
     * @param int $playerId id du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return int 1 si l'action à bien été effectué
     *
     * augmente de 1 le nombre de signalement du joueur en paramètre
     */
    function warnPlayer($playerId)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playersignalement = playersignalement + 1 WHERE playerid = ?")) {
            return 0;
        }
        $res->execute([$playerId]);
        return 1;
    }

    /**
     * Crée un signalement en db
     *
     * @param int $reportedId L'id de la personne signalé
     * @param int $reporterId L'id du joueur qui signale (optionnel)
     * @param string $reason La raison du signalement
     *
     * @return int 1 en cas de succès, 0 ou -1 en cas d'échec
     */
    public function createReport(int $reporterId, int $reportedId, string $reason): bool
    {
        if ($reporterId <= 0 || $reportedId <= 0) {
            throw new Exception("IDs invalides");
        }
        if ($reporterId === $reportedId) {
            throw new Exception("Auto-signalement interdit");
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new Exception("Raison vide");
        }

        $sql = "INSERT INTO signalement
            (reporter_playerid, reported_playerid, reason, status, created_at)
            VALUES (?, ?, ?, 'open', NOW())";

        $stmt = $this->bddLink->prepare($sql);
        $stmt->execute([$reporterId, $reportedId, $reason]);

        return $stmt->rowCount() === 1;
    }

    function isPlayerBanned($playerId){
        if (!$res = $this->bddLink->prepare("SELECT reason, duration_hours, banned_until FROM ban_history 
                WHERE playerid = ? and created_at = (SELECT MAX(created_at) FROM ban_history WHERE playerid = ?)")) {
            return -1;
        }
        $res->execute([$playerId, $playerId]);

        $ban = $res->fetch(PDO::FETCH_ASSOC);

        if (!$ban) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $banUntil = date($ban['banned_until']);

        if ($banUntil < $now) {
            return false;
        }

        return $ban;
    }


    /**
     * @param String $playerPseudo pseudo à vérifier
     *
     * @return int 0 si le pseudo existe dans la base de donnée
     * @return int 1 si le pseudo est unique (non trouvé)
     * @return int -1 en cas d'erreur
     *
     * vérifie que le pseudo est unique et n'existe pas en base de donnée
     */
    function isUniquePseudo($playerPseudo)
    {
        if (!$res = $this->bddLink->prepare("SELECT playerpseudo FROM player WHERE playerpseudo = ?")) {
            return -1;
        }
        $res->execute([$playerPseudo]);
        return ($res->rowCount() == 0);
    }

    /**
     * @param String $playerEmail email à vérifier
     *
     * @return int 0 si l'email existe dans la base de donnée
     * @return int 1 si l'email est unique (non trouvé)
     * @return int -1 en cas d'erreur
     *
     * vérifie que l'email est unique et n'existe pas en base de donnée
     */
    function isUniqueEmail($playerEmail)
    {
        if (!$res = $this->bddLink->prepare("SELECT playeremail FROM player WHERE playeremail = ?")) {
            return -1;
        }
        $res->execute([$playerEmail]);
        return ($res->rowCount() == 0);
    }

    /**
     * @param int id du joueur
     * @param int le valeur de la modification
     * 
     * @return -1 si une erreur se produit, 0 sinon
     * augmente le volume de la musique en bd
     */
    function upVolume($playerId, $value)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET volumeplayer = volumeplayer + ? WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$value, $playerId]);
        return 1;
    }

    /**
     * @param int id du joueur
     * @param int le valeur de la modification
     * 
     * @return -1 si une erreur se produit, 0 sinon
     * augmente le volume de la musique en bd
     */
    function downVolume($playerId, $value)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET volumeplayer = volumeplayer - ? WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$value, $playerId]);
        return 1;
    }

    /**
     * @return int nombre de compte existant
     *
     */
    function getPlayerNumber()
    {
        if (!$res = $this->bddLink->prepare("SELECT COUNT(*) FROM player")) {
            return -1;
        }
        $res->execute();
        return $res->fetch(PDO::FETCH_COLUMN);
    }

    /**
     * @param int $playerid l'id du joueur
     * @param int $playerxp le niveau du joueur
     * 
     * @return mixed les joueurs recommendés autour du niveau
     */
    function getRecommandatedPlayers($playerId, $playerxp)
    {
        $players = [];
        $i = 0;
        $sens = 1;
        while ($i < $playerxp && $i < (12 - $playerxp) && count($players) < 10) {
            if (!$sql = $this->bddLink->prepare(
                "SELECT playerpseudo, playerid FROM player WHERE playerxp = ? and (playerid NOT IN (
                    SELECT DISTINCT p.playerid FROM player p 
                    JOIN notifications n ON n.playerid = p.playerid OR n.notiforigin = p.playerid
                    WHERE n.playerid = $playerId OR n.notiforigin = $playerId) 
                AND playerid NOT IN (
                    SELECT DISTINCT p.playerid FROM player p 
                    JOIN estami e ON p.playerid = e.playerid1 OR p.playerid = e.playerid2
                    WHERE e.playerid1 = $playerId OR e.playerid2 = $playerId)
                ) LIMIT 3"
            )) {
                return -1;
            }
            $sql->execute([$playerxp + $i * $sens]);
            $sql = $sql->fetchAll(PDO::FETCH_ASSOC);
            if ($sql) {
                $players = array_merge($players, $sql);
            }

            if ($sens > 0) {
                $i++;
            }
            $sens = -$sens;
        }

        return $players;
    }

    /**
     * @param int $playerid l'id du joueur
     * @param String $search le chaine de caractère recherchée
     * 
     * @return mixed les joueurs recommendés autour du niveau
     */
    function getRecmmandationByPseudo($playerId, $search)
    {
        if (!$sql = $this->bddLink->prepare(
            "SELECT playerpseudo, playerid FROM player WHERE playerpseudo LIKE '%$search%' and (playerid NOT IN (
                    SELECT DISTINCT p.playerid FROM player p 
                    JOIN notifications n ON n.playerid = p.playerid OR n.notiforigin = p.playerid
                    WHERE n.playerid = $playerId OR n.notiforigin = $playerId) 
                AND playerid NOT IN (
                    SELECT DISTINCT p.playerid FROM player p 
                    JOIN estami e ON p.playerid = e.playerid1 OR p.playerid = e.playerid2
                    WHERE e.playerid1 = $playerId OR e.playerid2 = $playerId)
                )"
        )) {
            return -1;
        }
        $sql->execute();
        return $sql->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array la liste de tout les joueurs classés par xp puis indice eco puis solde : contient id, pseudo, xp, solde, indice eco
     * @return int -1 en cas d'erreur
     *
     * retourne le classement de tout les joueurs inscrits dans la base de données
     */
    function getRankingGeneral()
    {
        if (!$res = $this->bddLink->prepare("SELECT playerid, playerpseudo, playerxp, playersolde, playerindiceeco, ROW_NUMBER() OVER 
                    (ORDER BY playerxp DESC, playerindiceeco DESC, playersolde DESC) AS playerrank FROM `player`")) {
            return -1;
        }
        $res->execute();
        return $res->fetchAll();
    }

    /**
     * @param string la chaine de caractère recherchée dans les pseudo
     *
     * @return array la liste de tout les joueurs dont le pseudo correspond classés par xp puis indice eco puis solde : contient id, pseudo, xp, solde, indice eco
     * @return int -1 en cas d'erreur
     * @return mixed
     *
     * retourne le classement de tout les joueurs correspondnat à la recherche inscrits dans la base de données
     */
    function getRankingPseudo($recherche)
    {
        $res = array();
        $recherche = strtolower($recherche);
        if (($ranking = $this->getRankingGeneral()) != -1) {
            $rank = 1;
            foreach ($ranking as $player) {
                $player['playerrank'] = $rank++;
                if (str_contains(strtolower($player['playerpseudo']), $recherche)) {
                    array_push($res, $player);
                }
            }
        }
        return $res;
    }


    /**
     * @param int $playerId l'id du joueur
     *
     * @return int 0 le joueur n'est pas trouvé en base de donnée
     * @return string $rank le rang du joueur dans le classement
     * @return int -1 en cas d'erreur
     *
     * renvoi le 'rang d'un joueur dans le classement général
     */
    function getRankingPlayer($playerId)
    {
        if (($ranking = $this->getRankingGeneral()) != -1) {
            $rank = 0;
            foreach ($ranking as $player) {
                $rank++;
                if ($player['playerid'] == $playerId) {
                    $nbPlayer = $this->getPlayerNumber();
                    return $rank . "/" . $nbPlayer;
                }
            }
            return 0;
        }
        return -1;
    }


    /**
     * @param int $playerId id du joueur
     *
     * @return int 0 si erreur lors de la requête sql
     * @return array id, xp, pseudo,  indiceEco, solde
     *
     * renvoie pour chaque ami du joueur entré en paramètre son id, son xp, son pseudo, indice ecologique et son solde
     */
    function getPlayerFriends($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT DISTINCT playerid, playerpseudo, playerxp, playerindiceeco, playersolde FROM player
        JOIN estami ON estami.playerid1 = playerid OR estami.playerid2 = playerid WHERE estami.playerid1 = ? OR estami.playerid2 = ?")) {
            return 0;
        }
        $i = 0;
        $friend = [];
        $res->execute([$playerId, $playerId]);
        foreach ($res as $ligne) {
            if ($ligne['playerid'] != $playerId) {
                $friend[$i - 1] = ["id" => $ligne['playerid'], "xp" => $ligne['playerxp'], "pseudo" => $ligne['playerpseudo'], "indiceEco" => $ligne['playerindiceeco'], "solde" => $ligne['playersolde']];
            }
            $i++;
        }
        return $friend;
    }

    /**
     * @param int $friendId id du joueur qui est ami
     *
     * @return int 0 si erreur lors de la requête sql
     * @return array id, xp, pseudo,  indiceEco, solde
     *
     * renvoie l'ami du joueur passé en paramètre son id, son xp, son pseudo, indice ecologique et son solde
     */
    function getPlayerFriendInfo($friendId)
    {
        if (!$res = $this->bddLink->prepare("SELECT playerid, playerpseudo, playerxp, playerindiceeco, playersolde FROM player WHERE playerid = ?")) {
            return 0;
        }
        $res->execute([$friendId]);
        $ligne = $res->fetch(PDO::FETCH_ASSOC);
        if ($ligne == false) {
            return -1;
        }
        $friend = ["id" => $ligne['playerid'], "xp" => $ligne['playerxp'], "pseudo" => $ligne['playerpseudo'], "indiceEco" => $ligne['playerindiceeco'], "solde" => $ligne['playersolde']];
        return $friend;
    }

    /**
     * @param int $playerId
     *
     * @return int 0 si erreur lors de la requête sql
     * @return array id, isconnected
     *
     * renvoie la liste des id des amis d'un joueur avec à chaque fois si ceux-ci spnt connecté
     */
    function getFriendsConnection($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT DISTINCT playerid, isconnected FROM player
        JOIN estami ON estami.playerid1 = playerid OR estami.playerid2 = playerid 
        WHERE estami.playerid1 = ? OR estami.playerid2 = ? ORDER BY isconnected")) {
            return 0;
        }
        $res->execute([$playerId, $playerId]);
        return $res->fetchAll(PDO::FETCH_UNIQUE);
    }

    function getRankingGeneralFromTo($from, $to)
    {
        $to = intVal($to);
        $from = intVal($from);
        if (!$res = $this->bddLink->prepare("SELECT playerid, playerpseudo, playerxp, playersolde, playerindiceeco, ROW_NUMBER() OVER 
                    (ORDER BY playerxp DESC, playerindiceeco DESC, playersolde DESC) AS playerrank FROM player LIMIT :limit OFFSET :offset")) {
            return -1;
        }
        $res->bindValue(':limit', $to, PDO::PARAM_INT);
        $res->bindValue(':offset', $from, PDO::PARAM_INT);
        $res->execute();
        return $res->fetchAll();
    }

    /**
     * @param int $playerId1 id du premier joueur
     * @param int $playerId2 id du deuxième joueur
     *
     * @return int 0 si les deux joueur sont déjà amis
     * @return int -1 si une erreur à eu lieu lors de la requête sql
     * @return int 1 si l'action à bien été effectué
     *
     * lie les joueurs passé en paramètre dans la table ami
     */
    function addFriend($playerId1, $playerId2)
    {
        $get = $this->getPlayerFriends($playerId1);
        if ($get != 1) {
            foreach ($get as $test) {
                if ($test['id'] == $playerId1 || $test['id'] == $playerId2) {
                    return 0;
                }
            }
        }

        if (!$res = $this->bddLink->prepare("INSERT INTO estami(playerid1, playerid2) VALUES(? , ?)")) {
            return -1;
        }
        $res->execute([$playerId1, $playerId2]);
        return 1;
    }

    /**
     * @param int $playerId1
     * @param int $playerId2
     * @return int -1 si erreur
     * @return 1 si amis retirer
     * @return 0 si les deux joueur ne son pas amis
     */
    function removeFriend($playerId1, $playerId2)
    {
        $get = $this->getPlayerFriends($playerId1); //Récupère l'id de tout les amis
        if ($get != 1) {
            foreach ($get as $test) { // pour chaque id
                if ($test["id"] == $playerId1 || $test["id"] == $playerId2) { //Si player1 et player2 son amis
                    if (!$res = $this->bddLink->prepare("DELETE FROM estami WHERE playerid1 = ? AND playerid2 = ? OR playerid1 = ? AND playerid2 = ?")) {
                        return -1;
                    }
                    $res->execute([$playerId1, $playerId2, $playerId2, $playerId1]); //retire le lien de la bdd
                    return 1;
                }
            }
        }
        return 0;
    }

    /**
     * @param int $playerId id du joueur
     *
     * @return int -1 si une erreur à eu lieu lors de la requête sql
     * @return int le nombre d'amis du joueur
     *
     * compte le nombre d'amis d'un joueur
     */
    function getNbFriends($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT COUNT(estamiid) FROM estami WHERE playerid1 = ? OR playerid2 = ?")) {
            return -1;
        }
        $res->execute([$playerId, $playerId]);
        return $res->fetch(PDO::FETCH_COLUMN);
    }

    /**
     * @param int $playerId1 id du joueur
     * @param int $playerId2 id du second joueur
     *
     * @return int -1 si une erreur à eu lieu lors de la requête sql
     * @return boolean true si les deux joueurs sont amis, false sinon
     *
     * vérifie si les deux joueurs sont amis
     */
    function isFriend($playerId1, $playerId2)
    {
        if (!$res = $this->bddLink->prepare("SELECT * FROM estami WHERE playerid1 = ? AND playerid2 = ? OR playerid1 = ? AND playerid2 = ?")) {
            return -1;
        }
        $res->execute([$playerId1, $playerId2, $playerId2, $playerId1]);
        $res = $res->fetch(PDO::FETCH_COLUMN);
        return ($res != false);
    }

    /**
     * @param string $cultureName
     * @param string $cultureCultiveTime sous format "HH:MM:SS"
     * @param mixed $culturemin nombre minimum de drop de plante lors de la récolte
     * @param mixed $culturemax nombre maximum de drop de plante lors de la récolte
     * @param mixed $culturesaison 1 : printemps, 2 : été, 3 : automne, 4 : hiver
     * @return int -1 si erreur
     * @return 0 si culture bien inséré
     */
    function addSeed($cultureName, $cultureCultiveTime, $culturemin, $culturemax, $culturesaison)
    {
        if (!$res = $this->bddLink->prepare("INSERT INTO culture(culturename, culturecultivetime, culturemin, culturemax, culturesaison) VALUES (?,?,?,?,?)")) {
            return -1;
        }
        $res->execute([$cultureName, $cultureCultiveTime, $culturemin, $culturemax, $culturesaison]);
        return 0;
    }

    /**
     * @return array liste des culture dan la bdd
     * Renvoie la liste des culture existante dans la bdd
     */
    function getCulture()
    {
        if (!$res = $this->bddLink->prepare("SELECT * FROM culture WHERE cultureid < 1000 ORDER BY cultureid")) {
            return -1;
        }
        $res->execute();
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array liste des animaux dans la bdd
     * Renvoie la liste des aniamux existants dans la bdd
     */
    function getAnimals()
    {
        if (!$res = $this->bddLink->prepare("SELECT * FROM culture WHERE cultureid > 1000 ORDER BY cultureid")) {
            return -1;
        }
        $res->execute();
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array liste des produits des animaux dans la bdd
     * Renvoie la liste des produits des aniamux existants dans la bdd
     */
    function getProducts()
    {
        if (!$res = $this->bddLink->prepare("SELECT * FROM culture WHERE cultureid BETWEEN 100 AND 999 ORDER BY cultureid")) {
            return -1;
        }
        $res->execute();
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param int $animalId l'indice de l'animal
     *
     * @return array liste des produits d'un animal dans la bdd
     * Renvoie la liste des produits d'un animal existants dans la bdd
     */
    function getProduct($animalId)
    {
        $productPlage = ($animalId - 1000) * 10 + 100;
        if (!$res = $this->bddLink->prepare("SELECT * FROM culture WHERE cultureid BETWEEN $productPlage AND $productPlage+9 ORDER BY cultureid")) {
            return -1;
        }
        $res->execute();
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param string $nomCulture nom d'une culture
     *
     * @return int id de la culture entré en paramètre
     * @return 0 si la culture n'existe pas
     */
    function getCultureByName($nomCulture)
    {
        $listeCulture = $this->getCulture();

        foreach ($listeCulture as $culture) {
            if ($culture["culturename"] == $nomCulture) {
                return $culture["cultureid"];
            }
        }
        return 0;
    }

    /**
     * @param string $nomAnimal nom d'une culture
     *
     * @return int id de l'animal entré en paramètre
     * @return 0 si l'animal n'existe pas
     */
    function getAnimalByName($nomAnimal)
    {
        $listeAnimals = $this->getAnimals();

        foreach ($listeAnimals as $animal) {
            if ($animal["culturename"] == $nomAnimal) {
                return $animal["cultureid"];
            }
        }
        return 0;
    }

    function getNewItems($playerLevel)
    {
        if (!$res = $this->bddLink->prepare("SELECT cultureid, culturename FROM culture WHERE cultureid = ? OR cultureid = ?")) {
            return -1;
        }
        $res->execute([$playerLevel, $playerLevel + 1000]);
        return $res->fetchAll();
    }

    /**
     * @param string $playerId id d'un joueur
     * @param string $nomCulture nom d'une culture
     * @param int $quantite quantite de culture a ajouter
     *
     * @return 0 id de la culture entré en paramètre
     * @return -1 si le stock n'existe pas
     */
    function addStock($playerId, $nomCulture, $quantite)
    {
        if (!$res = $this->bddLink->prepare("UPDATE stock SET quantite = quantite + ? WHERE playerid = ? AND cultureid = ?")) {
            return -1;
        }
        $cultureId = $this->getCultureByName($nomCulture);
        $res->execute([$quantite, $playerId, $cultureId]);
        return 0;
    }

    /**
     * @param int $playerId id d'un joueur
     * @param string $nomCulture nom d'une culture
     *
     * @return int quantite de culture stockée par le joueur
     * @return -1 si le stock n'existe pas
     */
    function getPlayerCultureStock($playerId, $nomCulture)
    {
        if (!$res = $this->bddLink->prepare("SELECT quantite FROM stock WHERE playerid = ? AND cultureid = ?")) {
            return -1;
        }
        $cultureId = $this->getCultureByName($nomCulture);
        $res->execute([$playerId, $cultureId]);
        return $res->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * recupère les infos de stockage pour chaque culture débloquée par le joueur
     * array('quantite', 'culturename')
     *
     * @param int $playerId id du joueur
     * @param int $playerxp level du joueur
     *
     * @return int 0 si une erreur est survenu lors de la requête sql
     * @return mixed $stock une array de toute les infos des stocks appartenant au joueur
     */
    function getStockInfo($playerId, $playerxp)
    {
        if (!$res = $this->bddLink->prepare("SELECT s.quantite, c.culturename, c.cultureid FROM stock s LEFT JOIN culture c ON c.cultureid=s.cultureid WHERE s.playerid = ? AND (c.cultureid BETWEEN 0 AND ? OR c.cultureid BETWEEN 100 AND ?)")) {
            return 0;
        }
        $playerProductxp = $playerxp * 10 + 109;
        $res->execute([$playerId, $playerxp, $playerProductxp]);
        $res = $res->fetchAll(PDO::FETCH_ASSOC);
        $stocks = [];
        foreach ($res as $product) {
            $stocks[$product['culturename']] = $product;
        }
        return $stocks;
    }


    /**
     * @param int $playerId id d'un joueur
     *
     * @return int quantite de culture stockée par le joueur
     */
    function getTotalStock($playerId, $playerxp)
    {
        $stock = 0;
        $stockInfo = $this->getStockInfo($playerId, $playerxp);
        foreach ($stockInfo as $stockCulture) {
            $stock += $stockCulture['quantite'];
        }

        return $stock;
    }

    /**
     * @param int $playerId
     *
     * @return int -1 si erreur
     * @return int 0 si tout va bien
     *
     * Augmente d'un palier les stock max d'un joueur
     */
    function upgradeStock($playerId)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playerstockmax = playerstockmax + 30 WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$playerId]);
        return 0;
    }

    /**
     * @param int $fieldId
     * @param string $cultureName
     * @return int -1 si erreur
     * @return int 0 si tout va bien
     *
     * Plante une graine dans un terrain
     */
    function plantSeed($fieldId, $cultureName)
    {
        $cultureId = $this->getCultureByName($cultureName);
        if (!$res = $this->bddLink->prepare("INSERT INTO estcultive(estcultivecultureid, estcultiveterrainid, dateplante) VALUES(?,?,?)")) {
            return -1;
        }
        $date = date('Y-m-d H:i:s');
        $res->execute([$cultureId, $fieldId, $date]);
        return 0;
    }

    /**
     * @param int $fieldId
     * @param string $animalName
     * @return int -1 si erreur
     * @return int 0 si tout va bien
     *
     * Place un animal dans un terrain
     */
    function placeAnimal($fieldId, $animalName)
    {
        $animalId = $this->getAnimalByName($animalName);
        if (!$res = $this->bddLink->prepare("INSERT INTO estcultive(estcultivecultureid, estcultiveterrainid, dateplante) VALUES(?,?,?)")) {
            return -1;
        }
        $date = date('Y-m-d H:i:s');
        $res->execute([$animalId, $fieldId, $date]);
        return 0;
    }

    /**
     * @param int $fieldId
     *
     * @return int -1 si erreur
     * @return int 0 si tout va bien
     *
     * Retire une graine/culture d'un terrain
     */
    function HarvestField($fieldId)
    {
        if (!$res = $this->bddLink->prepare("DELETE FROM estcultive WHERE estcultiveterrainid = ?")) {
            return -1;
        }
        $res->execute([$fieldId]);
        if (!$res = $this->bddLink->prepare("UPDATE terrain SET terrainboost = 0, terrainarrose = null WHERE terrainid = ?")) {
            return -1;
        }
        $res->execute([$fieldId]);
        return 0;
    }

    /**
     * @param int $playerId
     * @param int $change
     *
     * @return int -1 si erreur
     * @return int 0 si tout va bien
     *
     * Modifie l'indice écologique du joueur de la valeur renseignée
     */
    function modifyPlayerEco($playerId, $change)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playerindiceeco = playerindiceeco + ? WHERE playerid = ?")) {
            return -1;
        }
        $res->execute([$change, $playerId]);
        return 0;
    }

    /**
     * @return int -1 si erreur
     * @return array $res array contenant saisonid (1-4), saisondateref, tempsRestant (en secondes)
     *
     * Calcule la saison actuelle basée sur la date de référence et un cycle de 48h par saison
     */
    function getSaison()
    {
        if (!$res = $this->bddLink->prepare("SELECT saisonid, saisondateref FROM saison LIMIT 1")) {
            return -1;
        }
        $res->execute();
        $data = $res->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            return -1;
        }

        // Calcul de la saison actuelle
        $dateRef = new DateTime($data['saisondateref']);
        $now = new DateTime();
        $diff = $now->getTimestamp() - $dateRef->getTimestamp();

        // Chaque saison dure 48h = 172800 secondes
        $dureeSaison = 48 * 60 * 60; // 172800 secondes

        // Calcul de la saison actuelle (cycle de 4 saisons)
        $cycleComplet = floor($diff / ($dureeSaison * 4));
        $positionDansCycle = $diff - ($cycleComplet * $dureeSaison * 4);
        $saisonActuelle = floor($positionDansCycle / $dureeSaison) + 1;

        // Temps écoulé dans la saison actuelle
        $tempsEcoule = $positionDansCycle % $dureeSaison;
        $tempsRestant = $dureeSaison - $tempsEcoule;

        return [
            'saisonid' => $saisonActuelle,
            'saisondateref' => $data['saisondateref'],
            'tempsRestant' => $tempsRestant
        ];
    }

    function boostField($fieldId, $boost)
    { //a commit dans PDO
        if (!$res = $this->bddLink->prepare("UPDATE terrain SET terrainboost = ? WHERE terrainid = ?")) {
            return -1;
        }
        $res->execute([$boost, $fieldId]);
        return 0;
    }

    /**
     *
     * @param int $playerIdSender
     * @param int $playerIdReceiver
     * @param string $content
     *
     * @return int -1 si erreur
     * @return int 1 si tout c'est bien passé
     */
    function sendMessage($playerIdSender, $playerIdReceiver, $content)
    {

        if (!$res = $this->bddLink->prepare("INSERT INTO message(messageauthorid, messagereceiverid, messagecontent, messagetime) VALUES(?,?,?,?)")) {
            return -1;
        }
        $res->execute([$playerIdSender, $playerIdReceiver, $content, date('Y-m-d H:i:s')]);
        $this->sendNotif($playerIdSender, $playerIdReceiver, 1);
        return 1;
    }

    /**
     * @param int $playerIdSender
     * @param int $playerIdReceiver
     *
     * @return int -1 si erreur
     * @return int 1 si tout c'est bien passé
     * Enregistre une notification de message pour un joueur s'il n'y en a pas déjà
     */
    function sendNotif($playerIdSender, $playerIdReceiver, $type)
    {
        if ($this->isNotifided($playerIdSender, $playerIdReceiver)) {
            if (!$res = $this->bddLink->prepare("INSERT INTO notifications(playerid, notiforigin, notiftype) VALUES(?,?,?)")) {
                return -1;
            }
            $res->execute([$playerIdReceiver, $playerIdSender, $type]);
            return 1;
        }
    }

    /**
     * @param int $playerIdSender
     * @param int $playerIdReceiver
     *
     * @return int -1 si erreur
     * @return boolean true si une notification existe déjà, false sinon
     * Vérifie si un joueur est déjà notifié par un autre
     */
    function isNotifided($playerIdSender, $playerIdReceiver)
    {
        if (!$res = $this->bddLink->prepare("SELECT notifid FROM notifications WHERE notiforigin = ? AND playerid = ?")) {
            return -1;
        }
        $res->execute([$playerIdSender, $playerIdReceiver]);
        $res = $res->fetchAll();
        return ($res == false);
    }

    /**
     * @param int $playerId
     *
     * @return int -1 si erreur
     * @return mixed les informations sur les notifications du joueur
     * Charge les notifications d'un joueur
     */
    function checkNotif($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT notifid, notiforigin, notiftype FROM notifications WHERE playerid = ? ")) {
            return -1;
        }
        $res->execute([$playerId]);
        $res = $res->fetchAll(PDO::FETCH_ASSOC);
        $notifs = [
            'message' => [],
            'ami' => [],
            'attente' => []
        ];
        foreach ($res as $notif) {
            switch ($notif['notiftype']) {
                case 1:                                         //notification d'un message
                    array_push($notifs['message'], $notif);
                    break;
                case 2:                                         //notification de demande d'ami (envoyée)
                    array_push($notifs['ami'], $notif);
                    break;
                case 3:                                         //notification de demande d'ami (en attente)
                    array_push($notifs['attente'], $notif);
                    break;
                default:
                    return -1;
            }
        }
        return $notifs;
    }

    /**
     * @param int $playerId
     * @param int $typeNotif le type de notification à charger (1 -> messages, 2 -> demandes d'ami, 3 -> demandes en attente)
     *
     * @return int -1 si erreur
     * @return mixed les informations sur les notifications du joueur
     * Charge les notifications d'un joueur en fonction de leur type
     * (1 -> messages, 2 -> demandes d'ami, 3 -> demandes en attente)
     */
    function checkNotifType($playerId, $typeNotif)
    {
        if (!$res = $this->bddLink->prepare("SELECT notifid, notiforigin, notiftype FROM notifications WHERE playerid = ? AND notiftype = ?")) {
            return -1;
        }
        $res->execute([$playerId, $typeNotif]);
        $res = $res->fetchAll(PDO::FETCH_ASSOC);
        return $res;
    }

    /**
     * @param int $notifid
     *
     * @return int -1 si erreur
     * @return int 1 si tout c'est bien passé
     * Supprime un notification lue
     */
    function readNotif($notifId)
    {
        if (!$res = $this->bddLink->prepare("DELETE FROM notifications WHERE notifid = ?")) {
            return -1;
        }
        $res->execute([$notifId]);
        return 1;
    }

    /**
     * @param int $notifid
     *
     * @return int -1 si erreur
     * @return int 1 si tout c'est bien passé
     * Supprime une notification lue
     */
    function readNotifByInfos($notifplayerid, $notiforigin, $notiftype)
    {
        if (!$res = $this->bddLink->prepare("DELETE FROM notifications WHERE playerid = ? AND notiforigin = ? AND notiftype = ?")) {
            return -1;
        }
        $res->execute([$notifplayerid, $notiforigin, $notiftype]);
        return 1;
    }

    /**
     * Supprime le message dont l'id est en paramètre
     */
    function deleteMessage($messageId)
    {
        if (!$res = $this->bddLink->prepare("DELETE FROM `message` WHERE messageid = ?")) {
            return -1;
        }
        $res->execute([$messageId]);
        return 1;
    }

    /**
     * Supprime les message de + de 32j du joueur passé en paramètre
     */
    function messageCleaner($playerId)
    {
        if (!$res = $this->bddLink->prepare("SELECT messageid, messagetime FROM `message` WHERE messageauthorid = ? OR messagereceiverid = ?")) {
            return -1;
        }
        $res->execute([$playerId, $playerId]);
        foreach ($res as $ligne) {
            $now = new DateTimeImmutable(); //Date actuel
            $targetTime = new DateTimeImmutable($ligne["messagetime"]); // Date du message

            $diff = $now->getTimestamp() - $targetTime->getTimestamp();
            if ($diff > 32 * 24 * 60 * 60) { //regarde si diff est supérieur à 32j en seconde
                $this->deleteMessage($ligne["messageid"]);
            }
        }
    }

    /**
     * @param mixed $playerId1 id du joueur qui ouvre l'interface message
     * @param mixed $playerId2 id du 2ème joueur
     *
     * @return array{messageAuthor: int, messageContent: string} messageAuthor : id de l'autheur, messageContent : contenu du message
     * @return mixed -1 si erreur sql
     */
    function getMessage($playerId1, $playerId2)
    {
        if ($this->messageCleaner($playerId1) == -1) {
            return -1;
        }
        if (!$res = $this->bddLink->prepare("SELECT messageauthorid, messagecontent, messagetime FROM `message` WHERE messageauthorid = ? and messagereceiverid = ? or messageauthorid = ? and messagereceiverid = ? ORDER BY messagetime ASC")) {
            return -1;
        }
        $res->execute([$playerId1, $playerId2, $playerId2, $playerId1]);
        $res = $res->fetchAll();
        $message = [];
        $i = 0;
        foreach ($res as $ligne) {
            $message[$i] = ['messageAuthor' => $ligne['messageauthorid'], 'messageContent' => $ligne['messagecontent']];
            $i++;
        }
        return $message;
    }

    function addArroseurAuto($fieldInfo, $solde)
    {
        if ($solde > 1500) {
            $res = $this->bddLink->prepare("UPDATE terrain SET terrainarrosageauto = 1 WHERE terrainid = ?");
            $res->execute([$fieldInfo['id']]);
            return 1;
        } else {
            return 0;
        }
    }

    function upgradeEmploye($fieldInfo, $solde)
    {
        $price = 1800;
        if ($solde > $price * $fieldInfo['nivEmploye'] + 1 && $fieldInfo['nivEmploye'] < 5) {
            $res = $this->bddLink->prepare("UPDATE terrain SET terrainemployeniv = terrainemployeniv+1 WHERE terrainid = ?");
            $res->execute([$fieldInfo['id']]);
            return 1;
        } else {
            return 0;
        }
    }

    function getPlayerByEmail($email)
    {
        if (!$res = $this->bddLink->prepare("SELECT playerid FROM player WHERE playeremail = ?")) {
            return -1;
        }
        $res->execute([$email]);
        return $res->fetchColumn();
    }

    public function createPasswordResetToken($playerId, $token)
{
    try {
        $stmt = $this->bddLink->prepare("SELECT playeremail FROM player WHERE playerid = ?");
        $stmt->execute([(int)$playerId]);
        $email = $stmt->fetchColumn();

        if (!$email) {
            return -1;
        }

        $this->bddLink->prepare("DELETE FROM password_reset WHERE email = ?")->execute([$email]);

        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->bddLink->prepare("
            INSERT INTO password_reset (email, token, expiry)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$email, $token, $expiry]);

        return 1;
    } catch (PDOException $e) {
        error_log("Erreur createPasswordResetToken : " . $e->getMessage());
        return -1;
    }
}

    function checkPasswordResetToken($token)
    {
        if (!$res = $this->bddLink->prepare("SELECT playerid FROM passwordreset WHERE token = ?")) {
        }
    }

    /**
     * Vérifie si un token de réinitialisation est valide
     *
     * @param string $token Token à vérifier
     * @return array|int Email associé au token ou 0 si invalide/expiré, -1 si erreur
     */
public function validatePasswordResetToken($token)
{
    try {
        $stmt = $this->bddLink->prepare("
            SELECT email, expiry
            FROM password_reset
            WHERE token = ?
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return 0;
        }

        if (strtotime($result['expiry']) < time()) {
            $this->bddLink->prepare("DELETE FROM password_reset WHERE token = ?")->execute([$token]);
            return 0;
        }

        return $result['email'];
    } catch (PDOException $e) {
        error_log("Erreur validatePasswordResetToken : " . $e->getMessage());
        return -1;
    }
}


    /**
     * Réinitialise le mot de passe d'un joueur
     *
     * @param string $token Token de réinitialisation
     * @param string $newPassword Nouveau mot de passe
     * @return int 1 si succès, 0 si token invalide, -1 si erreur
     */
    public function resetPasswordWithToken($token, $newPassword)
{
    try {
        $email = $this->validatePasswordResetToken($token);

        if ($email === 0 || $email === -1) {
            return $email;
        }

        $playerId = $this->getPlayerByEmail($email);
        if (!$playerId || $playerId === -1) {
            return -1;
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $this->bddLink->prepare("
            UPDATE player
            SET playermdp = ?
            WHERE playerid = ?
        ");
        $stmt->execute([$hashedPassword, (int)$playerId]);

        $this->bddLink->prepare("DELETE FROM password_reset WHERE token = ?")->execute([$token]);

        return 1;
    } catch (PDOException $e) {
        error_log("Erreur resetPasswordWithToken : " . $e->getMessage());
        return -1;
    }
}

    /**
     * Nettoie les tokens expirés de la base de données
     * Pas utilisé pour l'instant mais je l'ai faite quand meme
     * @return int Nombre de tokens supprimés
     */
    function cleanExpiredTokens()
    {
        try {
            $res = $this->bddLink->prepare("DELETE FROM password_reset WHERE expiry < NOW()");
            $res->execute();
            return $res->rowCount();
        } catch (PDOException $e) {
            error_log("Erreur nettoyage tokens: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * @param int id du joueur
     *
     * @return int 1 si ke joueur existe crée, 0 sinon
     *
     * Vérifie si un joueur existe nen base de donnée à partir de l'id
     */
    function isExisting($playerId)
    {
        $res = $this->bddLink->prepare("SELECT playerid FROM player WHERE playerid = ?");
        $res->execute([$playerId]);
        if ($res->fetch(PDO::FETCH_ASSOC) != null) {
            return 1;
        }
        return 0;
    }

    /**
     * @param int id du joueur
     * @param int palier des quêtes ayant besoin d'être crée
     *
     * @return int 1 si quêtes crée, sinon
     *
     * Crée uniquement les quêtes du palier entré en paramètre pour le joueur
     */
    function createPlayerQuest($playerId, $palier)
    {
        $return = 0;
        $info = $this->loadPlayerInfo($playerId);
        $playerInfo = $info['playerInfo'];
        $fieldsNbr = count($info['fieldInfo']);
        $enclosNbr = count($info['animalsInfo']);
        if ($this->isExisting($playerId)) {
            //Rajouter une fonction qui vérifie si le joueur n'a pas déjà les quêtes en train d'être crée
            $sqlRequest = $this->bddLink->prepare("INSERT INTO quete(queteplayerid, quetepalier, quetenom, quetenomressource, quetenombrederessource, quetesuivideressource, queteaction)
            VALUES(?,?,?,?,?,?,?)");
            switch ($palier) {
                case 0:
                    $sqlRequest->execute([$playerId, $palier, "Premier pas", "blé", 10, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Argent de poche", "chickoins", 50, 0, "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Premier oeuf", "oeuf", 5, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Écrivain en devenir", "plume", 5, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Cuisse", "cuisse", 5, 0, "récolter"]);
                    $return = 1;
                    break;
                case 1:
                    $sqlRequest->execute([$playerId, $palier, "Des plantes de meileur qualité", "maïs", 15, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Argent de poche II", "chickoins", 120, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Agrandissement", "champs", 2, $fieldsNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Meilleur grange ", "enclos", 2, $enclosNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Plus d'espace", "espace de stockage maximum", 50, $playerInfo['stockMax'], "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Doeuf", "oeuf", 10, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Oreiller", "plume", 10, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Jambe", "cuisse", 10, 0, "récolter"]);
                    $return = 1;
                    break;
                case 2:
                    $sqlRequest->execute([$playerId, $palier, "Communism is back", "patate", 20, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Premier salaire", "chickoins", 500, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Agrandissement II", "champs", 4, $fieldsNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Plus d'espace II", "espace de stockage maximum", 80, $playerInfo['stockMax'], "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Des os plus fort", "lait de vache", 10, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Viande rouge", "steack", 10, 0, "récolter"]);
                    $return = 1;
                    break;
                case 3:
                    $sqlRequest->execute([$playerId, $palier, "Oie ? non", "oignon", 20, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Smic", "chickoins", 1200, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Meilleur grange II", "enclos", 4, $enclosNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Crise des oeufs", "oeuf", 50, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Lactose ++", "lait de vache", 20, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Abattage", "steack", 20, 0, "récolter"]);
                    $return = 1;
                    break;
                case 4:
                    $sqlRequest->execute([$playerId, $palier, "Rendre les gens aimables", "carotte", 20, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Début de la richesse", "chickoins", 2000, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Meilleur grange III", "enclos", 6, $enclosNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Agrandissement III", "champs", 6, $fieldsNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Tout doux", "laine", 20, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Droite ou gauche ?", "cote", 20, 0, "récolter"]);
                    $return = 1;
                    break;
                case 5:
                    $sqlRequest->execute([$playerId, $palier, "Mensonge !", "salade", 10, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Bilgate après l'heure ?", "chickoins", 3500, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Tout doux II", "laine", 30, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Droite ou gauche ? II", "cote", 30, 0, "récolter"]);
                    $return = 1;
                    break;
                case 6:
                    $sqlRequest->execute([$playerId, $palier, "Elles sont timides", "tomate", 25, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "MONEY", "chickoins", 4500, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Meilleur grange IV", "enclos", 8, $enclosNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Agrandissement IV", "champs", 10, $fieldsNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Troeuf", "oeuf", 40, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Léger, trop léger", "plume", 40, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Commande du boucher", "cuisse", 40, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Le lait de trop", "lait de vache", 40, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Commande du boucher II", "steack", 25, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Douceur maximum", "laine", 20, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Commande du boucher III", "cote", 30, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Commande du boucher IV", "bacon", 30, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Plus d'espace III", "espace de stockage maximum", 110, $playerInfo['stockMax'], "posséder"]);
                    $return = 1;
                    break;
                case 7:
                    $sqlRequest->execute([$playerId, $palier, "Retour au base", "blé", 80, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Og oignon", "oignon", 80, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Tu est bête ou quoi ?", "betterave", 20, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Bcp d'argent", "chickoins", 6000, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Un déjeuner bien préparer", "oeuf", 50, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Un déjeuner bien préparer II", "bacon", 50, 0, "récolter"]);
                    $return = 1;
                    break;
                case 8:
                    $sqlRequest->execute([$playerId, $palier, "Tourne dans le vide vide", "tournesol", 30, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Edalas", "salade", 50, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Ton rond tout rouge", "tomate", 50, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Communism is back II", "patate", 100, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Jambono", "cuisse", 50, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Nouveau lait", "lait de chevre", 50, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "Millionaire", "chickoins", 10000, $playerInfo['solde'], "avoir"]);
                    $sqlRequest->execute([$playerId, $palier, "Agrandissement V", "champs", 12, $fieldsNbr, "posséder"]);
                    $sqlRequest->execute([$playerId, $palier, "Plus d'espace IV", "espace de stockage maximum", 140, $playerInfo['stockMax'], "posséder"]);
                    $return = 1;
                    break;
                case 9:
                    $sqlRequest->execute([$playerId, $palier, "?????", "Unknow", 10, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "?????", "chickoins", 8000, $playerInfo['solde'], "avoir"]);
                    $return = 1;
                    break;
                case 10:
                    $sqlRequest->execute([$playerId, $palier, "?????", "Unknow", 10, 0, "récolter"]);
                    $sqlRequest->execute([$playerId, $palier, "?????", "chickoins", 15000, $playerInfo['solde'], "avoir"]);
                    $return = 1;
                    break;
                default:
                    break;
            }
        }
        $this->checkQuestCompletion($info, 1);
        return $return;
    }

    /**
     * @param int id du joueur
     *
     * @return array une array des quêtes du joueur ordonées par palier
     *
     * renvoie toutes les quêtes du joueur dans une array
     * description de l'array : id = queteid, palier = quetepalier, action = queteaction, ressource = queteressourcename, suiviRessource = quetesuivideressource, nbrRessource = quetenombrederessource, completer = quetecompleter
     */
    function getPlayerQuests($playerId)
    {
        $res = $this->bddLink->prepare("SELECT queteid, quetepalier, quetenom, queteaction, quetenomressource, quetesuivideressource, quetenombrederessource, quetecompleter FROM `quete` WHERE queteplayerid = ? ORDER BY quetepalier desc");
        $res->execute([$playerId]);
        $tab = [];
        $i = 0;
        foreach ($res as $ligne) {
            $tab['quest'][$i] = [
                "id" => $ligne['queteid'],
                "palier" => $ligne['quetepalier'],
                "nom" => $ligne["quetenom"],
                "action" => $ligne['queteaction'],
                "ressource" => $ligne['quetenomressource'],
                "suiviRessource" => $ligne['quetesuivideressource'],
                "nbrRessource" => $ligne['quetenombrederessource'],
                "completer" => $ligne['quetecompleter']
            ];
            $i++;
        }
        $tab += ['levelUp' => 0];
        return $tab;
    }

    /**
     * @param array info du joueur en session
     *
     * Vérifie si toutes les quêtes d'un palier ont été compléter
     * si c'est le cas alors ajoute les quêtes du palier suivant
     */
    private function checkQuestCompletion($playerInfo, $noloop)
    {
        $playerId = $playerInfo['playerInfo']['id'];
        $questList = $this->getPlayerQuests($playerId);
        $isPalierCompleter = 1;

        $lastPalier = $playerInfo['playerInfo']['xp'] - 1 + $noloop;
        foreach ($questList['quest'] as $quest) {
            if ($quest['palier'] == $lastPalier) {
                if ($quest['suiviRessource'] < $quest['nbrRessource'] && $quest['completer'] == 1) {
                    $updateRequest = $this->bddLink->prepare("UPDATE quete SET quetecompleter = 0 WHERE queteid = ?"); //Vérifie si la quete est toujours valide
                    $updateRequest->execute([$quest['id']]);
                    $quest['completer'] = 0;
                } else if ($quest['completer'] == 0 && $quest['suiviRessource'] >= $quest['nbrRessource']) {
                    $updateRequest = $this->bddLink->prepare("UPDATE quete SET quetecompleter = 1 WHERE queteid = ?"); //Vérifie si la quete est toujours valide
                    $updateRequest->execute([$quest['id']]);
                    $quest['completer'] = 1;
                }
                if ($quest['completer'] != 1) {
                    $isPalierCompleter = 0;
                }
            }
        }
        if ($isPalierCompleter == 1 && $noloop == 0) {
            if ($lastPalier + 1 == $playerInfo['playerInfo']['xp']) {
                $this->createPlayerQuest($playerId, $lastPalier + 1);
                $req = $this->bddLink->prepare("UPDATE player SET playerxp = playerxp + 1 WHERE playerid = ?");
                $req->execute([$playerId]);
                return 1;
            }
        }
        return 0;
    }

    /**
     * @param int id du joueur
     * @param string action du joueur (en minuscule)
     * @param int quantité de ressource récupérer
     * @param string nom de la resource récupérer
     *
     * Met à jour le suivis des quêtes, ne renvoie rien donc pour update l'interface besoin d'appel à getPlayerQuests (donc à optimiser)
     * Appel checkQuestCompletion poour vérifier si les quêtes ont été compléter suite à l'ajout des ressources
     */
    function updateQuest($playerId, $action, $qte, $ressourceName, $levelupbefore)
    {
        $ressourceName = strtolower($ressourceName);
        $questList = $this->getPlayerQuests($playerId);
        $info = $this->loadPlayerInfoLight($playerId);
        $levelup = 0;
        $confirmLevel = 0;
        $questComplete = 0;
        if ($questList != null) {
            $i = 0;
            foreach ($questList['quest'] as $quest) { //Pour chaque quête
                if ($quest['completer'] == 0 || $action == "avoir" && $quest['palier'] == $info['playerInfo']['xp'] - 1) { //si la quête n'est pas déjà complété
                    if ($quest['action'] == $action && $quest['ressource'] == $ressourceName) { //Si l'action et la ressource sont celles de la quête
                        if ($ressourceName == "chickoins" && $action == "avoir") {
                            $updateRequest = $this->bddLink->prepare("UPDATE quete SET quetesuivideressource = ?, quetecompleter = 1 WHERE queteid = ?"); //met directement le max
                            $solde = $info['playerInfo']['solde'];
                            $updateRequest->execute([$solde, $quest['id']]);
                            $questComplete = 1;
                        } else if ($quest['suiviRessource'] + $qte >= $quest['nbrRessource']) { //Vérifie que les ressource ne dépasse pas le max demandé
                            $updateRequest = $this->bddLink->prepare("UPDATE quete SET quetesuivideressource = quetenombrederessource, quetecompleter = 1 WHERE queteid = ?"); //met directement le max
                            $updateRequest->execute([$quest['id']]);
                            $questComplete = 1;
                        } else {
                            $updateRequest = $this->bddLink->prepare("UPDATE quete SET quetesuivideressource = quetesuivideressource + ? WHERE queteid = ?"); //Ajoute la quantité
                            $updateRequest->execute([$qte, $quest['id']]);
                        }
                    }
                }
                if ($levelupbefore == 1) {
                    $confirmLevel = 1;
                }
                $i++;
            }
        }
        if ($questComplete == 1) {
            $levelup = $this->checkQuestCompletion($info, 0);
        }
        if ($confirmLevel != 1) {
            $confirmLevel = $levelup;
        }
        $newQuestInfo = $this->getPlayerQuests($playerId);
        $newQuestInfo['levelUp'] = $confirmLevel;
        return $newQuestInfo;
    }

    //NE PAS UTILISE OU MODIFIER
    private function UpdateAllQuest()
    {
        $res = $this->bddLink->prepare("SELECT * FROM player");
        $res->execute();
        foreach ($res as $player) {
            var_dump($player['playerid'] . " level : " . $player['playerxp']);
            for ($i = 0; $i <= $player['playerxp'] - 1; $i++) {
                var_dump($i);
                $this->createPlayerQuest($player['playerid'], $i);
            }
        }
    }

    public function prive()
    {
        $res = $this->bddLink->prepare('');
        $res->execute();
    }

    private function tableExists($tableName)
    {
        $res = $this->bddLink->prepare("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
        $res->execute([$tableName]);
        return ((int)$res->fetch(PDO::FETCH_ASSOC)['c']) > 0;
    }

    private function columnExists($tableName, $columnName)
    {
        $res = $this->bddLink->prepare("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $res->execute([$tableName, $columnName]);
        return ((int)$res->fetch(PDO::FETCH_ASSOC)['c']) > 0;
    }

    private function ensureAdminSchema()
    {
        if ($this->tableExists('player')) {
            if (!$this->columnExists('player', 'playerbanneduntil')) {
                $this->bddLink->exec("ALTER TABLE player ADD COLUMN playerbanneduntil DATETIME NULL");
            }
            if (!$this->columnExists('player', 'playerbanreason')) {
                $this->bddLink->exec("ALTER TABLE player ADD COLUMN playerbanreason VARCHAR(255) NULL");
            }
        }

        if (!$this->tableExists('signalement')) {
            $this->bddLink->exec("
                CREATE TABLE signalement (
                    reportid INT NOT NULL AUTO_INCREMENT,
                    reporter_playerid INT NULL,
                    reported_playerid INT NOT NULL,
                    reason TEXT NOT NULL,
                    status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
                    admin_playerid INT NULL,
                    admin_note VARCHAR(255) NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    resolved_at DATETIME NULL,
                    PRIMARY KEY (reportid),
                    INDEX idx_status_created (status, created_at),
                    INDEX idx_reported (reported_playerid),
                    INDEX idx_reporter (reporter_playerid)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        }

        if (!$this->tableExists('ban_history')) {
            $this->bddLink->exec("
                CREATE TABLE ban_history (
                    banid INT NOT NULL AUTO_INCREMENT,
                    playerid INT NOT NULL,
                    admin_playerid INT NOT NULL,
                    duration_hours INT NOT NULL,
                    banned_until DATETIME NOT NULL,
                    reason VARCHAR(255) NOT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (banid),
                    INDEX idx_player (playerid),
                    INDEX idx_until (banned_until)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        }

        if (!$this->tableExists('econ_setting')) {
            $this->bddLink->exec("
                CREATE TABLE econ_setting (
                    setting_key VARCHAR(64) NOT NULL,
                    setting_value VARCHAR(255) NOT NULL,
                    updated_by INT NULL,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (setting_key)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
            $stmt = $this->bddLink->prepare("INSERT INTO econ_setting(setting_key, setting_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE setting_value=setting_value");
            $stmt->execute(['econ_tax_rate', '0.00']);
            $stmt->execute(['econ_sell_multiplier', '1.00']);
        }
    }

    public function adminGetStats()
    {
        $stats = [
            'players_total' => 0,
            'players_admin' => 0,
            'reports_open' => 0,
            'bans_active' => 0,
            'sales_total_qty' => 0,
            'stock_total_qty' => 0
        ];

        $r = $this->bddLink->query("SELECT COUNT(*) AS c, SUM(CASE WHEN playeradmin=1 THEN 1 ELSE 0 END) AS a FROM player")->fetch(PDO::FETCH_ASSOC);
        $stats['players_total'] = (int)($r['c'] ?? 0);
        $stats['players_admin'] = (int)($r['a'] ?? 0);

        if ($this->tableExists('signalement')) {
            $r = $this->bddLink->query("SELECT COUNT(*) AS c FROM signalement WHERE status='open'")->fetch(PDO::FETCH_ASSOC);
            $stats['reports_open'] = (int)($r['c'] ?? 0);
        }

        if ($this->columnExists('player', 'playerbanneduntil')) {
            $res = $this->bddLink->prepare("SELECT COUNT(*) AS c FROM player WHERE playerbanneduntil IS NOT NULL AND playerbanneduntil > NOW()");
            $res->execute();
            $stats['bans_active'] = (int)($res->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
        }

        if ($this->columnExists('culture', 'qte_vendue')) {
            $r = $this->bddLink->query("SELECT COALESCE(SUM(qte_vendue),0) AS s FROM culture")->fetch(PDO::FETCH_ASSOC);
            $stats['sales_total_qty'] = (int)($r['s'] ?? 0);
        }

        if ($this->tableExists('stock')) {
            $r = $this->bddLink->query("SELECT COALESCE(SUM(quantite),0) AS s FROM stock")->fetch(PDO::FETCH_ASSOC);
            $stats['stock_total_qty'] = (int)($r['s'] ?? 0);
        }

        return $stats;
    }



    /**
     * Top ventes par culture (DESC qte_vendue)
     */
    public function adminGetTopSales($limit = 5)
    {
        $limit = max(1, min((int)$limit, 50));
        if (!$this->columnExists('culture', 'qte_vendue')) return [];
        $sql = "SELECT cultureid, culturename, COALESCE(qte_vendue,0) AS qte_vendue
                FROM culture
                ORDER BY COALESCE(qte_vendue,0) DESC
                LIMIT " . $limit;
        return $this->bddLink->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Top stock global
     */
    public function adminGetTopStock($limit = 5)
    {
        $limit = max(1, min((int)$limit, 50));
        if (!$this->tableExists('stock') || !$this->tableExists('culture')) return [];
        $sql = "SELECT c.cultureid, c.culturename, COALESCE(SUM(s.quantite),0) AS qty
                FROM culture c
                LEFT JOIN stock s ON s.cultureid = c.cultureid
                GROUP BY c.cultureid, c.culturename
                ORDER BY qty DESC
                LIMIT " . $limit;
        return $this->bddLink->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère un joueur par son ID (pour édition)
     */
    public function adminGetPlayerById($playerId)
    {
        $playerId = (int)$playerId;
        $cols = "playerid, playerpseudo, playeremail, playersolde, playerindiceeco, playerstockmax, playerxp, playersignalement, playeradmin";
        if ($this->columnExists('player', 'playerbanneduntil')) $cols .= ", playerbanneduntil";
        if ($this->columnExists('player', 'playerbanreason')) $cols .= ", playerbanreason";
        $res = $this->bddLink->prepare("SELECT " . $cols . " FROM player WHERE playerid=?");
        $res->execute([$playerId]);
        return $res->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Stock d'un joueur (toutes cultures où il a une ligne)
     */
    public function adminGetPlayerStock($playerId)
    {
        $playerId = (int)$playerId;
        if (!$this->tableExists('stock')) return [];
        $sql = "SELECT s.cultureid, s.quantite
                FROM stock s
                WHERE s.playerid = ?
                ORDER BY s.cultureid ASC";
        $res = $this->bddLink->prepare($sql);
        $res->execute([$playerId]);
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Forcer le flag admin (0/1)
     */
    public function adminSetAdminFlag($playerId, $isAdmin)
    {
        $playerId = (int)$playerId;
        $isAdmin = ((int)$isAdmin) ? 1 : 0;
        $res = $this->bddLink->prepare("UPDATE player SET playeradmin=? WHERE playerid=?");
        return $res->execute([$isAdmin, $playerId]);
    }

    /**
     * Met à jour uniquement la raison de ban
     */
    public function adminSetBanReasonOnly($playerId, $reason)
    {
        $playerId = (int)$playerId;
        if (!$this->columnExists('player', 'playerbanreason')) return false;
        $res = $this->bddLink->prepare("UPDATE player SET playerbanreason=? WHERE playerid=?");
        return $res->execute([$reason, $playerId]);
    }

    public function adminSetBanUntil($playerId, $bannedUntil, $reason, $adminId)
    {
        $playerId = (int)$playerId;
        $adminId = (int)$adminId;

        if (!$this->columnExists('player', 'playerbanneduntil')) return false;

        $dt = str_replace('T', ' ', trim($bannedUntil));
        if (strlen($dt) === 16) $dt .= ":00";

        $res = $this->bddLink->prepare("UPDATE player SET playerbanneduntil=?, playerbanreason=? WHERE playerid=?");
        $res->execute([$dt, $reason, $playerId]);

        if ($this->tableExists('ban_history')) {
            $res2 = $this->bddLink->prepare("SELECT TIMESTAMPDIFF(HOUR, NOW(), ?) AS h");
            $res2->execute([$dt]);
            $h = (int)($res2->fetch(PDO::FETCH_ASSOC)['h'] ?? 0);
            if ($h < 0) $h = 0;

            $ins = $this->bddLink->prepare("INSERT INTO ban_history(playerid, admin_playerid, duration_hours, banned_until, reason) VALUES(?,?,?,?,?)");
            $ins->execute([$playerId, $adminId, $h, $dt, $reason]);
        }

        return true;
    }

    /**
     * Met à jour/insère une quantité de stock (inventaire) pour un joueur et une culture.
     */
    public function adminSetStockQuantity($playerId, $cultureId, $quantite)
    {
        $playerId = (int)$playerId;
        $cultureId = (int)$cultureId;
        $quantite = max(0, (int)$quantite);

        if (!$this->tableExists('stock')) return false;

        $res = $this->bddLink->prepare("SELECT COUNT(*) AS c FROM stock WHERE playerid=? AND cultureid=?");
        $res->execute([$playerId, $cultureId]);
        $exists = (int)($res->fetch(PDO::FETCH_ASSOC)['c'] ?? 0) > 0;

        if ($exists) {
            $up = $this->bddLink->prepare("UPDATE stock SET quantite=? WHERE playerid=? AND cultureid=?");
            return $up->execute([$quantite, $playerId, $cultureId]);
        } else {
            $ins = $this->bddLink->prepare("INSERT INTO stock(playerid, cultureid, quantite) VALUES(?,?,?)");
            return $ins->execute([$playerId, $cultureId, $quantite]);
        }
    }

    public function adminUpdateQuestRow($playerId, $queteId, $suivi, $completer)
    {
        $playerId = (int)$playerId;
        $queteId = (int)$queteId;
        $suivi = max(0, (int)$suivi);
        $completer = ((int)$completer) ? 1 : 0;

        if (!$this->tableExists('quete')) return false;

        $res = $this->bddLink->prepare("UPDATE quete SET quetesuivideressource=?, quetecompleter=? WHERE queteid=? AND queteplayerid=?");
        return $res->execute([$suivi, $completer, $queteId, $playerId]);
    }

    public function adminListPlayers($search = '', $limit = 50)
    {
        $limit = max(1, min((int)$limit, 200));
        $sql = "SELECT playerid, playerpseudo, playeremail, playersolde, playerindiceeco, playerstockmax, playerxp, playersignalement, playeradmin, playerbanneduntil, playerbanreason
                FROM player";
        $params = [];
        if ($search !== '') {
            $sql .= " WHERE playerpseudo LIKE ? OR playeremail LIKE ? OR playerid = ?";
            $params = ['%' . $search . '%', '%' . $search . '%', (int)$search];
        }
        $sql .= " ORDER BY playerid DESC LIMIT " . $limit;

        $res = $this->bddLink->prepare($sql);
        $res->execute($params);
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    public function adminUpdatePlayer($playerId, $playersolde, $playerindiceeco, $playerstockmax, $playerxp, $playersignalement)
    {
        $playerId = (int)$playerId;
        $playerstockmax = max(0, (int)$playerstockmax);
        $playerxp = max(0, (int)$playerxp);
        $playersignalement = max(0, (int)$playersignalement);

        $res = $this->bddLink->prepare("UPDATE player SET playersolde = ?, playerindiceeco = ?, playerstockmax = ?, playerxp = ?, playersignalement = ? WHERE playerid = ?");
        $res->execute([$playersolde, $playerindiceeco, $playerstockmax, $playerxp, $playersignalement, $playerId]);
        return true;
    }

    public function adminListSignalements($search = '', $status = 'open', $limit = 50)
    {
        if (!$this->tableExists('signalement')) return [];

        $limit = max(1, min((int)$limit, 200));
        $sql = "SELECT s.*, 
                       rp.playerpseudo AS reporter_pseudo,
                       sp.playerpseudo AS reported_pseudo
                FROM signalement s
                LEFT JOIN player rp ON rp.playerid = s.reporter_playerid
                LEFT JOIN player sp ON sp.playerid = s.reported_playerid";
        $params = [];
        $where = [];

        if ($status !== '' && in_array($status, ['open', 'resolved', 'dismissed'], true)) {
            $where[] = "s.status = ?";
            $params[] = $status;
        }

        if ($search !== '') {
            $where[] = "(s.reportid = ? OR sp.playerpseudo LIKE ? OR rp.playerpseudo LIKE ? OR s.reason LIKE ?)";
            $params[] = (int)$search;
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        if (!empty($where)) $sql .= " WHERE " . implode(" AND ", $where);
        $sql .= " ORDER BY s.created_at DESC LIMIT " . $limit;

        $res = $this->bddLink->prepare($sql);
        $res->execute($params);
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    public function adminUpdateSignalement($reportId, $status, $adminNote, $adminPlayerId)
    {
        if (!$this->tableExists('signalement')) return 0;

        $res = $this->bddLink->prepare("SELECT reported_playerid FROM signalement WHERE reportid=?");
        $res->execute([(int)$reportId]);
        $reported = $res->fetch(PDO::FETCH_ASSOC);
        $reportedId = (int)($reported['reported_playerid'] ?? 0);

        $resolvedAt = ($status === 'open') ? null : date('Y-m-d H:i:s');
        $res = $this->bddLink->prepare("UPDATE signalement SET status=?, admin_note=?, admin_playerid=?, resolved_at=? WHERE reportid=?");
        $res->execute([$status, $adminNote, (int)$adminPlayerId, $resolvedAt, (int)$reportId]);

        return $reportedId;
    }

    public function adminBanPlayer($playerId, $durationHours, $reason, $adminPlayerId)
    {
        $playerId = (int)$playerId;
        $durationHours = max(1, (int)$durationHours);
        $reason = trim($reason);
        if ($reason === '') $reason = 'Ban';

        $until = date('Y-m-d H:i:s', time() + $durationHours * 3600);

        if ($this->columnExists('player', 'playerbanneduntil')) {
            $res = $this->bddLink->prepare("UPDATE player SET playerbanneduntil=?, playerbanreason=? WHERE playerid=?");
            $res->execute([$until, $reason, $playerId]);
        }

        if ($this->tableExists('ban_history')) {
            $res = $this->bddLink->prepare("INSERT INTO ban_history(playerid, admin_playerid, duration_hours, banned_until, reason) VALUES(?,?,?,?,?)");
            $res->execute([$playerId, (int)$adminPlayerId, $durationHours, $until, $reason]);
        }

        return true;
    }

    public function adminUnbanPlayer($playerId, $adminPlayerId)
    {
        $playerId = (int)$playerId;
        if ($this->columnExists('player', 'playerbanneduntil')) {
            $res = $this->bddLink->prepare("UPDATE player SET playerbanneduntil=NULL, playerbanreason=NULL WHERE playerid=?");
            $res->execute([$playerId]);
        }
        return true;
    }

    public function adminListActiveBans($limit = 50)
    {
        $limit = max(1, min((int)$limit, 200));
        if (!$this->columnExists('player', 'playerbanneduntil')) return [];

        $sql = "SELECT p.playerid, p.playerpseudo, p.playerbanneduntil AS banned_until, p.playerbanreason AS reason,
                       bh.admin_playerid, ap.playerpseudo AS admin_pseudo, bh.created_at
                FROM player p
                LEFT JOIN ban_history bh ON bh.playerid = p.playerid AND bh.banned_until = p.playerbanneduntil
                LEFT JOIN player ap ON ap.playerid = bh.admin_playerid
                WHERE p.playerbanneduntil IS NOT NULL AND p.playerbanneduntil > NOW()
                ORDER BY p.playerbanneduntil DESC
                LIMIT " . $limit;

        $res = $this->bddLink->prepare($sql);
        $res->execute();
        return $res->fetchAll(PDO::FETCH_ASSOC);
    }

    public function adminUpdateCulture($cultureId, $prixAchat, $prixVente, $qteVendue)
    {
        $cultureId = (int)$cultureId;

        $sets = [];
        $params = [];

        if ($this->columnExists('culture', 'cultureprix')) {
            $sets[] = "cultureprix=?";
            $params[] = $prixAchat;
        }
        if ($this->columnExists('culture', 'prix_vente')) {
            $sets[] = "prix_vente=?";
            $params[] = $prixVente;
        }
        if ($this->columnExists('culture', 'qte_vendue') && $qteVendue !== null) {
            $sets[] = "qte_vendue=?";
            $params[] = $qteVendue;
        }

        if (empty($sets)) return false;

        $params[] = $cultureId;
        $sql = "UPDATE culture SET " . implode(", ", $sets) . " WHERE cultureid=?";
        $res = $this->bddLink->prepare($sql);
        $res->execute($params);
        return true;
    }
	/* ===========================
 * ADMIN - CREATE / DELETE
 * =========================== */

    /**
     * Retourne le PDO interne si besoin ailleurs (optionnel, mais utile).
     */
    public function getPDO(): PDO
    {
        return $this->bddLink;
    }

    /**
     * Créer une culture (type "crop") dans la table culture.
     * ID = niveau
     */
    public function adminCreateCrop(
        int $cultureId,
        string $name,
        int $prixAchat,
        string $timeHHMMSS,
        int $min,
        int $max,
        int $saison
    ): void {
        $prixVente = number_format($prixAchat + 1, 2, '.', '');
        // historique_prix doit être JSON valide (contrainte json_valid)
        $historique = json_encode([(float)($prixAchat + 1)], JSON_UNESCAPED_UNICODE);

        $sql = "
        INSERT INTO culture
        (cultureid, culturename, culturecultivetime, culturemin, culturemax, culturesaison, cultureprix, qte_vendue, prix_vente, historique_prix)
        VALUES
        (:id, :name, :time, :min, :max, :saison, :prix, NULL, :prix_vente, :historique)
    ";
        $st = $this->bddLink->prepare($sql);
        $st->execute([
            ':id' => $cultureId,
            ':name' => $name,
            ':time' => $timeHHMMSS,
            ':min' => $min,
            ':max' => $max,
            ':saison' => $saison,
            ':prix' => $prixAchat,
            ':prix_vente' => $prixVente,
            ':historique' => $historique
        ]);
    }

    /**
     * Créer un animal : cultureid = niveau + 1000
     * On stocke la config de loots dans historique_prix (JSON objet), SANS modifier la DB.
     *
     * $loots = [
     *   ['id'=>110,'min'=>1,'max'=>3],
     *   ...
     * ]
     */
    public function adminCreateAnimal(
        int $animalId,
        string $name,
        int $prixAchat,
        string $timeHHMMSS,
        int $minGlobal,
        int $maxGlobal,
        array $loots
    ): void {
        $saison = 0; // animaux existants: 0
        $prixVente = number_format(0, 2, '.', ''); // animaux existants: 0.00

        // JSON valide
        $historique = json_encode(['loots' => array_values($loots)], JSON_UNESCAPED_UNICODE);

        $sql = "
        INSERT INTO culture
        (cultureid, culturename, culturecultivetime, culturemin, culturemax, culturesaison, cultureprix, qte_vendue, prix_vente, historique_prix)
        VALUES
        (:id, :name, :time, :min, :max, :saison, :prix, NULL, :prix_vente, :historique)
    ";
        $st = $this->bddLink->prepare($sql);
        $st->execute([
            ':id' => $animalId,
            ':name' => $name,
            ':time' => $timeHHMMSS,
            ':min' => $minGlobal,
            ':max' => $maxGlobal,
            ':saison' => $saison,
            ':prix' => $prixAchat,
            ':prix_vente' => $prixVente,
            ':historique' => $historique
        ]);
    }

    /**
     * Supprimer une entrée de culture (culture / animal / loot)
     */
    public function adminDeleteCulture(int $cultureId): void
    {
        $st = $this->bddLink->prepare("DELETE FROM culture WHERE cultureid = :id");
        $st->execute([':id' => $cultureId]);
    }


    /* Gestion du tutoriel */

    /**
     * @param int $playerId l'id du joueur
     *
     * @return boolean true si l'action à bien été effectué
     * @return boolean false si l'erreur vient de la requête sql
     * 
     */
    function decreaseTuto($playerId)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playertutostep = playertutostep - 1 WHERE playerid = ?")) {
            return false;
        }
        $res->execute([$playerId]);
        return true;
    }

    /**
     * @param int $playerId l'id du joueur
     *
     * @return boolean true si l'action à bien été effectué
     * @return boolean false si l'erreur vient de la requête sql
     *
     */
    function skipTuto($playerId)
    {
        if (!$res = $this->bddLink->prepare("UPDATE player SET playertutostep = 0 WHERE playerid = ?")) {
            return false;
        }
        $res->execute([$playerId]);
        return true;
    }

    /**
     * @param $id_culture
     * @param $qte_vendue
     * @return bool
     *
     * Ajoute une quantité vendue d'une culture précise à la quantité vendue totale dans la base de données
     */
    function push_ventes($id_culture, $qte_vendue): bool
    {
        if (!$res = $this->bddLink->prepare("SELECT qte_vendue FROM culture WHERE cultureid = ?")) {
            return false;
        }
        $res->execute([$id_culture]);
        $qte_vendue_totale = $qte_vendue + $res->fetchColumn();
        if (!$res = $this->bddLink->prepare("UPDATE culture SET qte_vendue = ? WHERE cultureid = ?")) {
            return false;
        }
        $res->execute([$qte_vendue_totale, $id_culture]);
        return true;
    }

    /**
     * @return bool
     *
     * Réinitialise la quantité vendue de chaque culture
     */
    function reset_ventes(): bool
    {
        if (!$res = $this->bddLink->prepare("UPDATE culture SET qte_vendue = 0")) {
            return false;
        }
        $res->execute();
        return true;
    }

    /**
     * @return array
     *
     * Renvoie la liste des prix associés par leur id
     */
    function get_liste_prix(): array
    {
        $liste_prix = [];
        if (!$res = $this->bddLink->prepare("SELECT cultureid,prix_vente FROM culture")) {
            return [];
        }
        $res->execute();
        foreach ($res->fetchAll() as $row) {
            $liste_prix[$row['cultureid']] = floatval($row['prix_vente']);
        }
        return $liste_prix;
    }

    /**
     * @return array
     *
     * Renvoie la liste des ventes effectuées selon l'id de la culture vendue
     * si et seulement si une vente a été effectuée sur ladite culture.
     */
    function get_liste_ventes(): array
    {
        $liste_ventes = [];
        if (!$res = $this->bddLink->prepare("SELECT cultureid,qte_vendue FROM culture")) {
            return [];
        }
        $res->execute();
        foreach ($res->fetchAll() as $row) {
            if (intval($row['qte_vendue']) >= 0) {
                $liste_ventes[$row['cultureid']] = intval($row['qte_vendue']);
            }
        }
        return $liste_ventes;
    }

    /**
     * @param $id_culture
     * @param $prix
     * @return bool
     *
     * Remplace le prix actuel d'une culture précise
     */
    function set_prix($id_culture, $prix): bool
    {
        $this->push_prix_historique_prix($id_culture);

        if (!$res = $this->bddLink->prepare("UPDATE culture SET prix_vente = ? WHERE cultureid = ?")) {
            return false;
        }
        $res->execute([$prix, $id_culture]);

        return true;
    }

    /**
     * @return void
     *
     * Récupère la liste des prix actuels ainsi que la liste des ventes effectuées par les joueurs et
     * réalise une moyenne (ventes totales/nombre cultures différentes échangées).
     * Si le nombre de ventes pour une culture est inférieur à cette moyenne, on augmente le prix.
     * Sinon, le prix diminue.
     * Dans le rare cas où le nombre de ventes est strictement égal à la moyenne, le prix est inchangé.
     */
    function maj_economie(): void
    {
        $coef = 2;

        $liste_prix = $this->get_liste_prix();
        $liste_ventes = $this->get_liste_ventes();

        if (!(empty($liste_prix) || empty($liste_ventes))) {

            $total_ventes = 0;

            foreach ($liste_ventes as $id => $qte_vendue) {
                $total_ventes += $qte_vendue;
            }

            $moyenne_ventes = $total_ventes / count($liste_ventes);

            foreach ($liste_ventes as $id => $qte_vendue) {
                $prix = $liste_prix[$id];
                if ($prix <= 0) {
                    $prix += rand(1,4);
                } elseif ($qte_vendue > $moyenne_ventes) {
                    $prix -= round($prix / $total_ventes * ($qte_vendue - $moyenne_ventes) * $coef);
                } elseif ($qte_vendue < $moyenne_ventes) {
                    $prix += round($prix / $total_ventes * ($moyenne_ventes - $qte_vendue) * $coef);
                }

                $this->set_prix($id, $prix);
            }

            $this->reset_ventes();
        }
    }

    function get_liste_historique_prix(): array
    {
        $liste_hist = [];
        if (!$res = $this->bddLink->prepare("SELECT cultureid,historique_prix FROM culture")) {
            return [];
        }
        $res->execute();
        foreach ($res->fetchAll() as $row) {
            $liste_hist[$row['cultureid']] = json_decode($row['historique_prix']);
        }
        return $liste_hist;
    }

    function push_prix_historique_prix($id_culture): void
    {
        $res = $this->bddLink->prepare("SELECT cultureid,historique_prix,prix_vente FROM culture WHERE cultureid = ?");

        $res->execute([$id_culture]);

        $res = $res->fetch();

        $new_json = json_decode($res["historique_prix"]);

        array_shift($new_json);
        $new_json[] = floatval($res["prix_vente"]);

        $res = $this->bddLink->prepare("UPDATE culture SET historique_prix = ? WHERE cultureid = ?");

        $res->execute([json_encode($new_json), $id_culture]);
    }
}

$PDO = new Mypdo();
