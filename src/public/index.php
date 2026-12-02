<?php
// Page d'accueil : on envoie l'élève au bon endroit.
session_start();

if (!empty($_SESSION["id_eleve"])) {
    header("Location: cours.php");
} else {
    header("Location: login.php");
}
exit;
