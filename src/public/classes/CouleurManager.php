<?php
// Toutes les requêtes SQL qui concernent les couleurs.
class CouleurManager {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Toutes les couleurs de la palette (une liste d'objets Couleur)
    public function trouverToutes(): array {
        $stmt = $this->pdo->prepare("SELECT id_couleur, nom, nom_en, code_hex FROM couleur ORDER BY id_couleur");
        $stmt->execute();

        $listeCouleurs = [];
        while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // On crée un objet Couleur avec les données de la ligne
            $couleur = new Couleur(
                $ligne["nom"],
                $ligne["code_hex"],
                (int) $ligne["id_couleur"],
                $ligne["nom_en"]
            );
            $listeCouleurs[] = $couleur;
        }
        return $listeCouleurs;
    }

    public function creer(Couleur $couleur): void {
        $stmt = $this->pdo->prepare("INSERT INTO couleur (nom, nom_en, code_hex) VALUES (:nom, :nom_en, :code_hex)");
        $stmt->bindValue(':nom', $couleur->getNom());
        $stmt->bindValue(':nom_en', $couleur->getNomEn());   // null devient NULL en base
        $stmt->bindValue(':code_hex', $couleur->getCodeHex());
        $stmt->execute();
    }

    // Pour chaque couleur : combien de cours l'utilisent (tableau id_couleur => nombre).
    // Seulement des nombres : l'admin ne voit jamais quel élève utilise quoi.
    public function compterCoursParCouleur(): array {
        $stmt = $this->pdo->prepare(
            "SELECT co.id_couleur, COUNT(c.id_cours) AS nb
             FROM couleur co
             LEFT JOIN cours c ON c.id_couleur = co.id_couleur
             GROUP BY co.id_couleur"
        );
        $stmt->execute();

        $nombres = [];
        while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $nombres[(int) $ligne["id_couleur"]] = (int) $ligne["nb"];
        }
        return $nombres;
    }

    // Nombre de cours (de tous les élèves) qui utilisent cette couleur
    public function nombreCours(int $id): int {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cours WHERE id_couleur = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function supprimer(int $id): void {
        $stmt = $this->pdo->prepare("DELETE FROM couleur WHERE id_couleur = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
    }
}
