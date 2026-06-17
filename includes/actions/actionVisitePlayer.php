<?php
session_start();
include_once("../pdo.php");
include_once("../utils.php");
global $PDO;

if ($_GET["action"] == "visite") {
    $_SESSION["visiteInfo"] = $PDO->loadPlayerInfo($_GET["id"]);
?>

    <div id="main_menu">
        <div>
            <img src="../assets/images/silo.png" alt="Silo basique" id="silo">
            <img src="../assets/images/grange.png" alt="Grange basique" id="grange" class="clickable">
            <div id="stock-div"></div>
        </div>

        <div id="actions">
            <div id="visite">
                <h1>Ferme de <?php echo $_SESSION["visiteInfo"]["playerInfo"]["pseudo"]; ?></h1>
                <p>Profite et fait un tour !</p>
            </div>

            <div id="btRentrer" class="clickable" onclick="backhome(event)">
                <p>Retour</p>
                <p>--></p>
            </div>
        </div>
    </div>

    <div>
        <div id="prodSpace" class="fields">
            <?php
            $_SESSION['pageField'] = 0;
            echo showEveryFieldPlayerVisited();
            ?>
        </div>
    </div>

<?php } else {
    unset($_SESSION["visiteInfo"]);
?>

    <div id="main_menu">
        <div>
            <img src="../assets/images/silo.png" alt="Silo basique" id="silo" class="clickable" title="Afficher les stocks">
            <img src="../assets/images/grange.png" alt="Grange basique" id="grange" class="clickable">
            <div id="stock-div"></div>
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
                <img src="../assets/images/faux.png" alt="faux" class="item clickable" id="faux" title="Récolter">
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
<?php } ?>