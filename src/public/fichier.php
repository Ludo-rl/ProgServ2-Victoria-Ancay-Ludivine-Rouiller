<?php
// Ouvre ou télécharge le fichier d'un résumé : fichier.php?id=<id du résumé>
// Les fichiers sont rangés hors du dossier public : on ne peut donc les atteindre que par cette page,
// et seulement si le résumé appartient à l'élève connecté.
require_once __DIR__ . '/classes/GestionDB.php';
require_once __DIR__ . '/classes/Fichier.php';
require_once __DIR__ . '/classes/Resume.php';
require_once __DIR__ . '/classes/ResumeManager.php';

session_start();

if (empty($_SESSION["id_eleve"])) {
    header("Location: login.php");
    exit;
}

$idResume = (int) ($_GET["id"] ?? 0);
$gestionDB = new GestionDB();
$fichier = (new ResumeManager($gestionDB->getPdo()))->trouverFichierDuResume($idResume, (int) $_SESSION["id_eleve"]);

// basename() : on ne garde que le nom, jamais un chemin
$chemin = $fichier === null ? "" : __DIR__ . '/../uploads/' . basename($fichier->getCheminStockage());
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
