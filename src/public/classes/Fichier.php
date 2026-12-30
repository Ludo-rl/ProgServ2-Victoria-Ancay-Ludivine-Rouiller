<?php
// Un fichier envoyé par l'élève (PDF, Word, image). Correspond à la table `fichier`.
class Fichier {
    // Formats acceptés : extension => types MIME autorisés
    public const FORMATS_ACCEPTES = [
        "pdf"  => ["application/pdf"],
        "docx" => [
            "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
            "application/zip",   // certains .docx sont détectés comme des zip
        ],
        "jpg"  => ["image/jpeg"],
        "jpeg" => ["image/jpeg"],
        "png"  => ["image/png"],
    ];

    // Taille maximale : 50 Mo
    public const TAILLE_MAX_OCTETS = 50 * 1024 * 1024;

    // Dossier où sont rangés les fichiers : src/uploads (hors du dossier public)
    public const DOSSIER = __DIR__ . '/../../uploads';

    // Chemin complet d'un fichier rangé sur le serveur.
    // basename() : on ne garde que le nom du fichier, jamais un chemin.
    public static function cheminComplet(string $nomStockage): string {
        return self::DOSSIER . '/' . basename($nomStockage);
    }

    // Efface un fichier du disque (rien ne se passe s'il n'existe pas)
    public static function supprimerDuDisque(string $nomStockage): void {
        $chemin = self::cheminComplet($nomStockage);
        if ($nomStockage !== "" && is_file($chemin)) {
            unlink($chemin);
        }
    }

    // Taille maximale réellement acceptée : la plus petite des limites entre notre règle (50 Mo)
    // et celles de PHP (upload_max_filesize et post_max_size, souvent 2 Mo en local).
    public static function tailleMaxEffective(): int {
        return min(
            self::TAILLE_MAX_OCTETS,
            self::ini_en_octets(ini_get("upload_max_filesize")),
            self::ini_en_octets(ini_get("post_max_size"))
        );
    }

    // La taille maximale en Mo, prête à afficher ("2", "10", "7.5")
    public static function tailleMaxEnMo(): string {
        return (string) round(self::tailleMaxEffective() / 1024 / 1024, 1);
    }

    // Convertit une valeur du php.ini ("2M", "512K", "1G", "0") en octets ; 0 = pas de limite
    private static function ini_en_octets(string|false $valeur): int {
        $valeur = trim((string) $valeur);
        $nombre = (int) $valeur;
        $unite = strtoupper(substr($valeur, -1));
        if ($unite === "G") {
            $nombre *= 1024 * 1024 * 1024;
        } elseif ($unite === "M") {
            $nombre *= 1024 * 1024;
        } elseif ($unite === "K") {
            $nombre *= 1024;
        }
        return $nombre <= 0 ? PHP_INT_MAX : $nombre;
    }

    // VARCHAR(255) en base
    public const NOM_ORIGINAL_LONGUEUR_MAX = 255;

    private string $nomOriginal;
    private string $cheminStockage;   // nom du fichier sur le serveur (jamais celui de l'élève)
    private string $typeMime;
    private int $tailleOctets;
    private int $idCours;
    private int $id;

    public function __construct(string $nomOriginal, string $cheminStockage, string $typeMime, int $tailleOctets, int $idCours, int $id = 0) {
        $this->nomOriginal = $nomOriginal;
        $this->cheminStockage = $cheminStockage;
        $this->typeMime = $typeMime;
        $this->tailleOctets = $tailleOctets;
        $this->idCours = $idCours;
        $this->id = $id;
    }

    public function getNomOriginal(): string {
        return $this->nomOriginal;
    }

    public function getCheminStockage(): string {
        return $this->cheminStockage;
    }

    public function getTypeMime(): string {
        return $this->typeMime;
    }

    public function getTailleOctets(): int {
        return $this->tailleOctets;
    }

    public function getIdCours(): int {
        return $this->idCours;
    }

    public function getId(): int {
        return $this->id;
    }
}
