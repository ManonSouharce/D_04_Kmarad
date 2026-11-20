<?php
require_once 'include.php';
/*
// identifiant de l'utilisateur qui envois le message
$id_user = $_SESSION['id_utilisateur'];
$id_user = 1;

$bdd = new Bd();

$pdo = $bdd->getConnexion();

$profilDAO = new ProfilDAO($pdo);

$profil = $profilDAO->find($id_user);

var_dump($profil);
/*
$recuperation_profil = $pdo->prepare("SELECT * FROM UTILISATEUR WHERE id_utilisateur = :id;");

$recuperation_profil->execute(['id'=>$id_user]);

$profil = $recuperation_profil->fetchAll();
*/

//$pseudo = $profil[0]['pseudo'];
//$email = $profil[0]['mail'];
//$pieces = $profil[0]['solde_pieces'];

exigerConnexion();

$libellesRoles = [
    'etudiant'                => 'Étudiant(e)',
    'personnel_administratif' => 'Personnel administratif',
    'enseignant'              => 'Enseignant(e)',
    'administration'          => 'Administration',
];

$role = $_SESSION['role'] ?? '';

echo $twig->render('profil.html.twig', [
    'profil' => [
        'pseudo' => $_SESSION['pseudo'] ?? '',
        'prenom' => $_SESSION['prenom'] ?? '',
        'nom'    => $_SESSION['nom'] ?? '',
        'email'  => $_SESSION['email'] ?? '',
        'role'   => $libellesRoles[$role] ?? $role,
    ],
]);
