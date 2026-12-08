<?php
require_once 'include.php';
require_once 'modeles/newsletter.class.php';
require_once 'modeles/newsletter.dao.php';

function validerNomComplet(string $nomComplet, array &$erreurs): bool {
    if ($nomComplet === '' || mb_strlen($nomComplet) > 100) {
        $erreurs[] = 'Veuillez indiquer votre nom et prénom (100 caractères maximum).';
        return false;
    }
    return true;
}

function validerFonctionNewsletter(string $fonction, array &$erreurs): bool {
    if (!array_key_exists($fonction, Newsletter::FONCTIONS)) {
        $erreurs[] = 'Veuillez choisir votre fonction.';
        return false;
    }
    return true;
}

function validerConsentementRgpd(bool $consentementCoche, array &$erreurs): bool {
    if (!$consentementCoche) {
        $erreurs[] = 'Vous devez cocher la case pour recevoir la newsletter.';
        return false;
    }
    return true;
}

function validerAdresseMailCompte(string $adresseMail, array &$erreurs): bool {
    if (!filter_var($adresseMail, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Votre adresse e-mail de compte est invalide.';
        return false;
    }
    return true;
}

$newsletterDao = new NewsletterDao();

if (($_GET['action'] ?? '') === 'desinscription' && !empty($_GET['token'])) {
    $jetonDesinscription     = (string) $_GET['token'];
    $desinscriptionReussie   = $newsletterDao->supprimerParToken($jetonDesinscription);

    $messageConfirmation = $desinscriptionReussie
        ? 'Vous êtes désinscrit(e) de la newsletter et vos données ont été supprimées.'
        : 'Ce lien de désinscription est invalide ou déjà utilisé.';

    echo $twig->render('newsletter.html.twig', [
        'mode'          => 'desinscription',
        'messageSucces' => $messageConfirmation,
    ]);
    exit;
}

if (empty($_SESSION['email'])) {
    header('Location: login.php');
    exit;
}

$adresseMailUtilisateur = $_SESSION['email'];
$messageSucces          = null;
$erreurs                = [];
$nomComplet             = '';
$fonction               = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValide('csrf_newsletter')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } elseif (($_POST['action'] ?? '') === 'desinscrire') {
        // L'utilisateur a cliqué sur "Me désinscrire"
        $newsletterDao->supprimerParEmail($adresseMailUtilisateur);
        $messageSucces = 'Vous êtes désinscrit(e) de la newsletter et vos données ont été supprimées.';
    } else {
        // L'utilisateur a cliqué sur "S'inscrire à la newsletter"
        $nomComplet         = trim($_POST['nom_prenom'] ?? '');
        $fonction           = $_POST['fonction'] ?? '';
        $consentementCoche  = !empty($_POST['consentement']);

        // Appel des fonctions dédiées à chaque champ
        validerNomComplet($nomComplet, $erreurs);
        validerFonctionNewsletter($fonction, $erreurs);
        validerConsentementRgpd($consentementCoche, $erreurs);
        validerAdresseMailCompte($adresseMailUtilisateur, $erreurs);

        // Enregistrement en base de données si aucune erreur
        if (empty($erreurs)) {
            $nouvelAbonne = new Newsletter($adresseMailUtilisateur, $nomComplet, $fonction);

            if ($newsletterDao->inscrire($nouvelAbonne)) {
                $messageSucces = 'Inscription enregistrée. Merci !';
            } else {
                $erreurs[] = 'Vous êtes déjà inscrit(e) à la newsletter.';
            }
        }
    }
}

echo $twig->render('newsletter.html.twig', [
    'mode'                   => 'formulaire',
    'adresseMailUtilisateur' => $adresseMailUtilisateur,
    'fonctions'              => Newsletter::FONCTIONS,
    'nomComplet'             => $nomComplet,
    'fonctionChoisie'        => $fonction,
    'estInscrit'             => $newsletterDao->trouverParEmail($adresseMailUtilisateur),
    'jetonCsrf'              => csrfToken('csrf_newsletter'),
    'messageSucces'          => $messageSucces,
    'erreurs'                => $erreurs,
]);