<?php 
    session_start();
    require_once("../../includes/pdo.php");
    global $PDO;

    $html = "";
    $changeTuto = false;

    $html .= "<section id='ventes' class='contenu-interface'>";
    $html .= "<h1>Vendre</h1>";
    $html .= "<div id='liste-prix'><canvas></canvas></div>";
    $html .= "<div id='liste-ventes'>";

        $liste_prix = $PDO->get_liste_prix();

        foreach ($_SESSION["stockInfo"] as $culture) {
            $produit = $culture["culturename"];
            $stock = $culture["quantite"];
            $prix = $liste_prix[$culture["cultureid"]];
            $html .= "
                               <div class='item-vente' id='".$produit."'>
                                   <p class='prix-vente'> <img width='32' height='32' src='../assets/images/";
                        if ($culture['cultureid'] < 100) {
                            $html .= "cultures/culture_";
                                    } else {
                            $html .= "animaux/";
                        }
                                   $html .= $produit.".png'
                                       alt='".$produit."'
                                       title='".ucfirst($produit). "\nPrix de vente : ".$prix." chickoins'/>"
                    .$prix." <img src='../assets/images/money.png' alt='Pièces' width='16' height='16'>/u";
                    
                    if ($_SESSION['playerInfo']['indiceEco'] <= 4){
                        $html .= "<span class='warning'> (-".($prix*0.25).")</span>";
                    }
                    else if ($_SESSION['playerInfo']['indiceEco'] <= 4){
                        $html .= "<span class='confirm'> (+".($prix*0.25).")</span>";
                    }

                    $html .= "</p>
                                   <p class='stock-vente'>En stock : ".$stock."</p>
                                   <input type='number' min='0' max='".$stock."'/>
                                   <button class='max-value-button'>MAX</button>
                                   <button>Vendre</button>
                               </div>";
        }
    $html .= "</div>";
    $html .= "<div class='notifHandler'></div>";
    $html .= "</section>";

    if($_SESSION['playerInfo']['tutoStep'] == 4){
        $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
        $_SESSION['playerInfo']['tutoStep'] += -1;
        $changeTuto = true;
    }

    echo json_encode(['html' => $html, 'changeTuto' => $changeTuto]);
    exit;
?>
