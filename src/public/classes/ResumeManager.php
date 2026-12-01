<?php
// Accès à la base de données pour les résumés et leurs fichiers.
class ResumeManager {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Les résumés d'une session, du plus récent au plus ancien (une liste d'objets Resume).
    // La session doit appartenir à un cours de l'élève, sinon on obtient une liste vide.
    public function findBySession(int $idSession, int $idEleve): array {
        $sql = "SELECT r.id_resume, r.titre, r.id_cours, r.id_session, r.id_fichier, r.date_ajout,
                       f.nom_original
                FROM resume r
                JOIN cours c ON c.id_cours = r.id_cours
                LEFT JOIN fichier f ON f.id_fichier = r.id_fichier
                WHERE r.id_session = :id_session AND c.id_eleve = :id_eleve
                ORDER BY r.date_ajout DESC, r.id_resume DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_session', $idSession);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();

        $liste = [];
        while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $extension = $ligne["nom_original"] === null ? "" : strtoupper(pathinfo($ligne["nom_original"], PATHINFO_EXTENSION));
            $liste[] = new Resume(
                $ligne["titre"],
                (int) $ligne["id_cours"],
                (int) $ligne["id_session"],
                $ligne["id_fichier"] === null ? null : (int) $ligne["id_fichier"],
                $ligne["date_ajout"],
                $extension,
                (int) $ligne["id_resume"]
            );
        }
        return $liste;
    }

    // Enregistre le fichier ET le résumé ensemble : si l'un échoue, rien n'est enregistré.
    public function creer(Fichier $fichier, Resume $resume): void {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO fichier (nom_original, chemin_stockage, type_mime, taille_octets, id_cours)
                 VALUES (:nom, :chemin, :mime, :taille, :id_cours)"
            );
            $stmt->bindValue(':nom', $fichier->getNomOriginal());
            $stmt->bindValue(':chemin', $fichier->getCheminStockage());
            $stmt->bindValue(':mime', $fichier->getTypeMime());
            $stmt->bindValue(':taille', $fichier->getTailleOctets());
            $stmt->bindValue(':id_cours', $fichier->getIdCours());
            $stmt->execute();
            $idFichier = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                "INSERT INTO resume (titre, id_cours, id_session, id_fichier)
                 VALUES (:titre, :id_cours, :id_session, :id_fichier)"
            );
            $stmt->bindValue(':titre', $resume->getTitre());
            $stmt->bindValue(':id_cours', $resume->getIdCours());
            $stmt->bindValue(':id_session', $resume->getIdSession());
            $stmt->bindValue(':id_fichier', $idFichier);
            $stmt->execute();

            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // Le fichier d'un résumé, seulement si le résumé appartient à cet élève (sinon null).
    public function trouverFichierDuResume(int $idResume, int $idEleve): ?Fichier {
        $sql = "SELECT f.id_fichier, f.nom_original, f.chemin_stockage, f.type_mime, f.taille_octets, f.id_cours
                FROM resume r
                JOIN fichier f ON f.id_fichier = r.id_fichier
                JOIN cours c ON c.id_cours = r.id_cours
                WHERE r.id_resume = :id_resume AND c.id_eleve = :id_eleve";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_resume', $idResume);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();

        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return null;
        }
        return new Fichier(
            $ligne["nom_original"],
            $ligne["chemin_stockage"],
            (string) $ligne["type_mime"],
            (int) $ligne["taille_octets"],
            (int) $ligne["id_cours"],
            (int) $ligne["id_fichier"]
        );
    }

    // Supprime le résumé et son fichier en base, seulement s'il appartient à cet élève.
    // Renvoie le nom du fichier stocké sur le serveur (à effacer ensuite du disque),
    // ou null si le résumé n'existe pas / n'est pas à cet élève.
    public function supprimer(int $idResume, int $idEleve): ?string {
        $fichier = $this->trouverFichierDuResume($idResume, $idEleve);

        // On vérifie l'appartenance même quand le résumé n'a pas de fichier
        $stmt = $this->pdo->prepare(
            "SELECT r.id_resume FROM resume r JOIN cours c ON c.id_cours = r.id_cours
             WHERE r.id_resume = :id_resume AND c.id_eleve = :id_eleve"
        );
        $stmt->bindValue(':id_resume', $idResume);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();
        if ($stmt->fetch() === false) {
            return null;
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("DELETE FROM resume WHERE id_resume = :id_resume");
            $stmt->bindValue(':id_resume', $idResume);
            $stmt->execute();

            if ($fichier !== null) {
                $stmt = $this->pdo->prepare("DELETE FROM fichier WHERE id_fichier = :id_fichier");
                $stmt->bindValue(':id_fichier', $fichier->getId());
                $stmt->execute();
            }
            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
        return $fichier === null ? "" : $fichier->getCheminStockage();
    }

    // Change le titre d'un résumé. Renvoie false si le résumé n'existe pas ou n'est pas à cet élève.
    public function renommer(int $idResume, int $idEleve, string $nouveauTitre): bool {
        $stmt = $this->pdo->prepare(
            "SELECT r.id_resume FROM resume r JOIN cours c ON c.id_cours = r.id_cours
             WHERE r.id_resume = :id_resume AND c.id_eleve = :id_eleve"
        );
        $stmt->bindValue(':id_resume', $idResume);
        $stmt->bindValue(':id_eleve', $idEleve);
        $stmt->execute();
        if ($stmt->fetch() === false) {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE resume SET titre = :titre WHERE id_resume = :id_resume");
        $stmt->bindValue(':titre', $nouveauTitre);
        $stmt->bindValue(':id_resume', $idResume);
        $stmt->execute();
        return true;
    }
}
