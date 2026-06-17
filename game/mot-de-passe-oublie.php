<?php
    require_once("../includes/header.php");
    require_once("../includes/pdo.php");
    require_once("../includes/mail-config.php");

    global $PDO;
    $feedback = '';
    $error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['email'])) {
    $email = trim($_POST['email']);

    try {
        $playerId = $PDO->getPlayerByEmail($email);

        if ($playerId && $playerId !== -1) {
            $stmt = $PDO->getBddLink()->prepare("SELECT playerpseudo FROM player WHERE playerid = ?");
            $stmt->execute([(int)$playerId]);
            $playerData = $stmt->fetch(PDO::FETCH_ASSOC);

            $pseudo = $playerData['playerpseudo'] ?? 'Joueur';
            $token = bin2hex(random_bytes(32));

            if ($PDO->createPasswordResetToken((int)$playerId, $token) === 1) {
                $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
                $protocol = $isHttps ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

                $resetLink = $protocol . '://' . $host . '/game/mot-de-passe-reset.php?token=' . urlencode($token);

                $mailer = new Mailer();
                $emailSent = $mailer->sendPasswordReset($email, $pseudo, $resetLink);

                if ($emailSent) {
                    $message = "Le lien de réinitialisation a été envoyé par email.";
                } else {
                    $message = "Le token a été créé mais l'envoi du mail a échoué.";
                    error_log("MAIL ERROR: " . $mailer->getLastError());
                }
            } else {
                $message = "Erreur lors de la création du token.";
            }
        } else {
            $message = "Aucun compte trouvé pour cet email.";
        }
    } catch (Exception $e) {
        $message = "Erreur interne.";
        error_log("RESET PASSWORD ERROR: " . $e->getMessage());
    }
}
?>

<link rel=stylesheet href="../assets/style/style-connexion.css">
<link rel="stylesheet" href="../assets/style/style-mot-de-passe-oublie.css">
<html>
    <body>
    <div class="authentification-switch">
        <div class="authentification-card">

            <img class="authentification-logo" src="../assets/images/logo.png" alt="Farmer's Town">

            <h2 class="page-title">Mot de passe oublié</h2>
            <p class="page-subtitle">Entrez votre adresse mail pour recevoir un lien de réinitialisation.</p>

            <?php if (!empty($error)): ?>
                <div class="feedback-error" style="color: red; padding: 10px; margin: 10px 0; background: #ffe6e6; border-radius: 5px;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($feedback)): ?>
                <div class="feedback-success" style="color: green; padding: 10px; margin: 10px 0; background: #e6ffe6; border-radius: 5px;">
                    <?php echo htmlspecialchars($feedback); ?>
                </div>
            <?php endif; ?>
            <form class="authentification-form" method="post" action="">
                <label>Adresse mail</label>
                <input class="authentification-input" type="email" name="email" required>
                <button class="btn" type="submit">Envoyer le lien</button>
            </form>

            <div class="back-to-login">
                <a href="connexion.php">Retour à la connexion</a>
            </div>

        </div>
    </div>

<?php
require_once("../includes/footer.php");
?>
