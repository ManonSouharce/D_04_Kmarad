<?php
session_start();
require_once 'vendor/autoload.php';

//Ajout du fichier constantes qui permet de configurer le site
require_once 'config/constantes.php';
require_once 'config/twig.php';


require_once 'config/twig.php';

require_once 'config/twig.php';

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
require_once 'modeles/bd.class.php';
//Gestion de la connexion (session, droits, protection CSRF)
require_once 'auth.php';
$twig->addGlobal('app_connecte', estConnecte());
$twig->addGlobal('app_prenom', $_SESSION['prenom'] ?? '');
$twig->addGlobal('session', $_SESSION);
$twig->addGlobal('app_jeton', $_SESSION['jeton'] ?? null);

require_once 'modeles/profil.class.php';
require_once 'modeles/profil.dao.php';
require_once 'modeles/utilisateur.dao.php';
require_once 'modeles/message.class.php';
require_once 'modeles/message.dao.php';
require_once 'modeles/etablissement.class.php';
require_once 'modeles/etablissement.dao.php';
require_once 'modeles/categorie.class.php';
require_once 'modeles/categorie.dao.php';
require_once 'modeles/salon.class.php';
require_once 'modeles/salon.dao.php';
require_once 'modeles/cosmetique.class.php';
require_once 'modeles/cosmetique.dao.php';
require_once 'modeles/signalement.class.php';
require_once 'modeles/signalement.dao.php';
require_once 'modeles/newsletter.class.php';
require_once 'modeles/newsletter.dao.php';
require_once 'modeles/utiliser.dao.php';
require_once 'modeles/utiliser.class.php';
require_once 'controllers/controller.class.php';
require_once 'controllers/controller_factory.class.php';
require_once 'controllers/controller_utilisateur.class.php';
require_once 'controllers/controller_salon.class.php';
require_once 'controllers/controller_message.class.php';
require_once 'controllers/controller_signalement.class.php';
require_once 'controllers/controller_magasin.class.php';
require_once 'controllers/controller_newsletter.class.php';

