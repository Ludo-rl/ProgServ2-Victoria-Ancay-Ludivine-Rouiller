<?php

session_start();

if (!empty($_SESSION["id_eleve"])) {
    header("Location: cours.php");
} else {
    header("Location: login.php");
}
exit;
