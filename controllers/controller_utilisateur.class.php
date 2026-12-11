<?php
class ControllerUtilisateur extends Controller{
    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader) {
        parent::__construct($twig, $loader);
    }

    public function afficher(){
        exigerConnexion();

        $idUtilisateur = isset($_GET['id_utilisateur']) ? $_GET['id_utilisateur'] : null;

        $managerUtilisateur = new utilisateurDAO($this->getPdo());

        if ($idUtilisateur == null) {
            $utilisateur = $managerUtilisateur->findAll();
        } else {
            $utilisateur = $managerUtilisateur->findById($idUtilisateur);
        }

        $template = $this->getTwig()->load('profil.html.twig');

        echo $template->render(array(
            'profil' => $utilisateur
        ));

    }

    public function lister(){
        exigerConnexion();
        $idUtilisateur = isset($_GET['id_utilisateur']) ? $_GET['id_utilisateur'] : null;

        $managerUtilisateur = new utilisateurDAO($this->getPdo());

        if ($idUtilisateur == null) {
            $utilisateur = $managerUtilisateur->findAll();
        } else {
            $utilisateur = $managerUtilisateur->findById($idUtilisateur);
        }


        $template = $this->getTwig()->load('profil.html.twig');

        echo $template->render(array(
            'profil' => $utilisateur
            
        ));


    }
}