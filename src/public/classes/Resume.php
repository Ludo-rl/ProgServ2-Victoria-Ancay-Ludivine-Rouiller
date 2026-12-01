<?php
// Un résumé rangé dans une session d'un cours. Correspond à la table `resume`.
class Resume {
    // VARCHAR(200) en base
    public const TITRE_LONGUEUR_MAX = 200;

    private string $titre;
    private int $idCours;
    private int $idSession;
    private ?int $idFichier;
    private string $dateAjout;      // "2026-10-06 14:30:00"
    private string $extension;      // type du fichier lié ("PDF", "DOCX"...), "" si aucun
    private int $id;

    public function __construct(string $titre, int $idCours, int $idSession, ?int $idFichier = null, string $dateAjout = "", string $extension = "", int $id = 0) {
        $this->titre = $titre;
        $this->idCours = $idCours;
        $this->idSession = $idSession;
        $this->idFichier = $idFichier;
        $this->dateAjout = $dateAjout;
        $this->extension = $extension;
        $this->id = $id;
    }

    public function getTitre(): string {
        return $this->titre;
    }

    public function getIdCours(): int {
        return $this->idCours;
    }

    public function getIdSession(): int {
        return $this->idSession;
    }

    public function getIdFichier(): ?int {
        return $this->idFichier;
    }

    public function getDateAjout(): string {
        return $this->dateAjout;
    }

    public function getExtension(): string {
        return $this->extension;
    }

    public function getId(): int {
        return $this->id;
    }
}
