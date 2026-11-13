<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';
require_once 'modeles/newsletter.class.php';
require_once 'modeles/newsletter.dao.php';

$dao = new UtilisateurDao();
$erreurs = [];
$v = ['mail' => '', 'nom' => '', 'prenom' => '', 'pseudo' => '', 'role' => ''];
$rolesAutorises = ['etudiant', 'personnel_administratif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValide('csrf_inscription')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } else {
        foreach ($v as $k => $_) {
            $v[$k] = trim($_POST[$k] ?? '');
        }
        $v['mail'] = strtolower($v['mail']);
        $mdp  = $_POST['password'] ?? '';
        $mdp2 = $_POST['password2'] ?? '';

        $etab = null;
        if (!filter_var($v['mail'], FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'Adresse e-mail invalide.';
        } elseif (!($etab = $dao->trouverEtablissementParMail($v['mail']))) {
            $erreurs[] = 'Utilisez votre adresse e-mail universitaire (établissement non reconnu).';
        }
        if ($v['nom'] === '' || mb_strlen($v['nom']) > 100 || $v['prenom'] === '' || mb_strlen($v['prenom']) > 100) {
            $erreurs[] = 'Nom et prénom obligatoires (100 caractères maximum chacun).';
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,20}$/', $v['pseudo'])) {
            $erreurs[] = 'Pseudo : 3 à 20 caractères (lettres, chiffres, _ . -).';
        }
        if (!in_array($v['role'], $rolesAutorises, true)) {
            $erreurs[] = 'Veuillez sélectionner une fonction valide.';
        }
        if (strlen($mdp) < 10) {
            $erreurs[] = 'Le mot de passe doit contenir au moins 10 caractères.';
        }
        if ($mdp !== $mdp2) {
            $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
        }
        
        if (!$erreurs) {
            if ($dao->pseudoExiste($v['pseudo'])) {
                $erreurs[] = 'Ce pseudo est déjà pris.';
            } elseif ($dao->mailExiste($v['mail'])) {
                $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
            } else {
                $v['etablissement'] = $etab['id_etablissement'];
                
                if ($dao->creer($v, $mdp)) {
                    $flash = 'Compte créé. Vous pouvez maintenant vous connecter.';

                    if (!empty($_POST['newsletter'])) {
                        try {
                            $fonction = array_key_exists($v['role'], Newsletter::FONCTIONS)
                                ? $v['role'] : (string) array_key_first(Newsletter::FONCTIONS);
                            (new NewsletterDao())->inscrire(
                                new Newsletter($v['mail'], mb_substr($v['prenom'] . ' ' . $v['nom'], 0, 100), $fonction)
                            );
                            $flash .= ' Vous êtes inscrit(e) à la newsletter.';
                        } catch (Throwable $e) {}
                    }

                    $_SESSION['flash'] = $flash;
                    header('Location: login.php');
                    exit;
                }
                $erreurs[] = 'Impossible de créer le compte avec ces informations.';
            }
        }
    }
}

echo $twig->render('inscription.html.twig', [
    'valeurs'    => $v,
    'erreurs'    => $erreurs,
    'csrf'       => csrfToken('csrf_inscription'),
    'newsletter' => !empty($_POST['newsletter']),
]);