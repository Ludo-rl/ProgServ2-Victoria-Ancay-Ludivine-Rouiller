<?php
// Modifier (nom + couleur) ou supprimer un cours.
//   GET  ?id=3                 : formulaire de modification
//   POST action=modifier       : enregistre
//   POST action=supprimer      : supprime le cours, ses résumés et leurs fichiers
require_once __DIR__ . '/classes/GestionDB.php';
require_once __DIR__ . '/classes/Cours.php';
require_once __DIR__ . '/classes/CoursManager.php';
require_once __DIR__ . '/classes/Couleur.php';
require_once __DIR__ . '/classes/CouleurManager.php';
require_once __DIR__ . '/classes/Eleves.php';
require_once __DIR__ . '/classes/ElevesManager.php';

session_start();
require_once __DIR__ . '/langue.php';

if (empty($_SESSION["id_eleve"])) {
    header("Location: login.php");
    exit;
}
$idEleve = (int) $_SESSION["id_eleve"];

// Dossier où sont rangés les fichiers : src/uploads (hors du dossier public)
$dossierFichiers = __DIR__ . '/../uploads';

$gestionDB = new GestionDB();
$coursManager = new CoursManager($gestionDB->getPdo());
$couleurManager = new CouleurManager($gestionDB->getPdo());

// L'id vient de l'URL (GET) ou du formulaire (POST)
$idCours = (int) ($_POST["id_cours"] ?? $_GET["id"] ?? 0);

try {
    // Le cours doit exister ET appartenir à l'élève connecté
    $coursActuel = $coursManager->findById($idCours, $idEleve);
    if ($coursActuel === null) {
        header("Location: cours.php");
        exit;
    }

    $eleve = (new EleveManager($gestionDB->getPdo()))->trouverParId($idEleve);
    if ($eleve === null) {
        session_destroy();
        header("Location: login.php");
        exit;
    }
    $eleveConnecte = $eleve;   // le menu (header.php) en a besoin pour le lien « Administration »
    $nomAffiche = $eleve->getNomAffiche();
    $identifiant = $eleve->getIdentifiant();

    $couleurs = $couleurManager->trouverToutes();
    $idsValides = array_map(fn($c) => $c->getId(), $couleurs);
} catch (PDOException $e) {
    error_log($e->getMessage());
    header("Location: cours.php");
    exit;
}

$erreur = "";
$nom = $coursActuel->getNom();            // valeurs affichées dans le formulaire
$idCouleur = $coursActuel->getIdCouleur();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["action"] ?? "";

    try {
        if ($action === "supprimer") {
            $nomsFichiers = $coursManager->supprimer($idCours, $idEleve);
            // Une fois la base nettoyée, on efface les fichiers du disque
            foreach ($nomsFichiers as $nomStockage) {
                $chemin = $dossierFichiers . "/" . basename($nomStockage);
                if (is_file($chemin)) {
                    unlink($chemin);
                }
            }
            header("Location: cours.php?ok=supprime");
            exit;
        }

        if ($action === "modifier") {
            // NETTOYAGE
            $nom = trim($_POST["nom"] ?? "");
            $idCouleur = (int) ($_POST["id_couleur"] ?? 0);

            // VALIDATION côté serveur
            if ($nom === "") {
                $erreur = t("erreur.nom_vide");
            } elseif (mb_strlen($nom) > Cours::NOM_LONGUEUR_MAX) {
                $erreur = t("erreur.nom_trop_long", Cours::NOM_LONGUEUR_MAX);
            } elseif (!in_array($idCouleur, $idsValides)) {
                $erreur = t("erreur.couleur");
            } else {
                $coursManager->modifier(new Cours($nom, $idEleve, $idCouleur, $idCours));
                header("Location: cours.php?ok=modifie");
                exit;
            }
        }
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            // Violation de UNIQUE (id_eleve, nom)
            $erreur = t("erreur.cours_existe");
        } else {
            error_log($e->getMessage());
            $erreur = t("erreur.generale");
        }
    }
}

// Variables lues par partials/header.php
$titrePage = t("cours_modif.titre");
$menuActif = "cours";
$cssPage = "cours";
require __DIR__ . '/partials/header.php';
?>

<header class="page-header">
    <div>
        <nav class="breadcrumb" aria-label="<?= htmlspecialchars(t("profil.fil_ariane")) ?>"><?= htmlspecialchars(t("nav.espace")) ?> / <?= htmlspecialchars(t("nav.cours")) ?> / <?= htmlspecialchars($coursActuel->getNom()) ?></nav>
        <h1 class="page-title"><?= htmlspecialchars(t("cours_modif.titre")) ?></h1>
        <p class="page-lead"><?= htmlspecialchars(t("cours_modif.sous_titre")) ?></p>
    </div>
</header>

<div class="stack">

    <section class="card card--form">
        <?php if ($erreur !== "") { ?>
            <div class="alert alert--danger" role="alert">
                <svg class="icon">
                    <use href="#i-circle-alert" />
                </svg>
                <div><span class="alert__title"><?= htmlspecialchars($erreur) ?></span></div>
            </div>
        <?php } ?>

        <form action="cours-modifier.php" method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id_cours" value="<?= $idCours ?>">

            <div class="field">
                <label class="field__label" for="nom"><?= htmlspecialchars(t("cours.nom_label")) ?></label>
                <input class="input" type="text" id="nom" name="nom" required
                    maxlength="<?= Cours::NOM_LONGUEUR_MAX ?>"
                    value="<?= htmlspecialchars($nom) ?>">
            </div>

            <div class="field">
                <span class="field__label"><?= htmlspecialchars(t("cours.couleur_label")) ?></span>
                <div class="swatches" role="radiogroup" aria-label="<?= htmlspecialchars(t("cours.couleur_label")) ?>">
                    <?php foreach ($couleurs as $couleur) { ?>
                        <div class="swatch-option">
                            <input class="visually-hidden" type="radio" name="id_couleur" required
                                id="couleur-<?= $couleur->getId() ?>"
                                value="<?= $couleur->getId() ?>"
                                <?= $couleur->getId() === $idCouleur ? "checked" : "" ?>>
                            <label class="swatch" for="couleur-<?= $couleur->getId() ?>"
                                style="--swatch: <?= htmlspecialchars($couleur->getCodeHex()) ?>"
                                title="<?= htmlspecialchars($couleur->getNomAffiche($langue)) ?>">
                                <svg class="icon">
                                    <use href="#i-check" />
                                </svg>
                                <span class="visually-hidden"><?= htmlspecialchars($couleur->getNomAffiche($langue)) ?></span>
                            </label>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= htmlspecialchars(t("cours_modif.enregistrer")) ?></button>
                <a class="btn btn--outline" href="cours.php"><?= htmlspecialchars(t("cours_modif.annuler")) ?></a>
            </div>
        </form>
    </section>

    <!-- Zone dangereuse -->
    <section class="card card--danger">
        <h2 class="card__title"><?= htmlspecialchars(t("cours_modif.suppr_titre")) ?></h2>
        <p class="card__subtitle"><?= htmlspecialchars(t("cours_modif.suppr_texte")) ?></p>
        <form action="cours-modifier.php" method="POST" style="margin-top: 16px"
            onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("cours_modif.suppr_confirm", $coursActuel->getNom())), ENT_QUOTES) ?>);">
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id_cours" value="<?= $idCours ?>">
            <button class="btn btn--outline btn--outline-danger" type="submit"><?= htmlspecialchars(t("cours_modif.suppr_bouton")) ?></button>
        </form>
    </section>

</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
