<?php
require_once __DIR__ . '/auth.php';   // verifierCsrf()

session_start();

// Le lien « Se déconnecter » contient le jeton de la session : une page d'un autre site
// ne peut pas le deviner, donc ne peut pas nous déconnecter à notre insu.
if (verifierCsrf($_GET["csrf"] ?? null)) {
    $_SESSION = [];      // on vide les données de la session
    session_destroy();   // et on détruit la session
    header("Location: login.php");
} else {
    header("Location: index.php");
}
exit;
