<?php
// Envoi d'e-mails avec PHPMailer. Les pages appellent seulement cette classe :
// elles n'ont pas besoin de connaître PHPMailer ni la configuration SMTP.
require_once __DIR__ . '/../../PHPMailer/PHPMailer/Exception.php';
require_once __DIR__ . '/../../PHPMailer/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

class Mailer {
    // src/mail.ini (en dehors de public/, donc jamais téléchargeable)
    private const FICHIER_CONFIG = __DIR__ . '/../../mail.ini';

    private array $config;

    public function __construct() {
        $config = @parse_ini_file(self::FICHIER_CONFIG);
        if ($config === false) {
            throw new RuntimeException("Fichier de configuration e-mail introuvable ou illisible : mail.ini");
        }
        $this->config = $config;
    }

    // Adresse du site SANS barre finale. Elle vient de mail.ini, jamais de la requête du visiteur :
    // sinon quelqu'un pourrait fabriquer un lien piégé en falsifiant l'en-tête Host.
    public function getUrlBase(): string {
        return rtrim($this->config["base_url"], "/");
    }

    // Envoie un e-mail (HTML + version texte). Retourne true si envoyé, false sinon.
    // En cas d'échec, l'erreur est écrite dans le journal et la page continue de fonctionner.
    public function envoyer(string $adresse, string $sujet, string $html, string $texte): bool {
        $mail = new PHPMailer(true);   // true : PHPMailer lance des exceptions en cas d'erreur

        try {
            $avecAuthentification = filter_var($this->config["authentication"], FILTER_VALIDATE_BOOLEAN);

            $mail->isSMTP();
            $mail->Host = $this->config["host"];
            $mail->Port = (int) $this->config["port"];
            $mail->SMTPAuth = $avecAuthentification;
            $mail->Timeout = 10;   // ne pas bloquer la page si le serveur ne répond pas
            if ($avecAuthentification) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;   // port 465 : connexion chiffrée
                $mail->Username = $this->config["username"];
                $mail->Password = $this->config["password"];
            } else {
                $mail->SMTPAutoTLS = false;   // Mailpit local : pas de chiffrement
            }
            $mail->CharSet = "UTF-8";
            $mail->Encoding = "base64";

            $mail->setFrom($this->config["from_email"], $this->config["from_name"]);
            $mail->addAddress($adresse);

            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body = $html;
            $mail->AltBody = $texte;   // pour les messageries qui n'affichent pas le HTML

            $mail->send();
            return true;
        } catch (MailException $e) {
            error_log("Envoi d'e-mail impossible : " . $mail->ErrorInfo);
            return false;
        }
    }
}
