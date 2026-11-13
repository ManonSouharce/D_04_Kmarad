<?php 
require_once 'include.php';
require_once 'contrlCreerSalonRouge.php';


/*
// vérifier que l'étudiant est connecté
$idUtilisateur = $_SESSION['user_id'] ?? null;
//récupération de l'id de l'utilisateur avec sa session. 
// si il n'y a pas id d'utilisateur trouvé, pour éviter les crach, retour à la page d'accueil. 
if (!$idUtilisateur) {
    header('Location: accueil.php');
    exit();
}
*/

// Sinon (arrivée initiale sur la page), on affiche le formulaire
echo $twig->render('formulaire_creation_salon.html.twig');



//jsp si c'est automatiqe, mais si besoin, il faudra mettre cette 
//partie du code dans : contrlCreerSalonRouge.php
// Si le formulaire a été envoyé (méthode POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['contenuMessage'] ?? '');

    if (!empty($question)) {
        // Appel au modèle pour insérer le salon rouge en BDD
        $nouvelIdSalon = creerNouveauSalonRouge($question, $idUtilisateur);

        if ($nouvelIdSalon) {
            header('Location: salon.php?id=' . $nouvelIdSalon);
            exit();
        }
    }
}

?>