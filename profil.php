<?php
require_once 'include.php';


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
