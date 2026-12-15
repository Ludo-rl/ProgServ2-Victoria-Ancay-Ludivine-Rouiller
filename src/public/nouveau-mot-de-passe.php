<?php
require_once __DIR__ . '/classes/GestionDB.php';
require_once __DIR__ . '/classes/Eleves.php';
require_once __DIR__ . '/classes/ElevesManager.php';
require_once __DIR__ . '/classes/ReinitialisationManager.php';
require_once __DIR__ . '/langue.php';
require_once __DIR__ . '/auth.php';   // jetonCsrf() et verifierCsrf()

session_start();

if (!empty($_SESSION["id_eleve"])) {
    header("Location: cours.php");
    exit;
}

$gestionDB = new GestionDB();
$elevesManager = new EleveManager($gestionDB->getPdo());
$reinitManager = new ReinitialisationManager($gestionDB->getPdo());

// Le jeton arrive dans le lien (GET), puis dans un champ caché du formulaire (POST)
$jeton = (string) ($_POST["token"] ?? $_GET["token"] ?? "");
$idEleve = null;
$erreur = "";

try {
    // Le jeton doit exister et ne pas être expiré, à l'affichage ET à l'envoi du formulaire
    if ($jeton !== "") {
        $idEleve = $reinitManager->trouverEleveValide($jeton);
    }

    if ($idEleve !== null && $_SERVER["REQUEST_METHOD"] == "POST") {
        $motDePasse = $_POST["mot_de_passe"] ?? "";   // jamais de trim() sur un mot de passe
        $confirmation = $_POST["confirmation"] ?? "";

        if (!verifierCsrf($_POST["csrf"] ?? null)) {
            $erreur = t("erreur.generale");
        } elseif (mb_strlen($motDePasse) < Eleves::MOT_DE_PASSE_LONGUEUR_MIN) {
            $erreur = t("creer.erreur_mdp_court", Eleves::MOT_DE_PASSE_LONGUEUR_MIN);
        } elseif ($motDePasse !== $confirmation) {
            $erreur = t("nouveau.erreur_differents");
        } else {
            $elevesManager->changerMotDePasse($idEleve, password_hash($motDePasse, PASSWORD_DEFAULT));
            $reinitManager->supprimerPourEleve($idEleve);   // le lien ne sert qu'une seule fois
            header("Location: login.php?reinit=1");
            exit;
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $erreur = t("erreur.generale");
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Le jeton est dans l'adresse de la page : on ne l'envoie à aucun autre site (polices Google, etc.) -->
    <meta name="referrer" content="no-referrer">
    <title><?= htmlspecialchars(t("nouveau.titre_page")) ?> · Central</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/auth.css">
</head>

<body>
    <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
        <symbol id="i-circle-alert" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" x2="12" y1="8" y2="12" />
            <line x1="12" x2="12.01" y1="16" y2="16" />
        </symbol>
        <symbol id="i-arrow-right" viewBox="0 0 24 24">
            <path d="M5 12h14" />
            <path d="m12 5 7 7-7 7" />
        </symbol>
    </svg>

    <div class="auth">
        <main class="auth__panel">
            <?php if ($idEleve === null) { ?>
                <p class="eyebrow"><?= htmlspecialchars(t("nouveau.accroche")) ?></p>
                <h1 class="auth__title"><?= htmlspecialchars(t("nouveau.lien_invalide_titre")) ?></h1>
                <p class="auth__lead"><?= htmlspecialchars(t("nouveau.lien_invalide_detail")) ?></p>

                <a class="btn btn--primary btn--block" href="mot-de-passe-oublie.php"><?= htmlspecialchars(t("nouveau.redemander")) ?></a>
            <?php } else { ?>
                <p class="eyebrow"><?= htmlspecialchars(t("nouveau.accroche")) ?></p>
                <h1 class="auth__title"><?= htmlspecialchars(t("nouveau.titre")) ?></h1>
                <p class="auth__lead"><?= htmlspecialchars(t("nouveau.intro", Eleves::MOT_DE_PASSE_LONGUEUR_MIN)) ?></p>

                <form action="nouveau-mot-de-passe.php" method="POST">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($jeton) ?>">

                    <div class="field">
                        <label class="field__label" for="mot_de_passe"><?= htmlspecialchars(t("nouveau.mdp")) ?></label>
                        <input class="input<?= $erreur !== "" ? " is-invalid" : "" ?>" type="password" id="mot_de_passe" name="mot_de_passe" required
                            autocomplete="new-password">
                    </div>

                    <div class="field">
                        <label class="field__label" for="confirmation"><?= htmlspecialchars(t("nouveau.confirmation")) ?></label>
                        <input class="input<?= $erreur !== "" ? " is-invalid" : "" ?>" type="password" id="confirmation" name="confirmation" required
                            autocomplete="new-password">
                    </div>

                    <?php if ($erreur !== "") { ?>
                        <div class="alert alert--danger" role="alert">
                            <svg class="icon">
                                <use href="#i-circle-alert" />
                            </svg>
                            <div><span class="alert__title"><?= htmlspecialchars($erreur) ?></span></div>
                        </div>
                    <?php } ?>

                    <button class="btn btn--primary btn--block" type="submit">
                        <svg class="icon">
                            <use href="#i-arrow-right" />
                        </svg><?= htmlspecialchars(t("nouveau.bouton")) ?>
                    </button>
                </form>
            <?php } ?>

            <p class="auth__alt"><a href="login.php"><?= htmlspecialchars(t("reinit.retour")) ?></a></p>
        </main>
    </div>
</body>

</html>
