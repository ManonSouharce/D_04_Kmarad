<?php

class ControllerUtilisateur extends Controller {
    private const CLE_SECRETE_RESET = 'HELPudiant_D04_Secret_2026!#';


    public function __construct(\Twig\Environment $twig, \Twig\Loader\FilesystemLoader $loader) {
        
        $this->pdo = Bd::getInstance()->getConnexion();
        $this->loader = $loader;
        $this->twig = $twig;
    }

    public function reinitialiser() {
        $dao = new UtilisateurDao($this->getPdo());
        $erreur = null;
        $lienValide = false;

        
        $id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $exp = (int) ($_GET['exp'] ?? $_POST['exp'] ?? 0);
        $sig = (string) ($_GET['sig'] ?? $_POST['sig'] ?? '');
        $u = ($id > 0) ? $this->dao->trouverParId($id) : null;

        // Vérification de la validité et de l'authenticité du lien
        if ($u && $exp >= time()) {
            $sigAttendue = hash_hmac('sha256', $id . '|' . $exp . '|' . $u['mdp'], CLE_SECRETE_RESET);
            if (hash_equals($sigAttendue, $sig)) {
                $lienValide = true;
            }
        }

        if (!$lienValide) {
            $erreur = 'Ce lien de réinitialisation est invalide ou a expiré.';
        }

        return ['lienValide' => $lienValide, 'erreur' => $erreur];

        if (!$lienValide) {
            $erreur = 'Ce lien de réinitialisation est invalide ou a expiré.';
        } 
        elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrfValide('csrf_reset')) {
                $erreur = 'Session expirée, veuillez réessayer.';
            } 
            else {
                $mdp  = $_POST['password'] ?? '';
                $mdp2 = $_POST['password2'] ?? '';

                if (strlen($mdp) < 10) {
                    $erreur = 'Le mot de passe doit contenir au moins 10 caractères.';
                } 
                elseif ($mdp !== $mdp2) {
                    $erreur = 'Les deux mots de passe ne correspondent pas.';
                } 
                else {
                    if ($dao->modifierMotDePasse($id, $mdp)) {
                        $_SESSION['flash'] = 'Votre mot de passe a bien été modifié. Vous pouvez vous connecter.';
                        $this->rediriger('utilisateur', 'login');
                        exit;
                    }
                    $erreur = 'Une erreur est survenue lors de la modification du mot de passe.';
                }
            }
        }
    }



}