<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/langue.php';
require_once __DIR__ . '/auth.php';

session_start();

$gestionDB = new GestionDB();
$elevesManager = new ElevesManager($gestionDB->getPdo());

// Page réservée aux élèves connectés
$eleveConnecte = exigerConnexion($elevesManager);
$idEleve = (int) $eleveConnecte->getId();
$identifiant = $eleveConnecte->getIdentifiant();
$nomAffiche = $eleveConnecte->getNomAffiche();

$erreur = "";
$email = $eleveConnecte->getEmail() ?? "";   // conservé pour réafficher le formulaire en cas d'erreur

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // NETTOYAGE
        $email = trim($_POST["email"] ?? "");

        // VALIDATION côté serveur (l'e-mail est obligatoire : il sert à récupérer le mot de passe)
        if (!verifierCsrf($_POST["csrf"] ?? null)) {
            $erreur = t("erreur.csrf");
        } elseif ($email === "") {
            $erreur = t("profil.erreur_email_vide");
        } elseif (mb_strlen($email) > Eleves::EMAIL_LONGUEUR_MAX || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = t("profil.erreur_email");
        } else {
            $elevesManager->modifierEmail($idEleve, $email);
            header("Location: profil.php?ok=1");   // évite le double envoi au rechargement
            exit;
        }
    }
} catch (PDOException $e) {
    if ($e->errorInfo[1] == 1062) {
        // Violation de UNIQUE (email)
        $erreur = t("profil.erreur_email_pris");
    } else {
        error_log($e->getMessage());
        $erreur = t("erreur.generale");
    }
}

// Variables lues par partials/header.php
$titrePage = t("profil.titre");
$menuActif = "profil";
$cssPage = "profil";
require __DIR__ . '/partials/header.php';
?>

<header class="page-header">
    <div>
        <nav class="breadcrumb" aria-label="<?= htmlspecialchars(t("profil.fil_ariane")) ?>"><?= htmlspecialchars(t("nav.espace")) ?> / <?= htmlspecialchars(t("nav.profil")) ?></nav>
        <h1 class="page-title"><?= htmlspecialchars(t("profil.titre")) ?></h1>
        <p class="page-lead"><?= htmlspecialchars(t("profil.sous_titre")) ?></p>
    </div>
</header>

<section class="banner">
    <span class="banner__avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($nomAffiche, 0, 1))) ?></span>
    <div class="banner__body">
        <h2 class="banner__title"><?= htmlspecialchars($nomAffiche) ?></h2>
        <p class="banner__text"><?= htmlspecialchars($identifiant) ?></p>
    </div>
    <span class="pill"><svg class="icon">
            <use href="#i-user" />
        </svg><?= htmlspecialchars(t("profil.compte_eleve")) ?></span>
</section>

<div class="layout-2col">
    <section class="card">
        <h2 class="card__title"><?= htmlspecialchars(t("profil.infos_titre")) ?></h2>

        <?php if (isset($_GET["ok"])) { ?>
            <div class="alert alert--info" role="status">
                <svg class="icon">
                    <use href="#i-check" />
                </svg>
                <div><span class="alert__title"><?= htmlspecialchars(t("profil.enregistre")) ?></span></div>
            </div>
        <?php } ?>

        <?php if ($erreur !== "") { ?>
            <div class="alert alert--danger" role="alert">
                <svg class="icon">
                    <use href="#i-circle-alert" />
                </svg>
                <div><span class="alert__title"><?= htmlspecialchars($erreur) ?></span></div>
            </div>
        <?php } ?>

        <div class="info-item">
            <svg class="icon">
                <use href="#i-at-sign" />
            </svg>
            <div>
                <p class="info-item__label"><?= htmlspecialchars(t("profil.identifiant")) ?></p>
                <p class="info-item__value"><?= htmlspecialchars($identifiant) ?></p>
                <p class="info-item__help"><?= htmlspecialchars(t("profil.identifiant_aide")) ?></p>
            </div>
        </div>

        <div class="info-item">
            <svg class="icon">
                <use href="#i-mail" />
            </svg>
            <div>
                <p class="info-item__label"><?= htmlspecialchars(t("profil.email")) ?></p>
                <form class="info-form" action="profil.php" method="POST" novalidate>
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                    <input class="input<?= $erreur !== "" ? " is-invalid" : "" ?>" type="email" id="email" name="email"
                        maxlength="<?= Eleves::EMAIL_LONGUEUR_MAX ?>"
                        aria-label="<?= htmlspecialchars(t("profil.email")) ?>"
                        placeholder="<?= htmlspecialchars(t("profil.email_placeholder")) ?>"
                        value="<?= htmlspecialchars($email) ?>">
                    <button class="btn btn--primary" type="submit"><?= htmlspecialchars(t("profil.enregistrer")) ?></button>
                </form>
                <p class="info-item__help"><?= htmlspecialchars(t("profil.email_aide")) ?></p>
            </div>
        </div>

        <div class="info-item">
            <svg class="icon">
                <use href="#i-key" />
            </svg>
            <div>
                <p class="info-item__label"><?= htmlspecialchars(t("profil.mot_de_passe")) ?></p>
                <p class="info-item__value"><?= htmlspecialchars(t("profil.mdp_valeur")) ?></p>
                <p class="info-item__help"><?= htmlspecialchars(t("profil.mdp_aide", Eleves::MOT_DE_PASSE_LONGUEUR_MIN)) ?></p>
            </div>
        </div>
    </section>

    <aside class="stack">
        <div class="aside-card">
            <svg class="icon">
                <use href="#i-lock" />
            </svg>
            <h2 class="aside-card__title"><?= htmlspecialchars(t("profil.perso_titre")) ?></h2>
            <p><?= htmlspecialchars(t("profil.perso_texte")) ?></p>
        </div>
        <a class="btn btn--outline btn--block" href="cours.php">
            <svg class="icon">
                <use href="#i-arrow-left" />
            </svg><?= htmlspecialchars(t("profil.retour")) ?>
        </a>
    </aside>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
