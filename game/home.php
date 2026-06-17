<?php
require_once("../includes/header.php");
require_once("../includes/pdo.php");
require_once("../includes/utils.php");

global $PDO;
if (!isset($_SESSION['playerInfo'])) {
    header("Location:../index.php");
    exit(0);
}

?>
<link href="../assets/style/style_home.css" rel="stylesheet" />
<link rel="stylesheet" href="../../assets/style/interfaces.css">

<?php include_once("../includes/menu-bar.php"); ?>

<div id="playerFarm">
    <div id="main_menu">
        <div id="iconsFarm">
                <img src="../assets/images/silo.png" alt="Silo basique" id="silo" class="clickable"
                    title="Afficher les stocks">
                <img src="../assets/images/grange.png" alt="Grange basique" id="grange" class="clickable">
                <?php
                    $total = 0;
                    foreach($_SESSION['stockInfo'] as $ressource){
                        $total += $ressource["quantite"];
                    }
                    echo "<div id='containStock'>";
                        echo "<h2 id='stockCapacity'>".$total."/".$_SESSION['playerInfo']['stockMax']."</h2>";
                    echo "</div>"
                ?>
        </div>

        <div id="actions">

            <div id="seeds" class="action">
                <?php echo showCultures($PDO) ?>
            </div>

            <div id="animals" class="hidden action">
                <?php echo showAnimals($PDO) ?>
            </div>

            <div id="tools" class="action">
                <p>--- Outils ---</p>
                <img src="../assets/images/Pelle.png" alt="pelle" class="item clickable" id="pelle" title="Retirer">
                <img src="../assets/images/faux.png" alt="faux" class="item clickable" id="faux" title="Récolter">
                <img src="../assets/images/arrosoir.png" alt="arrosoir" class="item clickable" id="arrosoir"
                    title="Arroser">
                <?php if ($_SESSION['playerInfo']['xp'] >= 3) {
                    echo "<img src='../assets/images/Engrais_chimique.png' alt='engrais chimique' class='item clickable' id='engrais chimique' 
                    title='Engrais chimique\nPrix : 3 chickoins\nEffet : Boost grandement\nla production d un champs\nmais baisse l indice\nécologique'>";
                    echo "<img src='../assets/images/Engrais_naturel.png' alt='engrais naturel' class='item clickable' id='engrais naturel' 
                    title='Engrais naturel\nPrix : 5 chickoins\nEffet : Boost légèrement\nla production d un champs\net augmente l indice\nécologique'>";
                } ?>
            </div>

            <div id="toolsAnimals" class="hidden action">
                <p>--- Outils ---</p>
                <img src="../assets/images/Pelle.png" alt="pelle" class="item clickable" id="pelle" title="Retirer">
                <img src="../assets/images/magic.png" alt="faux" class="item clickable" id="faux" title="Récolter">
                <img src="../assets/images/foin.png" alt="foin" class="item clickable" id="foin" title="Nourrir">
                <?php if ($_SESSION['playerInfo']['xp'] >= 3) {
                    echo "<img src='../assets/images/steroide.png' alt='steroïde' class='item clickable' id='steroide' 
                    title='Steroïdes\nPrix : 3 chickoins\nEffet : Boost grandement\nla production d un champs\nmais baisse l indice\nécologique'>";
                    echo "<img src='../assets/images/pomme.png' alt='pomme' class='item clickable' id='pomme' 
                    title='Pomme\nPrix : 5 chickoins\nEffet : Boost légèrement\nla production d un champs\net augmente l indice\nécologique'>";
                } ?>
            </div>

            <div id="sales" class="clickable" onclick="openInterface('ventes',event)">
                <p>Vendre</p>
                <p>--></p>
            </div>
        </div>
    </div>

    <div>
        <div id="prodSpace" class="fields">
            <?php
            $_SESSION['pageField'] = 0;
            echo showEveryField();
            ?>
        </div>
    </div>
</div>

<div id="eventAlert"></div>
<button id="quest-button"><img src="../assets/images/Trophée.png" alt="Boutton quête" id="img-quete"></button>

<?php if ($_SESSION['playerInfo']['tutoStep'] >= 0) { ?>
    <button id="tutoriel" class="clickable" onclick="openTuto(event)"><img src="../assets/images/poulet.png" alt="Tutoriel" title="Tutoriel"></button>
<?php } ?>

<button id="saison-btn" class="saison-button" title="Voir la saison actuelle">
    <?php
    $saisonInfo = $PDO->getSaison();
    $saisonId = $saisonInfo['saisonid'];
    $saisonImages = [
        1 => 'printemps.png',
        2 => 'ete.png',
        3 => 'automne.png',
        4 => 'hiver.png'
    ];
    ?>
    <img src="../assets/images/<?php echo $saisonImages[$saisonId]; ?>" alt="Saison actuelle" class="saison-icon">
</button>
<div id="saison-popup-container"></div>
<div id="interface"></div>
<div id='tuto'></div>
<div id="stock-div"></div>

<?php
require_once("../includes/footer.php");
?>

<script type="module" src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../includes/js/home.js"></script>
<script src="../includes/js/interfaces.js"></script>
<script src="../includes/js/auto_update.js"></script>
<script src="../includes/js/event.js"></script>
<script src="../includes/js/connexionWebSocket.js"></script>