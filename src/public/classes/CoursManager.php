<?php

class CoursManager {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function findByColor(): array {
        $stmt = $this->pdo->prepare("SELECT id_couleur, nom, code_hex FROM couleur ORDER BY id_couleur");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }



    // Les cours d'un élève (une liste d'objets Cours)
    public function findByEleve(int $idEleve): array {
        $sql = "SELECT c.id_cours, c.nom, c.id_eleve, c.id_couleur,
                       co.nom AS couleur, co.code_hex,
                       (SELECT COUNT(*) FROM resume r WHERE r.id_cours = c.id_cours) AS nb_resumes
                FROM cours c
                JOIN couleur co ON co.id_couleur = c.id_couleur
                WHERE c.id_eleve = :id_eleve
                ORDER BY c.nom";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();

        $listeCours = [];
        while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // On crée un objet Cours avec les données de la ligne
            $cours = new Cours(
                $ligne["nom"],
                (int) $ligne["id_eleve"],
                (int) $ligne["id_couleur"],
                (int) $ligne["id_cours"]
            );
            $listeCours[] = $cours;
        }
        return $listeCours;
    }


    // Un seul cours, seulement s'il appartient à cet élève (sinon null)
    public function findById(int $idCours, int $idEleve): ?Cours {
        $sql = "SELECT id_cours, nom, id_eleve, id_couleur
                FROM cours
                WHERE id_cours = :id_cours AND id_eleve = :id_eleve";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_cours', $idCours);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();

        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return null;   // le cours n'existe pas, ou n'appartient pas à cet élève
        }
        return new Cours(
            $ligne["nom"],
            (int) $ligne["id_eleve"],
            (int) $ligne["id_couleur"],
            (int) $ligne["id_cours"]
        );
    }


    public function create(Cours $cours): void {
        $sql = "INSERT INTO cours (nom, id_eleve, id_couleur)
                VALUES (:nom, :id_eleve, :id_couleur)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nom', $cours->getNom());
        $stmt->bindValue(':id_eleve', $cours->getIdEleve());
        $stmt->bindValue(':id_couleur', $cours->getIdCouleur());
        $stmt->execute();
    }

    // Modifie le nom et la couleur (seulement si le cours appartient à l'élève)
    public function modifier(Cours $cours): void {
        $sql = "UPDATE cours SET nom = :nom, id_couleur = :id_couleur
                WHERE id_cours = :id_cours AND id_eleve = :id_eleve";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nom', $cours->getNom());
        $stmt->bindValue(':id_couleur', $cours->getIdCouleur());
        $stmt->bindValue(':id_cours', $cours->getId());
        $stmt->bindValue(':id_eleve', $cours->getIdEleve());
        $stmt->execute();
    }

    // Supprime le cours. La base efface toute seule ses sessions, résumés et fichiers (ON DELETE CASCADE),
    // mais PAS les fichiers stockés sur le serveur : on renvoie leurs noms pour les effacer du disque.
    // Liste vide si le cours n'existe pas ou n'est pas à cet élève.
    public function supprimer(int $idCours, int $idEleve): array {
        $sql = "SELECT f.chemin_stockage
                FROM fichier f
                JOIN cours c ON c.id_cours = f.id_cours
                WHERE f.id_cours = :id_cours AND c.id_eleve = :id_eleve";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_cours', $idCours);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();
        $fichiers = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $stmt = $this->pdo->prepare("DELETE FROM cours WHERE id_cours = :id_cours AND id_eleve = :id_eleve");
        $stmt->bindValue(':id_cours', $idCours);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();

        return $fichiers;
    }

    // Nombre de cours d'un élève (l'admin ne voit que ce nombre)
    public function compterParEleve(int $idEleve): int {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cours WHERE id_eleve = :id_eleve");
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
}
