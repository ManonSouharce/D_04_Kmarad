<?php
require_once 'include.php';

try {
    $controlleurName = $_GET['controleur'] ?? '';
    $methode = $_GET['methode'] ?? '';

    if($controlleurName =='' || $methode == '') {
        $controlleurName = estConnecte() ? 'salon' : 'utilisateur';
        $methode = estConnecte() ? 'accueil' : 'login';
    }

    if($controlleurName == '' ) {
        throw new Exception("Nom de contrôleur invalide");
    }

    if ($methode == '') {
        throw new Exception("Nom de méthode invalide");
    }

    $controller = ControllerFactory::getController($controlleurName, $loader, $twig);
    $controller->call($methode);

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}