-- Rend l'e-mail obligatoire dans la base.
-- À exécuter UNE FOIS en local (phpMyAdmin 127.0.0.1:9090) PUIS sur Infomaniak.
-- Lance les requêtes UNE PAR UNE (Clear, coller, Go).

-- ÉTAPE 1 : doit afficher "empty result set (zero rows)".
-- Si une ligne apparaît, ce compte n'a pas d'e-mail : supprime-le ou donne-lui une adresse
-- (phpMyAdmin > table eleve > Edit), puis relance cette requête.
SELECT id_eleve, identifiant, email
FROM eleve
WHERE email IS NULL OR email = '';

-- ÉTAPE 2 : seulement si l'étape 1 n'a renvoyé aucune ligne.
ALTER TABLE eleve MODIFY email VARCHAR(255) NOT NULL;

-- ÉTAPE 3 : vérification. Dans la colonne "Null", email doit afficher NO ; la clé "Key" doit rester UNI.
SHOW COLUMNS FROM eleve LIKE 'email';
