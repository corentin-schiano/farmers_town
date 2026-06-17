<?php

require_once __DIR__ . '/../vendor/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private $mail;
    private $lastError = '';

    public function __construct()
    {
        $this->mail = new PHPMailer(true);

        $this->mail->isSMTP();
        $this->mail->Host = 'smtp.mail.ovh.net';
        $this->mail->SMTPAuth = true;
        $this->mail->Username = 'titouan@titdev.fr';
        $this->mail->Password = 'Tinouch73*';
        $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $this->mail->Port = 465;

        $this->mail->CharSet = 'UTF-8';
        $this->mail->Timeout = 10;

        $this->mail->SMTPDebug = 0;
        $this->mail->Debugoutput = 'error_log';

        $this->mail->setFrom('titouan@titdev.fr', 'Farmers Town');
        $this->mail->isHTML(true);
    }

    public function sendPasswordReset($email, $pseudo, $resetLink)
    {
        try {
            $this->mail->clearAddresses();
            $this->mail->clearAttachments();

            $this->mail->addAddress($email, $pseudo);
            $this->mail->Subject = 'Réinitialisation du mot de passe';
            $this->mail->Body = "
                Bonjour {$pseudo},<br><br>
                Clique sur le lien ci-dessous pour réinitialiser ton mot de passe :<br><br>
                <a href=\"{$resetLink}\">{$resetLink}</a><br><br>
                Ce lien expire dans 1 heure.
            ";
            $this->mail->AltBody = "Lien de réinitialisation : {$resetLink}";

            return $this->mail->send();
        } catch (Exception $e) {
            $this->lastError = $this->mail->ErrorInfo ?: $e->getMessage();
            error_log('MAIL ERROR: ' . $this->lastError);
            return false;
        }
    }

    public function getLastError()
    {
        return $this->lastError;
    }
}