<?php
// Toutes les requêtes SQL qui concernent les élèves.
class ElevesManager {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Dit si un identifiant est déjà pris (true ou false)
    public function identifiantExiste(string $identifiant): bool {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM eleve WHERE identifiant = :identifiant");
        $stmt->bindValue(':identifiant', $identifiant);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Ajoute un élève et retourne son id
    public function creer(Eleves $eleve): int {
        $sql = "INSERT INTO eleve (identifiant, prenom, email, mot_de_passe_hash)
                VALUES (:identifiant, :prenom, :email, :hash)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':identifiant', $eleve->getIdentifiant());
        $stmt->bindValue(':prenom', $eleve->getNomAffiche());   // colonne NOT NULL : on déduit le prénom de l'identifiant
        $stmt->bindValue(':email', $eleve->getEmail());   // null devient NULL en base
        $stmt->bindValue(':hash', $eleve->getMotDePasseHash());
        $stmt->execute();
        return (int) $this->pdo->lastInsertId();
    }

    // Retrouve un élève par son id, sinon null
    public function trouverParId(int $id): ?Eleves {
        $stmt = $this->pdo->prepare("SELECT id_eleve, identifiant, email, mot_de_passe_hash, role, date_creation FROM eleve WHERE id_eleve = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return null;
        }
        return new Eleves(
            $ligne["identifiant"],
            $ligne["email"],
            $ligne["mot_de_passe_hash"],
            (int) $ligne["id_eleve"],
            $ligne["role"],
            $ligne["date_creation"]
        );
    }

    // Retrouve un élève par son identifiant (pour la connexion), sinon null
    public function trouverParIdentifiant(string $identifiant): ?Eleves {
        $stmt = $this->pdo->prepare("SELECT id_eleve, identifiant, email, mot_de_passe_hash, role, date_creation FROM eleve WHERE identifiant = :identifiant");
        $stmt->bindValue(':identifiant', $identifiant);
        $stmt->execute();

        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return null;
        }
        return new Eleves(
            $ligne["identifiant"],
            $ligne["email"],
            $ligne["mot_de_passe_hash"],
            (int) $ligne["id_eleve"],
            $ligne["role"],
            $ligne["date_creation"]
        );
    }

    // Retrouve un élève par son e-mail (pour « mot de passe oublié »), sinon null
    public function trouverParEmail(string $email): ?Eleves {
        $stmt = $this->pdo->prepare("SELECT id_eleve, identifiant, email, mot_de_passe_hash, role, date_creation FROM eleve WHERE email = :email");
        $stmt->bindValue(':email', $email);
        $stmt->execute();

        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return null;
        }
        return new Eleves(
            $ligne["identifiant"],
            $ligne["email"],
            $ligne["mot_de_passe_hash"],
            (int) $ligne["id_eleve"],
            $ligne["role"],
            $ligne["date_creation"]
        );
    }

    // Enregistre un nouveau mot de passe (on reçoit déjà le HASH, jamais le mot de passe en clair)
    public function changerMotDePasse(int $id, string $hash): void {
        $stmt = $this->pdo->prepare("UPDATE eleve SET mot_de_passe_hash = :hash WHERE id_eleve = :id");
        $stmt->bindValue(':hash', $hash);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Modifie l'e-mail d'un élève (null = pas d'e-mail)
    public function modifierEmail(int $id, ?string $email): void {
        $stmt = $this->pdo->prepare("UPDATE eleve SET email = :email WHERE id_eleve = :id");
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':id', $id);
        $stmt->execute();
    }

    // Tous les élèves (pour la page admin), une liste d'objets Eleves
    public function trouverTous(): array {
        $stmt = $this->pdo->prepare("SELECT id_eleve, identifiant, email, mot_de_passe_hash, role, date_creation FROM eleve ORDER BY identifiant");
        $stmt->execute();

        $listeEleves = [];
        while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $listeEleves[] = new Eleves(
                $ligne["identifiant"],
                $ligne["email"],
                $ligne["mot_de_passe_hash"],
                (int) $ligne["id_eleve"],
                $ligne["role"],
                $ligne["date_creation"]
            );
        }
        return $listeEleves;
    }

    // Nombre d'administrateurs (pour ne jamais supprimer le dernier)
    public function compterAdmins(): int {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM eleve WHERE role = :role");
        $stmt->bindValue(':role', Eleves::ROLE_ADMIN);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function changerRole(int $id, string $role): void {
        $stmt = $this->pdo->prepare("UPDATE eleve SET role = :role WHERE id_eleve = :id");
        $stmt->bindValue(':role', $role);
        $stmt->bindValue(':id', $id);
        $stmt->execute();
    }

    // Supprime l'élève. La base efface ses cours, résumés et fichiers (ON DELETE CASCADE),
    // mais PAS les fichiers stockés sur le serveur : on renvoie leurs noms pour les effacer du disque.
    public function supprimer(int $id): array {
        $sql = "SELECT f.chemin_stockage
                FROM fichier f
                JOIN cours c ON c.id_cours = f.id_cours
                WHERE c.id_eleve = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        $fichiers = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $stmt = $this->pdo->prepare("DELETE FROM eleve WHERE id_eleve = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        return $fichiers;
    }
}
