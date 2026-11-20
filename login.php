<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';
require_once 'modeles/salon.dao.php';
require_once 'modeles/utiliser.dao.php';

$utilisateurDao = new UtilisateurDao();
$salonDao       = new salonDAO($pdo);
$utiliserDao    = new utiliserDAO($pdo);

$erreur = null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['tentatives'] = $_SESSION['tentatives'] ?? 0;
    $_SESSION['blocage_jusqua'] = $_SESSION['blocage_jusqua'] ?? 0;

    if (time() < $_SESSION['blocage_jusqua']) {
        $erreur = 'Trop de tentatives. Réessayez dans quelques minutes.';
    } elseif (!csrfValide('csrf_login')) {
        $erreur = 'Session expirée, veuillez réessayer.';
    } else {
        $pseudo = trim($_POST['pseudo'] ?? $_POST['identifiant'] ?? '');
        $mdp = $_POST['password'] ?? '';
        
        $u = $utilisateurDao->trouverParPseudo($pseudo); 

        if ($u && password_verify($mdp, $u['mdp'])) {
            $idUtilisateur   = (int) $u['id_utilisateur'];
            $idEtablissement = (int) $u['etablissement'];
            $idSalonVert     = $salonDao->trouverSalonVertParEtablissement($idEtablissement);

            if ($idSalonVert !== null) {
                $utiliserDao->rejoindreSalon($idUtilisateur, $idSalonVert);
            }

            $destinationParDefaut = $idSalonVert !== null
                ? 'salonVert.php?id_salon=' . $idSalonVert
                : 'salonVert.php';

            $destination = $_SESSION['apres_login'] ?? $destinationParDefaut;
            if (!preg_match('/^[a-zA-Z0-9_-]+\.php(\?[a-zA-Z0-9_=&-]+)?$/', $destination)) {
                $destination = $destinationParDefaut;
            }

            session_regenerate_id(true);
            
            $_SESSION = [
                'user_id'          => $idUtilisateur,
                'pseudo'           => $u['pseudo'],
                'prenom'           => $u['prenom'],
                'nom'              => $u['nom'],
                'email'            => $u['mail'],
                'role'             => $u['role'],
                'id_etablissement' => (int) $u['etablissement'],
                'solde_pieces'     => (int) $u['solde_pieces'], 
                'id_etablissement' => $idEtablissement,
                'id_salon_vert'    => $idSalonVert,
                'id_salon'         => $idSalonVert,
            ];
            
            header('Location: ' . $destination);
            exit;
        }
        
        $_SESSION['tentatives']++;
        if ($_SESSION['tentatives'] >= 5) {
            $_SESSION['blocage_jusqua'] = time() + 300;
            $_SESSION['tentatives'] = 0;
        }
        $erreur = 'Pseudo ou mot de passe incorrect.';
    }
}

echo $twig->render('login.html.twig', [
    'erreur' => $erreur,
    'flash'  => $flash,
    'csrf'   => csrfToken('csrf_login'),
]);