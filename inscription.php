<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';
require_once 'modeles/newsletter.class.php';
require_once 'modeles/newsletter.dao.php';


function validerAdresseMail(string $adresseMail, UtilisateurDao $utilisateurDao, array &$erreurs): ?array {
    if (!filter_var($adresseMail, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Adresse e-mail invalide.';
        return null;
    }

    $etablissement = $utilisateurDao->trouverEtablissementParMail($adresseMail);
    if (!$etablissement) {
        $erreurs[] = 'Utilisez votre adresse e-mail universitaire (établissement non reconnu).';
        return null;
    }

    if ($utilisateurDao->mailExiste($adresseMail)) {
        $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
        return null;
    }

    return $etablissement;
}

function validerChampTexte(string $valeurSaisie, string $libelleChamp, array &$erreurs): bool {
    if ($valeurSaisie === '' || mb_strlen($valeurSaisie) > 100) {
        $erreurs[] = "Le $libelleChamp est obligatoire (100 caractères maximum).";
        return false;
    }
    return true;
}

function validerPseudo(string $pseudo, UtilisateurDao $utilisateurDao, array &$erreurs): bool {
    if (!preg_match('/^[A-Za-z0-9_.-]{3,20}$/', $pseudo)) {
        $erreurs[] = 'Pseudo : 3 à 20 caractères (lettres, chiffres, _ . -).';
        return false;
    }

    if ($utilisateurDao->pseudoExiste($pseudo)) {
        $erreurs[] = 'Ce pseudo est déjà pris.';
        return false;
    }

    return true;
}

function validerFonction(string $fonction, array &$erreurs): bool {
    $fonctionsAutorisees = ['etudiant', 'personnel_administratif'];
    if (!in_array($fonction, $fonctionsAutorisees, true)) {
        $erreurs[] = 'Veuillez sélectionner une fonction valide.';
        return false;
    }
    return true;
}

function validerMotDePasse(string $motDePasse, string $confirmationMotDePasse, array &$erreurs): bool {
    if (strlen($motDePasse) < 10) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 10 caractères.';
        return false;
    }

    if ($motDePasse !== $confirmationMotDePasse) {
        $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
        return false;
    }

    return true;
}

$utilisateurDao = new UtilisateurDao();
$erreurs = [];
$donneesFormulaire = [
    'mail'   => '',
    'nom'    => '',
    'prenom' => '',
    'pseudo' => '',
    'role'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValide('csrf_inscription')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } else {
        $adresseMail            = strtolower(trim($_POST['mail'] ?? ''));
        $nom                    = trim($_POST['nom'] ?? '');
        $prenom                 = trim($_POST['prenom'] ?? '');
        $pseudo                 = trim($_POST['pseudo'] ?? '');
        $fonction               = trim($_POST['role'] ?? '');
        $motDePasse             = $_POST['password'] ?? '';
        $confirmationMotDePasse = $_POST['password2'] ?? '';

        $donneesFormulaire = [
            'mail'   => $adresseMail,
            'nom'    => $nom,
            'prenom' => $prenom,
            'pseudo' => $pseudo,
            'role'   => $fonction,
        ];
        // Validation champ par champ via les fonctions dédiées
        $etablissement = validerAdresseMail($donneesFormulaire['mail'], $utilisateurDao, $erreurs);
        validerChampTexte($donneesFormulaire['nom'], 'nom', $erreurs);
        validerChampTexte($donneesFormulaire['prenom'], 'prénom', $erreurs);
        validerPseudo($donneesFormulaire['pseudo'], $utilisateurDao, $erreurs);
        validerFonction($donneesFormulaire['role'], $erreurs);
        validerMotDePasse($motDePasse, $confirmationMotDePasse, $erreurs);

        // Enregistrement en base de données si le formulaire est valide
        if (empty($erreurs) && $etablissement !== null) {
            $donneesFormulaire['etablissement'] = $etablissement['id_etablissement'];

            if ($utilisateurDao->creer($donneesFormulaire, $motDePasse)) {
                $messageConfirmation = 'Compte créé. Vous pouvez maintenant vous connecter.';

                if (!empty($_POST['newsletter'])) {
                    try {
                        $fonctionNewsletter = array_key_exists($donneesFormulaire['role'], Newsletter::FONCTIONS)
                            ? $donneesFormulaire['role']
                            : (string) array_key_first(Newsletter::FONCTIONS);

                        $nomComplet = mb_substr($donneesFormulaire['prenom'] . ' ' . $donneesFormulaire['nom'], 0, 100);
                        $abonneNewsletter = new Newsletter($donneesFormulaire['mail'], $nomComplet, $fonctionNewsletter);

                        (new NewsletterDao())->inscrire($abonneNewsletter);
                        $messageConfirmation .= ' Vous êtes inscrit(e) à la newsletter.';
                    } catch (Throwable $erreurNewsletter) {
                        // Échec silencieux de l'inscription à la newsletter pour ne pas bloquer la création du compte
                    }
                }

                $_SESSION['flash'] = $messageConfirmation;
                header('Location: login.php');
                exit;
            }

            $erreurs[] = 'Impossible de créer le compte avec ces informations.';
        }
    }
}

echo $twig->render('inscription.html.twig', [
    'donneesFormulaire'    => $donneesFormulaire,
    'erreurs'              => $erreurs,
    'jetonCsrf'            => csrfToken('csrf_inscription'),
    'inscriptionNewsletter'=> !empty($_POST['newsletter']),
]);