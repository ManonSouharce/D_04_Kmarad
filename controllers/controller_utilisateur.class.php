<?php

class ControllerUtilisateur extends Controller
{
    private const CLE_SECRETE_RESET = 'HELPudiant_D04_Secret_2026!#';


    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader) {
        
        $this->pdo = Bd::getInstance()->getConnexion();
        $this->loader = $loader;
        $this->twig = $twig;
    }

    public function reinitialiser() {
        $dao = new UtilisateurDao($this->getPdo());
        $erreur = null;
        $lienValide = false;

        
        $id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $exp = (int) ($_GET['exp'] ?? $_POST['exp'] ?? 0);
        $sig = (string) ($_GET['sig'] ?? $_POST['sig'] ?? '');
        $u = ($id > 0) ? $this->dao->trouverParId($id) : null;

        // Vérification de la validité et de l'authenticité du lien
        if ($u && $exp >= time()) {
            $sigAttendue = hash_hmac('sha256', $id . '|' . $exp . '|' . $u['mdp'], CLE_SECRETE_RESET);
            if (hash_equals($sigAttendue, $sig)) {
                $lienValide = true;
            }
        }

        if (!$lienValide) {
            $erreur = 'Ce lien de réinitialisation est invalide ou a expiré.';
        }

        return ['lienValide' => $lienValide, 'erreur' => $erreur];

        if (!$lienValide) {
            $erreur = 'Ce lien de réinitialisation est invalide ou a expiré.';
        } 
        elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide('csrf_reset')) {
                $erreur = 'Session expirée, veuillez réessayer.';
            } 
            else {
                $mdp  = $_POST['password'] ?? '';
                $mdp2 = $_POST['password2'] ?? '';

                if (strlen($mdp) < 10) {
                    $erreur = 'Le mot de passe doit contenir au moins 10 caractères.';
                } 
                elseif ($mdp !== $mdp2) {
                    $erreur = 'Les deux mots de passe ne correspondent pas.';
                } 
                else {
                    if ($dao->modifierMotDePasse($id, $mdp)) {
                        $_SESSION['flash'] = 'Votre mot de passe a bien été modifié. Vous pouvez vous connecter.';
                        $this->rediriger('utilisateur', 'login');
                        exit;
                    }
                    $erreur = 'Une erreur est survenue lors de la modification du mot de passe.';
                }
            }
        }
    }


    // INSCRIPTION 
    
    public function inscription(): void
    {
        // Si il est connecté on le renvoie vers l'accueil
        if (estConnecte()) {
            $this->rediriger('salon', 'accueil');
        }

        $dao = new UtilisateurDao($this->getPdo());
        $erreurs = [];
        $donneesFormulaire = [
            'mail'   => '',
            'nom'    => '',
            'prenom' => '',
            'pseudo' => '',
            'role'   => '',
        ];
        $inscriptionNewsletter = false; // on met par défaut à faux sinon on a un truc pas RGPD

        if ($this->estPost()) {
            $donneesFormulaire['mail']   = strtolower(trim($_POST['mail'] ?? ''));
            $donneesFormulaire['nom']    = trim($_POST['nom'] ?? '');
            $donneesFormulaire['prenom'] = trim($_POST['prenom'] ?? '');
            $donneesFormulaire['pseudo'] = trim($_POST['pseudo'] ?? '');
            $donneesFormulaire['role']   = $_POST['role'] ?? '';
            $inscriptionNewsletter       = !empty($_POST['newsletter']);

            $mdp  = $_POST['password'] ?? '';
            $mdp2 = $_POST['password2'] ?? '';

            // Validation e-mail et établissement
            $etab = null;
            if (!filter_var($donneesFormulaire['mail'], FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
            } elseif ($dao->mailExiste($donneesFormulaire['mail'])) {
                $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
            } else {
                $etab = $dao->trouverEtablissementParMail($donneesFormulaire['mail']);
                if ($etab === null) {
                    $erreurs[] = 'Veuillez utiliser une adresse e-mail universitaire reconnue.';
                }
            }

            // Validation nom et prénom
            if ($donneesFormulaire['nom'] === '' || mb_strlen($donneesFormulaire['nom']) > 100) {
                $erreurs[] = 'Veuillez saisir un nom valide (100 caractères maximum).';
            }
            if ($donneesFormulaire['prenom'] === '' || mb_strlen($donneesFormulaire['prenom']) > 100) {
                $erreurs[] = 'Veuillez saisir un prénom valide (100 caractères maximum).';
            }

            // Validation pseudo
            if (!preg_match('/^[a-zA-Z0-9_-]{3,20}$/', $donneesFormulaire['pseudo'])) {
                $erreurs[] = 'Le pseudo doit contenir entre 3 et 20 caractères (lettres, chiffres, - ou _).';
            } elseif ($dao->pseudoExiste($donneesFormulaire['pseudo'])) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }

            // Validation fonction
            if (!in_array($donneesFormulaire['role'], ['etudiant', 'personnel_administratif'], true)) {
                $erreurs[] = 'Veuillez sélectionner une fonction valide.';
            }

            // Validation mot de passe
            $erreurMdp = $this->validerMotDePasse($mdp, $mdp2);
            if ($erreurMdp !== null) {
                $erreurs[] = $erreurMdp;
            }

            // Création du compte en base
            if (empty($erreurs)) {
                $ok = $dao->creer([
                    'prenom'        => $donneesFormulaire['prenom'],
                    'nom'           => $donneesFormulaire['nom'],
                    'pseudo'        => $donneesFormulaire['pseudo'],
                    'mail'          => $donneesFormulaire['mail'],
                    'role'          => $donneesFormulaire['role'],
                    'etablissement' => $etab['id_etablissement'],
                    'newsletter'    => $inscriptionNewsletter,
                ], $mdp);

                if ($ok) {
                    $_SESSION['flash'] = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
                    $this->rediriger('utilisateur', 'login');
                }

                $erreurs[] = 'Une erreur est survenue lors de la création du compte.';
            }
        }

        $template = $this->getTwig()->load('inscription.html.twig');
        echo $template->render([
            'erreurs'               => $erreurs,
            'donneesFormulaire'     => $donneesFormulaire,
            'inscriptionNewsletter' => $inscriptionNewsletter,
        ]);
    }

        // Vérifie le format du mot de passe (14 à 20 caractères) et la confirmation
    private function validerMotDePasse(string $mdp, string $mdp2): ?string
    {
        if (
            mb_strlen($mdp) < 14 ||
            mb_strlen($mdp) > 20 ||
            preg_match('/\s/', $mdp) ||
            !preg_match('/[A-Z]/', $mdp) ||
            !preg_match('/[a-z]/', $mdp) ||
            !preg_match('/[0-9]/', $mdp) ||
            !preg_match('/[^a-zA-Z0-9\s]/', $mdp)
        ) {
            return 'Le mot de passe doit contenir entre 14 et 20 caractères, avec au moins une majuscule, une minuscule, un chiffre et un caractère spécial (sans espace).';
        }
        if ($mdp !== $mdp2) {
            return 'Les deux mots de passe ne correspondent pas.';
        }
        return null;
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



<<<<<<< HEAD
    // PROFIL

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
=======
    // RÉCUPÉRATION DE MOT DE PASSE

    public function recuperation(): void
    {
        $utilisateurDao = new UtilisateurDao($this->getPdo());
        $erreurs        = [];
        $messageSucces  = null;

        if ($this->estPost()) {
            $adresseMail = strtolower(trim($_POST['mail'] ?? ''));

            if ($adresseMail === '') {
                $erreurs[] = 'Veuillez saisir votre adresse e-mail.';
            } elseif (!filter_var($adresseMail, FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'Veuillez entrer une adresse e-mail valide.';
            }

            if (empty($erreurs)) {
                $utilisateur = $utilisateurDao->trouverParEmail($adresseMail);

                if ($utilisateur) {
                    $idUtilisateur  = (int) $utilisateur['id_utilisateur'];
                    $dateExpiration = time() + 3600; // Valable 1 heure

                    $signature = hash_hmac('sha256', "$idUtilisateur|$dateExpiration|{$utilisateur['mdp']}", self::CLE_SECRETE_RESET);

                    $protocole = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $dossier   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                    $lien      = "$protocole://{$_SERVER['HTTP_HOST']}$dossier/index.php?controleur=utilisateur&methode=reinitialiser&id=$idUtilisateur&exp=$dateExpiration&sig=$signature";

                    $sujet   = 'HELPudiant - Récupération de vos identifiants';
                    $corps   = "Bonjour {$utilisateur['prenom']},\n\n"
                             . "Vous avez demandé la récupération de vos accès sur HELPudiant.\n\n"
                             . "Votre pseudo de connexion est : {$utilisateur['pseudo']}\n\n"
                             . "Si vous avez oublié votre mot de passe, cliquez sur le lien ci-dessous pour en choisir un nouveau (valable 1 heure) :\n"
                             . "$lien\n\n"
                             . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.";
                    $entetes = "From: test-HELPudiant@iutbayonne.univ-pau.fr\r\nContent-Type: text/plain; charset=UTF-8\r\n";

                    @mail($utilisateur['mail'], $sujet, $corps, $entetes);
                }

                $messageSucces = 'Si un compte est associé à cette adresse e-mail, vous allez recevoir votre pseudo ainsi qu\'un lien pour réinitialiser votre mot de passe.';
            }
        }

        $template = $this->getTwig()->load('recuperation.html.twig');
        echo $template->render([
            'erreurs'       => $erreurs,
            'messageSucces' => $messageSucces,
            'adresseMail'   => $_POST['mail'] ?? '',
>>>>>>> controller_gestion_utilisateur
        ]);
    }
}
