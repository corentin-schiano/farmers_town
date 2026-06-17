<?php
session_start();
require_once("../../includes/pdo.php");

global $PDO;

/* 10 phases (pour ajouter il faut aussi modifier pdo)
        - Planter
        - Attendre
        - Recolter
        - Animaux
        - Attendre
        - Recolte
        - Stocks
        - Vendre
        - Quetes
        - Menu + classement
    */
$html = "";

$html .= "<link rel='stylesheet' href='../../assets/style/interfaces.css'>";

$html .= "<section id='tuto-section' class='contenu-interface'>";
$html .= "<div id='tutoDiv'>";
$html .= "<img id='MPoulet' src='../assets/images/poulet.png' alt='Tuteur'>";
$html .= "<div class='messageTuto'>";
$html .= "<div id='head'>";
$html .= "<p>M. PouLet</p>";
$html .= "<button class='close-btn' onclick='closeTuto(event)'>✕</button>";
$html .= "</div>";
$html .= "<p id='discour'>";
switch ($_SESSION['playerInfo']['tutoStep']) {
    case 10:
        $html .= "Bonjour, tu es nouveau non ? Bienvenu sur Farmer's Town, un super jeu où tu es le fermier !!\nJe suis 
                            M.PouLet et je vais te guider dans ce tutoriel.\nTout d'abord plantons un peu de blé . Pour cela, clique 
                            sur l'icone du blé dans tes Graines, puis clique sur un Champs.\nPS : pense à arroser tes Champs.";
        break;

    case 9:
        $html .= "Parfait, nous n'avons plus qu'a attendre que ça pousse!\nIl suffira ensuite de récolter le blé avec la 
                            faucille qui se trouve dans tes Outils.\nPS : pour avoir plus d'info il te suffit de survoler un objet.";
        break;

    case 8:
        $html .= "Voila, tu viens de récolter tes premiers blé, félicitation !\nLes Cultures ne sont pas la seule chose 
                            que tu peux récolter, en cliquant sur la Grange tu as accès aux Animaux.";
        break;

    case 7:
        $html .= "Voici l'intérieur de la Grange, là où se trouve tes Enclos avec les Animaux. Le principe est le même 
                            que pour les Cultures, voyons si tu as compris : place une poule s'il te plaît.";
        break;

    case 6:
        $html .= "Magnifique ! Là encore il faut attendre que les poules grandissent, tu pourras ensuite les récolter 
                            avec la baguette magique :) . PS : n'hésite pas à placer du foin dans les Enclos pour plus de rendement.";
        break;

    case 5:
        $html .= "Les Animaux rapportent différentes productions en même temps.\nCelles-ci sont stockées dans le Silo, 
                            tu peux cliquer dessus pour avoir plus de détails sur celui-ci.";
        break;

    case 4:
        $html .= "Voici ton Silo, tu peux y retrouver la liste détaillée de ce que tu possède. Attention, le Silo n'est 
                            pas infini et a une limite de contenance, pense à l'améliorer ou a vendre tes produits.\nD'ailleurs, 
                            allons vendre ta récolte, clique sur le bouton 'Vendre'.";
        break;

    case 3:
        $html .= "Voici l'interface de Vente, a gauche tu peux voir la courbe de progression du prix des produits que tu 
                            peux récolter. A droite tu peux vendre chaque produit en renseignant une quantité. Attention, les prix 
                            varient, il faut donc vendre lorsque cela t'es le plus favorable. Commence par vendre ce que tu as récolté.";
        break;

    case 2:
        $html .= "Superbe tu as gagné quelques chickoins !!  Mais j'y pense, avec tout ça tu as dû progresser dans tes 
                            Quêtes. Allons voir cela, clique sur le trophé.";
        break;

    case 1:
        $html .= "Ici se trouvent les Quêtes, les compléter te permet de d'augmenter le niveau de ta Ferme et débloquer 
                            plus de Cultures ou d'Animaux alors n'oublie pas de les consulter. Bon il est temps de finir ce tutoriel,
                            ouvre le menu et va voir ton Classement en ligne.";
        break;

    case 0:
        $html .= "Voici le Classement en ligne, où tu peux voir les profils des autres joueurs, visiter leurs fermes, les demander 
                            en ami, et bien d'autre encore.\nNous arrivons bientôt à la fin de ce tutoriel, je vais te laisser
                             explorer un peu par toi même. Reviens me voir quand tu auras fini.";
        $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
        $_SESSION['playerInfo']['tutoStep'] += -1;
        break;

    default:
        $html .= "Et bien voilà, tu as terminé le tutoriel !!!! Il te reste pas mal à découvir encore dans ta Ferme, explore donc 
                            aussi par toi même.\nBonne chance et amuse toi bien !! :)";
        break;
}
$html .= "</p>";
$html .= "<p id='skip' class='clickable' onclick='skip()'>(Passer le tutoriel)</p>";
$html .= "</div>";
$html .= "</div>";
$html .= "</section>";

echo json_encode(['html' => $html, 'changeTuto' => false]);
exit;
