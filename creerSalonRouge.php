<?php
require_once __DIR__ . '/include.php';

// Valeur de test temporaire (= 1) tant que la session de connexion n'est pas active
$idUtilisateur = $_SESSION['user_id'] ?? null;

echo $twig->render('formulaire_creation_salon.html.twig');