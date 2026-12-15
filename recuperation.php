<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';

// Clé secrète pour signer les liens (doit être identique dans reinitialiser_mdp.php)
define('CLE_SECRETE_RESET', 'HELPudiant_D04_Secret_2026!#');


function validerAdresseMailRecuperation(string $adresseMail, array &$erreurs): bool {
    if ($adresseMail === '') {
        $erreurs[] = 'Veuillez saisir votre adresse e-mail.';
        return false;
    }

    if (!filter_var($adresseMail, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Veuillez entrer une adresse e-mail valide.';
        return false;
    }

    return true;
}

$utilisateurDao = new UtilisateurDao();
$erreurs        = [];
$messageSucces  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValide('csrf_recup')) {
        $erreurs[] = 'Session expirée, veuillez réessayer.';
    } else {
        $adresseMail = strtolower(trim($_POST['mail'] ?? ''));
        validerAdresseMailRecuperation($adresseMail, $erreurs);

        // Recherche du compte et envoi de l'e-mail si le format est valide
        if (empty($erreurs)) {
            $utilisateur = $utilisateurDao->trouverParEmail($adresseMail);

            if ($utilisateur) {
                $idUtilisateur  = (int) $utilisateur['id_utilisateur'];
                $dateExpiration = time() + 3600; // Lien valable 1 heure

                // Signature liée à l'ID, à l'expiration et au hash actuel du mot de passe
                $donneesASigner = $idUtilisateur . '|' . $dateExpiration . '|' . $utilisateur['mdp'];
                $signature      = hash_hmac('sha256', $donneesASigner, CLE_SECRETE_RESET);

                // Construction automatique de l'URL complète du lien de réinitialisation
                $protocole = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $dossier   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                $lienReinitialisation = "$protocole://{$_SERVER['HTTP_HOST']}$dossier/reinitialiser_mdp.php"
                                      . "?id=$idUtilisateur&exp=$dateExpiration&sig=$signature";

                // Préparation et envoi de l'e-mail
                $sujet = 'HELPudiant - Récupération de vos identifiants';
                $corps = "Bonjour {$utilisateur['prenom']},\n\n"
                       . "Vous avez demandé la récupération de vos accès sur HELPudiant.\n\n"
                       . "Votre pseudo de connexion est : {$utilisateur['pseudo']}\n\n"
                       . "Si vous avez oublié votre mot de passe, cliquez sur le lien ci-dessous pour en choisir un nouveau (valable 1 heure) :\n"
                       . "$lienReinitialisation\n\n"
                       . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.";

                $entetesMail = "From: test-HELPudiant@iutbayonne.univ-pau.fr\r\n"
                             . "Content-Type: text/plain; charset=UTF-8\r\n";

                @mail($utilisateur['mail'], $sujet, $corps, $entetesMail);
            }
            $messageSucces = 'Si un compte est associé à cette adresse e-mail, vous allez recevoir votre pseudo ainsi qu\'un lien pour réinitialiser votre mot de passe.';
        }
    }
}

echo $twig->render('recuperation.html.twig', [
    'erreurs'       => $erreurs,
    'messageSucces' => $messageSucces,
    'jetonCsrf'     => csrfToken('csrf_recup'),
    'adresseMail'   => $_POST['mail'] ?? '',
]);