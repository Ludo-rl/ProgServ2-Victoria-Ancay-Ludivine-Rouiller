<?php

/**
 * @var string $langue Langue courante, définie dans langue.php
 */
// Sélecteur de langue (FR | EN) à placer dans la barre latérale.
// Il garde la page actuelle et ses paramètres (ex. ?id=3&session=1) : seul « lang » change.
// Demande que langue.php ait déjà été inclus (pour $langue, LANGUES_DISPONIBLES et t()).
?>
<nav class="lang-switch" aria-label="<?= htmlspecialchars(t("langue.choisir")) ?>">
    <?php foreach (LANGUES_DISPONIBLES as $code => $nomLangue) { ?>
        <?php
        $parametres = $_GET;
        unset($parametres["ok"]);        // le message « enregistré » ne doit pas revenir
        $parametres["lang"] = $code;
        ?>
        <a href="?<?= htmlspecialchars(http_build_query($parametres)) ?>"
            lang="<?= htmlspecialchars($code) ?>" title="<?= htmlspecialchars($nomLangue) ?>"
            <?= $code === $langue ? 'aria-current="true"' : "" ?>><?= htmlspecialchars(strtoupper($code)) ?></a>
    <?php } ?>
</nav>
