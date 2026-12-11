<?php
class ControllerSalon extends Controller{
    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader) {
        parent::__construct($twig, $loader);
    }

    public function afficher(){

        $idSalon = isset($_GET['id_salon']) ? $_GET['id_salon'] : null;

        $managerSalon = new salonDAO($this->getPdo());

        if ($idSalon == null) {
            $salon = $managerSalon->findAll();
        } else {
            $salon = $managerSalon->find($idSalon);
        }

        $template = $this->getTwig()->load('accueil.html.twig');

        echo $template->render(array(
            'salon' => $salon
        ));

    }

    public function lister(){
        $idSalon = isset($_GET['id_salon']) ? $_GET['id_salon'] : null;

        $managerSalon = new salonDAO($this->getPdo());

        $salon = $managerSalon->findAll($idSalon);


        $template = $this->getTwig()->load('accueil.html.twig');

        echo $template->render(array(
            'salon' => $salon
            
        ));


    }
}