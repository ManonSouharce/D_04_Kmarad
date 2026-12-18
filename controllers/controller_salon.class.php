<?php
//require_once __DIR__ . '/include.php'; // pas besoin de l'ajouter c'est l'index qui le fait déjà. 
//require_once __DIR__ . '/modeles/quitterSalon.php'; // Adapte le sous-dossier si quitterSalon.php est dans modeles/

/**==========================================================================================================================================
 FONCTION 1 :  Créer un salon rouge ou jaune 
 BUT : L'étudiant est inscrit dans le salon et damande à créer un salon rouge pour une question.
si tout se pase bien, le salon est créé et la BDD y inscrit automatiquement le créateur,et retourne l'ID du salon nouvellement créé (ou null en cas d'erreur).
Le salon sera automatiquement affiché dans le salon vert de l'étudiant qui l'a créé, et les autres étudiants 
de l'établissement pourront rejoindre le salon rouge ou jaune (FONCTION REJOINDRE) en cliquant sur le message.
 =======================================================================================================================================*/
class ControllerSalon extends Controller
{
    public function accueil(): void
    {
        exigerConnexion();

        $template = $this->getTwig()->load('accueil.html.twig');
        echo $template->render($this->donneesSidebar() + [
            'menu' => 'accueil',
        ]);
    }


    public function creerSalon(): void
    {
        // Question envoyée par le formulaire + utilisateur connecté
        $question = trim($this->getPost()['contenuMessage'] ?? '');
        $idUser   = $this->idUtilisateurConnecte();
        if ($idUser === null || $question === '') {
            $this->rediriger('salon', 'accueil');
        }

        // Établissement de l'utilisateur (le salon sera rattaché au même)
        $userDAO = new UtilisateurDAO($this->getPdo());
        $idEtab  = $userDAO->findIdEtablissement($idUser);
        if ($idEtab === null) {
            $this->rediriger('salon', 'accueil');
        }

        // Création du salon rouge + inscription du créateur
        $salonDAO = new SalonDAO($this->getPdo());
        $couleur = strtolower($this->getPost()['couleur'] ?? 'rouge');
        if (!in_array($couleur, ['rouge', 'jaune'], true)) {
            $couleur = 'rouge';
        }
        $idSalon = $salonDAO->creerAvecCreateur($question, $couleur, $idEtab, $idUser);

        $this->rediriger('salon', 'afficher', ['id_salon' => $idSalon]);
    }


    /*=====================================================================================================
    FONCTION 2 : Quitter Salon Rouge ou jaune  
    =======================================================================================================*/

    public function quitter(): void
    {
        $idSalon = (int) ($this->getPost()['id_salon'] ?? 0);
        $idUser  = $this->idUtilisateurConnecte();

        $salonDAO = new SalonDAO($this->getPdo());
        $userDAO  = new UtilisateurDAO($this->getPdo());
        $utiliserDAO = new UtiliserDAO($this->getPdo());

        // Le salon existe et l'utilisateur est connecté
        $salon = $salonDAO->find($idSalon);
        if ($salon === null || $idUser === null) {
            $this->rediriger('salon', 'accueil');
        }

        // On ne peut pas quitter un salon vert
        if ($salon->getCouleur() === 'vert') {
            $this->rediriger('salon', 'accueil');
        }

        // Le salon est bien de l'établissement de l'utilisateur
        if ($salon->getIdEtablissement() !== $userDAO->findIdEtablissement($idUser)) {
            $this->rediriger('salon', 'accueil');
        }

        // Il faut être inscrit pour pouvoir quitter
        if (!$salonDAO->estInscritDansSalon($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }
        $utiliserDAO->quitter($idUser, $idSalon);
        $this->rediriger('salon', 'accueil');
    }


    /*============================================================================================================================
    FONCTION 3 : Satisfait : 
    BUT : Quand un etudiant qui a créé un salon rouge est satisfait des reponse qu'il a recu, il va 
    dire qu'il est satisfait et va mentionné la personne qu'il a aid et va recevoir des tips. 
    ==============================================================================================================================*/

    public function satisfait(): void
    {
        $idSalon  = (int) ($this->getPost()['id_salon'] ?? 0);
        $idAideur = (int) ($this->getPost()['id_aideur'] ?? 0);
        $idUser   = $this->idUtilisateurConnecte();

        $salonDAO = new SalonDAO($this->getPdo());
        $userDAO  = new UtilisateurDAO($this->getPdo());

        // Le salon existe et l'utilisateur connecté en est le créateur
        $salon = $salonDAO->find($idSalon);
        if ($salon === null || $idUser === null || $salon->getIdCreateur() !== $idUser) {
            $this->rediriger('salon', 'afficher', ['id_salon' => $idSalon]);
        }

        // L'aideur n'est pas le créateur (pas d'auto-récompense)
        if ($idAideur === $idUser) {
            $this->rediriger('salon', 'accueil');
        }

        // L'aideur doit être membre du salon
        if (!$salonDAO->estInscritDansSalon($idAideur, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        // Récompense (10 pièces pour l'instant, valeur à fixer plus tard)
        $userDAO->ajouterPieces($idAideur, 10);

        // Suppression du salon (messages, membres, puis salon)
        $salonDAO->supprimer($idSalon);

        $this->rediriger('salon', 'accueil');
    }
    /*============================================================================================================================
    FONCTION 4 : Rejoindre un salon rouge ou jaune :
    BUT : Quand un slaon est créé, il va apparaitee dans le salon vert dans lequel l'étudiant qui l'a créé est inscrit ( l'établissemtn auquel il est rattaché.)
    Les salons créé vont alors appartaire sous forme de message dans le salon vert et les autres étudiants de l'établissement 
    vont pouvoir rejoindre le salon rouge ou jaune en cliquant sur le message.*/

    public function rejoindreSalon(): void
    {
        $idSalon = (int) ($this->getPost()['id_salon'] ?? 0);
        $idUser  = $this->idUtilisateurConnecte();

        $salonDAO = new SalonDAO($this->getPdo());
        $userDAO  = new UtilisateurDAO($this->getPdo());
        $utiliserDAO = new UtiliserDAO($this->getPdo());

        $salon = $salonDAO->find($idSalon);
        if ($salon === null || $idUser === null) {
            $this->rediriger('salon', 'accueil');
        }

        // On ne « rejoint » pas un salon vert, et pas deux fois le même salon
        if ($salon->getCouleur() === 'vert' || $salonDAO->estInscritDansSalon($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        // Le salon est bien de l'établissement de l'utilisateur
        if ($salon->getIdEtablissement() !== $userDAO->findIdEtablissement($idUser)) {
            $this->rediriger('salon', 'accueil');
        }
        $utiliserDAO->rejoindreSalon($idUser, $idSalon);
        $this->rediriger('salon', 'afficher', ['id_salon' => $idSalon]);
    }
    /* ==============================================================================================================================*/

    /*===============================================================================================================================*/

    /* ======================================================================================
        FONCTION 9 : afficher
        Affiche un salon rouge ou jaune (les messages seront ajoutés ici plus tard,
        via un MessageDAO, puis passés au template).
        ====================================================================================== */
    public function afficher(): void
    {
        $idSalon = (int) ($this->getGet()['id_salon'] ?? 0);
        $idUser  = $this->idUtilisateurConnecte();

        $messageDAO = new MessageDAO($this->getPdo());

        $salonDAO = new SalonDAO($this->getPdo());
        $salon    = $salonDAO->find($idSalon);

        // Il faut être membre du salon pour le voir
        if ($salon === null || $idUser === null || !$salonDAO->estInscritDansSalon($idUser, $idSalon)) {
            $this->rediriger('salon', 'accueil');
        }

        $template = $this->getTwig()->load('salon.html.twig');
        echo $template->render([
            'salon'       => $salon,
            'couleur'     => $salon->getCouleur(),
            'messages'    => $messageDAO->findBySalonAvecPseudo($idSalon),
            'membres'     => $salonDAO->findMembres($idSalon),
            'id_user'     => $idUser,
            'estCreateur' => $salon->getIdCreateur() === $idUser,
        ]);
    }



    /*===============================================================================================================================
    FONCTION 8 : afficherCreation :
    BUT : Affiche le formulaire de création d'un salon rouge ou jaune.
    */
    public function afficherCreation(): void
    {
        exigerConnexion();
        $couleur = strtolower($this->getGet()['couleur'] ?? 'rouge');
        if (!in_array($couleur, ['rouge', 'jaune'], true)) {
            $couleur = 'rouge';
        }
        $template = $this->getTwig()->load('formulaire_creation_salon.html.twig');
        echo $template->render(['couleur' => $couleur]);
    }
    /*==============================================================================================================================*/

    // Id de l'utilisateur connecté, ou null s'il n'est pas connecté
    private function idUtilisateurConnecte(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    // Redirige PUIS arrête le script : rien ne s'exécute après un appel à rediriger()
    /*
    private function rediriger(string $url = 'index.php'): void{
            header('Location: ' . $url);
            exit();
        }

    // je en sais pas si c'est nécéssaire mais bon... */
}
