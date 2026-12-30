<?php
// En-tête commun à toutes les pages : <head>, icônes et barre latérale.
//
// Chaque page doit définir ces variables AVANT de faire require de ce fichier :
//   $titrePage      : titre de l'onglet (ex. "Mes cours")
//   $menuActif      : "cours", "profil" ou "admin" (le lien du menu qui est en surbrillance)
//   $cssPage        : nom du CSS de la page, sans .css (ex. "cours")
//   $eleveConnecte  : l'élève connecté (son nom et son identifiant s'affichent en bas de la barre latérale)

/**
 * @var Eleves $eleveConnecte L'élève connecté, défini par la page qui inclut ce fichier
 */
$nomAffiche = $eleveConnecte->getNomAffiche();
$identifiant = $eleveConnecte->getIdentifiant();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue ?? "fr") ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titrePage ?? "Central") ?> · Central</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/<?= htmlspecialchars($cssPage) ?>.css">
</head>

<body>
    <!-- Icônes de toutes les pages de l'espace élève (cours, profil, administration) -->
    <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
        <symbol id="i-book-open" viewBox="0 0 24 24">
            <path d="M12 7v14" />
            <path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z" />
        </symbol>
        <symbol id="i-grid" viewBox="0 0 24 24">
            <rect width="7" height="7" x="3" y="3" rx="1" />
            <rect width="7" height="7" x="14" y="3" rx="1" />
            <rect width="7" height="7" x="14" y="14" rx="1" />
            <rect width="7" height="7" x="3" y="14" rx="1" />
        </symbol>
        <symbol id="i-user" viewBox="0 0 24 24">
            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
        </symbol>
        <symbol id="i-lock" viewBox="0 0 24 24">
            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
        </symbol>
        <symbol id="i-plus" viewBox="0 0 24 24">
            <path d="M5 12h14" />
            <path d="M12 5v14" />
        </symbol>
        <symbol id="i-circle-alert" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" x2="12" y1="8" y2="12" />
            <line x1="12" x2="12.01" y1="16" y2="16" />
        </symbol>
        <symbol id="i-check" viewBox="0 0 24 24">
            <path d="M20 6 9 17l-5-5" />
        </symbol>
        <symbol id="i-shield" viewBox="0 0 24 24">
            <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
        </symbol>
        <symbol id="i-log-out" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <polyline points="16 17 21 12 16 7" />
            <line x1="21" x2="9" y1="12" y2="12" />
        </symbol>
        <symbol id="i-pencil" viewBox="0 0 24 24">
            <path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" />
        </symbol>
        <symbol id="i-trash" viewBox="0 0 24 24">
            <path d="M3 6h18" />
            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
        </symbol>
        <symbol id="i-at-sign" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="4" />
            <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8" />
        </symbol>
        <symbol id="i-mail" viewBox="0 0 24 24">
            <rect width="20" height="16" x="2" y="4" rx="2" />
            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
        </symbol>
        <symbol id="i-key" viewBox="0 0 24 24">
            <path d="m21 2-9.6 9.6" />
            <circle cx="7.5" cy="15.5" r="5.5" />
            <path d="m15.5 7.5 3 3L22 7l-3-3" />
        </symbol>
        <symbol id="i-arrow-left" viewBox="0 0 24 24">
            <path d="m12 19-7-7 7-7" />
            <path d="M19 12H5" />
        </symbol>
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
    </svg>

    <div class="app">

        <!-- BARRE LATÉRALE -->
        <aside class="sidebar">
            <a class="brand" href="cours.php">
                <span class="brand__logo"><svg class="icon">
                        <use href="#i-book-open" />
                    </svg></span>Central
            </a>
            <p class="sidebar__label"><?= htmlspecialchars(t("nav.espace")) ?></p>
            <nav class="nav" aria-label="<?= htmlspecialchars(t("nav.principale")) ?>">
                <a class="nav__item" href="cours.php" <?= $menuActif === "cours" ? 'aria-current="page"' : "" ?>>
                    <svg class="icon">
                        <use href="#i-grid" />
                    </svg><?= htmlspecialchars(t("nav.cours")) ?>
                </a>
                <a class="nav__item" href="profil.php" <?= $menuActif === "profil" ? 'aria-current="page"' : "" ?>>
                    <svg class="icon">
                        <use href="#i-user" />
                    </svg><?= htmlspecialchars(t("nav.profil")) ?>
                </a>
                <?php if (isset($eleveConnecte) && $eleveConnecte->estAdmin()) { ?>
                    <a class="nav__item" href="admin.php" <?= $menuActif === "admin" ? 'aria-current="page"' : "" ?>>
                        <svg class="icon">
                            <use href="#i-shield" />
                        </svg><?= htmlspecialchars(t("admin.titre")) ?>
                    </a>
                <?php } ?>
                <a class="nav__item" href="logout.php?csrf=<?= htmlspecialchars(jetonCsrf()) ?>">
                    <svg class="icon">
                        <use href="#i-log-out" />
                    </svg><?= htmlspecialchars(t("nav.deconnexion")) ?>
                </a>
            </nav>
            <div class="sidebar__footer">
                <div class="privacy-note">
                    <svg class="icon">
                        <use href="#i-lock" />
                    </svg>
                    <strong><?= htmlspecialchars(t("nav.prive_titre")) ?></strong>
                    <p><?= htmlspecialchars(t("nav.prive_texte")) ?></p>
                </div>
                <?php require __DIR__ . '/langue-switch.php'; ?>
                <div class="user">
                    <span class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($nomAffiche, 0, 1))) ?></span>
                    <div>
                        <div class="user__name"><?= htmlspecialchars($nomAffiche) ?></div>
                        <div class="user__email"><?= htmlspecialchars($identifiant) ?></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- CONTENU : se termine dans footer.php -->
        <main class="main">
            <div class="main__content">
