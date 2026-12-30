<?php
// Classe de base de tous les « Managers » (ElevesManager, CoursManager, ...).
//
// Elle est ABSTRAITE : on ne peut pas faire « new Manager(...) », elle sert seulement de
// modèle. Elle contient ce que les 6 Managers avaient en commun : la connexion PDO et le
// constructeur. Chaque Manager l'étend (« extends Manager ») et n'écrit que ses propres requêtes SQL.
abstract class Manager {
    // protected : visible dans Manager et dans les classes qui l'étendent, pas à l'extérieur
    protected PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
}
