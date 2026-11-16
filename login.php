<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';

$dao = new UtilisateurDao();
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
        // On récupère le pseudo
        $pseudo = trim($_POST['pseudo'] ?? $_POST['identifiant'] ?? '');
        $mdp = $_POST['password'] ?? '';
        
        $u = $dao->trouverParPseudo($pseudo); 

        if ($u && password_verify($mdp, $u['mdp'])) {
            $destination = $_SESSION['apres_login'] ?? 'salonVert.php';
            if (!preg_match('/^[a-z_]+\.php$/', $destination)) {
                $destination = 'salonVert.php';
            }
            session_regenerate_id(true);
            
            // Création de la session avec les bonnes clés de la BD
            $_SESSION = [
                'user_id'          => (int) $u['id_utilisateur'],
                'pseudo'           => $u['pseudo'],
                'prenom'           => $u['prenom'],
                'nom'              => $u['nom'],
                'email'            => $u['mail'],
                'role'             => $u['role'],
                'id_etablissement' => (int) $u['etablissement'],
                'solde_pieces'     => (int) $u['solde_pieces'], 
            ];
            
            // LIGNE COMMENTÉE POUR ÉVITER LE CRASH :
            // $dao->majConnexion($_SESSION['user_id']); 
            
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
