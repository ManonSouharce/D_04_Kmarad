<?php
require_once 'include.php'; 
require_once __DIR__ . '/creerSalonRouge.php';
/**
 * Crée un salon rouge en BDD, y inscrit automatiquement le créateur,
 * et retourne l'ID du salon nouvellement créé (ou null en cas d'erreur).
 * 
 * PARTIE CONTROLEUR QUI AGIT SUR LA BASE DE DONNEES
 */
function creerNouveauSalonRouge(string $question, int $idCreateur): ?int
{
    global $pdo;

    try {
        // Récupération de l'ID de l'établissement de l'utilisateur
        $sqlEtab = "SELECT etablissement FROM UTILISATEUR WHERE id_utilisateur = :id_createur";
        $stmtEtab = $pdo->prepare($sqlEtab);
        $stmtEtab->execute(['id_createur' => $idCreateur]);
        $idEtabEtud = $stmtEtab->fetchColumn();

        if (!$idEtabEtud) {
            return null; // L'utilisateur n'existe pas ou n'a pas d'établissement
        }

        // Début de la transaction pour s'assurer que tout se fasse en meme temps ! c'est mieux
        $pdo->beginTransaction();

        // Insertion du salon avec la couleur 'rouge' forcée en dur
        $sqlSalon = "INSERT INTO SALON (nom_salon, couleur_salon, id_etablissement) 
                     VALUES (:question, 'rouge', :id_etab)";
        $stmtSalon = $pdo->prepare($sqlSalon);
        $stmtSalon->execute([
            'question' => $question,
            'id_etab'  => $idEtabEtud
        ]);

        // Récupération de l'ID auto-incrémenté du nouveau salon
        $idNouveauSalon = (int) $pdo->lastInsertId();

        //Inscription automatique du créateur dans le salon (sans guillemets autour des :marqueurs)
        $sqlInscription = "INSERT INTO UTILISER (id_utilisateur, id_salon) 
                           VALUES (:id_utilisateur, :id_salon)";
        $stmtInscription = $pdo->prepare($sqlInscription);
        $stmtInscription->execute([
            'id_utilisateur' => $idCreateur,
            'id_salon'       => $idNouveauSalon
        ]);

        // Validation définitive des deux insertions
        $pdo->commit();

        return $idNouveauSalon;

    } catch (Exception $e) {
        // On annule la transaction uniquement si elle a bien été démarrée
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Erreur SQL : " . $e->getMessage());
    }
}

header('Location: accueil.php');
exit();