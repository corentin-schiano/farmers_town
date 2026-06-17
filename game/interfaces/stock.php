<?php 
    session_start();
    require_once("../../includes/pdo.php");
    global $PDO;

    $html = "";
    $changeTuto = false;

    $html .= "<section id='stock-section'>";
    $html .= "<h1>Stock</h1>";
        $total = 0;
        foreach($_SESSION['stockInfo'] as $ressource){
            $total += $ressource["quantite"];
        }
        $html .= "<h2>".$total."/".$_SESSION['playerInfo']['stockMax']."</h2>"; 

        $html .= "<div id='products'>";
        $stockCultures = $_SESSION['stockInfo'];
        foreach ($stockCultures as $cultureStock){
            if ($cultureStock['cultureid'] < 100){
                $html .= "<p><img src='../../assets/images/cultures/culture_".$cultureStock['culturename'].".png' alt='".$cultureStock['culturename']."'>";
                $html .= " : ".$cultureStock['quantite']."</p>";
            } else {
                $html .= "<p><img src='../../assets/images/animaux/".$cultureStock['culturename'].".png' alt='".$cultureStock['culturename']."'>";
                $html .= " : ".$cultureStock['quantite']."</p>";
            }
        }
        $html .= "</div>";

        if($_SESSION['playerInfo']['stockMax'] < 200){
            $currentUpgrade = ($_SESSION['playerInfo']['stockMax'] - 20)/30;
            $price = round(30 + (5000 -30)*pow($currentUpgrade/8, 3.25));
            $html .= "<button id='btUpSilo' value='".$price."' title='Améliorer le silo : \n".$price." chickoins' 
                onclick='upgradeStock(event)' class='clickable'>Upgrade (".$price." <img 
                src='../../assets/images/money.png' alt='chickoins' class='xsmall'>)</button>";
        } else {
            $html .= "<p id='btUpSilo'>Niveau Max</p>";
        }

        if($_SESSION['playerInfo']['tutoStep'] == 5){
            $PDO->decreaseTuto($_SESSION['playerInfo']['id']);
            $_SESSION['playerInfo']['tutoStep'] += -1;
            $changeTuto = true;
        }

    $html .= "<span id='notifStock'></span>";
    $html .= "</section>";

    echo json_encode(['html' => $html, 'changeTuto' => $changeTuto]);
    exit;
?>