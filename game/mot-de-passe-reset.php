<?php
    require_once("../includes/header.php");
    require_once("../includes/pdo.php");

    global $PDO;
    $error = '';
    $success = '';
    $validToken = false;
    $token = '';
    if (isset($_GET['token']) && !empty($_GET['token'])) {
        $token = $_GET['token'];

        // Valider le token
        $email = $PDO->validatePasswordResetToken($token);

        if ($email === -1) {
            $error = "Une erreur est survenue. Veuillez réessayer.";
        } elseif ($email === 0) {
            $error = "Ce lien de réinitialisation est invalide ou a expiré. Veuillez faire une nouvelle demande.";
        } else {
            $validToken = true;
        }
    } else {
        $error = "Lien de réinitialisation invalide.";
    }

    // Traitement du formulaire de réinitialisation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
        $token = isset($_POST['token']) ? htmlspecialchars(trim($_POST['token'])) : '';
        $newPassword = isset($_POST['new_password']) ? htmlspecialchars(trim($_POST['new_password'])) : '';
        $confirmPassword = isset($_POST['confirm_password']) ? htmlspecialchars(trim($_POST['confirm_password'])) : '';

        if (empty($newPassword) || empty($confirmPassword)) {
            $error = "Veuillez remplir tous les champs.";
        } elseif (strlen($newPassword) < 6) {
            $error = "Le mot de passe doit contenir au moins 6 caractères.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "Les mots de passe ne correspondent pas.";
        } else {
            // Réinitialiser le mot de passe
            $result = $PDO->resetPasswordWithToken($token, $newPassword);

            if ($result === -1) {
                $error = "Une erreur est survenue. Veuillez réessayer.";
            } elseif ($result === 0) {
                $error = "Le lien de réinitialisation est invalide ou a expiré.";
            } else {
                $success = "Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.";
                $validToken = false;

                header("refresh:3;url=connexion.php");
            }
        }
    }
?>

<link rel="stylesheet" href="../assets/style/style-connexion.css">
<link rel="stylesheet" href="../assets/style/style-mot-de-passe-oublie.css">
<html>
    <body>
    <div class="authentification-switch">
        <div class="authentification-card">

            <img class="authentification-logo" src="../images/logo.png" alt="Farmer's Town">

            <h2 class="page-title">Réinitialisation du mot de passe</h2>

            <?php if (!empty($error)): ?>
                <div class="feedback-error" style="color: red; padding: 10px; margin: 10px 0; background: #ffe6e6; border-radius: 5px;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
                <div class="back-to-login">
                    <a href="mot-de-passe-oublie.php">Faire une nouvelle demande</a> |
                    <a href="connexion.php">Retour à la connexion</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="feedback-success" style="color: green; padding: 10px; margin: 10px 0; background: #e6ffe6; border-radius: 5px;">
                    <?php echo htmlspecialchars($success); ?>
                    <p style="margin-top: 10px; font-size: 14px;">Redirection automatique vers la page de connexion...</p>
                </div>
            <?php endif; ?>

            <?php if ($validToken && empty($success)): ?>
                <p class="page-subtitle">Entrez votre nouveau mot de passe.</p>

                <form class="authentification-form" method="POST" action="">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <label>Nouveau mot de passe</label>
                    <input class="authentification-input" type="password" name="new_password" required minlength="6" placeholder="Au moins 6 caractères">

                    <label>Confirmer le mot de passe</label>
                    <input class="authentification-input" type="password" name="confirm_password" required minlength="6">

                    <button class="btn" type="submit" name="reset_password">Réinitialiser le mot de passe</button>
                </form>

                <div class="back-to-login">
                    <a href="connexion.php">Retour à la connexion</a>
                </div>
            <?php endif; ?>

        </div>
    </div>

<?php
require_once("./includes/footer.php");
?>
