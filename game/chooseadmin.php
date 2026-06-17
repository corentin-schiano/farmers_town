<?php
require_once("../includes/header.php");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['joueur-mode'])) {
        // L'admin choisit de jouer
        $_SESSION['mode'] = 'joueur';
        header("Location: home.php");
        exit();
    } elseif (isset($_POST['admin-mode'])) {
        // L'admin choisit d'accéder au panel admin
        $_SESSION['mode'] = 'admin';
        header("Location: admin.php");
        exit();
    }
}

?>

<link rel="stylesheet" href="../assets/style/style-chooseadmin.css">

<form id="panel" method="POST">
    <img src="../assets/images/logo.png" alt="Farmer's Town">
    <section id="admin-section">
        <p>Vous souhaitez continuer en temps que :</p>

        <button type="submit" name="joueur-mode" class="button">Joueur</button>

        <button type="submit" name="admin-mode" class="button">Administrateur</button>
    </section>
</form>

<?php
require_once("../includes/footer.php");
?>