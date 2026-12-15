-- Table pour « Mot de passe oublié ».
-- À exécuter UNE FOIS en local (phpMyAdmin 127.0.0.1:9090) PUIS sur Infomaniak.

CREATE TABLE reinitialisation_mdp (
  id_reinit INT AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL UNIQUE,          -- empreinte SHA-256 du jeton (jamais le jeton lui-même)
  expiration DATETIME NOT NULL,                 -- le lien ne marche plus après cette date
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_eleve INT NOT NULL,
  CONSTRAINT fk_reinit_eleve FOREIGN KEY (id_eleve) REFERENCES eleve(id_eleve) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Vérification : doit afficher la table avec ses 5 colonnes
SHOW COLUMNS FROM reinitialisation_mdp;
