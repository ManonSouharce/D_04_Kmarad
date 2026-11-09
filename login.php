<?php
session_start();

if (isset($_POST['login']) && isset($_POST['password'])) {
    if ($_POST['login'] === 'root' && $_POST['password'] === 'root') {

        $_SESSION['auth'] = true;

        $_SESSION['user'] = 'Administrateur';

        exit();
    } else {
        $erreur = "Identifiants incorrects";
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <link rel="stylesheet" href="style.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login.php</title>
</head>

<body>
    <h1>Connexion</h1>
    <form method="POST" action="login.php" style="text-align: center;">
        <p>
            Identifiant : <input type="text" id="login" name="login" required>
        </p>
        <p>
            Mot de passe : <input type="password" id="password" name="password" required>
        </p>
        <input type="submit" value="Se connecter">
    </form>
</body>

</html>