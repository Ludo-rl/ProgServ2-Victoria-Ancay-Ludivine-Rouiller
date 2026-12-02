<?php
require_once __DIR__ . '/classes/GestionDB.php';
require_once __DIR__ . '/classes/Eleves.php';
require_once __DIR__ . '/classes/ElevesManager.php';
require_once __DIR__ . '/classes/Cours.php';
require_once __DIR__ . '/classes/CoursManager.php';
require_once __DIR__ . '/classes/Couleur.php';
require_once __DIR__ . '/classes/CouleurManager.php';
require_once __DIR__ . '/classes/Fichier.php';
require_once __DIR__ . '/classes/SessionCours.php';
require_once __DIR__ . '/classes/SessionCoursManager.php';
require_once __DIR__ . '/classes/Resume.php';
require_once __DIR__ . '/langue.php';
require_once __DIR__ . '/classes/ResumeManager.php';

session_start();


// Page réservée aux élèves connectés
if (empty($_SESSION["id_eleve"])) {
    header("Location: login.php");
    exit;
}
$idEleve = (int) $_SESSION["id_eleve"];

// Le cours demandé : ?id=...
$idCours = (int) ($_GET["id"] ?? 0);

// Dossier où sont rangés les fichiers : src/uploads (hors du dossier public)
$dossierFichiers = __DIR__ . '/../uploads';

// Écrit "6 octobre 2026" à partir de "2026-10-06 14:30:00"
function formaterDate(string $dateSql): string {
    $horodatage = strtotime($dateSql);
    return date("j", $horodatage) . " " . t("mois." . date("n", $horodatage)) . " " . date("Y", $horodatage);
}

$gestionDB = new GestionDB();
$coursManager = new CoursManager($gestionDB->getPdo());
$couleurManager = new CouleurManager($gestionDB->getPdo());
$sessionManager = new SessionCoursManager($gestionDB->getPdo());
$resumeManager = new ResumeManager($gestionDB->getPdo());
$elevesManager = new EleveManager($gestionDB->getPdo());

$erreur = "";
$succes = "";
$titre = "";        // conservé pour réafficher le formulaire en cas d'erreur
$nomSession = "";
$cours = null;
$sessions = [];
$sessionActive = null;
$resumes = [];
$couleurDuCours = "#D9D9D9";

// Messages de réussite affichés après une redirection (?ok=...)
$messagesSucces = [
    "ajoute" => t("resumes.ajoute"),
    "supprime" => t("resumes.supprime"),
    "session" => t("sessions.creee"),
    "session_renommee" => t("sessions.renommee"),
    "session_supprimee" => t("sessions.supprimee"),
    "renomme" => t("resumes.renomme"),
];
if (isset($_GET["ok"], $messagesSucces[$_GET["ok"]])) {
    $succes = $messagesSucces[$_GET["ok"]];
}

try {
    // Le cours doit exister ET appartenir à l'élève connecté, sinon retour à l'accueil
    $cours = $coursManager->findById($idCours, $idEleve);
    if ($cours === null) {
        header("Location: cours.php");
        exit;
    }

    $eleveConnecte = $elevesManager->trouverParId($idEleve);
    if ($eleveConnecte === null) {
        session_destroy();
        header("Location: login.php");
        exit;
    }

    foreach ($couleurManager->trouverToutes() as $couleur) {
        if ($couleur->getId() === $cours->getIdCouleur()) {
            $couleurDuCours = $couleur->getCodeHex();
        }
    }

    // Les sessions du cours, et celle qu'on regarde (?session=..., sinon la première)
    $sessions = $sessionManager->findByCours($idCours, $idEleve);
    $idSessionDemandee = (int) ($_GET["session"] ?? 0);
    foreach ($sessions as $uneSession) {
        if ($uneSession->getId() === $idSessionDemandee) {
            $sessionActive = $uneSession;
        }
    }
    if ($sessionActive === null && count($sessions) > 0) {
        $sessionActive = $sessions[0];
    }

    // Un fichier plus gros que la limite de PHP arrive « vide » : ni $_POST ni $_FILES
    if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($_POST) && empty($_FILES) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        $erreur = t("resumes.erreur_trop_gros", Fichier::tailleMaxEnMo());
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST" && $erreur === "") {
        $action = $_POST["action"] ?? "";
        $idSessionActiveRedirection = $sessionActive === null ? 0 : $sessionActive->getId();

        // ---------- Créer une session (un « dossier ») ----------
        if ($action === "creer_session") {
            $nomSession = trim($_POST["nom_session"] ?? "");
            $nomsExistants = [];
            foreach ($sessions as $uneSession) {
                $nomsExistants[] = mb_strtolower($uneSession->getNom());
            }

            if ($nomSession === "") {
                // Pas de nom saisi : « Session 1 », « Session 2 »... le premier nom libre
                $numero = count($sessions) + 1;
                while (in_array(mb_strtolower(t("sessions.nom_defaut", $numero)), $nomsExistants, true)) {
                    $numero++;
                }
                $nomSession = t("sessions.nom_defaut", $numero);
            }

            if (mb_strlen($nomSession) > SessionCours::NOM_LONGUEUR_MAX) {
                $erreur = t("sessions.erreur_long", SessionCours::NOM_LONGUEUR_MAX);
            } elseif (in_array(mb_strtolower($nomSession), $nomsExistants, true)) {
                $erreur = t("sessions.erreur_existe");
            } else {
                $idNouvelle = $sessionManager->creer(new SessionCours($nomSession, $idCours));
                header("Location: resumes.php?id=" . $idCours . "&session=" . $idNouvelle . "&ok=session");
                exit;
            }
        }

        // ---------- Supprimer un résumé ----------
        elseif ($action === "supprimer") {
            $cheminStockage = $resumeManager->supprimer((int) ($_POST["id_resume"] ?? 0), $idEleve);
            if ($cheminStockage === null) {
                $erreur = t("resumes.erreur_introuvable");
            } else {
                // Le résumé n'existe plus en base : on efface aussi le fichier du disque
                if ($cheminStockage !== "" && is_file($dossierFichiers . "/" . basename($cheminStockage))) {
                    unlink($dossierFichiers . "/" . basename($cheminStockage));
                }
                header("Location: resumes.php?id=" . $idCours . "&session=" . $sessionActive->getId() . "&ok=supprime");
                exit;
            }
        }

        // ---------- Renommer la session affichée ----------
        elseif ($action === "renommer_session" && $sessionActive !== null) {
            $nouveauNom = trim($_POST["nom_session"] ?? "");
            $nomsAutres = [];
            foreach ($sessions as $uneSession) {
                if ($uneSession->getId() !== $sessionActive->getId()) {
                    $nomsAutres[] = mb_strtolower($uneSession->getNom());
                }
            }

            if ($nouveauNom === "") {
                $erreur = t("sessions.erreur_vide");
            } elseif (mb_strlen($nouveauNom) > SessionCours::NOM_LONGUEUR_MAX) {
                $erreur = t("sessions.erreur_long", SessionCours::NOM_LONGUEUR_MAX);
            } elseif (in_array(mb_strtolower($nouveauNom), $nomsAutres, true)) {
                $erreur = t("sessions.erreur_existe");
            } else {
                $sessionManager->renommer($sessionActive->getId(), $idEleve, $nouveauNom);
                header("Location: resumes.php?id=" . $idCours . "&session=" . $sessionActive->getId() . "&ok=session_renommee");
                exit;
            }
        }

        // ---------- Supprimer la session affichée (avec ses résumés) ----------
        elseif ($action === "supprimer_session" && $sessionActive !== null) {
            $fichiersASupprimer = $sessionManager->supprimer($sessionActive->getId(), $idEleve);
            // Les lignes n'existent plus en base : on efface aussi les fichiers du disque
            foreach ($fichiersASupprimer as $cheminStockage) {
                if (is_file($dossierFichiers . "/" . basename($cheminStockage))) {
                    unlink($dossierFichiers . "/" . basename($cheminStockage));
                }
            }
            header("Location: resumes.php?id=" . $idCours . "&ok=session_supprimee");   // on retombe sur la première session restante
            exit;
        }

        // ---------- Renommer un résumé ----------
        elseif ($action === "renommer_resume") {
            $nouveauTitre = trim($_POST["titre"] ?? "");

            if ($nouveauTitre === "") {
                $erreur = t("resumes.erreur_titre_vide");
            } elseif (mb_strlen($nouveauTitre) > Resume::TITRE_LONGUEUR_MAX) {
                $erreur = t("resumes.erreur_titre_long", Resume::TITRE_LONGUEUR_MAX);
            } elseif (!$resumeManager->renommer((int) ($_POST["id_resume"] ?? 0), $idEleve, $nouveauTitre)) {
                $erreur = t("resumes.erreur_introuvable");
            } else {
                header("Location: resumes.php?id=" . $idCours . "&session=" . $idSessionActiveRedirection . "&ok=renomme");
                exit;
            }
        }

        // ---------- Ajouter un fichier ----------
        elseif ($action === "ajouter") {
            $titre = trim($_POST["titre"] ?? "");
            $envoi = $_FILES["fichier"] ?? null;

            // 0. Il faut une session pour y ranger le fichier
            if ($sessionActive === null) {
                $erreur = t("sessions.erreur_aucune");
            }
            // 1. Le fichier a-t-il bien été envoyé ?
            elseif ($envoi === null || $envoi["error"] === UPLOAD_ERR_NO_FILE) {
                $erreur = t("resumes.erreur_aucun_fichier");
            } elseif ($envoi["error"] === UPLOAD_ERR_INI_SIZE || $envoi["error"] === UPLOAD_ERR_FORM_SIZE || $envoi["size"] > Fichier::tailleMaxEffective()) {
                $erreur = t("resumes.erreur_trop_gros", Fichier::tailleMaxEnMo());
            } elseif ($envoi["error"] !== UPLOAD_ERR_OK) {
                $erreur = t("erreur.generale");
            }

            // 2. Le format : extension ET contenu réel du fichier (le type envoyé par le navigateur n'est pas fiable)
            $nomOriginal = "";
            $extension = "";
            $typeMime = "";
            if ($erreur === "") {
                $nomOriginal = basename($envoi["name"]);
                $extension = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
                $typeMime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($envoi["tmp_name"]);

                if (!isset(Fichier::FORMATS_ACCEPTES[$extension]) || !in_array($typeMime, Fichier::FORMATS_ACCEPTES[$extension], true)) {
                    $erreur = t("resumes.erreur_format");
                } elseif (mb_strlen($nomOriginal) > Fichier::NOM_ORIGINAL_LONGUEUR_MAX) {
                    $erreur = t("resumes.erreur_nom_long", Fichier::NOM_ORIGINAL_LONGUEUR_MAX);
                }
            }

            // 3. Nom du résumé (par défaut : le nom du fichier sans son extension)
            if ($erreur === "") {
                if ($titre === "") {
                    $titre = pathinfo($nomOriginal, PATHINFO_FILENAME);
                }
                if (mb_strlen($titre) > Resume::TITRE_LONGUEUR_MAX) {
                    $erreur = t("resumes.erreur_titre_long", Resume::TITRE_LONGUEUR_MAX);
                }
            }

            // 4. Tout est bon : on range le fichier, puis on l'enregistre en base
            if ($erreur === "") {
                if (!is_dir($dossierFichiers)) {
                    mkdir($dossierFichiers, 0775, true);
                }
                // Nom aléatoire sur le serveur : on n'utilise jamais le nom choisi par l'élève comme chemin
                $nomStockage = bin2hex(random_bytes(16)) . "." . $extension;

                if (!move_uploaded_file($envoi["tmp_name"], $dossierFichiers . "/" . $nomStockage)) {
                    error_log("Impossible d'écrire dans " . $dossierFichiers);
                    $erreur = t("resumes.erreur_stockage");
                } else {
                    try {
                        $resumeManager->creer(
                            new Fichier($nomOriginal, $nomStockage, $typeMime, (int) $envoi["size"], $idCours),
                            new Resume($titre, $idCours, $sessionActive->getId())
                        );
                        header("Location: resumes.php?id=" . $idCours . "&session=" . $sessionActive->getId() . "&ok=ajoute");   // évite le double envoi au rechargement
                        exit;
                    } catch (PDOException $e) {
                        unlink($dossierFichiers . "/" . $nomStockage);   // pas de fichier orphelin
                        throw $e;
                    }
                }
            }
        }
    }

    if ($sessionActive !== null) {
        $resumes = $resumeManager->findBySession($sessionActive->getId(), $idEleve);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $erreur = t("erreur.generale");
}

// Si la base de données n'a même pas permis de charger le cours, on s'arrête là
if ($cours === null) {
    http_response_code(500);
    exit(htmlspecialchars($erreur));
}

$nomAffiche = isset($eleveConnecte) ? $eleveConnecte->getNomAffiche() : "";
$identifiant = isset($eleveConnecte) ? $eleveConnecte->getIdentifiant() : "";
$nombre = count($resumes);
$idSessionActive = $sessionActive === null ? 0 : $sessionActive->getId();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($cours->getNom()) ?> · Central</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/resumes.css">
</head>

<body>
    <!-- Icônes utilisées dans la page -->
    <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
        <symbol id="i-grid" viewBox="0 0 24 24">
            <rect width="7" height="7" x="3" y="3" rx="1" />
            <rect width="7" height="7" x="14" y="3" rx="1" />
            <rect width="7" height="7" x="14" y="14" rx="1" />
            <rect width="7" height="7" x="3" y="14" rx="1" />
        </symbol>
        <symbol id="i-log-out" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" x2="9" y1="12" y2="12" />
        </symbol>
        <symbol id="i-arrow-left" viewBox="0 0 24 24">
            <path d="m12 19-7-7 7-7" />
            <path d="M19 12H5" />
        </symbol>
        <symbol id="i-file-text" viewBox="0 0 24 24">
            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
            <path d="M14 2v4a2 2 0 0 0 2 2h4" />
            <path d="M10 9H8" />
            <path d="M16 13H8" />
            <path d="M16 17H8" />
        </symbol>
        <symbol id="i-upload" viewBox="0 0 24 24">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <polyline points="17 8 12 3 7 8" />
            <line x1="12" x2="12" y1="3" y2="15" />
        </symbol>
        <symbol id="i-file" viewBox="0 0 24 24">
            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
            <path d="M14 2v4a2 2 0 0 0 2 2h4" />
        </symbol>
        <symbol id="i-x" viewBox="0 0 24 24">
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
        </symbol>
        <symbol id="i-circle-alert" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" x2="12" y1="8" y2="12" />
            <line x1="12" x2="12.01" y1="16" y2="16" />
        </symbol>
        <symbol id="i-check" viewBox="0 0 24 24">
            <path d="M20 6 9 17l-5-5" />
        </symbol>
        <symbol id="i-plus" viewBox="0 0 24 24">
            <path d="M5 12h14" />
            <path d="M12 5v14" />
        </symbol>
        <symbol id="i-pencil" viewBox="0 0 24 24">
            <path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" />
            <path d="m15 5 4 4" />
        </symbol>
        <symbol id="i-trash" viewBox="0 0 24 24">
            <path d="M3 6h18" />
            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
            <line x1="10" x2="10" y1="11" y2="17" />
            <line x1="14" x2="14" y1="11" y2="17" />
        </symbol>
    </svg>

    <div class="app app--course">

        <!-- BARRE LATÉRALE : teintée de la couleur du cours, avec les sessions du cours -->
        <aside class="sidebar sidebar--course" style="--course-color: <?= htmlspecialchars($couleurDuCours) ?>">
            <h2 class="sidebar__course-title"><?= htmlspecialchars($cours->getNom()) ?></h2>
            <p class="sidebar__label"><?= htmlspecialchars(t("sessions.titre")) ?></p>
            <nav class="nav" aria-label="<?= htmlspecialchars(t("sessions.titre")) ?>">
                <?php foreach ($sessions as $uneSession) { ?>
                    <a class="nav__item" href="resumes.php?id=<?= $idCours ?>&session=<?= $uneSession->getId() ?>" <?= $uneSession->getId() === $idSessionActive ? 'aria-current="page"' : "" ?>>
                        <svg class="icon">
                            <use href="#i-grid" />
                        </svg><?= htmlspecialchars($uneSession->getNom()) ?>
                    </a>
                <?php } ?>

                <!-- « + » : créer une nouvelle session (le formulaire s'ouvre au clic) -->
                <details class="session-add" <?= $nomSession !== "" ? "open" : "" ?>>
                    <summary class="nav__item"><svg class="icon">
                            <use href="#i-plus" />
                        </svg><?= htmlspecialchars(t("sessions.ajouter")) ?></summary>
                    <form class="session-add__form" action="resumes.php?id=<?= $idCours ?>&session=<?= $idSessionActive ?>" method="POST">
                        <input type="hidden" name="action" value="creer_session">
                        <input class="input" type="text" name="nom_session" maxlength="<?= SessionCours::NOM_LONGUEUR_MAX ?>"
                            aria-label="<?= htmlspecialchars(t("sessions.nom")) ?>"
                            placeholder="<?= htmlspecialchars(t("sessions.nom_defaut", count($sessions) + 1)) ?>"
                            value="<?= htmlspecialchars($nomSession) ?>">
                        <button class="btn btn--primary" type="submit"><?= htmlspecialchars(t("sessions.creer")) ?></button>
                    </form>
                </details>
            </nav>
            <div class="sidebar__footer">
                <?php require __DIR__ . '/partials/langue-switch.php'; ?>
                <div class="user">
                    <span class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($nomAffiche, 0, 1))) ?></span>
                    <div>
                        <div class="user__name"><?= htmlspecialchars($nomAffiche) ?></div>
                        <div class="user__email"><?= htmlspecialchars($identifiant) ?></div>
                    </div>
                </div>
                <a class="logout" href="logout.php"><svg class="icon">
                        <use href="#i-log-out" />
                    </svg><?= htmlspecialchars(t("nav.deconnexion")) ?></a>
            </div>
        </aside>

        <main class="main">
            <div class="main__content">
                <a class="back-link" href="cours.php"><svg class="icon">
                        <use href="#i-arrow-left" />
                    </svg><?= htmlspecialchars(t("cours.titre")) ?></a>

                <?php if ($succes !== "") { ?>
                    <div class="alert alert--info" role="status">
                        <svg class="icon">
                            <use href="#i-check" />
                        </svg>
                        <div><span class="alert__title"><?= htmlspecialchars($succes) ?></span></div>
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

                <?php if ($sessionActive === null) { ?>
                    <!-- Aucune session : on invite à en créer une -->
                    <section>
                        <div class="list-header">
                            <h1 class="list-header__title"><?= htmlspecialchars($cours->getNom()) ?></h1>
                        </div>
                        <p class="list-note"><?= htmlspecialchars(t("sessions.vide")) ?></p>
                    </section>
                <?php } else { ?>
                    <div class="layout-resumes">
                        <!-- LISTE DES RÉSUMÉS DE LA SESSION -->
                        <section>
                            <div class="list-header">
                                <h1 class="list-header__title"><?= htmlspecialchars($sessionActive->getNom()) ?></h1>
                                <span class="list-header__count"><?= htmlspecialchars($nombre === 1 ? t("resumes.nombre_un") : t("resumes.nombre", $nombre)) ?></span>
                            </div>

                            <!-- Actions sur la session : renommer / supprimer -->
                            <div class="session-actions">
                                <form id="form-renommer-session" action="resumes.php?id=<?= $idCours ?>&session=<?= $idSessionActive ?>" method="POST">
                                    <input type="hidden" name="action" value="renommer_session">
                                    <input type="hidden" name="nom_session" value="">
                                    <button class="btn btn--outline btn--sm" type="button"
                                        data-nom-actuel="<?= htmlspecialchars($sessionActive->getNom()) ?>"
                                        data-question="<?= htmlspecialchars(t("sessions.question_renommer")) ?>"
                                        onclick="renommer(this, 'form-renommer-session', 'nom_session')">
                                        <svg class="icon">
                                            <use href="#i-pencil" />
                                        </svg><?= htmlspecialchars(t("sessions.renommer")) ?>
                                    </button>
                                </form>
                                <form action="resumes.php?id=<?= $idCours ?>&session=<?= $idSessionActive ?>" method="POST"
                                    onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("sessions.confirmer_suppression", $sessionActive->getNom(), $nombre)), ENT_QUOTES) ?>)">
                                    <input type="hidden" name="action" value="supprimer_session">
                                    <button class="btn btn--outline btn--sm btn--outline-danger" type="submit">
                                        <svg class="icon">
                                            <use href="#i-trash" />
                                        </svg><?= htmlspecialchars(t("sessions.supprimer")) ?>
                                    </button>
                                </form>
                            </div>

                            <?php if ($nombre === 0) { ?>
                                <p class="list-note"><?= htmlspecialchars(t("resumes.vide")) ?></p>
                            <?php } else { ?>
                                <div class="resume-list">
                                    <?php foreach ($resumes as $resume) { ?>
                                        <?php
                                        // "PDF · ajouté le 6 octobre 2026"
                                        $infos = [];
                                        if ($resume->getExtension() !== "") {
                                            $infos[] = $resume->getExtension();
                                        }
                                        $infos[] = t("resumes.ajoute_le", formaterDate($resume->getDateAjout()));
                                        ?>
                                        <div class="resume-card">
                                            <a class="resume-card__link" href="fichier.php?id=<?= $resume->getId() ?>" target="_blank" rel="noopener">
                                                <span class="resume-card__icon"><svg class="icon">
                                                        <use href="#i-file-text" />
                                                    </svg></span>
                                                <span>
                                                    <span class="resume-card__title" style="display:block"><?= htmlspecialchars($resume->getTitre()) ?></span>
                                                    <span class="resume-card__meta"><?= htmlspecialchars(implode(" · ", $infos)) ?></span>
                                                </span>
                                            </a>

                                            <div class="resume-card__actions">
                                                <!-- Renommer : on demande le nouveau nom, puis on envoie le formulaire -->
                                                <form id="form-renommer-<?= $resume->getId() ?>" action="resumes.php?id=<?= $idCours ?>&session=<?= $idSessionActive ?>" method="POST">
                                                    <input type="hidden" name="action" value="renommer_resume">
                                                    <input type="hidden" name="id_resume" value="<?= $resume->getId() ?>">
                                                    <input type="hidden" name="titre" value="">
                                                    <button class="icon-btn" type="button"
                                                        aria-label="<?= htmlspecialchars(t("resumes.renommer")) ?>" title="<?= htmlspecialchars(t("resumes.renommer")) ?>"
                                                        data-nom-actuel="<?= htmlspecialchars($resume->getTitre()) ?>"
                                                        data-question="<?= htmlspecialchars(t("resumes.question_renommer")) ?>"
                                                        onclick="renommer(this, 'form-renommer-<?= $resume->getId() ?>', 'titre')">
                                                        <svg class="icon">
                                                            <use href="#i-pencil" />
                                                        </svg>
                                                    </button>
                                                </form>

                                                <!-- Supprimer : demande une confirmation avant d'envoyer -->
                                                <form action="resumes.php?id=<?= $idCours ?>&session=<?= $idSessionActive ?>" method="POST"
                                                    onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("resumes.confirmer_suppression", $resume->getTitre())), ENT_QUOTES) ?>)">
                                                    <input type="hidden" name="action" value="supprimer">
                                                    <input type="hidden" name="id_resume" value="<?= $resume->getId() ?>">
                                                    <button class="icon-btn icon-btn--danger" type="submit" aria-label="<?= htmlspecialchars(t("resumes.supprimer")) ?>" title="<?= htmlspecialchars(t("resumes.supprimer")) ?>">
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

                        <!-- AJOUT D'UN FICHIER DANS CETTE SESSION -->
                        <aside class="card upload-panel">
                            <h2 class="upload-panel__title"><?= htmlspecialchars(t("resumes.ajouter_titre")) ?></h2>
                            <p class="card__subtitle"><?= htmlspecialchars(t("resumes.ajouter_aide", $sessionActive->getNom())) ?></p>

                            <!-- Erreur affichée par le JavaScript quand le fichier choisi est trop gros -->
                            <div class="alert alert--danger" role="alert" id="erreur-fichier" hidden>
                                <svg class="icon">
                                    <use href="#i-circle-alert" />
                                </svg>
                                <div><span class="alert__title" id="erreur-fichier-texte"></span></div>
                            </div>

                            <form action="resumes.php?id=<?= $idCours ?>&session=<?= $idSessionActive ?>" method="POST" enctype="multipart/form-data" id="formulaire-fichier" novalidate
                                data-taille-max="<?= Fichier::tailleMaxEffective() ?>"
                                data-message-trop-gros="<?= htmlspecialchars(t("resumes.erreur_trop_gros", Fichier::tailleMaxEnMo())) ?>">
                                <input type="hidden" name="action" value="ajouter">
                                <div class="dropzone" id="zone-depot">
                                    <svg class="icon">
                                        <use href="#i-upload" />
                                    </svg>
                                    <span><?= htmlspecialchars(t("resumes.selectionner")) ?></span>
                                    <input class="visually-hidden" type="file" id="fichier" name="fichier" accept=".pdf,.docx,.jpg,.jpeg,.png">
                                    <label class="btn btn--outline" for="fichier"><?= htmlspecialchars(t("resumes.parcourir")) ?></label>
                                    <span class="dropzone__formats"><?= htmlspecialchars(t("resumes.formats", Fichier::tailleMaxEnMo())) ?></span>
                                </div>

                                <div class="file-chip" id="fichier-choisi" hidden>
                                    <svg class="icon">
                                        <use href="#i-file" />
                                    </svg>
                                    <div class="file-chip__body">
                                        <div class="file-chip__name" id="fichier-nom"></div>
                                        <div class="file-chip__state"><?= htmlspecialchars(t("resumes.non_ajoute")) ?></div>
                                    </div>
                                    <button class="file-chip__remove" type="button" id="fichier-retirer" aria-label="<?= htmlspecialchars(t("resumes.retirer")) ?>"><svg class="icon">
                                            <use href="#i-x" />
                                        </svg></button>
                                </div>

                                <div class="field">
                                    <label class="field__label" for="titre"><?= htmlspecialchars(t("resumes.titre_champ")) ?>
                                        <span class="field__optional"><?= htmlspecialchars(t("creer.facultatif")) ?></span>
                                    </label>
                                    <input class="input" type="text" id="titre" name="titre"
                                        maxlength="<?= Resume::TITRE_LONGUEUR_MAX ?>"
                                        placeholder="<?= htmlspecialchars(t("resumes.titre_placeholder")) ?>"
                                        value="<?= htmlspecialchars($titre) ?>">
                                </div>

                                <button class="btn btn--primary btn--block" type="submit"><?= htmlspecialchars(t("resumes.bouton")) ?></button>
                            </form>
                        </aside>
                    </div>
                <?php } ?>
            </div>
            <footer class="app-footer">
                <span>Victoria Ançay · Ludivine Rouiller</span>
                <span>Projet réalisé dans le cadre de ProgServ2 · HEIG-VD</span>
            </footer>
        </main>
    </div>

    <script>
        // Demande un nouveau nom puis envoie le formulaire correspondant
        function renommer(bouton, idFormulaire, nomChamp) {
            const nouveauNom = prompt(bouton.dataset.question, bouton.dataset.nomActuel);
            if (nouveauNom === null) {
                return; // l'élève a annulé
            }
            const formulaire = document.getElementById(idFormulaire);
            formulaire.elements[nomChamp].value = nouveauNom;
            formulaire.submit();
        }

        // Affiche le fichier choisi sous la zone de dépôt, et permet de le retirer
        const champFichier = document.getElementById("fichier");
        if (champFichier) {
            const puce = document.getElementById("fichier-choisi");
            const nomFichier = document.getElementById("fichier-nom");
            const zoneDepot = document.getElementById("zone-depot");

            const formulaireFichier = document.getElementById("formulaire-fichier");
            const alerteErreur = document.getElementById("erreur-fichier");
            const texteErreur = document.getElementById("erreur-fichier-texte");
            const tailleMax = parseInt(formulaireFichier.dataset.tailleMax, 10);

            function afficherFichierChoisi() {
                alerteErreur.hidden = true;

                if (champFichier.files.length > 0 && champFichier.files[0].size > tailleMax) {
                    // Trop gros : on le dit en rouge et on ne garde pas le fichier (rien n'est envoyé au serveur)
                    texteErreur.textContent = formulaireFichier.dataset.messageTropGros;
                    alerteErreur.hidden = false;
                    champFichier.value = "";
                }

                if (champFichier.files.length > 0) {
                    nomFichier.textContent = champFichier.files[0].name;
                    puce.hidden = false;
                } else {
                    puce.hidden = true;
                }
            }

            champFichier.addEventListener("change", afficherFichierChoisi);

            document.getElementById("fichier-retirer").addEventListener("click", function() {
                champFichier.value = "";
                afficherFichierChoisi();
            });

            // Glisser-déposer un fichier sur la zone
            zoneDepot.addEventListener("dragover", function(e) {
                e.preventDefault();
            });
            zoneDepot.addEventListener("drop", function(e) {
                e.preventDefault();
                if (e.dataTransfer.files.length > 0) {
                    champFichier.files = e.dataTransfer.files;
                    afficherFichierChoisi();
                }
            });
        }
    </script>
</body>

</html>
