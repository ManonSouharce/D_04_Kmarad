<?php
require_once 'vendor/autoload.php';

//Ajout du fichier constantes qui permet de configurer le site
require_once 'config/constantes.php';

// Création de la connexion PDO à la base de données
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}

//Ajout du code pour initialiser twig
require_once 'config/twig.php';

require_once 'modeles/bd.class.php';
//Gestion de la connexion (session, droits, protection CSRF)
require_once 'auth.php';
$twig->addGlobal('app_connecte', estConnecte());
$twig->addGlobal('app_prenom', $_SESSION['prenom'] ?? '');
$twig->addGlobal('session', $_SESSION);
// Jeton CSRF du bouton de déconnexion (utilisé dans base_template et profil)
$twig->addGlobal('csrf_logout', estConnecte() ? csrfToken('csrf_logout') : '');
