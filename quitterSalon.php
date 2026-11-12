<?php
/**
 * Récupère les informations d'un salon à partir de son ID.
 */
function getSalonParId(int $idSalon): ?array 
{
    global $pdo; // $pdo dans include.php dans le contrôleur :contrlQuitterSalon.php

    $requeteSalon = $pdo->prepare('SELECT * FROM salon WHERE id = :id');
    $requeteSalon->execute(['id' => $idSalon]);
    $salon = $requeteSalon  ->fetch();

    return $salon ?: null;
}

/**
 * Vérifie si l'étudiant est actuellement inscrit dans le salon.
 */
function estEtudiantInscritDansSalon(int $idUtilisateur, int $idSalon): bool 
{
    global $pdo;

    $sql = 'SELECT COUNT(*) FROM etudiant_salon WHERE id_etudiant = :id_user AND id_salon = :id_salon';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'id_user'  => $idUtilisateur,
        'id_salon' => $idSalon
    ]);

    return $stmt->fetchColumn() > 0;
}

/**
 * Supprime la liaison entre l'étudiant et le salon dans la BDD.
 */
function desinscrireEtudiantDuSalon(int $idUtilisateur, int $idSalon): bool 
{
    global $pdo;

    $sql = 'DELETE FROM etudiant_salon WHERE id_etudiant = :id_user AND id_salon = :id_salon';
    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        'id_user'  => $idUtilisateur,
        'id_salon' => $idSalon
    ]);
}