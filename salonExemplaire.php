<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Exemplaire d'un salon</title>
</head>

<body>

    <h1>Salon de discussion</h1>

    <div>
        <?php
        require_once 'config/constantes.php';

        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8', DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $e) {
            die('Erreur de connexion à la base de données : ' . $e->getMessage());
        }

        $messages = $pdo->query("SELECT * FROM MESSAGE WHERE salon = 2;");
        $liste_messages = $messages->fetchAll();

        if (count($liste_messages) > 0) {
            foreach ($liste_messages as $msg) {

                // bien formatter l'heure
                $heure = date('H:i', strtotime($msg['date_publication']));

                echo "<p>";
                echo "<small>[" . $heure . "]</small> ";
                echo "<strong>Utilisateur " . htmlspecialchars($msg['utilisateur']) . " :</strong> ";
                echo (htmlspecialchars($msg['contenu']));
                echo "</p>";
            }
        } else {
            echo "<p>Aucun message dans ce salon pour le moment.</p>";
        }


        ?>


    </div>

    <form method="POST" action="envoyerUnMessage.php">
        <input type="text" name="contenuMessage" placeholder="Type..." required>
        <button type="submit" name="boutonEnvoyer">Envoyer</button>
    </form>

    <br><br>


</body>

</html>