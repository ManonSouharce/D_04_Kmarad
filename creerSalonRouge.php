<?php
require_once __DIR__ . '/include.php';

// Valeur de test temporaire (= 1) tant que la session de connexion n'est pas active
$idUtilisateur = $_SESSION['user_id'] ?? null;

echo $twig->render('formulaire_creation_salon.html.twig');

// 1. Traitement du formulaire AVANT tout affichage HTML (echo)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['contenuMessage'] ?? '');

    if (!empty($question)) {
        $nouvelIdSalon = creerNouveauSalonRouge($question, (int) $idUtilisateur);

        if ($nouvelIdSalon) {
            header('Location: salonRouge.php?id=' . $nouvelIdSalon); // Vérifie si ta page s'appelle salonRouge.php ou salon.php
            exit();
        }
    }
}

// 2. Affichage initial du formulaire (uniquement si on n'a pas été redirigé)
//echo $twig->render('formulaire_creation_salon.html.twig');