<?php
// Liste des messages signalés (réservée aux utilisateurs connectés)
session_start();
require_once 'include.php';
require_once 'config/pdo_signalement.php';

if (!isset($_SESSION['auth'])) {
    header('Location: login.php');
    exit();
}

// "signale" = l'auteur du message (pris dans MESSAGE), "signaleur" = celui qui a fait le signalement
$sql = "SELECT S.id_signalement, M.contenu, M.date_publication, U.pseudo AS signale, R.pseudo AS signaleur
        FROM SIGNALEMENT S
        INNER JOIN MESSAGE M ON S.id_message = M.id_message
        INNER JOIN UTILISATEUR U ON M.utilisateur = U.id_utilisateur
        INNER JOIN UTILISATEUR R ON S.id_signaleur = R.id_utilisateur
        ORDER BY S.id_signalement DESC";
$signalements = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

echo $twig->render('signalement/signalements.html.twig', [
    'signalements' => $signalements,
]);
