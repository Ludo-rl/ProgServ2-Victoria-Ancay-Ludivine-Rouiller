<?php
require_once __DIR__ . '/classes/GestionDB.php';
require_once __DIR__ . '/classes/Cours.php';
require_once __DIR__ . '/classes/CoursManager.php';
require_once __DIR__ . '/classes/Couleur.php';
require_once __DIR__ . '/classes/CouleurManager.php';
require_once __DIR__ . '/classes/Eleves.php';
require_once __DIR__ . '/classes/ElevesManager.php';
require_once __DIR__ . '/langue.php';

session_start();


if (empty($_SESSION["id_eleve"])) {
    header("Location: login.php");
    exit;
}
$idEleve = (int) $_SESSION["id_eleve"];

$gestionDB = new GestionDB();
$coursManager = new CoursManager($gestionDB->getPdo());
$couleurManager = new CouleurManager($gestionDB->getPdo());

$couleurs = [];
$couleursParId = [];   // pour retrouver une couleur à partir de son id
$idsValides = [];
$cours = [];
$erreur = "";
$nom = "";          // conservés pour réafficher le formulaire en cas d'erreur
$idCouleur = 0;

try {
    $couleurs = $couleurManager->trouverToutes();
    foreach ($couleurs as $couleur) {
        $idsValides[] = $couleur->getId();
        $couleursParId[$couleur->getId()] = $couleur;
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // NETTOYAGE : on retire les espaces autour du nom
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
            $coursManager->create(new Cours($nom, $idEleve, $idCouleur, 0));
            header("Location: cours.php?ok=1");   // évite le double envoi au rechargement
            exit;
        }
    }

    $cours = $coursManager->findByEleve($idEleve);
} catch (PDOException $e) {
    if ($e->errorInfo[1] == 1062) {
        // Violation de UNIQUE (id_eleve, nom)
        $erreur = t("erreur.cours_existe");
        $cours = $coursManager->findByEleve($idEleve);
    } else {
        // On ne montre jamais le détail technique à l'utilisateur
        error_log($e->getMessage());
        $erreur = t("erreur.generale");
    }
}

// Message de confirmation après une action (?ok=...) : clé du texte à afficher
$messagesOk = [
    "1" => "cours.cree",
    "modifie" => "cours.modifie",
    "supprime" => "cours.supprime",
];

$titrePage = t("cours.titre");
$menuActif = "cours";
$cssPage = "cours";
// Élève connecté : son nom et son identifiant s'affichent dans la barre latérale
$eleveConnecte = (new EleveManager($gestionDB->getPdo()))->trouverParId($idEleve);
if ($eleveConnecte === null) {
    // Le compte n'existe plus : on déconnecte
    session_destroy();
    header("Location: login.php");
    exit;
}
$identifiant = $eleveConnecte->getIdentifiant();
$nomAffiche = $eleveConnecte->getNomAffiche();
require __DIR__ . '/partials/header.php';
?>

<!-- Icônes des boutons modifier / supprimer -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
    <symbol id="i-pencil" viewBox="0 0 24 24">
        <path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" />
    </symbol>
    <symbol id="i-trash" viewBox="0 0 24 24">
        <path d="M3 6h18" />
        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
    </symbol>
</svg>

<header class="page-header">
    <div>
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><?= htmlspecialchars(t("nav.espace")) ?> / <?= htmlspecialchars(t("cours.titre")) ?></nav>
        <h1 class="page-title"><?= htmlspecialchars(t("cours.titre")) ?></h1>
        <p class="page-lead"><?= htmlspecialchars(t("cours.sous_titre")) ?></p>
    </div>
</header>

<div class="stack">

    <?php if (isset($_GET["ok"]) && isset($messagesOk[$_GET["ok"]])) { ?>
        <div class="alert alert--info" role="status">
            <svg class="icon">
                <use href="#i-check" />
            </svg>
            <div><span class="alert__title"><?= htmlspecialchars(t($messagesOk[$_GET["ok"]])) ?></span></div>
        </div>
    <?php } ?>

    <!-- Liste des cours -->
    <section class="card">
        <h2 class="card__title"><?= htmlspecialchars(t("cours.liste_titre")) ?></h2>
        <?php if (count($cours) === 0) { ?>
            <p class="card__subtitle"><?= htmlspecialchars(t("cours.aucun")) ?></p>
        <?php } else { ?>
            <p class="card__subtitle"><?= htmlspecialchars(t("cours.nombre", count($cours))) ?></p>
            <div class="course-grid">
                <?php foreach ($cours as $unCours) { ?>
                    <?php $couleurDuCours = $couleursParId[$unCours->getIdCouleur()]; ?>
                    <div class="course-item">
                        <a class="course-card" href="resumes.php?id=<?= $unCours->getId() ?>" style="--course-color: <?= htmlspecialchars($couleurDuCours->getCodeHex()) ?>">
                            <span class="course-card__name"><?= htmlspecialchars($unCours->getNom()) ?></span>
                            <span class="course-card__tile"></span>
                        </a>
                        <!-- Boutons modifier / supprimer (visibles au survol de la carte) -->
                        <div class="course-actions">
                            <a class="course-action" href="cours-modifier.php?id=<?= $unCours->getId() ?>"
                                title="<?= htmlspecialchars(t("cours.modifier")) ?>"
                                aria-label="<?= htmlspecialchars(t("cours.modifier")) ?> <?= htmlspecialchars($unCours->getNom()) ?>">
                                <svg class="icon">
                                    <use href="#i-pencil" />
                                </svg>
                            </a>
                            <form action="cours-modifier.php" method="POST"
                                onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("cours.suppr_confirm", $unCours->getNom())), ENT_QUOTES) ?>);">
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id_cours" value="<?= $unCours->getId() ?>">
                                <button class="course-action course-action--danger" type="submit"
                                    title="<?= htmlspecialchars(t("cours.supprimer")) ?>"
                                    aria-label="<?= htmlspecialchars(t("cours.supprimer")) ?> <?= htmlspecialchars($unCours->getNom()) ?>">
                                    <svg class="icon">
                                        <use href="#i-trash" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </section>

    <!-- Formulaire d'ajout -->
    <section class="card card--form">
        <h2 class="card__heading"><svg class="icon">
                <use href="#i-plus" />
            </svg><?= htmlspecialchars(t("cours.ajouter")) ?></h2>

        <?php if ($erreur !== "") { ?>
            <div class="alert alert--danger" role="alert">
                <svg class="icon">
                    <use href="#i-circle-alert" />
                </svg>
                <div><span class="alert__title"><?= htmlspecialchars($erreur) ?></span></div>
            </div>
        <?php } ?>

        <form action="cours.php" method="POST">
            <div class="field">
                <label class="field__label" for="nom"><?= htmlspecialchars(t("cours.nom_label")) ?></label>
                <!-- Validation côté client : confort uniquement, la vraie validation est côté serveur -->
                <input class="input" type="text" id="nom" name="nom" required
                    maxlength="<?= Cours::NOM_LONGUEUR_MAX ?>"
                    placeholder="<?= htmlspecialchars(t("cours.exemple")) ?>"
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

            <button class="btn btn--primary" type="submit"><?= htmlspecialchars(t("cours.bouton_creer")) ?></button>
        </form>
    </section>

</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
