-- À exécuter UNE FOIS sur une base déjà créée (phpMyAdmin > SQL).
-- Les nouvelles installations utilisent MPD.sql, qui contient déjà la colonne.
ALTER TABLE eleve
  ADD COLUMN role ENUM('utilisateur','admin') NOT NULL DEFAULT 'utilisateur' AFTER mot_de_passe_hash;

-- Premier administrateur : adapte l'identifiant si besoin
UPDATE eleve SET role = 'admin' WHERE identifiant = 'victoria.ancay';

SELECT id_eleve, identifiant, role FROM eleve;
