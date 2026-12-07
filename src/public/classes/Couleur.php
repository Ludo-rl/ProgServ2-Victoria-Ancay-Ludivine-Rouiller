<?php
// Une couleur de la palette.
class Couleur {
    public const NOM_LONGUEUR_MAX = 50;   // même taille que la colonne nom (VARCHAR(50))

    private ?int $id;
    private string $nom;
    private string $codeHex;
    private ?string $nomEn;   // nom anglais (facultatif) : s'il manque, on affiche le nom français

    public function __construct(string $nom, string $codeHex, ?int $id = null, ?string $nomEn = null) {
        $this->nom = $nom;
        $this->codeHex = $codeHex;
        $this->id = $id;
        $this->nomEn = $nomEn;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getNom(): string {
        return $this->nom;
    }

    public function getNomEn(): ?string {
        return $this->nomEn;
    }

    // Le nom à afficher dans la langue de l'élève ("fr" ou "en").
    // Pas de nom anglais renseigné ? On retombe sur le nom français : jamais de texte vide.
    public function getNomAffiche(string $langue): string {
        if ($langue === "en" && $this->nomEn !== null && $this->nomEn !== "") {
            return $this->nomEn;
        }
        return $this->nom;
    }

    public function getCodeHex(): string {
        return $this->codeHex;
    }
}
