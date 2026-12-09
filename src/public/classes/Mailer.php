<?php
// Envoi des e-mails de l'application (en local, ils arrivent dans Mailpit).
class Mailer {
    private const EXPEDITEUR = "central@localhost";

    // Retourne true si l'e-mail a été accepté pour envoi
    public function envoyer(string $destinataire, string $sujet, string $message): bool {
        // Sécurité : on refuse une adresse invalide ou contenant un retour à la ligne
        // (sinon quelqu'un pourrait injecter de faux en-têtes)
        if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $entetes = "From: Central <" . self::EXPEDITEUR . ">\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8";

        // Le sujet est encodé pour garder les accents
        $sujet = mb_encode_mimeheader(str_replace(["\r", "\n"], " ", $sujet), "UTF-8");

        return mail($destinataire, $sujet, $message, $entetes);
    }
}
