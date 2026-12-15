<?php
// Toutes les requêtes SQL des demandes « mot de passe oublié ».
//
// Le jeton envoyé par e-mail est un secret aléatoire. Dans la base, on ne garde que son
// empreinte (SHA-256) : si la base fuite, les liens contenus dans les e-mails restent inutilisables.
class ReinitialisationManager {
    public const VALIDITE_SECONDES = 3600;   // un lien est valable 1 heure

    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Crée une demande pour cet élève et retourne le jeton (à mettre dans le lien de l'e-mail).
    // Les anciennes demandes de l'élève sont supprimées : seul le dernier lien fonctionne.
    public function creer(int $idEleve): string {
        $this->supprimerPourEleve($idEleve);
        $this->supprimerExpirees();

        $jeton = bin2hex(random_bytes(32));   // 64 caractères, impossible à deviner

        $stmt = $this->pdo->prepare(
            "INSERT INTO reinitialisation_mdp (token_hash, expiration, id_eleve)
             VALUES (:hash, :expiration, :id_eleve)"
        );
        $stmt->bindValue(':hash', hash('sha256', $jeton));
        $stmt->bindValue(':expiration', date('Y-m-d H:i:s', time() + self::VALIDITE_SECONDES));
        $stmt->bindValue(':id_eleve', $idEleve, PDO::PARAM_INT);
        $stmt->execute();

        return $jeton;
    }

    // Retourne l'id de l'élève si le jeton existe et n'est pas expiré, sinon null
    public function trouverEleveValide(string $jeton): ?int {
        $stmt = $this->pdo->prepare(
            "SELECT id_eleve FROM reinitialisation_mdp
             WHERE token_hash = :hash AND expiration > :maintenant"
        );
        $stmt->bindValue(':hash', hash('sha256', $jeton));
        $stmt->bindValue(':maintenant', date('Y-m-d H:i:s'));
        $stmt->execute();

        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    // Supprime les demandes d'un élève (après un changement réussi : le lien ne sert qu'une fois)
    public function supprimerPourEleve(int $idEleve): void {
        $stmt = $this->pdo->prepare("DELETE FROM reinitialisation_mdp WHERE id_eleve = :id");
        $stmt->bindValue(':id', $idEleve, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Ménage : supprime les demandes dont le lien a expiré
    public function supprimerExpirees(): void {
        $stmt = $this->pdo->prepare("DELETE FROM reinitialisation_mdp WHERE expiration <= :maintenant");
        $stmt->bindValue(':maintenant', date('Y-m-d H:i:s'));
        $stmt->execute();
    }
}
