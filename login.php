<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';
require_once 'modeles/salon.dao.php';
require_once 'modeles/utiliser.dao.php';

function validerIdentifiant(string $identifiant, array &$erreurs): bool {
    if ($identifiant === '') {
        $erreurs[] = 'Veuillez saisir votre pseudo.';
        return false;
    }
    return true;
}

function validerMotDePasseConnexion(string $motDePasse, array &$erreurs): bool {
    if ($motDePasse === '') {
        $erreurs[] = 'Veuillez saisir votre mot de passe.';
        return false;
    }
    return true;
}

$utilisateurDao = new UtilisateurDao();
$salonDao       = new salonDAO($pdo);
$utiliserDao    = new utiliserDAO($pdo);

$erreurs        = [];
$messageSucces  = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['tentatives']     = $_SESSION['tentatives'] ?? 0;
    $_SESSION['blocage_jusqua'] = $_SESSION['blocage_jusqua'] ?? 0;

    if (time() < $_SESSION['blocage_jusqua']) {
        $erreurs[] = 'Trop de tentatives. Réessayez dans quelques minutes.';
    } elseif (!csrfValide('csrf_login')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } else {
        $identifiant = trim($_POST['identifiant'] ?? '');
        $motDePasse  = $_POST['password'] ?? '';

        validerIdentifiant($identifiant, $erreurs);
        validerMotDePasseConnexion($motDePasse, $erreurs);

        if (empty($erreurs)) {
            $utilisateur = $utilisateurDao->trouverParPseudo($identifiant);

            if ($utilisateur && password_verify($motDePasse, $utilisateur['mdp'])) {
                $idUtilisateur   = (int) $utilisateur['id_utilisateur'];
                $idEtablissement = (int) $utilisateur['etablissement'];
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
                    'pseudo'           => $utilisateur['pseudo'],
                    'prenom'           => $utilisateur['prenom'],
                    'nom'              => $utilisateur['nom'],
                    'email'            => $utilisateur['mail'],
                    'role'             => $utilisateur['role'],
                    'id_etablissement' => $idEtablissement,
                    'solde_pieces'     => (int) ($utilisateur['solde_pieces'] ?? 0),
                    'id_salon_vert'    => $idSalonVert,
                    'id_salon'         => $idSalonVert,
                ];

                header('Location: ' . $destination);
                exit;
            }

            // Échec d'authentification : on incrémente le compteur de tentatives
            $_SESSION['tentatives']++;
            if ($_SESSION['tentatives'] >= 5) {
                $_SESSION['blocage_jusqua'] = time() + 300;
                $_SESSION['tentatives']     = 0;
            }
            $erreurs[] = 'Pseudo ou mot de passe incorrect.';
        }
    }
}

echo $twig->render('login.html.twig', [
    'erreurs'       => $erreurs,
    'messageSucces' => $messageSucces,
    'jetonCsrf'     => csrfToken('csrf_login'),
    'identifiant'   => $_POST['identifiant'] ?? '',
]);