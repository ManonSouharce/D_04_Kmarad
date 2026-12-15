<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$utilisateurDao = new UtilisateurDao();
$idUtilisateur  = (int) $_SESSION['user_id'];
$utilisateur    = $utilisateurDao->trouverParId($idUtilisateur);

if (!$utilisateur) {
    header('Location: logout.php');
    exit;
}

$messageSucces = null;
$erreurs       = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValide('csrf_newsletter')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } elseif (($_POST['action'] ?? '') === 'desinscrire') {
        $utilisateurDao->majNewsletter($idUtilisateur, false);
        $messageSucces = 'Vous êtes désinscrit(e) de la newsletter et votre consentement a été supprimé.';
    } else {
        if (empty($_POST['consentement'])) {
            $erreurs[] = 'Vous devez cocher la case pour recevoir la newsletter.';
        } else {
            $utilisateurDao->majNewsletter($idUtilisateur, true);
            $messageSucces = 'Inscription enregistrée. Merci !';
        }
    }

    $utilisateur = $utilisateurDao->trouverParId($idUtilisateur);
}

echo $twig->render('newsletter.html.twig', [
    'adresseMailUtilisateur' => $utilisateur['mail'],
    'estInscrit'             => !empty($utilisateur['newsletter']),
    'dateInscription'        => $utilisateur['date_newsletter'] ?? null,
    'jetonCsrf'              => csrfToken('csrf_newsletter'),
    'messageSucces'          => $messageSucces,
    'erreurs'                => $erreurs,
]);