<?php
require_once 'include.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValide('csrf_logout')) {
    header('Location: ' . (estConnecte() ? 'profil.php' : 'login.php'));
    exit;
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: login.php');
exit;
