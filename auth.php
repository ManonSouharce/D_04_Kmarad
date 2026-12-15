<?php
// auth.php : à inclure dans include.php, avant tout affichage.

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

function estConnecte(): bool
{
    return !empty($_SESSION['user_id']);
}

function exigerConnexion(): void
{
    if (!estConnecte()) {
        $_SESSION['apres_login'] = basename($_SERVER['SCRIPT_NAME']);
        header('Location: login.php');
        exit;
    }
}

// Ex : exigerRole(['enseignant', 'administration']) pour traiter un signalement
function exigerRole(array $rolesAutorises): void
{
    exigerConnexion();
    if (!in_array($_SESSION['role'] ?? '', $rolesAutorises, true)) {
        http_response_code(403);
        exit('Accès refusé.');
    }
}

function csrfToken(string $nom): string
{
    if (empty($_SESSION[$nom])) {
        $_SESSION[$nom] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$nom];
}

function csrfValide(string $nom): bool
{
    return hash_equals($_SESSION[$nom] ?? '', $_POST['csrf'] ?? '');
}
