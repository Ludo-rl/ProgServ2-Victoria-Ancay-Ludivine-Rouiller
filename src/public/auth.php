<?php
// Contrôles d'accès, à utiliser dans les pages protégées.
// À inclure APRÈS session_start().
//
// Le rôle est relu dans la base à CHAQUE requête (pas gardé dans la session) :
// si un admin retire les droits d'un compte, ça s'applique tout de suite.
require_once __DIR__ . '/classes/Eleves.php';
require_once __DIR__ . '/classes/ElevesManager.php';

// Page réservée aux élèves connectés. Retourne l'élève connecté.
function exigerConnexion(EleveManager $elevesManager): Eleves {
    if (empty($_SESSION["id_eleve"])) {
        header("Location: login.php");
        exit;
    }

    $eleve = $elevesManager->trouverParId((int) $_SESSION["id_eleve"]);
    if ($eleve === null) {
        // Le compte n'existe plus (supprimé) : on déconnecte
        $_SESSION = [];
        session_destroy();
        header("Location: login.php");
        exit;
    }
    return $eleve;
}

// Page réservée aux administrateurs. Retourne l'admin connecté.
function exigerAdmin(EleveManager $elevesManager): Eleves {
    $eleve = exigerConnexion($elevesManager);
    if (!$eleve->estAdmin()) {
        http_response_code(403);
        exit(function_exists("t") ? t("admin.acces_refuse") : "Accès refusé.");
    }
    return $eleve;
}

// Jeton anti-CSRF : un secret propre à la session, mis dans les formulaires sensibles
function jetonCsrf(): string {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

// Vérifie le jeton reçu avec le formulaire
function verifierCsrf(mixed $jeton): bool {
    return is_string($jeton)
        && isset($_SESSION["csrf"])
        && hash_equals($_SESSION["csrf"], $jeton);
}
