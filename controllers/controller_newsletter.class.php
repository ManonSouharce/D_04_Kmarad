<?php

class ControllerNewsletter extends Controller
{
    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    public function gerer(): void
    {
        exigerConnexion();

        $utilisateurDao = new UtilisateurDao($this->getPdo());
        $idUtilisateur  = $_SESSION['user_id'];
        $utilisateur    = $utilisateurDao->trouverParId($idUtilisateur);

        // Compte supprimé entre-temps : on renvoie à la connexion
        if (!$utilisateur) {
            $this->rediriger('utilisateur', 'login');
        }

        $messageSucces = null;
        $erreurs       = [];

        if ($this->estPost()) {
            if (($_POST['action'] ?? '') === 'desinscrire') {
                $utilisateurDao->majNewsletter($idUtilisateur, false);
                $messageSucces = 'Vous êtes désinscrit(e) de la newsletter et votre consentement a été supprimé.';
            } 
            elseif (empty($_POST['consentement'])) {
                $erreurs[] = 'Vous devez cocher la case pour recevoir la newsletter.';
            } 
            else {
                $utilisateurDao->majNewsletter($idUtilisateur, true);
                $messageSucces = 'Inscription enregistrée. Merci !';
            }
            $utilisateur = $utilisateurDao->trouverParId($idUtilisateur);
        }

        $template = $this->getTwig()->load('newsletter.html.twig');
        echo $template->render([
            'adresseMailUtilisateur' => $utilisateur['mail'],
            'estInscrit'             => !empty($utilisateur['newsletter']),
            'dateInscription'        => $utilisateur['date_newsletter'] ?? null,
            'messageSucces'          => $messageSucces,
            'erreurs'                => $erreurs,
        ]);
    }

    public function politique(): void
    {
        $template = $this->getTwig()->load('politique_cu.html.twig');
        echo $template->render([
            'version' => Newsletter::VERSION_POLITIQUE,
        ]);
    }
}
