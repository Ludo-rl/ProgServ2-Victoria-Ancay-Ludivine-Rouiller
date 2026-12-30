-- Active: 1791968230597@@127.0.0.1@3306@my_database
-- ============================================================
-- Central - Modèle Physique de Données (MariaDB)
-- ============================================================

-- Si besoin, remplace nom_de_ta_base par le nom de ta base (voir compose.yaml)
-- USE nom_de_ta_base;

CREATE TABLE eleve (
  id_eleve INT AUTO_INCREMENT PRIMARY KEY,
  identifiant VARCHAR(50) NOT NULL UNIQUE,   -- insensible à la casse par défaut
  prenom VARCHAR(100) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,        -- obligatoire : sert à récupérer le mot de passe
  mot_de_passe_hash VARCHAR(255) NOT NULL,   -- bcrypt / argon2
  role ENUM('utilisateur','admin') NOT NULL DEFAULT 'utilisateur',
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
CREATE TABLE couleur (
  id_couleur INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL UNIQUE,           -- nom en français
  nom_en VARCHAR(50) DEFAULT NULL,           -- nom en anglais (affiché quand la langue est EN)
  code_hex CHAR(7) NOT NULL UNIQUE,
  CHECK (code_hex REGEXP '^#[0-9A-Fa-f]{6}$')
);

-- Les 5 couleurs de départ (l'administrateur peut en ajouter d'autres depuis admin.php)
INSERT INTO couleur (nom, nom_en, code_hex) VALUES
  ('Vert sauge', 'Sage green',  '#9CAF88'),
  ('Pêche',      'Peach',       '#F5E0D2'),
  ('Lilas',      'Lilac',       '#E7E1F2'),
  ('Bleu ciel',  'Sky blue',    '#DFEAF0'),
  ('Jaune doux', 'Soft yellow', '#F5EDCF');

-- ------------------------------------------------------------
CREATE TABLE cours (
  id_cours INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_eleve INT NOT NULL,
  id_couleur INT NOT NULL,
  UNIQUE (id_eleve, nom),
  FOREIGN KEY (id_eleve) REFERENCES eleve(id_eleve) ON DELETE CASCADE,
  FOREIGN KEY (id_couleur) REFERENCES couleur(id_couleur)
);

-- ------------------------------------------------------------
CREATE TABLE fichier (
  id_fichier INT AUTO_INCREMENT PRIMARY KEY,
  nom_original VARCHAR(255) NOT NULL,
  chemin_stockage VARCHAR(500) NOT NULL,
  type_mime VARCHAR(100),
  taille_octets BIGINT UNSIGNED,
  date_ajout TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_cours INT NOT NULL,
  FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Une « session » = un dossier dans un cours (ex. « Cours 1 », « Révisions »).
-- Chaque résumé appartient à une session ; supprimer le cours supprime ses sessions.
CREATE TABLE session_cours (
  id_session INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_cours INT NOT NULL,
  UNIQUE (id_cours, nom),
  FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE
);

-- ------------------------------------------------------------
CREATE TABLE resume (
  id_resume INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  numero_chapitre SMALLINT UNSIGNED,
  contenu TEXT,
  date_ajout TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_cours INT NOT NULL,
  id_fichier INT NULL UNIQUE,
  id_session INT NOT NULL,                   -- la session (dossier) qui contient ce résumé
  CHECK (numero_chapitre IS NULL OR numero_chapitre > 0),
  FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE,
  FOREIGN KEY (id_fichier) REFERENCES fichier(id_fichier) ON DELETE SET NULL,
  FOREIGN KEY (id_session) REFERENCES session_cours(id_session) ON DELETE CASCADE
);

-- ------------------------------------------------------------
CREATE TABLE acces_partage (
  id_acces INT AUTO_INCREMENT PRIMARY KEY,
  email_invite VARCHAR(255) NOT NULL,
  role_acces ENUM('lecture_seule') NOT NULL DEFAULT 'lecture_seule',
  statut ENUM('en_attente', 'actif') NOT NULL DEFAULT 'en_attente',
  token VARCHAR(100) NOT NULL UNIQUE,
  date_invitation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_acceptation TIMESTAMP NULL DEFAULT NULL,
  id_proprietaire INT NOT NULL,
  id_eleve_invite INT NULL,
  UNIQUE (id_proprietaire, email_invite),
  FOREIGN KEY (id_proprietaire) REFERENCES eleve(id_eleve) ON DELETE CASCADE,
  FOREIGN KEY (id_eleve_invite) REFERENCES eleve(id_eleve) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Demandes « Mot de passe oublié » (voir aussi migration-reinitialisation-mdp.sql)
CREATE TABLE reinitialisation_mdp (
  id_reinit INT AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL UNIQUE,          -- empreinte SHA-256 du jeton (jamais le jeton lui-même)
  expiration DATETIME NOT NULL,                 -- le lien ne marche plus après cette date
  date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_eleve INT NOT NULL,
  CONSTRAINT fk_reinit_eleve FOREIGN KEY (id_eleve) REFERENCES eleve(id_eleve) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- MISE À JOUR d'une ANCIENNE base (créée avant ces ajouts)
-- ============================================================
-- Une installation neuve (ce fichier importé en entier) n'en a PAS besoin : les colonnes
-- ci-dessous existent déjà plus haut. Pour une ancienne base, décommente et exécute UNE FOIS :
--
-- ALTER TABLE eleve
--   ADD COLUMN role ENUM('utilisateur','admin') NOT NULL DEFAULT 'utilisateur' AFTER mot_de_passe_hash;
-- UPDATE eleve SET role = 'admin' WHERE identifiant = 'victoria.ancay';   -- premier administrateur
--
-- ALTER TABLE couleur
--   ADD COLUMN nom_en VARCHAR(50) DEFAULT NULL AFTER nom;
-- UPDATE couleur SET nom_en = 'Sage green'  WHERE code_hex = '#9CAF88';
-- UPDATE couleur SET nom_en = 'Peach'       WHERE code_hex = '#F5E0D2';
-- UPDATE couleur SET nom_en = 'Lilac'       WHERE code_hex = '#E7E1F2';
-- UPDATE couleur SET nom_en = 'Sky blue'    WHERE code_hex = '#DFEAF0';
-- UPDATE couleur SET nom_en = 'Soft yellow' WHERE code_hex = '#F5EDCF';
--
-- (Pour session_cours et resume.id_session : une ancienne base qui a déjà ces éléments
--  n'a rien à faire. Les e-mails obligatoires et « mot de passe oublié » ont leurs
--  propres fichiers migration-*.sql.)
