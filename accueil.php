<?php
if (isset($_GET['id_salon'])) {
    $_SESSION['id_salon'] = (int) $_GET['id_salon'];
}

$id_salon = $_SESSION['id_salon'] ?? null;
$id_user  = $_SESSION['user_id'] ?? null;


$salons = [];
if ($id_user !== null) {
    $sql = "SELECT S.id_salon, S.nom_salon, S.couleur_salon
            FROM SALON S
            INNER JOIN UTILISER U ON S.id_salon = U.id_salon
            WHERE U.id_Utilisateur = :id_user";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_user' => $id_user]);
    $salons = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
