<?php
class Eleves {
    public const IDENTIFIANT_LONGUEUR_MAX = 50;
    public const EMAIL_LONGUEUR_MAX = 255;
    public const MOT_DE_PASSE_LONGUEUR_MIN = 8;
    public const ROLE_UTILISATEUR = "utilisateur";
    public const ROLE_ADMIN = "admin";

    private ?int $id;
    private string $identifiant;
    private ?string $email;
    private string $motDePasseHash;
    private string $role;
    private ?string $dateCreation;

    public function __construct(string $identifiant, ?string $email, string $motDePasseHash, ?int $id = null, string $role = self::ROLE_UTILISATEUR, ?string $dateCreation = null) {
        $this->identifiant = $identifiant;
        $this->email = $email;
        $this->motDePasseHash = $motDePasseHash;
        $this->id = $id;
        $this->role = $role;
        $this->dateCreation = $dateCreation;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getIdentifiant(): string {
        return $this->identifiant;
    }

    public function getEmail(): ?string {
        return $this->email;
    }

    public function getMotDePasseHash(): string {
        return $this->motDePasseHash;
    }

    public function getRole(): string {
        return $this->role;
    }

    public function getDateCreation(): ?string {
        return $this->dateCreation;
    }

    public function estAdmin(): bool {
        return $this->role === self::ROLE_ADMIN;
    }

    // "victoria.ancay" devient "Victoria" (pour « Bonjour Victoria »)
    public function getNomAffiche(): string {
        $premierePartie = explode(".", $this->identifiant)[0];
        return ucfirst($premierePartie);
    }
}
