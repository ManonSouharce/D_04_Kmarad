<?php
require_once 'include.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}


$sql = 'SELECT c.id_cosmetique   AS id,
               c.nom_cosmetique  AS nom,
               c.prix_cosmetique AS prix,
               cat.libelle       AS categorie
        FROM COSMETIQUE c
        JOIN CATEGORIE cat ON cat.id_categorie = c.categorie';
$articles = $pdo->query($sql)->fetchAll();

echo $twig->render('magasin.html.twig', [
    'articles' => $articles,
]);