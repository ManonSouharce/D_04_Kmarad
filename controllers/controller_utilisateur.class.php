<?php

class ControllerUtilisateur extends Controller
{
    // Clé secrète pour les liens de réinitialisation de mot de passe
    private const CLE_SECRETE_RESET = 'HELPudiant_D04_Secret_2026!#';

    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader)
    {
        parent::__construct($twig, $loader);
    }

    // LOGIN

    public function login(): void
    {
        // Si l'utilisateur est déjà connecté, on le renvoie vers l'accueil
        if (estConnecte()) {
            $this->rediriger('salon', 'accueil');
        }

        // Initialisation des DAO avec la connexion PDO du contrôleur
        $utilisateurDao = new UtilisateurDao($this->getPdo());
        $salonDao       = new SalonDAO($this->getPdo());
        $utiliserDao    = new UtiliserDAO($this->getPdo());

        $erreurs = [];
        // Récupération d'un éventuel message flash puis suppression
        $messageSucces = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        // Traitement à l'envoi du formulaire
        if ($this->estPost()) {
            // Compteur d'échecs et délai de blocage pour pas pirater avec trop d'essais
            $_SESSION['tentatives']     = $_SESSION['tentatives'] ?? 0;
            $_SESSION['blocage_jusqua'] = $_SESSION['blocage_jusqua'] ?? 0;

            if (time() < $_SESSION['blocage_jusqua']) {
                $erreurs[] = 'Trop de tentatives. Réessayez dans quelques minutes.';
            } else {
                // Récupération et nettoyage des identifiants saisis
                $identifiant = trim($_POST['identifiant'] ?? '');
                $motDePasse  = $_POST['password'] ?? $_POST['mdp'] ?? '';

                $this->validerIdentifiant($identifiant, $erreurs);
                $this->validerMotDePasseConnexion($motDePasse, $erreurs);

                if (empty($erreurs)) {
                    // Recherche du compte par pseudo
                    $utilisateur = $utilisateurDao->trouverParPseudo($identifiant);

                    // Vérification de l'existence du compte et du mot de passe haché
                    if ($utilisateur && password_verify($motDePasse, $utilisateur['mdp'])) {
                        $idUtilisateur   = (int) $utilisateur['id_utilisateur'];
                        $idEtablissement = (int) $utilisateur['etablissement'];

                        // Inscription automatique au salon vert de son établissement
                        $idSalonVert = $salonDao->trouverSalonVertParEtablissement($idEtablissement);
                        if ($idSalonVert !== null) {
                            $utiliserDao->rejoindreSalon($idUtilisateur, $idSalonVert);
                        }

                        // URL de redirection par défaut vers le salon vert ou accueil
                        $destination = $idSalonVert !== null
                            ? 'index.php?controleur=salon&methode=afficher&id_salon=' . $idSalonVert
                            : 'index.php?controleur=salon&methode=accueil';

                        // Redirection vers la page demandée avant la connexion si elle est valide
                        $pageDemandee = $_SESSION['apres_login'] ?? '';
                        if ($pageDemandee !== '' && preg_match('/^[a-zA-Z0-9_=&-]+$/', $pageDemandee)) {
                            $destination = 'index.php?' . $pageDemandee;
                        }

                        // Régénération de l'ID de session contre le vol de session
                        session_regenerate_id(true);

                        // Toutes les informations de l'utilisateur en session
                        $_SESSION = [
                            'user_id'           => $idUtilisateur,
                            'pseudo'            => $utilisateur['pseudo'],
                            'prenom'            => $utilisateur['prenom'],
                            'nom'               => $utilisateur['nom'],
                            'email'             => $utilisateur['mail'],
                            'role'              => $utilisateur['role'],
                            'id_etablissement'  => $idEtablissement,
                            'nom_etablissement' => $utilisateurDao->trouverNomEtablissement($idEtablissement),
                            'solde_pieces'      => (int) ($utilisateur['solde_pieces'] ?? 0),
                            'id_salon_vert'     => $idSalonVert,
                            'id_salon'          => $idSalonVert,
                        ];

                        header('Location: ' . $destination);
                        exit;
                    }

                    // Échec de connexion blocage 1 min après 3 essais
                    $_SESSION['tentatives']++;
                    if ($_SESSION['tentatives'] >= 3) {
                        $_SESSION['blocage_jusqua'] = time() + 60;
                        $_SESSION['tentatives']     = 0;
                    }
                    $erreurs[] = 'Pseudo ou mot de passe incorrect.'; // vaut mieux pas dire exactement lequel des deux est faux
                }
            }
        }

        // Affichage en fonction du Twig qu'on a fait pour login
        $template = $this->getTwig()->load('login.html.twig');
        echo $template->render([
            'erreurs'       => $erreurs,
            'messageSucces' => $messageSucces,
            'identifiant'   => $_POST['identifiant'] ?? '',
        ]);
    }
    // Vérifie que le pseudo n'est pas vide
    private function validerIdentifiant(string $identifiant, array &$erreurs): bool
    {
        if ($identifiant === '') {
            $erreurs[] = 'Veuillez saisir votre pseudo.';
            return false;
        }
        return true;
    }

    // Vérifie que le mot de passe n'est pas vide
    private function validerMotDePasseConnexion(string $motDePasse, array &$erreurs): bool
    {
        if ($motDePasse === '') {
            $erreurs[] = 'Veuillez saisir votre mot de passe.';
            return false;
        }
        return true;
    }


    // LOGOUT

    public function logout(): void
    {
        // Si on n'arrive pas par le formulaire POST, on redirige sans déconnecter
        if (!$this->estPost()) {
            $this->rediriger('utilisateur', estConnecte() ? 'profil' : 'login');
        }

        // On vide la session
        $_SESSION = [];

        // Supprime le cookie de session dans le navigateur
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        // Détruit la session côté serveur et renvoie vers login
        session_destroy();
        $this->rediriger('utilisateur', 'login');
    }

    private const LIBELLES_ROLES = [
        'etudiant'                => 'Étudiant(e)',
        'personnel_administratif' => 'Personnel administratif',
        'enseignant'              => 'Enseignant(e)',
        'administration'          => 'Administration',
    ];

    public function profil(): void
    {
        exigerConnexion();

        $role = $_SESSION['role'] ?? '';

        echo $this->getTwig()->render('profil.html.twig', [
            'profil' => [
                'pseudo' => $_SESSION['pseudo'] ?? '',
                'prenom' => $_SESSION['prenom'] ?? '',
                'nom'    => $_SESSION['nom'] ?? '',
                'email'  => $_SESSION['email'] ?? '',
                'role'   => self::LIBELLES_ROLES[$role] ?? $role,
            ],
        ]);
    }
}
