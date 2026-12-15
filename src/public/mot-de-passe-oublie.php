<?php
require_once __DIR__ . '/classes/GestionDB.php';
require_once __DIR__ . '/classes/Eleves.php';
require_once __DIR__ . '/classes/ElevesManager.php';
require_once __DIR__ . '/classes/ReinitialisationManager.php';
require_once __DIR__ . '/classes/Mailer.php';
require_once __DIR__ . '/langue.php';
require_once __DIR__ . '/auth.php';   // jetonCsrf() et verifierCsrf()

session_start();

// Déjà connecté : le changement de mot de passe se fera autrement
if (!empty($_SESSION["id_eleve"])) {
    header("Location: cours.php");
    exit;
}

$gestionDB = new GestionDB();
$elevesManager = new EleveManager($gestionDB->getPdo());
$reinitManager = new ReinitialisationManager($gestionDB->getPdo());

$erreur = "";
$envoye = false;   // true : on affiche « vérifiez votre boîte mail »
$email = "";

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $email = trim($_POST["email"] ?? "");

        if (!verifierCsrf($_POST["csrf"] ?? null)) {
            $erreur = t("erreur.generale");
        } elseif ($email === "" || mb_strlen($email) > Eleves::EMAIL_LONGUEUR_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = t("creer.erreur_email");
        } else {
            $eleve = $elevesManager->trouverParEmail($email);

            if ($eleve !== null) {
                $jeton = $reinitManager->creer($eleve->getId());

                $mailer = new Mailer();
                $lien = $mailer->getUrlBase() . "/nouveau-mot-de-passe.php?token=" . $jeton;
                $nom = htmlspecialchars($eleve->getNomAffiche());
                $lienHtml = htmlspecialchars($lien);

                $html = "<p>" . t("reinit.mail_bonjour", $nom) . "</p>"
                    . "<p>" . htmlspecialchars(t("reinit.mail_texte")) . "</p>"
                    . "<p><a href=\"$lienHtml\">" . htmlspecialchars(t("reinit.mail_bouton")) . "</a></p>"
                    . "<p>" . htmlspecialchars(t("reinit.mail_validite")) . "</p>";
                $texte = t("reinit.mail_bonjour", $eleve->getNomAffiche()) . "\n\n"
                    . t("reinit.mail_texte") . "\n\n"
                    . $lien . "\n\n"
                    . t("reinit.mail_validite");

                $mailer->envoyer($email, t("reinit.mail_sujet"), $html, $texte);
            }

            // MÊME réponse que l'adresse existe ou non : on ne révèle pas quels e-mails ont un compte
            $envoye = true;
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $erreur = t("erreur.generale");
} catch (Exception $e) {
    // Par exemple mail.ini manquant : on garde le détail dans le journal, pas à l'écran
    error_log($e->getMessage());
    $envoye = true;
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(t("reinit.titre_page")) ?> · Central</title>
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
        <symbol id="i-check" viewBox="0 0 24 24">
            <path d="M20 6 9 17l-5-5" />
        </symbol>
        <symbol id="i-arrow-right" viewBox="0 0 24 24">
            <path d="M5 12h14" />
            <path d="m12 5 7 7-7 7" />
        </symbol>
    </svg>

    <div class="auth">
        <main class="auth__panel">
            <p class="eyebrow"><?= htmlspecialchars(t("reinit.accroche")) ?></p>
            <h1 class="auth__title"><?= htmlspecialchars(t("reinit.titre")) ?></h1>

            <?php if ($envoye) { ?>
                <div class="alert alert--success" role="status">
                    <svg class="icon">
                        <use href="#i-check" />
                    </svg>
                    <div><span class="alert__title"><?= htmlspecialchars(t("reinit.envoye_titre")) ?></span><span class="auth__detail"><?= htmlspecialchars(t("reinit.envoye_detail")) ?></span></div>
                </div>
            <?php } else { ?>
                <p class="auth__lead"><?= htmlspecialchars(t("reinit.intro")) ?></p>

                <form action="mot-de-passe-oublie.php" method="POST">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">

                    <div class="field">
                        <label class="field__label" for="email"><?= htmlspecialchars(t("reinit.email")) ?></label>
                        <input class="input<?= $erreur !== "" ? " is-invalid" : "" ?>" type="email" id="email" name="email" required
                            maxlength="<?= Eleves::EMAIL_LONGUEUR_MAX ?>"
                            autocomplete="email"
                            value="<?= htmlspecialchars($email) ?>">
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
                        </svg><?= htmlspecialchars(t("reinit.bouton")) ?>
                    </button>
                </form>
            <?php } ?>

            <p class="auth__alt"><a href="login.php"><?= htmlspecialchars(t("reinit.retour")) ?></a></p>

            <p class="auth__note">
                <?php foreach (LANGUES_DISPONIBLES as $code => $nomLangue) { ?>
                    <a href="?lang=<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($nomLangue) ?></a>
                <?php } ?>
            </p>
        </main>
    </div>
</body>

</html>
