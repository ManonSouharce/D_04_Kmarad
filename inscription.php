<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: salonVert.php');
    exit;
}

$dao = new UtilisateurDao();
$erreurs = [];
$donneesFormulaire = [
    'mail'   => '',
    'nom'    => '',
    'prenom' => '',
    'pseudo' => '',
    'role'   => '',
];
$inscriptionNewsletter = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donneesFormulaire['mail']   = strtolower(trim($_POST['mail'] ?? ''));
    $donneesFormulaire['nom']    = trim($_POST['nom'] ?? '');
    $donneesFormulaire['prenom'] = trim($_POST['prenom'] ?? '');
    $donneesFormulaire['pseudo'] = trim($_POST['pseudo'] ?? '');
    $donneesFormulaire['role']   = $_POST['role'] ?? '';
    $inscriptionNewsletter       = !empty($_POST['newsletter']);

    $mdp  = $_POST['password'] ?? '';
    $mdp2 = $_POST['password2'] ?? '';

    if (!csrfValide('csrf_inscription')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } else {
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

        // Validation mot de passe (14 à 20 caractères, majuscule, minuscule, chiffre, spécial, sans espace)
        if (
            mb_strlen($mdp) < 14 ||
            mb_strlen($mdp) > 20 ||
            preg_match('/\s/', $mdp) ||
            !preg_match('/[A-Z]/', $mdp) ||
            !preg_match('/[a-z]/', $mdp) ||
            !preg_match('/[0-9]/', $mdp) ||
            !preg_match('/[^a-zA-Z0-9\s]/', $mdp)
        ) {
            $erreurs[] = 'Le mot de passe doit contenir entre 14 et 20 caractères, avec au moins une majuscule, une minuscule, un chiffre et un caractère spécial (sans espace).';
        } elseif ($mdp !== $mdp2) {
            $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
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
                header('Location: login.php');
                exit;
            }

            $erreurs[] = 'Une erreur est survenue lors de la création du compte.';
        }
    }
}

echo $twig->render('inscription.html.twig', [
    'erreurs'               => $erreurs,
    'donneesFormulaire'     => $donneesFormulaire,
    'inscriptionNewsletter' => $inscriptionNewsletter,
    'jetonCsrf'             => csrfToken('csrf_inscription'),
]);