<?php
// M21 : page de traitement d'un signalement (bannir le message)
// Utilisation : traiter_signalement.php?id=3
session_start();
require_once 'include.php';
require_once 'config/pdo_signalement.php';

if (!isset($_SESSION['auth'])) {
    header('Location: login.php');
    exit();
}

$idSignalement = $_GET['id'] ?? null;

// Le signalement et le message signalé
$sql = "SELECT S.id_signalement, M.id_message, M.salon, M.contenu
        FROM SIGNALEMENT S
        INNER JOIN MESSAGE M ON S.id_message = M.id_message
        WHERE S.id_signalement = :id";
$pdoStatement = $pdo->prepare($sql);
$pdoStatement->execute([':id' => $idSignalement]);
$signalement = $pdoStatement->fetch(PDO::FETCH_ASSOC);

if (!$signalement) {
    echo $twig->render('signalement/traiter_signalement.html.twig', [
        'erreur' => 'Signalement introuvable.',
    ]);
    exit();
}

// Clic sur "Bannir le message" : on supprime les signalements du message, puis le message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();

    $pdoStatement = $pdo->prepare("DELETE FROM SIGNALEMENT WHERE id_message = :id_message");
    $pdoStatement->execute([':id_message' => $signalement['id_message']]);

    $pdoStatement = $pdo->prepare("DELETE FROM MESSAGE WHERE id_message = :id_message");
    $pdoStatement->execute([':id_message' => $signalement['id_message']]);

    $pdo->commit();

    header('Location: signalements.php');
    exit();
}

// Résumé de la conversation : les 5 derniers messages du salon, jusqu'au message signalé
$sql = "SELECT M.contenu, U.pseudo
        FROM MESSAGE M
        INNER JOIN UTILISATEUR U ON M.utilisateur = U.id_utilisateur
        WHERE M.salon = :salon AND M.id_message <= :id_message
        ORDER BY M.id_message DESC
        LIMIT 5";
$pdoStatement = $pdo->prepare($sql);
$pdoStatement->execute([
    ':salon' => $signalement['salon'],
    ':id_message' => $signalement['id_message'],
]);
$conversation = array_reverse($pdoStatement->fetchAll(PDO::FETCH_ASSOC));

echo $twig->render('signalement/traiter_signalement.html.twig', [
    'signalement' => $signalement,
    'conversation' => $conversation,
]);
