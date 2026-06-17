<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/includes/pdo.php';
require_once __DIR__ . '/includes/mail-config.php';

global $PDO;

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function badge(bool $ok, string $okText = 'OK', string $koText = 'KO'): string
{
    $color = $ok ? '#0a7d2d' : '#b42318';
    $text = $ok ? $okText : $koText;
    return '<span style="display:inline-block;padding:4px 8px;border-radius:999px;background:' . $color . ';color:#fff;font-weight:700;">' . e($text) . '</span>';
}

$email = trim($_POST['email'] ?? $_GET['email'] ?? '');
$sendMail = isset($_POST['send_mail']);
$insertToken = isset($_POST['insert_token']);

$report = [];
$playerId = null;
$pseudo = null;
$token = null;
$resetLink = null;
$mailSent = false;
$mailError = null;

$report[] = ['PHP version', PHP_VERSION, true];
$report[] = ['OpenSSL chargé', extension_loaded('openssl') ? 'oui' : 'non', extension_loaded('openssl')];
$report[] = ['Classe PHPMailer', class_exists(\PHPMailer\PHPMailer\PHPMailer::class) ? 'trouvée' : 'introuvable', class_exists(\PHPMailer\PHPMailer\PHPMailer::class)];
$report[] = ['Classe PDO projet', isset($PDO) ? 'chargée' : 'absente', isset($PDO)];

if ($email !== '') {
    $emailValid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    $report[] = ['Email valide', $email, $emailValid];

    if ($emailValid && isset($PDO)) {
        try {
            $unique = $PDO->isUniqueEmail($email);
            $exists = ($unique === false);
            $report[] = ['Email présent en base', $exists ? 'oui' : 'non', $exists];

            if ($exists) {
                $playerId = $PDO->getPlayerByEmail($email);
                $report[] = ['Résultat getPlayerByEmail()', var_export($playerId, true), is_numeric($playerId) && (int)$playerId > 0];

                if (is_numeric($playerId) && (int)$playerId > 0) {
                    $stmt = $PDO->bddLink->prepare('SELECT playerpseudo, playeremail FROM player WHERE playerid = ?');
                    $stmt->execute([(int)$playerId]);
                    $playerRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                    $pseudo = $playerRow['playerpseudo'] ?? null;
                    $report[] = ['Pseudo trouvé', $pseudo ?? 'introuvable', !empty($pseudo)];

                    $token = bin2hex(random_bytes(32));
                    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $resetLink = ($isHttps ? 'https' : 'http') . '://' . $host . '/game/mot-de-passe-reset.php?token=' . urlencode($token);
                    $report[] = ['Lien de reset généré', $resetLink, true];

                    if ($insertToken) {
                        $insertRes = $PDO->createPasswordResetToken((int)$playerId, $token);
                        $report[] = ['Insertion token en base', (string)$insertRes, $insertRes === 1];
                    }

                    if ($sendMail) {
                        $mailer = new Mailer();
                        $mailSent = $mailer->sendPasswordReset($email, $pseudo ?: 'Joueur', $resetLink);
                        $mailError = $mailer->getLastError();
                        $report[] = ['Envoi email', $mailSent ? 'email envoyé' : ('échec : ' . ($mailError ?: 'erreur inconnue')), $mailSent];
                    }
                }
            }
        } catch (Throwable $e) {
            $report[] = ['Exception debug', $e->getMessage(), false];
        }
    }
}

$warnings = [
    "Bug détecté dans game/mot-de-passe-oublie.php : getPlayerByEmail() retourne un playerid, pas un tableau. L'accès à ['playerpseudo'] casse le flux.",
    "Bug détecté dans game/mot-de-passe-oublie.php : createPasswordResetToken() attend un playerid, mais le script lui envoie l'email.",
    "Bug détecté dans includes/pdo.php : resetPasswordWithToken() utilise getPlayerByEmail() puis tente encore ['playerid'] sur le résultat."
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mail debug mot de passe oublié</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f6f8fb; color:#1d2939; margin:0; padding:24px; }
        .wrap { max-width: 1100px; margin: 0 auto; }
        .card { background:#fff; border-radius:16px; padding:24px; box-shadow:0 8px 30px rgba(16,24,40,.08); margin-bottom:20px; }
        h1,h2 { margin-top:0; }
        table { width:100%; border-collapse:collapse; }
        th,td { text-align:left; padding:12px; border-bottom:1px solid #eaecf0; vertical-align:top; }
        input[type=email] { width:100%; padding:12px; border:1px solid #d0d5dd; border-radius:10px; box-sizing:border-box; }
        label { display:block; font-weight:700; margin-bottom:8px; }
        .actions { display:flex; gap:12px; flex-wrap:wrap; margin-top:16px; }
        .btn { border:0; border-radius:10px; padding:12px 16px; font-weight:700; cursor:pointer; }
        .btn-primary { background:#175cd3; color:#fff; }
        .btn-secondary { background:#d92d20; color:#fff; }
        .btn-light { background:#344054; color:#fff; }
        code, pre { background:#101828; color:#f8fafc; border-radius:10px; }
        code { padding:3px 6px; }
        pre { padding:16px; overflow:auto; white-space:pre-wrap; word-break:break-word; }
        ul { margin:0; padding-left:20px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Debug mail mot de passe oublié</h1>
        <form method="post">
            <label for="email">Adresse email à tester</label>
            <input id="email" type="email" name="email" value="<?= e($email) ?>" placeholder="joueur@exemple.com" required>
            <div class="actions">
                <button class="btn btn-light" type="submit">Tester sans envoi</button>
                <button class="btn btn-primary" type="submit" name="insert_token" value="1">Tester + insérer le token</button>
                <button class="btn btn-secondary" type="submit" name="send_mail" value="1">Tester + envoyer le mail</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Résultats</h2>
        <table>
            <thead>
                <tr>
                    <th>Test</th>
                    <th>Valeur</th>
                    <th>État</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($report as [$label, $value, $ok]): ?>
                <tr>
                    <td><?= e($label) ?></td>
                    <td><?= e($value) ?></td>
                    <td><?= badge((bool)$ok) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Warnings trouvés dans le code actuel</h2>
        <ul>
            <?php foreach ($warnings as $warning): ?>
                <li><?= e($warning) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <?php if ($token !== null): ?>
    <div class="card">
        <h2>Données générées</h2>
        <p><strong>Player ID :</strong> <?= e((string)$playerId) ?></p>
        <p><strong>Pseudo :</strong> <?= e((string)$pseudo) ?></p>
        <p><strong>Token :</strong> <code><?= e($token) ?></code></p>
        <p><strong>Lien :</strong> <a href="<?= e((string)$resetLink) ?>" target="_blank" rel="noopener noreferrer"><?= e((string)$resetLink) ?></a></p>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2>Correctif conseillé dans mot-de-passe-oublie.php</h2>
<pre><?php
$snippet = <<<'CODE'
$playerId = $PDO->getPlayerByEmail($email);

if ($playerId && $playerId !== -1) {
    $stmt = $PDO->getBddLink()->prepare("SELECT playerpseudo FROM player WHERE playerid = ?");
    $stmt->execute([(int)$playerId]);
    $playerData = $stmt->fetch(PDO::FETCH_ASSOC);

    $pseudo = $playerData['playerpseudo'] ?? 'Joueur';
    $token = bin2hex(random_bytes(32));

    if ($PDO->createPasswordResetToken((int)$playerId, $token) === 1) {
        $mailer = new Mailer();
        $mailer->sendPasswordReset($email, $pseudo, $resetLink);
    }
}
CODE;
echo e($snippet);
?></pre>
    </div>
</div>
</body>
</html>
