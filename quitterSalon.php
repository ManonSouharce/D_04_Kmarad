<?php
/**
 * Récupère les informations d'un salon à partir de son ID.
 */
function getSalonParId(int $idSalon): ?array 
{
    global $pdo; // $pdo dans include.php dans le contrôleur :contrlQuitterSalon.php

    $requeteSalon = $pdo->prepare('SELECT * FROM SALON WHERE id_salon = :id');
    $requeteSalon->execute(['id' => $idSalon]);
    $salon = $requeteSalon  ->fetch();

    return $salon ?: null;
}

/**
 * Vérifie si l'étudiant est actuellement inscrit dans ce salon.
 */
function estEtudiantInscritDansSalon(int $idUtilisateur, int $idSalon): bool 
{
    global $pdo;

    $sql = 'SELECT COUNT(*) FROM UTILISER WHERE id_utilisateur = :idUtilisateur AND id_salon = :idSalon';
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

    $sql = 'DELETE FROM UTILISER WHERE id_utilisateur = :idUtilisateur AND id_salon = :idSalon';
    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        'id_user'  => $idUtilisateur,
        'id_salon' => $idSalon
    ]);

    // Il faudra faire un trigger sur les salon qui n'ont plus d'utilisateurs !!!!!
    // si non, le coder. 
}