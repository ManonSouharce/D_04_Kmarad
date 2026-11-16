<?php
require_once 'include.php';
require_once 'modeles/utilisateur.dao.php';

// Clé secrète pour signer les liens (doit être identique dans reinitialiser_mdp.php)
define('CLE_SECRETE_RESET', 'HELPudiant_D04_Secret_2026!#');

$dao = new UtilisateurDao();
$message = null;
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValide('csrf_recup')) {
        $erreur = 'Session expirée, veuillez réessayer.';
    } else {
        $mail = strtolower(trim($_POST['mail'] ?? ''));

        if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Veuillez entrer une adresse e-mail valide.';
        } else {
            $u = $dao->trouverParEmail($mail);

            if ($u) {
                $id = (int) $u['id_utilisateur'];
                $exp = time() + 3600; // Lien valable 1 heure
                // Signature liée à l'ID, à l'expiration ET au hash actuel du mot de passe
                $sig = hash_hmac('sha256', $id . '|' . $exp . '|' . $u['mdp'], CLE_SECRETE_RESET);

                // Construction automatique de l'URL complète du site
                $protocole = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $dossier = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                $lienReset = "$protocole://{$_SERVER['HTTP_HOST']}$dossier/reinitialiser_mdp.php?id=$id&exp=$exp&sig=$sig";

                $sujet = 'HELPudiant - Récupération de vos identifiants';
                $corps = "Bonjour {$u['prenom']},\n\n"
                       . "Vous avez demandé la récupération de vos accès sur HELPudiant.\n\n"
                       . "Votre pseudo de connexion est : {$u['pseudo']}\n\n"
                       . "Si vous avez oublié votre mot de passe, cliquez sur le lien ci-dessous pour en choisir un nouveau (valable 1 heure) :\n"
                       . "$lienReset\n\n"
                       . "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet e-mail.";

                $headers = "From: test-HELPudiant@iutbayonne.univ-pau.fr\r\n"
                         . "Content-Type: text/plain; charset=UTF-8\r\n";

                @mail($u['mail'], $sujet, $corps, $headers);
            }

            $message = 'Si un compte est associé à cette adresse e-mail, vous allez recevoir votre pseudo ainsi qu\'un lien pour réinitialiser votre mot de passe.';
        }
    }
}

echo $twig->render('recuperation.html.twig', [
    'message' => $message,
    'erreur'  => $erreur,
    'csrf'    => csrfToken('csrf_recup'),
]);