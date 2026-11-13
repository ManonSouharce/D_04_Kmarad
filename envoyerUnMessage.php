<?php
require_once 'include.php';
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8', DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
// contenu du message
$message = $_POST['contenuMessage'];
$couleur = $_POST['couleur'];

// identifiant de l'utilisateur qui envois le message
// $id_user = $_SESSION['id_utilisateur'];
$id_user = 2;

// identifiant du salon courant
$id_salon = $_SESSION['id_salon'];

// date de publication
$date_publication = date('Y-m-d H:i:s');

// recuperation du dernier id message pour incrementer l'id du message courant
$dernier_id_message = $pdo->query("SELECT MAX(id_message) AS dernier_id FROM MESSAGE;");
$id_message = $dernier_id_message->fetch()['dernier_id'] + 1;

// requete d'insertion dans la base de donnees du message envoye
$sql = "INSERT INTO MESSAGE (id_message, date_publication, utilisateur, salon, contenu) 
        VALUES (:id, :date_publi, :user, :salon, :texte)";

$requete = $pdo->prepare($sql);

$requete->execute([
    'id'         => $id_message,
    'date_publi' => $date_publication,
    'user'       => $id_user,
    'salon'      => $id_salon,  
    'texte'      => $message
]);

$_SESSION['id_salon'] = $id_salon;

if ($couleur === 'Rouge') {
    header("Location: salonRouge.php?id_salon=$_SESSION[id_salon]");
    exit();
} elseif ($couleur === 'Jaune') {
    header("Location: salonJaune.php");
    exit();
} else {
    header("Location: salonVert.php");
    exit();
}