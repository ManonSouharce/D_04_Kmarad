<?php
require_once 'include.php';

if (isset($_POST['satisfait']) && isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('UPDATE UTILISATEUR SET solde_pieces = solde_pieces + 5 WHERE id_utilisateur = :id');
    $stmt->execute(['id' => $_SESSION['user_id']]);

    $stmt = $pdo->prepare('SELECT solde_pieces FROM UTILISATEUR WHERE id_utilisateur = :id');
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $_SESSION['solde_pieces'] = (int) $stmt->fetchColumn();

    header('Location: salonVert.php');
    exit;
}

//$id_user = $_SESSION['id_utilisateur'];
$id_user = 1;
try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8', DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $e) {
            die('Erreur de connexion à la base de données : ' . $e->getMessage());
        }
require_once 'accueil.php';

echo $twig->render('accueil.html.twig', [
    'salons' => $salons
]);



        $messages = $pdo->prepare("SELECT * FROM MESSAGE JOIN UTILISATEUR U ON MESSAGE.utilisateur = U.id_utilisateur WHERE salon = :salon;");
$messages->execute(['salon' => $_SESSION['id_salon'],]);
$liste_messages = $messages->fetchAll();

        if (count($liste_messages) > 0) {
            foreach ($liste_messages as $msg) {

                if ($msg['utilisateur'] == $id_user) {
                    echo "<p style='color: blue;'>";
                    $heure = date('H:i', strtotime($msg['date_publication']));
                echo "<small>[" . $heure . "]</small> ";
                echo "<strong>" . htmlspecialchars($msg['pseudo']) . " :</strong> ";
                echo (htmlspecialchars($msg['contenu']));
                echo "</p>";
                } else {
                    echo "<p style='color: green;'>";
                    $heure = date('H:i', strtotime($msg['date_publication']));
                echo "<small>[" . $heure . "]</small> ";
                echo "<strong>" . htmlspecialchars($msg['pseudo']) . " :</strong> ";
                echo (htmlspecialchars($msg['contenu']));
                echo "</p>";
                }
            }
        } else {
            echo "<p>Aucun message dans ce salon pour le moment.</p>";
        }

?>
<form method="POST" action="envoyerUnMessage.php">
        <input type="text" name="contenuMessage" placeholder="Type..." required>
        <input type="hidden" name="couleur" value="Vert">
        <button type="submit" name="boutonEnvoyer">Envoyer</button>
</form>
<form method="POST" action="creerSalonRouge.php">
    <button type="submit" name="creerSalonRouge">Créer un salon rouge</button>
    <input type="hidden" name="couleur" value="Rouge">
</form>

<form method="POST" action="creerSalonJaune.php">
    <button type="submit" name="creerSalonJaune">Créer un salon jaune</button>
    <input type="hidden" name="couleur" value="Jaune">
</form>

<br><br>