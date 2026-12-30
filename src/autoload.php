<?php
// Règles à respecter :
//   - nos classes sont dans src/public/classes/ ;
//   - le fichier porte EXACTEMENT le nom de la classe : la classe "Cours" est dans "Cours.php".
//
// Les fichiers qui ne contiennent pas de classe (config.php, langue.php, auth.php) restent chargés
// avec require_once : l'autoloader ne sait charger que des classes.

spl_autoload_register(function (string $classe): void {
    // 1. Bibliothèque PHPMailer : ses classes ont un espace de noms (namespace), par exemple
    //    PHPMailer\PHPMailer\SMTP. Le début du nom correspond au dossier src/PHPMailer/PHPMailer/.
    $prefixeMailer = 'PHPMailer\\PHPMailer\\';
    if (str_starts_with($classe, $prefixeMailer)) {
        $nom = substr($classe, strlen($prefixeMailer));
        $fichier = __DIR__ . '/PHPMailer/PHPMailer/' . str_replace('\\', '/', $nom) . '.php';
    } else {
        // 2. Nos classes : src/public/classes/<NomDeLaClasse>.php
        $fichier = __DIR__ . '/public/classes/' . $classe . '.php';
    }

    // Si le fichier n'existe pas, on ne fait rien : PHP affichera lui-même
    // l'erreur "Class ... not found", ce qui aide à repérer une faute de frappe.
    if (is_file($fichier)) {
        require $fichier;
    }
});
