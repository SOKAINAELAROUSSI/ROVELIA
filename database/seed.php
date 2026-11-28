<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$name = trim((string) (getenv('ROVELIA_ADMIN_NAME') ?: ''));
$email = trim((string) (getenv('ROVELIA_ADMIN_EMAIL') ?: ''));
$password = (string) (getenv('ROVELIA_ADMIN_PASSWORD') ?: '');
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    fwrite(STDERR, "Configurez ROVELIA_ADMIN_NAME, ROVELIA_ADMIN_EMAIL et ROVELIA_ADMIN_PASSWORD (12 caractères minimum), puis relancez ce script.\n");
    exit(1);
}

$statement = $pdo->prepare('SELECT id_admin FROM admins WHERE email = ? LIMIT 1');
$statement->execute([$email]);
if ($statement->fetchColumn() !== false) {
    fwrite(STDOUT, "Ce compte administrateur existe déjà ; aucun changement effectué.\n");
    exit(0);
}

$statement = $pdo->prepare('INSERT INTO admins (nom, email, mot_de_passe) VALUES (?, ?, ?)');
$statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Compte administrateur créé pour {$email}.\n");
