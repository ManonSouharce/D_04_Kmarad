<?php
require_once 'vendor/autoload.php';

//Ajout du fichier constantes qui permet de configurer le site
require_once 'config/constantes.php';

//Ajout du code pour initialiser twig
require_once 'config/twig.php';

require_once 'modeles/bd.class.php';
require_once 'modeles/profil.class.php';
require_once 'modeles/profil.dao.php';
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
