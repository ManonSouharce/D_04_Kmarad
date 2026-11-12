<?php

require_once 'include.php';
 
$pdo = Bd::getInstance()->getConnexion();
echo 'Connexion OK<br><br>Tables :<br>';
foreach ($pdo->query('SHOW TABLES') as $ligne) {
    echo htmlspecialchars($ligne[0]) . '<br>';
}