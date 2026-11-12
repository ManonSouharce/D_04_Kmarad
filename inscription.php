<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';

$dao = new UtilisateurDao();$erreurs = [];
// Ajout de 'newsletter' initialisé à 0
$v = ['mail' => '', 'nom' => '', 'prenom' => '', 'pseudo' => '', 'identifiant' => '', 'newsletter' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValide('csrf_inscription')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } else {
        // Récupération des champs
        foreach ($v as $k =>$_) {
            if ($k === 'newsletter') {$v[$k] = !empty($_POST['newsletter']) ? 1 : 0;
            } else {
                $v[$k] = trim($_POST[$k] ?? '');
            }
        }
        $v['mail'] = strtolower($v['mail']);
        $mdp  =$_POST['password'] ?? '';
        $mdp2 =$_POST['password2'] ?? '';

        $etab = null;
        if (!filter_var($v['mail'], FILTER_VALIDATE_EMAIL)) {$erreurs[] = 'Adresse e-mail invalide.';
        } elseif (!($etab =$dao->trouverEtablissementParMail($v['mail']))) {$erreurs[] = 'Utilisez votre adresse e-mail universitaire (établissement non reconnu).';
        }
        if ($v['nom'] === '' || mb_strlen($v['nom']) > 100 || $v['prenom'] === '' || mb_strlen($v['prenom']) > 100) {        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,20}$/', $v['pseudo'])) {$erreurs[] = 'Pseudo : 3 à 20 caractères (lettres, chiffres, _ . -).';
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $v['identifiant'])) {$erreurs[] = 'Identifiant : 3 à 30 caractères (lettres, chiffres, _ . -).';
        }
        if (strlen($mdp) < 10) {$erreurs[] = 'Le mot de passe doit contenir au moins 10 caractères.';
        }
        if ($mdp !== $mdp2) {$erreurs[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if (empty($_POST['rgpd'])) {$erreurs[] = 'Vous devez accepter la politique de confidentialité.';
        }

        if (!$erreurs) {
            if ($dao->pseudoExiste($v['pseudo'])) {$erreurs[] = 'Ce pseudo est déjà pris.';
            } elseif ($dao->identifiantExiste($v['identifiant']) || $dao->mailExiste($v['mail'])) {
            } else {
                $v['id_etablissement'] =$etab['id_etablissement'];
                
                // La méthode creer() du DAO doit insérer la valeur $v['newsletter'] en base de données
                if ($dao->creer($v, $mdp)) {$_SESSION['flash'] = 'Compte créé. Vous pouvez maintenant vous connecter.';
                    header('Location: login.php');
                    exit;
                }
                $erreurs[] = 'Impossible de créer le compte avec ces informations.';
            }
        }
    }
}

echo $twig->render('inscription.html.twig', [
    'valeurs' => $v,
    'erreurs' => $erreurs,
    'csrf'    => csrfToken('csrf_inscription'),
]);