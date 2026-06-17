<?php
    require_once("../includes/header.php");
    require_once("../includes/pdo.php");

    global $PDO;
    $error = '';
    $success = '';

    // connexion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $email = isset($_POST['login_email']) ? htmlspecialchars(trim($_POST['login_email'])) : '';
        $password = isset($_POST['login_password']) ? htmlspecialchars(trim($_POST['login_password'])) : '';

        if (empty($email) || empty($password)) {
            $error = "Veuillez remplir tous les champs.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Adresse email invalide.";
        } else {
            $result = $PDO->checkPLayerInfo($email, $password);

            if ($result === -1) {
                $error = "Une erreur est survenue lors de la connexion.";
            } elseif ($result === 0) {
                $error = "Email ou mot de passe incorrect.";
            } elseif (isset($result['ban'])) {
                $until = $result['ban']['banned_until'] ?? '';
                $reason = $result['ban']['reason'] ?? '';
                $error = "Compte banni jusqu'au " . $until . ($reason ? " (Raison: " . $reason . ")" : "") . ".";
            } else {
                // Connexion réussie
                $_SESSION = $result;

                // Redirection vers la page de choix admin si l'utilisateur est admin
                if ($result['playerInfo']['admin'] == 1) {
                    header("Location: ./chooseadmin.php");
                    exit(0);
                } else {
                    header("Location: ./home.php");
                    exit(0);
                }
            }
        }
    }

    // inscription
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
        $email = isset($_POST['signup_email']) ? htmlspecialchars(trim($_POST['signup_email'])) : '';
        $pseudo = isset($_POST['signup_pseudo']) ? htmlspecialchars(trim($_POST['signup_pseudo'])) : '';
        $password = isset($_POST['signup_password']) ? htmlspecialchars(trim($_POST['signup_password'])) : '';

        if (empty($email) || empty($pseudo) || empty($password)) {
            $error = "Veuillez remplir tous les champs.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Adresse email invalide.";
        } elseif (strlen($password) < 6) {
            $error = "Le mot de passe doit contenir au moins 6 caractères.";
        } elseif (strlen($pseudo) < 3) {
            $error = "Le pseudo doit contenir au moins 3 caractères.";
        } else {
            // Vérification email unique
            $emailCheck = $PDO->isUniqueEmail($email);
            if ($emailCheck === -1) {
                $error = "Une erreur est survenue lors de la vérification de l'email.";
            } elseif ($emailCheck == 0) {
                $error = "Cet email est déjà utilisé.";
            } else {
                // Vérification pseudo unique
                $pseudoCheck = $PDO->isUniquePseudo($pseudo);
                if ($pseudoCheck === -1) {
                    $error = "Une erreur est survenue lors de la vérification du pseudo.";
                } elseif ($pseudoCheck === 0) {
                    $error = "Ce pseudo est déjà utilisé.";
                } else {
                    // Création du compte
                    $result = $PDO->createPlayer($email, $pseudo, $password);

                    if ($result === -1) {
                        $error = "Une erreur est survenue lors de la création du compte.";
                    } else {
                        // Inscription réussie, connexion automatique
                        $_SESSION = $result;

                        header("Location: ./home.php");
                        exit();
                    }
                }
            }
        }
    }
?>

<link rel=stylesheet href="../assets/style/style-connexion.css">
<html>
    <body>
    <div class="authentification-switch">
        <div class="authentification-card">

            <img class="authentification-logo" src="../assets/images/logo.png" alt="Farmer's Town">

            <input id="tab-login" class="cache-pascache" type="radio" name="mode" checked>
            <input id="tab-signup" class="cache-pascache" type="radio" name="mode">

            <div class="authentification-tabs">
                <label for="tab-login">Se connecter</label>
                <label for="tab-signup">S’inscrire</label>
            </div>
            <hr>
            <?php if (!empty($error)): ?>
                <div class="error-message" style="color: red; padding: 10px; margin: 10px 0; background: #ffe6e6; border-radius: 5px;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="success-message" style="color: green; padding: 10px; margin: 10px 0; background: #e6ffe6; border-radius: 5px;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            <div class="authentification-panels">
                <section class="authentification-panel panel-login">
                    <form class="authentification-form" method="POST" action="">
                        <label>Adresse mail</label>
                        <input class="authentification-input" type="email" name="login_email" required>
                        <label>Mot de passe</label>
                        <input class="authentification-input" type="password" name="login_password" required>
                        <div id="mdpOubli"><a href="mot-de-passe-oublie.php">Mot de passe oublié</a></div>
                        <button class="btn" type="submit" name="login">Confirmer</button>
                    </form>
                </section>

                <section class="authentification-panel panel-signup">
                    <form class="authentification-form" method="POST" action="">
                        <label>Adresse mail</label>
                        <input class="authentification-input" type="email" name="signup_email" required>
                        <label>Pseudo</label>
                        <input class="authentification-input" type="text" name="signup_pseudo" required>
                        <label>Mot de passe</label>
                        <input class="authentification-input" type="password" name="signup_password" required>
                        <button class="btn" type="submit" name="signup">Confirmer</button>
                    </form>
                </section>
            </div>

        </div>
    </div>

<?php
require_once("../includes/footer.php");
?>
