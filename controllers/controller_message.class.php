<?php

class ControllerUtilisateur extends Controller
{
    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    public function envoyer()
    {
        // On vérifie que l'utilisateur est connecté
        exigerConnexion();
        
        // On récupère les informations du formulaire
        $idSalon = $_POST['id_salon'];
        $idUser  = $_SESSION['user_id'];
        $contenu = $_POST['contenuMessage'];

        // On ne peut écrire que dans un salon dont on est membre
        $utiliserDao = new UtiliserDAO($this->getPdo());

        if (!$utiliserDao->estInscrit($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        // requete d'insertion dans la base de donnees du message envoye
        $envoyerMessageDao = new MessageDAO($this->getPdo());
        $envoyerMessageDao->creer($idUser, $idSalon, $contenu);

        // Redirection vers la page du salon après l'envoi du message
        $this->rediriger('salon', 'afficher', ['id_salon' => $idSalon]);
    }
}