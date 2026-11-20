<?php
require_once __DIR__ . '/include.php';
require_once __DIR__ . '/modeles/utilisateur.dao.php';

/**
 * Crée un salon rouge en BDD, y inscrit automatiquement le créateur,
 * publie l'annonce dans le salon vert de l'établissement,
 * et retourne l'ID du salon nouvellement créé (ou null en cas d'erreur).
 */
function creerNouveauSalonRouge(string $question, int $idCreateur): ?int
{
    global $pdo;

    try {
        //Récupération de l'ID de l'établissement de l'utilisateur
        $sqlEtab = "SELECT etablissement FROM UTILISATEUR WHERE id_utilisateur = :id_createur";
        $stmtEtab = $pdo->prepare($sqlEtab);
        $stmtEtab->execute(['id_createur' => $idCreateur]);
        $idEtabEtud = $stmtEtab->fetchColumn();

        if (!$idEtabEtud) {
            die("Erreur : aucun établissement trouvé pour l'utilisateur ID " . $idCreateur);
        }

        // Début de la transaction
        $pdo->beginTransaction();

        // Insertion du salon avec la couleur 'rouge'
        $sqlSalon = "INSERT INTO SALON (nom_salon, couleur_salon, id_etablissement) 
                     VALUES (:question, 'rouge', :id_etab)";
        $stmtSalon = $pdo->prepare($sqlSalon);
        $stmtSalon->execute([
            'question' => $question,
            'id_etab'  => $idEtabEtud
        ]);

        // Récupération de l'ID auto-incrémenté du nouveau salon
        $idNouveauSalon = (int) $pdo->lastInsertId();

        // rajouter la fonction "rejoindre salon" pour l'utilisateur qui a créé le salon rouge
        // au lieu de refaire en dur 

        // Inscription automatique du créateur dans le salon
        $sqlInscription = "INSERT INTO UTILISER (id_utilisateur, id_salon) 
                           VALUES (:id_utilisateur, :id_salon)";
        $stmtInscription = $pdo->prepare($sqlInscription);
        $stmtInscription->execute([
            'id_utilisateur' => $idCreateur,
            'id_salon'       => $idNouveauSalon
        ]);

        // Récupérer l'ID du salon vert de l'établissement de l'utilisateur
        $sqlSalonVert = "SELECT id_salon FROM SALON 
                         WHERE couleur_salon = 'vert' AND id_etablissement = :id_etab 
                         LIMIT 1";
        $stmtSalonVert = $pdo->prepare($sqlSalonVert);
        $stmtSalonVert->execute(['id_etab' => $idEtabEtud]);
        $idSalonVert = $stmtSalonVert->fetchColumn();

        // Si un salon vert existe, on y publie l'annonce du nouveau salon rouge
        if ($idSalonVert) {
            $questionSecurisee = htmlspecialchars($question, ENT_QUOTES, 'UTF-8');
            $contenuAnnonce = "Nouveau salon d'entraide : " . $questionSecurisee . 
                              " — <a href='contrlRejoindreSalon.php?id=" . $idNouveauSalon . "'>Rejoindre le salon</a>";

            // Récupération du dernier id_message pour incrémenter
            $dernier_id_message = $pdo->query("SELECT MAX(id_message) AS dernier_id FROM MESSAGE;");
            $id_message = ((int) $dernier_id_message->fetchColumn()) + 1;

            // Insertion du message d'annonce avec les bonnes variables
            $sql = "INSERT INTO MESSAGE (id_message, date_publication, utilisateur, salon, contenu) 
                    VALUES (:id, NOW(), :user, :salon, :texte)";
            $requete = $pdo->prepare($sql);
            $requete->execute([
                'id'    => $id_message,
                'user'  => $idCreateur,
                'salon' => $idSalonVert,
                'texte' => $contenuAnnonce
            ]);
        } 

            // Validation définitive de toutes les insertions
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

$idUtilisateur = $_SESSION['user_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['contenuMessage'] ?? '');

    if (!empty($question)) {
        $nouvelIdSalon = creerNouveauSalonRouge($question, (int) $idUtilisateur);

        if ($nouvelIdSalon) {
            header('Location: salonRouge.php?id=' . $nouvelIdSalon);
            exit();
        }
    }
}

header('Location: accueil.php');
exit();