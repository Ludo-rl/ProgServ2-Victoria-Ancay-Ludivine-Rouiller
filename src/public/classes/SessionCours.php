<?php
// Une session = un « dossier » à l'intérieur d'un cours (Session 1, Session 2...).
// Correspond à la table `session_cours`.
class SessionCours {
    // VARCHAR(100) en base
    public const NOM_LONGUEUR_MAX = 100;

    private string $nom;
    private int $idCours;
    private int $id;

    public function __construct(string $nom, int $idCours, int $id = 0) {
        $this->nom = $nom;
        $this->idCours = $idCours;
        $this->id = $id;
    }

    public function getNom(): string {
        return $this->nom;
    }

    public function getIdCours(): int {
        return $this->idCours;
    }

    public function getId(): int {
        return $this->id;
    }
}
