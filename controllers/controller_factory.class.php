<?php

class ControllerFactory
{
    public static function getController(string $controleur, \Twig\Loader\FilesystemLoader $loader, \Twig\Environment $twig): getController
    {
        if (!preg_match('/^[a-zA-Z]+$/', $controleur)) {
            throw new Exception("Nom de contrôleur invalide");
        }

        $controllerName = 'Controller' . ucfirst(strtolower($controleur));
        if (!class_exists($controllerName) || !is_subclass_of($controllerName, 'Controller')) {
            throw new Exception("le contrôleur $controllerName n'existe pas");
        }
        return new $controllerName($twig, $loader);
    }
}