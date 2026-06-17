<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once(__DIR__ . '/../pdo.php');
if (file_exists(__DIR__ . '/../admin_guard.php')) {
    require_once(__DIR__ . '/../admin_guard.php');
}

global $PDO;

function flash($type, $message){
    $_SESSION['admin_flash'] = ['type'=>$type,'message'=>$message];
}
function back(){
    $ref = $_SERVER['HTTP_REFERER'] ?? "../admin.php";
    header("Location: ".$ref);
    exit;
}

// CSRF
$csrf = $_POST['csrf'] ?? '';
if (empty($csrf) || empty($_SESSION['csrf_admin']) || !hash_equals($_SESSION['csrf_admin'], $csrf)) {
    flash('err', 'CSRF invalide.');
    back();
}

$action = $_POST['action'] ?? '';
$seasonMap = ['printemps'=>1,'ete'=>2,'été'=>2,'automne'=>3,'hiver'=>4];

try {

    // Raccourcis session
    $adminId = (int)($_SESSION['playerInfo']['id'] ?? 0);
    $pdo = null;
    if (method_exists($PDO, 'getPDO')) {
        $pdo = $PDO->getPDO();
    } elseif (method_exists($PDO, 'getBddLink')) {
        $pdo = $PDO->getBddLink();
    }

    /*
     * NOTE: Le fichier admin.php envoie plusieurs actions.
     * Si une action n'est pas gérée ici, le panel affiche "Action inconnue".
     */

    switch ($action) {

        /* ===========================
         * JOUEUR - UPDATE COMPLET
         * =========================== */
        case 'update_player_full': {
            $playerId = (int)($_POST['playerid'] ?? 0);
            if ($playerId <= 0) { flash('err','Player ID invalide.'); back(); }

            $playersolde = (float)($_POST['playersolde'] ?? 0);
            $playerindiceeco = (float)($_POST['playerindiceeco'] ?? 0);
            $playerstockmax = (int)($_POST['playerstockmax'] ?? 0);
            $playerxp = (int)($_POST['playerxp'] ?? 0);
            $playersignalement = (int)($_POST['playersignalement'] ?? 0);
            $isAdmin = (int)($_POST['playeradmin'] ?? 0) === 1 ? 1 : 0;

            $PDO->adminUpdatePlayer($playerId, $playersolde, $playerindiceeco, $playerstockmax, $playerxp, $playersignalement);
            $PDO->adminSetAdminFlag($playerId, $isAdmin);

            // Ban / unban
            if (!empty($_POST['unban'])) {
                $PDO->adminUnbanPlayer($playerId, $adminId);
            } else {
                $banReason = htmlspecialchars(trim((string)($_POST['banreason'] ?? '')));
                $bannedUntilInput = htmlspecialchars(trim((string)($_POST['banneduntil'] ?? '')));
                if ($bannedUntilInput !== '') {
                    // input datetime-local => YYYY-MM-DDTHH:MM
                    $dt = str_replace('T', ' ', $bannedUntilInput);
                    if (strlen($dt) === 16) $dt .= ':00';
                    $PDO->adminSetBanUntil($playerId, $dt, $banReason, $adminId);
                } elseif ($banReason !== '') {
                    $PDO->adminSetBanReasonOnly($playerId, $banReason);
                }
            }

            flash('ok','Joueur mis à jour.');
            back();
        }

        /* ===========================
         * STOCK - UPDATE
         * =========================== */
        case 'update_stock': {
            $playerId = (int)($_POST['playerid'] ?? 0);
            $cultureId = (int)($_POST['cultureid'] ?? 0);
            $quantite = (int)($_POST['quantite'] ?? 0);
            if ($playerId <= 0 || $cultureId <= 0 || $quantite < 0) { flash('err','Paramètres invalides.'); back(); }

            $PDO->adminSetStockQuantity($playerId, $cultureId, $quantite);
            flash('ok','Stock mis à jour.');
            back();
        }

        /* ===========================
         * QUÊTES - UPDATE / ADD / DELETE
         * =========================== */
        case 'update_quest': {
            $playerId = (int)($_POST['playerid'] ?? 0);
            $queteId = (int)($_POST['queteid'] ?? 0);
            $suivi = (int)($_POST['suivi'] ?? 0);
            $completer = (int)($_POST['completer'] ?? 0) === 1 ? 1 : 0;
            if ($playerId <= 0 || $queteId <= 0 || $suivi < 0) { flash('err','Paramètres invalides.'); back(); }

            $PDO->adminUpdateQuestRow($playerId, $queteId, $suivi, $completer);
            flash('ok','Quête mise à jour.');
            back();
        }

        case 'delete_quest': {
            $playerId = (int)($_POST['playerid'] ?? 0);
            $queteId = (int)($_POST['queteid'] ?? 0);
            if ($playerId <= 0 || $queteId <= 0) { flash('err','Paramètres invalides.'); back(); }
            if (!$pdo) { flash('err','PDO indisponible.'); back(); }

            $st = $pdo->prepare("DELETE FROM quete WHERE queteid = ? AND queteplayerid = ?");
            $st->execute([$queteId, $playerId]);
            flash('ok','Quête supprimée.');
            back();
        }

        case 'add_quest': {
            $playerId = (int)($_POST['playerid'] ?? 0);
            $palier = (int)($_POST['palier'] ?? 0);
            $nom = htmlspecialchars(trim((string)($_POST['nom'] ?? '')));
            $actionNom = htmlspecialchars(trim((string)($_POST['action_nom'] ?? '')));
            $ressource = htmlspecialchars(trim((string)($_POST['ressource'] ?? '')));
            $nbr = (int)($_POST['nbr'] ?? 1);
            if ($playerId <= 0 || $nom === '' || $actionNom === '' || $ressource === '' || $nbr < 1) {
                flash('err','Paramètres invalides.');
                back();
            }
            if (!$pdo) { flash('err','PDO indisponible.'); back(); }

            $st = $pdo->prepare(
                "INSERT INTO quete(queteplayerid, quetepalier, quetenom, quetenomressource, quetenombrederessource, quetesuivideressource, queteaction, quetecompleter)
                 VALUES(?,?,?,?,?,?,?,0)"
            );
            $st->execute([$playerId, $palier, $nom, $ressource, $nbr, 0, $actionNom]);
            flash('ok','Quête ajoutée.');
            back();
        }

        /* ===========================
         * SIGNALEMENTS
         * =========================== */
        case 'update_report': {
            $reportId = (int)($_POST['reportid'] ?? 0);
            $status = htmlspecialchars(trim((string)($_POST['status'] ?? 'open')));
            $note = htmlspecialchars(trim((string)($_POST['admin_note'] ?? '')));
            if ($reportId <= 0) { flash('err','Report ID invalide.'); back(); }

            $PDO->adminUpdateSignalement($reportId, $status, $note, $adminId);

            // Optionnel : ban 72h depuis un report
            if (!empty($_POST['ban_from_report'])) {
                if (!$pdo) { flash('err','PDO indisponible (ban).'); back(); }
                $st = $pdo->prepare("SELECT reported_playerid FROM signalements WHERE reportid = ?");
                $st->execute([$reportId]);
                $reportedId = (int)$st->fetchColumn();
                if ($reportedId > 0) {
                    $PDO->adminBanPlayer($reportedId, 72, 'Ban depuis signalement', $adminId);
                }
            }

            flash('ok','Signalement mis à jour.');
            back();
        }

        /* ===========================
         * BAN / UNBAN
         * =========================== */
        case 'ban_player': {
            $playerId = (int)($_POST['playerid'] ?? 0);
            $duration = (int)($_POST['duration_hours'] ?? 72);
            $reason = htmlspecialchars(trim((string)($_POST['reason'] ?? 'Ban admin')));
            if ($playerId <= 0 || $duration < 1) { flash('err','Paramètres invalides.'); back(); }

            $PDO->adminBanPlayer($playerId, $duration, $reason, $adminId);
            flash('ok','Ban appliqué.');
            back();
        }

        case 'unban_player': {
            $playerId = (int)($_POST['playerid'] ?? 0);
            if ($playerId <= 0) { flash('err','Player ID invalide.'); back(); }

            $PDO->adminUnbanPlayer($playerId, $adminId);
            flash('ok','Unban effectué.');
            back();
        }

        /* ===========================
         * ECONOMIE - PRIX CULTURES
         * =========================== */
        case 'update_culture_prices': {
            $cultureId = (int)($_POST['cultureid'] ?? 0);
            if ($cultureId <= 0) { flash('err','Culture ID invalide.'); back(); }

            $prixAchat = array_key_exists('cultureprix', $_POST) ? (float)$_POST['cultureprix'] : null;
            $prixVente = array_key_exists('prix_vente', $_POST) ? (float)$_POST['prix_vente'] : null;

            $PDO->adminUpdateCulture($cultureId, $prixAchat, $prixVente, null);
            flash('ok','Prix mis à jour.');
            back();
        }

        /* ===========================
         * AJOUT CULTURE
         * =========================== */
        case 'add_crop': {
            $niveau = (int)($_POST['niveau'] ?? 0);
            $nom = htmlspecialchars(trim($_POST['nom'] ?? ''));
            $prix = (int)($_POST['prix'] ?? 0);
            $temps = trim($_POST['temps'] ?? '00:00:00');
            $min = (int)($_POST['min'] ?? 0);
            $max = (int)($_POST['max'] ?? 0);
            $saisonRaw = trim($_POST['saison'] ?? '');

            if ($niveau < 1 || $niveau > 99) { flash('err','Niveau invalide (1..99).'); back(); }
            if ($nom === '') { flash('err','Nom requis.'); back(); }
            if ($prix < 0) { flash('err','Prix achat invalide.'); back(); }
            if ($min < 0 || $max < 0 || $max < $min) { flash('err','Min/max invalides.'); back(); }

            $saisonKey = mb_strtolower($saisonRaw);
            $saison = is_numeric($saisonRaw) ? (int)$saisonRaw : ($seasonMap[$saisonKey] ?? 0);
            if ($saison < 1 || $saison > 4) { flash('err','Saison invalide (printemps/été/automne/hiver ou 1..4).'); back(); }

            // Upload images obligatoire (stock fichier uniquement)
            if (empty($_FILES['crop_images']) || empty($_FILES['crop_images']['name'][0])) {
                flash('err', 'Images obligatoires.'); back();
            }
            $destDir = __DIR__ . '/../../assets/images/cultures/';
            if (!is_dir($destDir)) @mkdir($destDir, 0775, true);

            for ($i=0; $i<count($_FILES['crop_images']['name']); $i++) {
                $tmp = $_FILES['crop_images']['tmp_name'][$i];
                $name = basename($_FILES['crop_images']['name'][$i]);
                if ($tmp === '' || !is_uploaded_file($tmp)) continue;
                if (!preg_match('/\\.png$/i', $name)) { flash('err','Images PNG uniquement.'); back(); }
                if (!move_uploaded_file($tmp, $destDir.$name)) { flash('err','Upload échoué: '.$name); back(); }
            }

            // DB: ID = niveau
            $PDO->adminCreateCrop($niveau, $nom, $prix, $temps, $min, $max, $saison);
            flash('ok','Culture créée.');
            back();
        }

        /* ===========================
         * AJOUT ANIMAL
         * =========================== */
        case 'add_animal': {
            $niveau = (int)($_POST['niveau'] ?? 0);
            $animalId = $niveau + 1000;

            $nom = htmlspecialchars(trim($_POST['nom'] ?? ''));
            $prix = (int)($_POST['prix'] ?? 0);
            $temps = htmlspecialchars(trim($_POST['temps'] ?? '00:00:00'));
            $minGlobal = (int)($_POST['min'] ?? 0);
            $maxGlobal = (int)($_POST['max'] ?? 0);

            if ($niveau < 1 || $niveau > 99) { flash('err','Niveau invalide (1..99).'); back(); }
            if ($nom === '') { flash('err','Nom requis.'); back(); }
            if ($prix < 0) { flash('err','Prix achat invalide.'); back(); }
            if ($minGlobal < 0 || $maxGlobal < 0 || $maxGlobal < $minGlobal) { flash('err','Min/max invalides.'); back(); }

            // Image animal obligatoire
            if (empty($_FILES['animal_image']) || empty($_FILES['animal_image']['tmp_name'])) {
                flash('err','Image animal obligatoire.'); back();
            }
            $destDir = __DIR__ . '/../../assets/images/animaux/';
            if (!is_dir($destDir)) @mkdir($destDir, 0775, true);

            $aTmp = $_FILES['animal_image']['tmp_name'];
            $aName = basename($_FILES['animal_image']['name']);
            if (!preg_match('/\\.png$/i', $aName)) { flash('err','Image animal: PNG uniquement.'); back(); }
            if (!move_uploaded_file($aTmp, $destDir.$aName)) { flash('err','Upload image animal échoué.'); back(); }

            // Loots : sans modifier la DB, on associe des LOOTS EXISTANTS
            // => mettre l'ID du loot existant dans le champ "Loot nom"
            $lootNom = $_POST['loot_nom'] ?? [];
            $lootMin = $_POST['loot_min'] ?? [];
            $lootMax = $_POST['loot_max'] ?? [];

            $loots = [];
            for ($i=0; $i<count($lootNom); $i++) {
                $raw = trim((string)$lootNom[$i]);
                if ($raw === '') continue;
                if (!ctype_digit($raw)) continue;
                $lootId = (int)$raw;

                $lmin = (int)($lootMin[$i] ?? 0);
                $lmax = (int)($lootMax[$i] ?? 0);
                if ($lmin < 0 || $lmax < 0 || $lmax < $lmin) {
                    flash('err', "Min/max invalide pour loot #$lootId");
                    back();
                }

                $loots[] = ['id'=>$lootId,'min'=>$lmin,'max'=>$lmax];
            }

            $PDO->adminCreateAnimal($animalId, $nom, $prix, $temps, $minGlobal, $maxGlobal, $loots);
            flash('ok','Animal créé.');
            back();
        }

        /* ===========================
         * SUPPRESSIONS
         * =========================== */
        case 'delete_culture':
        case 'delete_animal':
        case 'delete_loot': {
            $cultureId = (int)($_POST['cultureid'] ?? 0);
            if ($cultureId<=0) { flash('err','ID invalide.'); back(); }

            $PDO->adminDeleteCulture($cultureId);
            flash('ok','Suppression effectuée.');
            back();
        }

        default:
            flash('err', 'Action inconnue.');
            back();
    }

} catch (Throwable $e) {
    flash('err', 'Erreur : '.$e->getMessage());
    back();
}
