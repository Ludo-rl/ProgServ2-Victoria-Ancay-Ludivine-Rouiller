<?php
// À inclure dans chaque page, AVANT toute sortie HTML (le cookie est envoyé dans les en-têtes).
// La langue est mémorisée dans un cookie : elle reste valable même après la fermeture
// du navigateur et même si l'élève n'est pas connecté.

const LANGUES_DISPONIBLES = ["fr" => "Français", "en" => "English"];
const LANGUE_PAR_DEFAUT = "fr";

// Durée de vie du cookie : 30 jours (en secondes)
const DUREE_COOKIE_LANGUE = 30 * 24 * 60 * 60;

// 1. Langue par défaut
$langue = LANGUE_PAR_DEFAUT;

// 2. Si un cookie existe et qu'il est valide, on l'utilise.
//    On accepte seulement les codes de la liste (jamais une valeur libre).
if (isset($_COOKIE["langue"]) && array_key_exists($_COOKIE["langue"], LANGUES_DISPONIBLES)) {
    $langue = $_COOKIE["langue"];
}

// 3. Si l'élève clique sur un lien ?lang=en (et que le code est valide),
//    cela passe avant le cookie, et on mémorise le nouveau choix.
if (isset($_GET["lang"]) && array_key_exists($_GET["lang"], LANGUES_DISPONIBLES)) {
    $langue = $_GET["lang"];
    setcookie("langue", $langue, [
        "expires" => time() + DUREE_COOKIE_LANGUE,
        "path" => "/",                 // valable sur tout le site
        "secure" => !empty($_SERVER["HTTPS"]),   // seulement en HTTPS quand le site l'est
        "httponly" => true,            // illisible par du JavaScript
        "samesite" => "Lax",
    ]);
}

// 4. Chargement des textes de la langue choisie
$textes = require __DIR__ . '/../langues/' . $langue . '.php';

// Retourne le texte correspondant à une clé.
// Si la clé n'existe pas, on affiche la clé : on repère vite un oubli.
// Les valeurs supplémentaires remplacent les %d / %s du texte.
function t(string $cle, ...$valeurs): string {
    global $textes;
    $texte = $textes[$cle] ?? $cle;
    return vsprintf($texte, $valeurs);
}
