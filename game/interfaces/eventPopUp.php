<?php
    session_start();
    if(isset($_GET['eventId'])){
        $eventName = '';
        switch($_GET['eventId']){
            case 0:
                if($_SESSION['currentSaison'] != 4){
                    $eventName = 'Pluie';
                    $descr = 'Boost de récolte des plantes';
                }else{
                    $eventName = 'Neige';
                    $descr = 'Les cultures donnent moins de récolte';
                }
                break;
            case 1:
                $eventName = 'Corbeau';
                $descr = 'Les corbeaux attaques, des champs ont été sacagé';
                break;
            case 2:
                $eventName = 'Secheresse';
                $descr = 'Les cultures donnent moins de récolte';
                break;
        }
?>
    <link href="../../assets/style/interfaces.css" rel="stylesheet">
    <section id="sectionEvent">
        <p>Evènement aléatoire : <?= $eventName ?></p>
        <p><?= $descr ?></p>
    </section>
<?php
    }
?>