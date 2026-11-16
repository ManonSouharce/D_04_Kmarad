<?php 

require_once __DIR__ . '/include.php';
require_once __DIR__ . '/modeles/quitterSalon.php'; // Adapte le sous-dossier si quitterSalon.php est dans modeles/

session_start();

//Récupération des données POST et SESSION
$idSalon = $_POST['id_salon'] ?? null;
$idUtilisateur = $_SESSION['user_id'] ?? null;

// Si les identifiants ne sont pas fournis, redirection vers l'accueil
if (!$idSalon || !$idUtilisateur) {
    header('Location: accueil.php');
    exit();
}

// ------------------------------------------------------------------
// VÉRIFICATIONS 
// ------------------------------------------------------------------

// 3. Vérifier si le salon existe bien en BDD
$salon = getSalonParId($idSalon); 

if (!$salon) {
    header('Location: accueil.php');
    exit();
}

// 1. Vérifier que le salon n'est PAS vert
if (isset($salon['couleur']) && $salon['couleur'] === 'vert') {
    header('Location: accueil.php');
    exit();
}

// 2. Vérifier si l'utilisateur est bien inscrit dans le salon
$estInscrit = estEtudiantInscritDansSalon($idUtilisateur, $idSalon);

if (!$estInscrit) {
    header('Location: accueil.php');
    exit();
}

// ------------------------------------------------------------------
// TRAITEMENT & REDIRECTION
// ------------------------------------------------------------------

// Si toutes les conditions sont validées, on appelle le Modèle pour supprimer en BDD
desinscrireEtudiantDuSalon($idUtilisateur, $idSalon);

// Redirection finale vers l'accueil
header('Location: accueil.php');
exit();

// j'ai inversé les nom des deux fichiers controleur et normal ... il faudra penser à corriger ça ! 
