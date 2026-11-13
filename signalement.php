<?php
// Détail d'un signalement
// Utilisation : signalement.php?id=3
session_start();
require_once 'include.php';
require_once 'config/pdo_signalement.php';

if (!isset($_SESSION['auth'])) {
    header('Location: login.php');
    exit();
}

$idSignalement = $_GET['id'] ?? null;

$sql = "SELECT S.id_signalement, S.contenu_du_signalement, M.contenu
        FROM SIGNALEMENT S
        INNER JOIN MESSAGE M ON S.id_message = M.id_message
        WHERE S.id_signalement = :id";
$pdoStatement = $pdo->prepare($sql);
$pdoStatement->execute([':id' => $idSignalement]);
$signalement = $pdoStatement->fetch(PDO::FETCH_ASSOC);

if (!$signalement) {
    echo $twig->render('signalement/signalement.html.twig', [
        'erreur' => 'Signalement introuvable.',
    ]);
    exit();
}

echo $twig->render('signalement/signalement.html.twig', [
    'signalement' => $signalement,
]);
