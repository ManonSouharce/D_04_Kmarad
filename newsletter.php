<?php

require_once 'include.php';
require_once 'modeles/newsletter.class.php';
require_once 'modeles/newsletter.dao.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dao = new NewsletterDao();
$message = null;
$erreurs = [];
$valeurs = ['nom_prenom' => '', 'fonction' => ''];

// --- Désinscription via le lien reçu dans la newsletter (sans connexion requise) ---
if (($_GET['action'] ?? '') === 'desinscription' && !empty($_GET['token'])) {
    $ok = $dao->supprimerParToken((string) $_GET['token']);
    echo $twig->render('newsletter.html.twig', [
        'mode'    => 'desinscription',
        'message' => $ok
            ? 'Vous êtes désinscrit(e) de la newsletter et vos données ont été supprimées.'
            : 'Ce lien de désinscription est invalide ou déjà utilisé.',
    ]);
    exit;
}

// ADAPTER : clé de session utilisée par login.php pour l'email universitaire je ne savais pas
// TEMPORAIRE (test sans login parce qu'il est pas fini) : email factice si aucune session.
// À remplacer plus tard par la redirection vers login.php que j'ai commenté ci-dessous :
//   if (!$email) { header('Location: login.php'); exit; }
$email = $_SESSION['email'] ?? 'test@univ-exemple.fr';

// Jeton CSRF
if (empty($_SESSION['csrf_newsletter'])) {
    $_SESSION['csrf_newsletter'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_newsletter'], $_POST['csrf'] ?? '')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } elseif (($_POST['action'] ?? '') === 'desinscrire') {
        $dao->supprimerParEmail($email);
        $message = 'Vous êtes désinscrit(e) de la newsletter et vos données ont été supprimées.';
    } else {
        $valeurs['nom_prenom'] = trim($_POST['nom_prenom'] ?? '');
        $valeurs['fonction'] = $_POST['fonction'] ?? '';

        if ($valeurs['nom_prenom'] === '' || mb_strlen($valeurs['nom_prenom']) > 100) {
            $erreurs[] = 'Veuillez indiquer votre nom et prénom (100 caractères maximum).';
        }
        if (!array_key_exists($valeurs['fonction'], Newsletter::FONCTIONS)) {
            $erreurs[] = 'Veuillez choisir votre fonction.';
        }
        if (empty($_POST['consentement'])) {
            $erreurs[] = 'Vous devez cocher la case pour recevoir la newsletter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'Votre adresse e-mail de compte est invalide.';
        }

        if (!$erreurs) {
            if ($dao->inscrire(new Newsletter($email, $valeurs['nom_prenom'], $valeurs['fonction']))) {
                $message = 'Inscription enregistrée. Merci !';
            } else {
                $erreurs[] = 'Vous êtes déjà inscrit(e) à la newsletter.';
            }
        }
    }
}

echo $twig->render('newsletter.html.twig', [
    'mode'      => 'formulaire',
    'email'     => $email,
    'fonctions' => Newsletter::FONCTIONS,
    'valeurs'   => $valeurs,
    'inscrit'   => $dao->trouverParEmail($email),
    'csrf'      => $_SESSION['csrf_newsletter'],
    'message'   => $message,
    'erreurs'   => $erreurs,
]);
