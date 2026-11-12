<?php
require_once 'vendor/autoload.php';

//Ajout du fichier constantes qui permet de configurer le site
require_once 'config/constantes.php';

//Ajout du code pour initialiser twig
require_once 'config/twig.php';

//Gestion de la connexion (session, droits, protection CSRF)
require_once 'auth.php';
$twig->addGlobal('app_connecte', estConnecte());
$twig->addGlobal('app_prenom', $_SESSION['prenom'] ?? '');