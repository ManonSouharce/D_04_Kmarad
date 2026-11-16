<?php
require_once __DIR__ . '/include.php';

/**
 * Crée un salon rouge en BDD, y inscrit automatiquement le créateur,
 * et retourne l'ID du salon nouvellement créé (ou null en cas d'erreur).
 */
function creerNouveauSalonRouge(string $question, int $idCreateur): ?int
{
    global $pdo;

    try {
        // 1. Récupération de l'ID de l'établissement de l'utilisateur
        $sqlEtab = "SELECT etablissement FROM UTILISATEUR WHERE id_utilisateur = :id_createur";
        $stmtEtab = $pdo->prepare($sqlEtab);
        $stmtEtab->execute(['id_createur' => $idCreateur]);
        $idEtabEtud = $stmtEtab->fetchColumn();

        if (!$idEtabEtud) {
            die("Erreur : aucun établissement trouvé pour l'utilisateur ID " . $idCreateur);
        }

        // Début de la transaction
        $pdo->beginTransaction();

        //Insertion du salon avec la couleur 'rouge' (noms des paramètres corrigés)
        $sqlSalon = "INSERT INTO SALON (nom_salon, couleur_salon, id_etablissement) 
                     VALUES (:question, 'rouge', :id_etab)";
        $stmtSalon = $pdo->prepare($sqlSalon);
        $stmtSalon->execute([
            'question' => $question,
            'id_etab'  => $idEtabEtud
        ]);

        // Récupération de l'ID auto-incrémenté du nouveau salon
        $idNouveauSalon = (int) $pdo->lastInsertId();

        // 3. Inscription automatique du créateur dans le salon
        $sqlInscription = "INSERT INTO UTILISER (id_utilisateur, id_salon) 
                           VALUES (:id_utilisateur, :id_salon)";
        $stmtInscription = $pdo->prepare($sqlInscription);
        $stmtInscription->execute([
            'id_utilisateur' => $idCreateur,
            'id_salon'       => $idNouveauSalon
        ]);

        // Validation des deux insertions
        $pdo->commit();

        return $idNouveauSalon;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Erreur SQL : " . $e->getMessage());
    }
}

// --- EXÉCUTION DU CONTRÔLEUR LORS DE L'ENVOI DU FORMULAIRE ---

// Valeur de test (= 1) tant que la session de connexion n'est pas active
// (Vérifie dans phpMyAdmin qu'un utilisateur avec id_utilisateur = 1 existe bien)
$idUtilisateur = $_SESSION['user_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['contenuMessage'] ?? '');

    if (!empty($question)) {
        // Appel réel de la fonction
        $nouvelIdSalon = creerNouveauSalonRouge($question, (int) $idUtilisateur);

        if ($nouvelIdSalon) {
            header('Location: salonRouge.php?id=' . $nouvelIdSalon);
            exit();
        }
    }
}

header('Location: accueil.php');
// il faudra remplacer accuiel.php par la page salon rouge.php 
exit();