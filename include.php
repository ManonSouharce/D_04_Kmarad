<?php
session_start();
require_once 'vendor/autoload.php';

//Ajout du fichier constantes qui permet de configurer le site
require_once 'config/constantes.php';

//Ajout du code pour initialiser twig
require_once 'modeles/bd.class.php';
require_once 'config/twig.php';
