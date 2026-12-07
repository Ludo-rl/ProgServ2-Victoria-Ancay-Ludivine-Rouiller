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
                $elevesManager->supprimer($idCible);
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
            $codeCouleur = strtoupper(valeurPost("code_couleur"));

            if ($nomCouleur === "") {
                $erreur = t("admin.couleur_nom_vide");
            } elseif (mb_strlen($nomCouleur) > Couleur::NOM_LONGUEUR_MAX) {
                $erreur = t("admin.couleur_nom_long", Couleur::NOM_LONGUEUR_MAX);
            } elseif (!preg_match('/^#[0-9A-F]{6}$/', $codeCouleur)) {
                $erreur = t("admin.couleur_code");
            } else {
                $couleurManager->creer(new Couleur($nomCouleur, $codeCouleur));
                $_SESSION["flash"] = t("admin.flash_couleur_ajoutee", $nomCouleur);
                header("Location: admin.php");
                exit;
            }
        } elseif ($action === "supprimer_couleur") {
            $idCouleur = (int) valeurPost("id_couleur");

            if (count($couleurManager->trouverToutes()) <= 1) {
                // Sans couleur, personne ne pourrait créer de cours
                $erreur = t("admin.couleur_derniere");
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
$totalCours = 0;

try {
    $eleves = $elevesManager->trouverTous();
    $couleurs = $couleurManager->trouverToutes();

    foreach ($eleves as $eleve) {
        // Seulement un NOMBRE de cours : l'admin ne lit jamais les résumés ni les fichiers
        $nbCoursParEleve[$eleve->getId()] = $coursManager->compterParEleve($eleve->getId());
    }
    $totalCours = array_sum($nbCoursParEleve);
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
    <title><?= htmlspecialchars(t("admin.titre")) ?> · Central</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="css/base.css">
</head>

<body>
    <h1><?= htmlspecialchars(t("admin.titre")) ?></h1>
    <p>
        <?= htmlspecialchars(t("admin.connecte", $admin->getIdentifiant())) ?>
        <a href="cours.php"><?= htmlspecialchars(t("admin.retour")) ?></a> ·
        <a href="logout.php"><?= htmlspecialchars(t("nav.deconnexion")) ?></a>
    </p>
    <p><small><?= htmlspecialchars(t("admin.note")) ?></small></p>

    <?php if ($flash !== "") { ?>
        <p><?= htmlspecialchars($flash) ?></p>
    <?php } ?>

    <?php if ($erreur !== "") { ?>
        <p style="color:#B03A2E"><?= htmlspecialchars($erreur) ?></p>
    <?php } ?>

    <h2><?= htmlspecialchars(t("admin.stats_titre")) ?></h2>
    <ul>
        <li><?= htmlspecialchars(t("admin.stat_comptes", count($eleves))) ?></li>
        <li><?= htmlspecialchars(t("admin.stat_cours", (int) $totalCours)) ?></li>
        <li><?= htmlspecialchars(t("admin.stat_couleurs", count($couleurs))) ?></li>
    </ul>

    <h2><?= htmlspecialchars(t("admin.comptes_titre")) ?></h2>
    <table border="1" cellpadding="6">
        <thead>
            <tr>
                <th><?= htmlspecialchars(t("admin.col_identifiant")) ?></th>
                <th><?= htmlspecialchars(t("admin.col_role")) ?></th>
                <th><?= htmlspecialchars(t("admin.col_inscription")) ?></th>
                <th><?= htmlspecialchars(t("admin.col_cours")) ?></th>
                <th><?= htmlspecialchars(t("admin.col_actions")) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($eleves as $eleve) { ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($eleve->getIdentifiant()) ?>
                        <?= $eleve->getId() === $idAdmin ? htmlspecialchars(t("admin.vous")) : "" ?>
                    </td>
                    <td><?= htmlspecialchars($eleve->estAdmin() ? t("admin.role_admin") : t("admin.role_utilisateur")) ?></td>
                    <td><?= htmlspecialchars((string) $eleve->getDateCreation()) ?></td>
                    <td><?= (int) $nbCoursParEleve[$eleve->getId()] ?></td>
                    <td>
                        <?php if ($eleve->getId() === $idAdmin) { ?>
                            —
                        <?php } else { ?>
                            <form action="admin.php" method="POST" style="display:inline">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                                <input type="hidden" name="action" value="changer_role">
                                <input type="hidden" name="id_eleve" value="<?= (int) $eleve->getId() ?>">
                                <select name="role">
                                    <option value="<?= Eleves::ROLE_UTILISATEUR ?>" <?= !$eleve->estAdmin() ? "selected" : "" ?>><?= htmlspecialchars(t("admin.role_utilisateur")) ?></option>
                                    <option value="<?= Eleves::ROLE_ADMIN ?>" <?= $eleve->estAdmin() ? "selected" : "" ?>><?= htmlspecialchars(t("admin.role_admin")) ?></option>
                                </select>
                                <button type="submit"><?= htmlspecialchars(t("admin.changer_role")) ?></button>
                            </form>
                            <form action="admin.php" method="POST" style="display:inline"
                                onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("admin.suppr_eleve_confirm")), ENT_QUOTES) ?>);">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                                <input type="hidden" name="action" value="supprimer_eleve">
                                <input type="hidden" name="id_eleve" value="<?= (int) $eleve->getId() ?>">
                                <button type="submit"><?= htmlspecialchars(t("admin.supprimer")) ?></button>
                            </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <h2><?= htmlspecialchars(t("admin.palette_titre")) ?></h2>
    <ul>
        <?php foreach ($couleurs as $couleur) { ?>
            <li>
                <span style="display:inline-block;width:14px;height:14px;border-radius:50%;
                             background:<?= htmlspecialchars($couleur->getCodeHex()) ?>"></span>
                <?= htmlspecialchars($couleur->getNom()) ?>
                (<?= htmlspecialchars($couleur->getCodeHex()) ?>)
                <form action="admin.php" method="POST" style="display:inline"
                    onsubmit="return confirm(<?= htmlspecialchars(json_encode(t("admin.suppr_couleur_confirm")), ENT_QUOTES) ?>);">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
                    <input type="hidden" name="action" value="supprimer_couleur">
                    <input type="hidden" name="id_couleur" value="<?= (int) $couleur->getId() ?>">
                    <button type="submit"><?= htmlspecialchars(t("admin.supprimer")) ?></button>
                </form>
            </li>
        <?php } ?>
    </ul>

    <h3><?= htmlspecialchars(t("admin.ajouter_titre")) ?></h3>
    <form action="admin.php" method="POST">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(jetonCsrf()) ?>">
        <input type="hidden" name="action" value="ajouter_couleur">

        <label for="nom_couleur"><?= htmlspecialchars(t("admin.label_nom")) ?></label><br>
        <input type="text" id="nom_couleur" name="nom_couleur" required
            maxlength="<?= Couleur::NOM_LONGUEUR_MAX ?>"
            value="<?= htmlspecialchars($nomCouleur) ?>">
        <br><br>

        <label for="code_couleur"><?= htmlspecialchars(t("admin.label_couleur")) ?></label><br>
        <input type="color" id="code_couleur" name="code_couleur"
            value="<?= htmlspecialchars($codeCouleur) ?>">
        <br><br>

        <button type="submit"><?= htmlspecialchars(t("admin.ajouter_bouton")) ?></button>
    </form>
</body>

</html>
