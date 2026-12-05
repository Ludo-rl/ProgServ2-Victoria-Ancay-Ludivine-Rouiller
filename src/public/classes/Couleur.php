<?php
// Une couleur de la palette.
class Couleur {
    public const NOM_LONGUEUR_MAX = 50;   // même taille que la colonne nom (VARCHAR(50))

    private ?int $id;
    private string $nom;
    private string $codeHex;

    public function __construct(string $nom, string $codeHex, ?int $id = null) {
        $this->nom = $nom;
        $this->codeHex = $codeHex;
        $this->id = $id;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getNom(): string {
        return $this->nom;
    }

    public function getCodeHex(): string {
        return $this->codeHex;
    }
}
