<?php
require_once __DIR__ . '/include.php';

// à tester plus tard !! je ne peux pas savoir si on peut le faire 

/**
 * Permet à un utilisateur de rejoindre un salon (rouge ou jaune)
 * après avoir vérifié son existence, sa couleur et l'absence de doublon.
 */
function rejoindreSalon(int $idSalon, int $idUtilisateur): bool
{
    global $pdo;

    try {
        // Vérifier si le salon existe en BDD et récupérer sa couleur
        $sqlSalon = "SELECT couleur_salon FROM SALON WHERE id_salon = :id_salon";
        $stmtSalon = $pdo->prepare($sqlSalon);
        $stmtSalon->execute(['id_salon' => $idSalon]);
        $couleurSalon = $stmtSalon->fetchColumn();

        // Si le salon n'existe pas, fetchColumn() renvoie false
        if ($couleurSalon === false) {
            return false;
        }

        // Vérifier que le salon n'est pas vert
        if (strtolower($couleurSalon) === 'vert') {
            return false; // Impossible de rejoindre un salon vert ! tu y est déjà !! 
        }

        // Vérifier si l'utilisateur n'est pas déjà inscrit dans ce salon
        $sqlVerif = "SELECT COUNT(*) FROM UTILISER 
                     WHERE id_utilisateur = :id_utilisateur AND id_salon = :id_salon";
        $stmtVerif = $pdo->prepare($sqlVerif);
        $stmtVerif->execute([
            'id_utilisateur' => $idUtilisateur,
            'id_salon'       => $idSalon
        ]);

        // Si le compteur est > 0, l'utilisateur est déjà inscrit
        if ((int) $stmtVerif->fetchColumn() > 0) {
            return true; // On considère que c'est bon pour le rediriger directement vers le salon
        }

        // si tout est bon, il peut s'inscrire dans le salon
        $sqlInsert = "INSERT INTO UTILISER (id_utilisateur, id_salon) 
                      VALUES (:id_utilisateur, :id_salon)";
        $stmtInsert = $pdo->prepare($sqlInsert);
        $stmtInsert->execute([
            'id_utilisateur' => $idUtilisateur,
            'id_salon'       => $idSalon
        ]);

        return true;

    } catch (Exception $e) {
        return false;
    }
}

// --- EXÉCUTION DU CONTRÔLEUR LORS DU CLIC DEPUIS L'ACCUEIL ---

// Valeur de test (= 1) tant que la session de connexion n'est pas active
$idUtilisateur = $_SESSION['user_id'] ?? 1;

// Récupération de l'ID du salon passé dans l'URL (ex: contrlRejoindreSalon.php?id=5) ou en POST
$idSalon = (int) ($_GET['id'] ?? $_POST['id_salon'] ?? 0);

if ($idUtilisateur && $idSalon > 0) {
    $succes = rejoindreSalon($idSalon, (int) $idUtilisateur);

    if ($succes) {
        // Redirection vers le salon rejoint (adapte le nom de la page cible si besoin)
        header('Location: salonRouge.php?id=' . $idSalon);
        exit();
    }
}

// En cas d'erreur (salon inexistant, salon vert, ou ID manquant), retour à l'accueil
header('Location: accueil.php');
exit();