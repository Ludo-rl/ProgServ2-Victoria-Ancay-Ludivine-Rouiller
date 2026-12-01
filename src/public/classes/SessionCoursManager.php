<?php
// Accès à la base de données pour les sessions d'un cours.
class SessionCoursManager {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Les sessions d'un cours, dans l'ordre de création (une liste d'objets SessionCours).
    // Le cours doit appartenir à l'élève, sinon on obtient une liste vide.
    public function findByCours(int $idCours, int $idEleve): array {
        $sql = "SELECT s.id_session, s.nom, s.id_cours
                FROM session_cours s
                JOIN cours c ON c.id_cours = s.id_cours
                WHERE s.id_cours = :id_cours AND c.id_eleve = :id_eleve
                ORDER BY s.id_session";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_cours', $idCours);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();

        $liste = [];
        while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $liste[] = new SessionCours($ligne["nom"], (int) $ligne["id_cours"], (int) $ligne["id_session"]);
        }
        return $liste;
    }

    // Crée la session et renvoie son id
    public function creer(SessionCours $session): int {
        $stmt = $this->pdo->prepare("INSERT INTO session_cours (nom, id_cours) VALUES (:nom, :id_cours)");
        $stmt->bindValue(':nom', $session->getNom());
        $stmt->bindValue(':id_cours', $session->getIdCours());
        $stmt->execute();
        return (int) $this->pdo->lastInsertId();
    }

    // Change le nom d'une session (seulement si elle appartient à un cours de l'élève)
    public function renommer(int $idSession, int $idEleve, string $nouveauNom): void {
        $sql = "UPDATE session_cours SET nom = :nom
                WHERE id_session = :id_session
                  AND id_cours IN (SELECT id_cours FROM cours WHERE id_eleve = :id_eleve)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nom', $nouveauNom);
        $stmt->bindValue(':id_session', $idSession);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();
    }

    // Supprime la session ET tous les résumés (et fichiers) qu'elle contient.
    // Renvoie la liste des fichiers stockés sur le serveur, à effacer ensuite du disque
    // (une liste vide si la session n'existe pas ou n'est pas à cet élève).
    public function supprimer(int $idSession, int $idEleve): array {
        // 1. Les fichiers de la session, en vérifiant au passage qu'elle appartient bien à l'élève
        $sql = "SELECT f.id_fichier, f.chemin_stockage
                FROM resume r
                JOIN cours c ON c.id_cours = r.id_cours
                JOIN fichier f ON f.id_fichier = r.id_fichier
                WHERE r.id_session = :id_session AND c.id_eleve = :id_eleve";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_session', $idSession);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();
        $fichiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->pdo->beginTransaction();
        try {
            // 2. La session (la condition sur l'élève empêche d'effacer celle d'un autre)
            $stmt = $this->pdo->prepare(
                "DELETE FROM resume WHERE id_session = :id_session
                   AND id_cours IN (SELECT id_cours FROM cours WHERE id_eleve = :id_eleve)"
            );
            $stmt->bindValue(':id_session', $idSession);
            $stmt->bindValue(':id_eleve', $idEleve);
            $stmt->execute();

            foreach ($fichiers as $fichier) {
                $stmt = $this->pdo->prepare("DELETE FROM fichier WHERE id_fichier = :id_fichier");
                $stmt->bindValue(':id_fichier', $fichier["id_fichier"]);
                $stmt->execute();
            }

            $stmt = $this->pdo->prepare(
                "DELETE FROM session_cours WHERE id_session = :id_session
                   AND id_cours IN (SELECT id_cours FROM cours WHERE id_eleve = :id_eleve)"
            );
            $stmt->bindValue(':id_session', $idSession);
            $stmt->bindValue(':id_eleve', $idEleve);
            $stmt->execute();

            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return array_column($fichiers, "chemin_stockage");
    }
}
