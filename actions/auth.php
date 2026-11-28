<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

verify_csrf();
$action = (string) ($_POST['action'] ?? '');

if ($action === 'login') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['mot_de_passe'] ?? '');
    $statement = $pdo->prepare('SELECT id_admin, nom, mot_de_passe FROM admins WHERE email = ? AND actif = 1 LIMIT 1');
    $statement->execute([$email]);
    $admin = $statement->fetch();
    if (!$admin || !password_verify($password, $admin['mot_de_passe'])) {
        set_flash('error', 'Adresse e-mail ou mot de passe incorrect.');
        redirect('admin/index.php');
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id_admin'];
    $_SESSION['admin_name'] = $admin['nom'];
    set_flash('success', 'Bienvenue dans votre espace administration.');
    redirect('admin/dashboard.php');
}

if ($action === 'logout') {
    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
    session_regenerate_id(true);
    set_flash('success', 'Vous êtes déconnecté(e).');
    redirect('admin/index.php');
}

http_response_code(400);
exit('Action inconnue.');
