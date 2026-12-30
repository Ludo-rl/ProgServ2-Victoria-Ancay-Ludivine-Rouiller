<?php
// Ouvre ou télécharge le fichier d'un résumé : fichier.php?id=<id du résumé>
// Les fichiers sont rangés hors du dossier public : on ne peut donc les atteindre que par cette page,
// et seulement si le résumé appartient à l'élève connecté.
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/auth.php';

session_start();

$gestionDB = new GestionDB();
$eleveConnecte = exigerConnexion(new ElevesManager($gestionDB->getPdo()));   // élèves connectés seulement

$idResume = (int) ($_GET["id"] ?? 0);
$fichier = (new ResumeManager($gestionDB->getPdo()))->trouverFichierDuResume($idResume, (int) $eleveConnecte->getId());

// Le chemin complet est construit par Fichier (il ne garde que le nom du fichier, jamais un chemin)
$chemin = $fichier === null ? "" : Fichier::cheminComplet($fichier->getCheminStockage());
if ($fichier === null || !is_file($chemin)) {
    http_response_code(404);
    exit("Fichier introuvable.");
}

// PDF et images s'ouvrent dans le navigateur, les autres formats se téléchargent
$ouvrableDansLeNavigateur = in_array($fichier->getTypeMime(), ["application/pdf", "image/jpeg", "image/png"], true);
$nomTelechargement = str_replace(['"', "\r", "\n"], "", $fichier->getNomOriginal());

header("Content-Type: " . $fichier->getTypeMime());
header("Content-Length: " . filesize($chemin));
header("Content-Disposition: " . ($ouvrableDansLeNavigateur ? "inline" : "attachment") . '; filename="' . $nomTelechargement . '"');
header("X-Content-Type-Options: nosniff");
readfile($chemin);
