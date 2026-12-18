<?php

class ControllerSignalement extends Controller
{
    // Rôles qui ont le droit de voir et de traiter les signalements
    public const ROLES_MODERATEURS = ['personnel_administratif', 'enseignant', 'administration'];

    // Signaler un message
    public function signaler(): void
    {
        
        exigerConnexion(); // Il faut être connecté sinon on est renvoyé vers la connexion

        $idMessage = (int) ($_GET['id_message'] ?? 0);
        $idUser    = (int) $_SESSION['user_id'];

        $messageDao = new MessageDAO($this->getPdo()); // On va chercher le message en base de données
        $message    = $messageDao->find($idMessage);

        // Si le message n'existe pas ou si l'utilisateur n'est pas dans son salon alors on affiche une erreur et on arrête
        $utiliserDao = new UtiliserDAO($this->getPdo());
        if ($message === null || !$utiliserDao->estInscrit($idUser, (int) $message->getSalon())) {
            $template = $this->getTwig()->load('signalement/signaler.html.twig');
            echo $template->render(['message' => null, 'erreur' => 'Message introuvable.']);
            return;
        }

        $erreur  = null; // valeurs de départ pas d'erreur
        $contenu = ''; // texte vide


        if ($this->estPost()) { // Si le formulaire vient d'être envoyé
            // On récupère le texte, on enlève les espaces inutiles et on garde 255 caractères maximum
            $contenu = mb_substr(trim($_POST['contenu_du_signalement'] ?? ''), 0, 255);

            if ($contenu === '') {
                $erreur = 'Veuillez justifier votre signalement.'; // L'utilisateur n'a rien écrit
            } 
            
            else {
                // Tout est bon donc on enregistre le signalement
                $signalementDao = new SignalementDAO($this->getPdo());
                $signalementDao->creer($idUser, (int) $message->getExpediteur(), $idMessage, $contenu);

                $this->rediriger('salon', 'afficher', ['id_salon' => $message->getSalon()]); // On retourne dans le salon du message signalé
            }
        }

        // On affiche la page avec le formulaire
        $template = $this->getTwig()->load('signalement/signaler.html.twig');
        echo $template->render([
            'message'   => $message,
            'contenu'   => $contenu,
            'erreur'    => $erreur,
        ]);
    }

    public function lister(): void
    {
        exigerRole(self::ROLES_MODERATEURS); // Il n'y a que les rôles de ROLES_MODERATEURS qui peuvent entrer

        $signalementDao = new SignalementDAO($this->getPdo());

        $template = $this->getTwig()->load('signalement/signalements.html.twig'); // On affiche la page avec tous les signalements récupérés en base
        echo $template->render([
            'signalements' => $signalementDao->findAllAvecDetails(),
            'menu'         => 'signalements',
        ]);
    }

    public function afficher(): void
    {
        exigerRole(self::ROLES_MODERATEURS);

        $idSignalement  = (int) ($_GET['id'] ?? 0); // On récupère l'id du signalement dans l'URL
        
        $signalementDao = new SignalementDAO($this->getPdo()); // On va chercher le signalement et son message dans la base
        $signalement    = $signalementDao->findAvecMessage($idSignalement);

        // On affiche la page du signalement
        $template = $this->getTwig()->load('signalement/signalement.html.twig');
        echo $template->render([
            'signalement' => $signalement,
            'erreur'      => $signalement === null ? 'Signalement introuvable.' : null, // Si le signalement n'existe pas on envoie un message d'erreur
        ]);
    }

    public function traiter(): void
    {
        exigerRole(self::ROLES_MODERATEURS);

        $idSignalement  = (int) ($_GET['id'] ?? 0); // On récupère l'id du signalement dans l'URL
        
        $signalementDao = new SignalementDAO($this->getPdo()); // On va chercher le signalement et son message dans la base
        $signalement    = $signalementDao->findAvecMessage($idSignalement);

        if ($signalement === null) {
            $template = $this->getTwig()->load('signalement/traiter_signalement.html.twig');
            echo $template->render(['erreur' => 'Signalement introuvable.']);
            return;
        }

        // Si le modérateur a cliqué sur "Bannir le message" on supprime le message et ses signalements
        if ($this->estPost()) { 
            $signalementDao->bannirMessage((int) $signalement['id_message']);
            $this->rediriger('signalement', 'lister');
            return;
        }

        // Sinon on récupère les derniers messages du salon pour voir le contexte du message
        $conversation = $signalementDao->conversationAvant(
            (int) $signalement['salon'],
            (int) $signalement['id_message']
        );

        // On affiche la page avec le signalement, la conversation et le bouton "Bannir"
        $template = $this->getTwig()->load('signalement/traiter_signalement.html.twig');
        echo $template->render([
            'signalement'  => $signalement,
            'conversation' => $conversation,
        ]);
    }
}