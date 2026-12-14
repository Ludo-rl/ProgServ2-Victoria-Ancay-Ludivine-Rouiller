<?php
require_once __DIR__ . '/classes/GestionDB.php';
require_once __DIR__ . '/classes/Eleves.php';
require_once __DIR__ . '/classes/ElevesManager.php';
require_once __DIR__ . '/classes/Cours.php';
require_once __DIR__ . '/classes/CoursManager.php';
require_once __DIR__ . '/classes/Couleur.php';
require_once __DIR__ . '/classes/CouleurManager.php';
require_once __DIR__ . '/langue.php';
require_once __DIR__ . '/auth.php';

session_start();

$gestionDB = new GestionDB();
$pdo = $gestionDB->getPdo();
$elevesManager = new EleveManager($pdo);
$coursManager = new CoursManager($pdo);
$couleurManager = new CouleurManager($pdo);

// Page réservée aux admins :
// - pas connecté : redirection vers login.php
// - connecté mais pas admin : erreur 403
$admin = exigerAdmin($elevesManager);
$idAdmin = (int) $admin->getId();

// Lit un champ texte du formulaire (refuse les tableaux envoyés à la main)
function valeurPost(string $cle): string {
    $valeur = $_POST[$cle] ?? "";
    return is_string($valeur) ? trim($valeur) : "";
}

$erreur = "";
$nomCouleur = "";          // conservés pour réafficher le formulaire en cas d'erreur
$nomCouleurEn = "";
$codeCouleur = "#DFEAD8";

$flash = $_SESSION["flash"] ?? "";   // message de confirmation (affiché une seule fois)
unset($_SESSION["flash"]);

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Chaque action est revérifiée ici, côté serveur : cacher un bouton ne protège pas
        if (!verifierCsrf($_POST["csrf"] ?? null)) {
            http_response_code(403);
            exit(t("admin.requete_invalide"));
        }

        $action = valeurPost("action");

        if ($action === "supprimer_eleve") {
            $idCible = (int) valeurPost("id_eleve");
            $cible = $elevesManager->trouverParId($idCible);

            if ($cible === null) {
                $erreur = t("admin.compte_inexistant");
            } elseif ($idCible === $idAdmin) {
                $erreur = t("admin.suppr_soi");
            } elseif ($cible->estAdmin() && $elevesManager->compterAdmins() <= 1) {
                $erreur = t("admin.suppr_dernier");
            } else {
                $nomsFichiers = $elevesManager->supprimer($idCible);
                // La base efface les fichiers de ses tables, mais pas ceux stockés sur le serveur
                foreach ($nomsFichiers as $nomStockage) {
                    $chemin = __DIR__ . '/../uploads/' . basename($nomStockage);
                    if (is_file($chemin)) {
                        unlink($chemin);
                    }
                }
                $_SESSION["flash"] = t("admin.flash_eleve_supprime", $cible->getIdentifiant());
                header("Location: admin.php");
                exit;
            }
        } elseif ($action === "changer_role") {
            $idCible = (int) valeurPost("id_eleve");
            $nouveauRole = valeurPost("role");
            $cible = $elevesManager->trouverParId($idCible);

            if ($cible === null) {
                $erreur = t("admin.compte_inexistant");
            } elseif (!in_array($nouveauRole, [Eleves::ROLE_UTILISATEUR, Eleves::ROLE_ADMIN], true)) {
                $erreur = t("admin.role_invalide");
            } elseif ($idCible === $idAdmin) {
                $erreur = t("admin.role_soi");
            } elseif (
                $cible->estAdmin() && $nouveauRole !== Eleves::ROLE_ADMIN
                && $elevesManager->compterAdmins() <= 1
            ) {
                $erreur = t("admin.retirer_dernier");
            } else {
                $elevesManager->changerRole($idCible, $nouveauRole);
                $_SESSION["flash"] = t("admin.flash_role_modifie", $cible->getIdentifiant());
                header("Location: admin.php");
                exit;
            }
        } elseif ($action === "ajouter_couleur") {
            $nomCouleur = valeurPost("nom_couleur");
            $nomCouleurEn = valeurPost("nom_couleur_en");   // facultatif
            $codeCouleur = strtoupper(valeurPost("code_couleur"));

            if ($nomCouleur === "") {
                $erreur = t("admin.couleur_nom_vide");
            } elseif (mb_strlen($nomCouleur) > Couleur::NOM_LONGUEUR_MAX || mb_strlen($nomCouleurEn) > Couleur::NOM_LONGUEUR_MAX) {
                $erreur = t("admin.couleur_nom_long", Couleur::NOM_LONGUEUR_MAX);
            } elseif (!preg_match('/^#[0-9A-F]{6}$/', $codeCouleur)) {
                $erreur = t("admin.couleur_code");
            } else {
                // Nom anglais vide = pas de traduction : le site affichera le nom français
                $couleurManager->creer(new Couleur($nomCouleur, $codeCouleur, null, $nomCouleurEn === "" ? null : $nomCouleurEn));
                $_SESSION["flash"] = t("admin.flash_couleur_ajoutee", $nomCouleur);
                header("Location: admin.php");
                exit;
            }
        } elseif ($action === "supprimer_couleur") {
            $idCouleur = (int) valeurPost("id_couleur");

            if (count($couleurManager->trouverToutes()) <= 1) {
                // Sans couleur, personne ne pourrait créer de cours
                $erreur = t("admin.couleur_derniere");
            } elseif ($couleurManager->nombreCours($idCouleur) > 0) {
                // Vérifié ici aussi : on ne dépend pas seulement de la clé étrangère de la base
                $erreur = t("admin.couleur_utilisee");
            } else {
                $couleurManager->supprimer($idCouleur);
                $_SESSION["flash"] = t("admin.flash_couleur_supprimee");
                header("Location: admin.php");
                exit;
            }
        } else {
            $erreur = t("admin.action_inconnue");
        }
    }
} catch (PDOException $e) {
    if ($e->errorInfo[1] == 1062) {
        // Violation de UNIQUE (nom ou code_hex déjà dans la palette)
        $erreur = t("admin.couleur_doublon");
    } elseif ($e->errorInfo[1] == 1451) {
        // Clé étrangère : des cours utilisent encore cette couleur
        $erreur = t("admin.couleur_utilisee");
    } else {
        // On ne montre jamais le détail technique à l'utilisateur
        error_log($e->getMessage());
        $erreur = t("erreur.generale");
    }
}

// Données à afficher
$eleves = [];
$couleurs = [];
$nbCoursParEleve = [];
$usageCouleurs = [];   // id_couleur => nombre de cours qui l'utilisent
$totalCours = 0;

try {
    $eleves = $elevesManager->trouverTous();
    $couleurs = $couleurManager->trouverToutes();
    $usageCouleurs = $couleurManager->compterCoursParCouleur();

    foreach ($eleves as $eleve) {
        // Seulement un NOMBRE de cours : l'admin ne lit jamais les résumés ni les fichiers
        $nbCoursParEleve[$eleve->getId()] = $coursManager->compterParEleve($eleve->getId());
    }
    $totalCours = array_sum($nbCoursParEleve);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $erreur = t("erreur.generale");
}

// Variables lues par partials/header.php
$titrePage = t("admin.titre");
$menuActif = "admin";
$cssPage = "admin";
$eleveConnecte = $admin;   // pour afficher le lien « Administration » dans le menu
$identifiant = $admin->getIdentifiant();
$nomAffiche = $admin->getNomAffiche();

// Date au format suisse (ex. 25.11.2026)
function formaterDate(?string $dateSql): string {
    $horodatage = $dateSql ? strtotime($dateSql) : false;
    return $horodatage ? date("d.m.Y", $horodatage) : "—";
}
require __DIR__ . '/partials/header.php';
?>

<!-- Icônes propres à cette page -->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
    <symbol id="i-users" viewBox="0 0 24 24">
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
        <circle cx="9" cy="7" r="4" />
        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
    </symbol>
    <symbol id="i-palette" viewBox="0 0 24 24">
        <circle cx="13.5" cy="6.5" r=".5" />
        <circle cx="17.5" cy="10.5" r=".5" />
        <circle cx="8.5" cy="7.5" r=".5" />
        <circle cx="6.5" cy="12.5" r=".5" />
        <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z" />
    </symbol>
    <symbol id="i-trash" viewBox="0 0 24 24">
        <path d="M3 6h18" />
        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
    </symbol>
</svg>

<header class="page-header">
    <div>
        <nav class="breadcrumb" aria-label="Fil d'Ariane"><?= htmlspecialchars(t("nav.espace")) ?> / <?= htmlspecialchars(t("admin.titre")) ?></nav>
        <h1 class="page-title"><?= htmlspecialchars(t("admin.titre")) ?></h1>
        <p class="page-lead"><?= htmlspecialchars(t("admin.connecte", $admin->getIdentifiant())) ?></p>
    </div>
</header>

<div class="stack">

    <!-- Rappel : l'admin gère le site, mais ne lit jamais les données des élèves -->
    <div class="alert alert--info" role="note">
        <svg class="icon">
            <use href="#i-lock" />
        </svg>
        <div><span class="alert__title"><?= htmlspecialchars(t("admin.note")) ?></span></div>
    </div>

    <?php if ($flash !== "") { ?>
        <div class="alert alert--info" role="status">
            <svg class="icon">
                <use href="#i-check" />
            </svg>
            <div><span class="alert__title"><?= htmlspecialchars($flash) ?></span></div>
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

    <!-- Statistiques -->
    <section aria-labelledby="titre-stats">
        <h2 class="visually-hidden" id="titre-stats"><?= htmlspecialchars(t("admin.stats_titre")) ?></h2>
        <div class="admin-stats">
            <div class="admin-stat">
                <span class="admin-stat__icon"><svg class="icon">
                        <use href="#i-users" />
                    </svg></span>
                <span class="admin-stat__text"><?= htmlspecialchars(t("admin.stat_comptes", count($eleves))) ?></span>
            </div>
            <div class="admin-stat">
                <span class="admin-stat__icon"><svg class="icon">
                        <use href="#i-book-open" />
                    </svg></span>
                <span class="admin-stat__text"><?= htmlspecialchars(t("admin.stat_cours", (int) $totalCours)) ?></span>
            </div>
            <div class="admin-stat">
                <span class="admin-stat__icon"><svg class="icon">
                        <use href="#i-palette" />
                    </svg></span>
                <span class="admin-stat__text"><?= htmlspecialchars(t("admin.stat_couleurs", count($couleurs))) ?></span>
            </div>
        </div>
    </section>

    <!-- Comptes -->
    <section class="card">
        <h2 class="card__title"><?= htmlspecialchars(t("admin.comptes_titre")) ?></h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col"><?= htmlspecialchars(t("admin.col_identifiant")) ?></th>
                        <th scope="col"><?= htmlspecialchars(t("admin.col_role")) ?></th>
                        <th scope="col"><?= htmlspecialchars(t("admin.col_inscription")) ?></th>
                        <th scope="col" class="admin-table__num"><?= htmlspecialchars(t("admin.col_cours")) ?></th>
                        <th scope="col"><?= htmlspecialchars(t("admin.col_actions")) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eleves as $eleve) { ?>
                        <tr>
                            <td>
                                <span class="admin-user">
                                    <span class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($eleve->getIdentifiant(), 0, 1))) ?></span>
                                    <span class="admin-user__name"><?= htmlspecialchars($eleve->getIdentifiant()) ?></span>
                                    <?php if ($eleve->getId() === $idAdmin) { ?>
                                        <span class="admin-you"><?= htmlspecialchars(t("admin.vous")) ?></span>
                                    <?php } ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($eleve->estAdmin()) { ?>
                                    <span class="badge badge--active admin-role"><svg class="icon">
                                            <use href="#i-shield" />
                                        </svg><?= htmlspecialchars(t("admin.role_admin")) ?></span>
                                <?php } else { ?>
                                    <span class="badge admin-role admin-role--user"><?= htmlspecialchars(t("admin.role_utilisateur")) ?></span>
                                <?php } ?>
                            </td>
                            <td><?= htmlspecialchars(formaterDate($eleve->getDateCreation())) ?></td>
                            <td class="admin-table__num"><?= (int) $nbCoursParEleve[$eleve->getId()] ?></td>
                            <td>
                                <?php if ($eleve->getId() === $idAdmin) { ?>
                                    <span class="admin-none">—</span>
                                <?php } else { ?>
                                    <div class="admin-actions">
                                        <form class="admin-inline" action="admin.php" method="POST">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                                            <input type="hidden" name="action" value="changer_role">
                                            <input type="hidden" name="id_eleve" value="<?= (int) $eleve->getId() ?>">
                                            <select class="input admin-select" name="role" aria-label="<?= htmlspecialchars(t("admin.col_role")) ?>">
                                                <option value="<?= Eleves::ROLE_UTILISATEUR ?>" <?= !$eleve->estAdmin() ? "selected" : "" ?>><?= htmlspecialchars(t("admin.role_utilisateur")) ?></option>
                                                <option value="<?= Eleves::ROLE_ADMIN ?>" <?= $eleve->estAdmin() ? "selected" : "" ?>><?= htmlspecialchars(t("admin.role_admin")) ?></option>
                                            </select>
                                            <button class="btn btn--outline btn--sm" type="submit"><?= htmlspecialchars(t("admin.changer_role")) ?></button>
                                        </form>
                                        <form class="admin-inline" action="admin.php" method="POST"
                                            onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("admin.suppr_eleve_confirm")), ENT_QUOTES) ?>);">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                                            <input type="hidden" name="action" value="supprimer_eleve">
                                            <input type="hidden" name="id_eleve" value="<?= (int) $eleve->getId() ?>">
                                            <button class="btn btn--outline btn--sm admin-danger admin-icon-btn" type="submit"
                                                title="<?= htmlspecialchars(t("admin.supprimer")) ?>"
                                                aria-label="<?= htmlspecialchars(t("admin.supprimer")) ?> <?= htmlspecialchars($eleve->getIdentifiant()) ?>"><svg class="icon">
                                                    <use href="#i-trash" />
                                                </svg></button>
                                        </form>
                                    </div>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Palette de couleurs -->
    <div class="layout-2col">
        <section class="card">
            <h2 class="card__title"><?= htmlspecialchars(t("admin.palette_titre")) ?></h2>
            <ul class="admin-palette">
                <?php foreach ($couleurs as $couleur) {
                    $nbUtilisations = $usageCouleurs[$couleur->getId()] ?? 0;
                ?>
                    <li class="admin-color">
                        <span class="admin-color__dot" style="background: <?= htmlspecialchars($couleur->getCodeHex()) ?>"></span>
                        <span class="admin-color__info">
                            <span class="admin-color__name"><?= htmlspecialchars($couleur->getNomAffiche($langue)) ?></span>
                            <span class="admin-color__hex"><?= htmlspecialchars($couleur->getCodeHex()) ?></span>
                            <?php if ($nbUtilisations === 0) { ?>
                                <span class="admin-color__usage admin-color__usage--libre"><?= htmlspecialchars(t("admin.couleur_libre")) ?></span>
                            <?php } else { ?>
                                <span class="admin-color__usage"><?= htmlspecialchars($nbUtilisations === 1 ? t("admin.couleur_nb_un") : t("admin.couleur_nb", $nbUtilisations)) ?></span>
                            <?php } ?>
                        </span>
                        <?php if ($nbUtilisations === 0) { ?>
                            <form class="admin-inline" action="admin.php" method="POST"
                                onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("admin.suppr_couleur_confirm")), ENT_QUOTES) ?>);">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                                <input type="hidden" name="action" value="supprimer_couleur">
                                <input type="hidden" name="id_couleur" value="<?= (int) $couleur->getId() ?>">
                                <button class="btn btn--outline btn--sm admin-danger" type="submit"
                                    aria-label="<?= htmlspecialchars(t("admin.supprimer")) ?> <?= htmlspecialchars($couleur->getNomAffiche($langue)) ?>"><svg class="icon">
                                        <use href="#i-trash" />
                                    </svg><?= htmlspecialchars(t("admin.supprimer")) ?></button>
                            </form>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </section>

        <section class="card card--form">
            <h2 class="card__title"><?= htmlspecialchars(t("admin.ajouter_titre")) ?></h2>
            <form action="admin.php" method="POST">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                <input type="hidden" name="action" value="ajouter_couleur">

                <div class="field">
                    <label class="field__label" for="nom_couleur"><?= htmlspecialchars(t("admin.label_nom_fr")) ?></label>
                    <input class="input" type="text" id="nom_couleur" name="nom_couleur" required
                        maxlength="<?= Couleur::NOM_LONGUEUR_MAX ?>"
                        value="<?= htmlspecialchars($nomCouleur) ?>">
                </div>

                <div class="field">
                    <label class="field__label" for="nom_couleur_en"><?= htmlspecialchars(t("admin.label_nom_en")) ?>
                        <span class="field__optional"><?= htmlspecialchars(t("admin.facultatif")) ?></span></label>
                    <input class="input" type="text" id="nom_couleur_en" name="nom_couleur_en"
                        maxlength="<?= Couleur::NOM_LONGUEUR_MAX ?>"
                        value="<?= htmlspecialchars($nomCouleurEn) ?>">
                </div>

                <div class="field">
                    <label class="field__label" for="code_couleur"><?= htmlspecialchars(t("admin.label_couleur")) ?></label>
                    <input class="admin-color-input" type="color" id="code_couleur" name="code_couleur"
                        value="<?= htmlspecialchars($codeCouleur) ?>">
                </div>

                <button class="btn btn--primary" type="submit"><?= htmlspecialchars(t("admin.ajouter_bouton")) ?></button>
            </form>
        </section>
    </div>

</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
