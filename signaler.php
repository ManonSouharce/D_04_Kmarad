<?php
// M15 : page de justification d'un signalement
// Utilisation : signaler.php?id_message=12
session_start();
require_once 'include.php';
require_once 'config/pdo_signalement.php';

// login.php doit renseigner $_SESSION['id_utilisateur'] (id de l'utilisateur connecté)
if (!isset($_SESSION['id_utilisateur'])) {
    header('Location: login.php');
    exit();
}

$idMessage = $_GET['id_message'] ?? null;

// Message à signaler
$sql = "SELECT id_message, utilisateur, contenu FROM MESSAGE WHERE id_message = :id_message";
$pdoStatement = $pdo->prepare($sql);
$pdoStatement->execute([':id_message' => $idMessage]);
$message = $pdoStatement->fetch(PDO::FETCH_ASSOC);

if (!$message) {
    echo $twig->render('signalement/signaler.html.twig', [
        'erreur' => 'Message introuvable.',
    ]);
    exit();
}

$erreur = null;
$contenu = '';

// Formulaire envoyé : on enregistre le signalement
if (isset($_POST['contenu_du_signalement'])) {
    $contenu = mb_substr(trim($_POST['contenu_du_signalement']), 0, 255);

    if ($contenu === '') {
        $erreur = "Veuillez justifier votre signalement.";
    } else {
        $sql = "INSERT INTO SIGNALEMENT (id_signaleur, id_signale, id_message, contenu_du_signalement)
                VALUES (:id_signaleur, :id_signale, :id_message, :contenu)";
        $pdoStatement = $pdo->prepare($sql);
        $pdoStatement->execute([
            ':id_signaleur' => $_SESSION['id_utilisateur'],
            ':id_signale' => $message['utilisateur'],
            ':id_message' => $message['id_message'],
            ':contenu' => $contenu,
        ]);

        header('Location: accueil.php');
        exit();
    }
}

echo $twig->render('signalement/signaler.html.twig', [
    'message' => $message,
    'contenu' => $contenu,
    'erreur' => $erreur,
]);
